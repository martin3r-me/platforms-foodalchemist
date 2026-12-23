<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Platform\Core\Models\Team;
use Platform\Core\Models\User;
use Platform\FoodAlchemist\Enums\FaRolle;
use Platform\FoodAlchemist\Exceptions\GeerbtNurLesenException;
use Platform\FoodAlchemist\Exceptions\NichtGefundenException;
use Platform\FoodAlchemist\Models\FoodAlchemistPreservationMethod as Verfahren;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipePreservation as Variante;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipePreservationStep as Schritt;
use Platform\FoodAlchemist\Services\FaRechte;

/**
 * Stufe 4 Auto-Produktionsplaner · Haltbarmachung am Basisrezept (Dominique 22.12.2026).
 *
 * Ein Basisrezept trägt keine, eine oder mehrere Haltbarmachungen (offen gekühlt ist die Grundform ohne Variante).
 * Jede Variante verweist auf ein Verfahren und hat ihre eigene Haltbarkeit. Daraus folgt, wie weit der Planer die
 * Produktion vorziehen darf: Vorlauf = Haltbarkeit − Resthaltbarkeits-Puffer.
 *
 * Sicherheitsregeln, hier geprüft (nicht nur in der Oberfläche):
 *  1. In der Planung wirkt nur ein freigegebenes Verfahren. Freigeben kann nur ein Mensch mit FA-Stufe „freigeben“.
 *  2. Die Haltbarkeit einer Variante darf die Grenze des Verfahrens nicht überschreiten; kürzen ist erlaubt. Wird das
 *     Verfahren später verkürzt, gilt sofort die kürzere Grenze ({@see haltbarkeitTage}).
 *  3. Verlangt das Verfahren einen pH-Wert, bleibt die Variante ohne Messung unter dem Grenzwert unbenutzbar.
 *  4. Wer an einem freigegebenen Verfahren Grenzen ändert, setzt es zurück auf Entwurf (neue Freigabe nötig).
 *  5. {@see betroffene} zeigt, welche Rezepte und offenen Auftragszeilen an einem Verfahren hängen.
 *
 * Standard: höchstens eine Variante je Rezept ist „so machen wir es normalerweise“. Der Planer geht dann von ihr aus
 * statt von „frisch“ (ihre Zusatzzeit zählt immer). Ist sie nicht nutzbar, fällt das Rezept auf frisch zurück.
 *
 * Schritte: je Variante die Arbeit nach der Herstellung. Hat eine Variante Schritte, rechnet sich die Zusatzzeit aus ihnen
 * (einmal je Zeile + je Ansatz + je kg, passive Schritte belasten den Posten nicht); sonst gilt `zusatz_min_je_ansatz`.
 */
class HaltbarmachungService
{
    /** Am Liefertag muss mindestens so viel Haltbarkeit übrig sein. */
    public const RESTHALTBARKEIT_PUFFER_TAGE = 1;

    /** Felder, deren Änderung eine erneute Freigabe verlangt. */
    private const GRENZ_FELDER = ['lagerart', 'max_temp_c', 'max_haltbarkeit_tage', 'nach_oeffnen_tage', 'auftau_tage',
        'erhitzung', 'ph_pflicht', 'ph_grenzwert'];

    public function __construct(private FaRechte $rechte) {}

    // ── Verfahren ────────────────────────────────────────────────────────────────────────────────────────────

    /** @return Collection<int, Verfahren> alle sichtbaren Verfahren (eigene + geerbte), gesperrte eingeschlossen */
    public function verfahren(Team $team): Collection
    {
        return Verfahren::visibleToTeam($team)->orderBy('name')->get();
    }

    public function verfahrenFinden(Team $team, int $id): Verfahren
    {
        return Verfahren::visibleToTeam($team)->whereKey($id)->first()
            ?? throw new NichtGefundenException('Verfahren nicht gefunden.');
    }

    /**
     * Verfahren anlegen oder ändern. Neue Verfahren starten immer als Entwurf. Der Status lässt sich hier nicht setzen:
     * freigeben nur über {@see freigeben}, sperren über {@see sperren}.
     *
     * @param  array<string,mixed>  $in
     */
    public function verfahrenSpeichern(Team $team, array $in, ?int $id = null, string $via = 'fa_ui'): Verfahren
    {
        $v = $id !== null ? $this->verfahrenFinden($team, $id) : new Verfahren(['team_id' => $team->id, 'status' => 'entwurf', 'created_via' => $via]);
        if ($id !== null) {
            GeerbtNurLesenException::wennNichtEigen($v, $team, 'Verfahren');
        }

        $felder = ['name', 'lagerart', 'max_temp_c', 'max_haltbarkeit_tage', 'nach_oeffnen_tage', 'auftau_tage',
            'erhitzung', 'ph_pflicht', 'ph_grenzwert', 'quelle'];
        foreach ($felder as $f) {
            if (array_key_exists($f, $in)) {
                $v->{$f} = $this->leerZuNull($in[$f]);
            }
        }

        if (array_key_exists('vorlage_schritte', $in)) {
            $zeilen = $this->schrittZeilen(is_array($in['vorlage_schritte']) ? $in['vorlage_schritte'] : [], 'Vorlage-Schritt');
            $v->vorlage_schritte = $zeilen === [] ? null : $zeilen;
        }
        foreach (['erhitzung' => 255, 'quelle' => 255, 'name' => 120] as $f => $max) {
            if ($v->{$f} !== null && mb_strlen((string) $v->{$f}) > $max) {
                throw new \InvalidArgumentException("„{$f}“ ist zu lang: höchstens {$max} Zeichen, jetzt " . mb_strlen((string) $v->{$f}) . '.');
            }
        }

        $v->name = trim((string) $v->name);
        if ($v->name === '') {
            throw new \InvalidArgumentException('Das Verfahren braucht einen Namen.');
        }
        $v->lagerart = $v->lagerart ?: 'gekuehlt';
        if (! in_array($v->lagerart, Verfahren::LAGERARTEN, true)) {
            throw new \InvalidArgumentException('Lagerart muss gekuehlt, tiefgekuehlt oder trocken sein.');
        }
        if ($v->max_haltbarkeit_tage === null || (int) $v->max_haltbarkeit_tage < 1) {
            throw new \InvalidArgumentException('Höchste Haltbarkeit in Tagen fehlt (mindestens 1).');
        }
        $v->auftau_tage = (int) ($v->auftau_tage ?? 0);
        $v->ph_pflicht = (bool) $v->ph_pflicht;
        if ($v->ph_pflicht && $v->ph_grenzwert === null) {
            throw new \InvalidArgumentException('Mit pH-Pflicht braucht das Verfahren einen pH-Grenzwert.');
        }

        // Regel 4: Grenzen an einem freigegebenen Verfahren geändert → zurück auf Entwurf
        if ($v->exists && $v->status === 'freigegeben' && $v->isDirty(self::GRENZ_FELDER)) {
            $v->status = 'entwurf';
            $v->freigegeben_von = null;
            $v->freigegeben_am = null;
        }

        if (! $v->exists) {
            $v->slug = $this->freierSlug($team, $v->name);
        }
        $v->save();

        return $v->refresh();
    }

    /** Regel 1: nur ein Mensch mit FA-Stufe „freigeben“, nie über MCP. */
    public function freigeben(Team $team, int $id, ?User $mensch): Verfahren
    {
        $this->rechte->pruefe($mensch, $team, FaRolle::Freigeben, 'Verfahren der Haltbarmachung freigeben');
        $v = $this->verfahrenFinden($team, $id);
        GeerbtNurLesenException::wennNichtEigen($v, $team, 'Verfahren');

        $v->forceFill(['status' => 'freigegeben', 'freigegeben_von' => $mensch->id, 'freigegeben_am' => now()])->save();

        return $v->refresh();
    }

    /** Sperren ist die sichere Richtung und deshalb jedem Schreibberechtigten erlaubt. */
    public function sperren(Team $team, int $id): Verfahren
    {
        $v = $this->verfahrenFinden($team, $id);
        GeerbtNurLesenException::wennNichtEigen($v, $team, 'Verfahren');
        $v->forceFill(['status' => 'gesperrt'])->save();

        return $v->refresh();
    }

    /**
     * Regel 5: was an einem Verfahren hängt — Varianten (mit Hinweis, wenn sie über der aktuellen Grenze liegen)
     * und offene Auftragszeilen ab heute.
     *
     * @return array{verfahren: array<string,mixed>, rezepte: list<array<string,mixed>>, auftragszeilen: list<array<string,mixed>>}
     */
    public function betroffene(Team $team, int $id): array
    {
        $v = $this->verfahrenFinden($team, $id);
        $varianten = Variante::where('preservation_method_id', $v->id)->with('recipe:id,name')->get();

        $zeilen = DB::table('foodalchemist_production_order_lines as l')
            ->join('foodalchemist_production_orders as o', 'o.id', '=', 'l.production_order_id')
            ->leftJoin('foodalchemist_recipes as r', 'r.id', '=', 'l.recipe_id')
            ->whereNull('l.deleted_at')->whereNull('o.deleted_at')
            ->whereIn('l.recipe_preservation_id', $varianten->pluck('id'))
            ->whereIn('o.status', ['planned', 'in_progress'])
            ->whereDate('o.production_date', '>=', Carbon::today()->toDateString())
            ->select(['l.id', 'r.name as recipe_name', 'l.vorlauf_tage', 'l.plan_date', 'o.production_date', 'o.name as auftrag'])
            ->get();

        return [
            'verfahren' => $this->verfahrenArr($v),
            'rezepte' => $varianten->map(fn (Variante $x) => [
                'variante_id' => $x->id, 'recipe_id' => $x->recipe_id, 'rezept' => $x->recipe?->name,
                'haltbarkeit_tage' => $x->haltbarkeit_tage,
                'ueber_grenze' => $x->haltbarkeit_tage > $v->max_haltbarkeit_tage,
            ])->values()->all(),
            'auftragszeilen' => $zeilen->map(fn ($z) => [
                'line_id' => (int) $z->id, 'rezept' => $z->recipe_name, 'auftrag' => $z->auftrag,
                'liefertag' => Carbon::parse($z->production_date)->toDateString(), 'vorlauf_tage' => (int) $z->vorlauf_tage,
            ])->values()->all(),
        ];
    }

    // ── Varianten am Basisrezept ─────────────────────────────────────────────────────────────────────────────

    /** @return list<array<string,mixed>> */
    public function variantenFuerRezept(Team $team, int $recipeId): array
    {
        $recipe = $this->rezept($team, $recipeId, schreiben: false);

        return Variante::where('recipe_id', $recipe->id)->with(['verfahren', 'schritte'])->orderByDesc('is_standard')->orderBy('id')->get()
            ->map(fn (Variante $x) => $this->varianteArr($x))->values()->all();
    }

    /**
     * Variante anlegen oder ändern (eindeutig je Rezept und Verfahren). `dry_run` prüft alles und speichert nichts.
     *
     * @param  array<string,mixed>  $in  verfahren_id*, haltbarkeit_tage (leer = Grenze des Verfahrens), zusatz_min_je_ansatz,
     *                                    verpackung_eur_je_ansatz, garverlust_pct, ph_wert, ph_gemessen_am, ph_gemessen_von, is_standard, note
     * @return array<string,mixed>
     */
    public function varianteSpeichern(Team $team, int $recipeId, array $in, bool $dryRun = false, string $via = 'fa_ui'): array
    {
        $recipe = $this->rezept($team, $recipeId, schreiben: true);
        if ($recipe->is_sales_recipe) {
            throw new \InvalidArgumentException('Haltbarmachungen gibt es nur an Basisrezepten, nicht am Gericht.');
        }
        $verfahren = $this->verfahrenFinden($team, (int) ($in['verfahren_id'] ?? 0));
        if ($verfahren->status === 'gesperrt') {
            throw new \InvalidArgumentException("Das Verfahren „{$verfahren->name}“ ist gesperrt.");
        }

        $tage = isset($in['haltbarkeit_tage']) && $in['haltbarkeit_tage'] !== '' ? (int) $in['haltbarkeit_tage'] : (int) $verfahren->max_haltbarkeit_tage;
        if ($tage < 1) {
            throw new \InvalidArgumentException('Die Haltbarkeit muss mindestens 1 Tag sein.');
        }
        if ($tage > (int) $verfahren->max_haltbarkeit_tage) {   // Regel 2
            throw new \InvalidArgumentException("Höchstens {$verfahren->max_haltbarkeit_tage} Tage beim Verfahren „{$verfahren->name}“. "
                . "{$tage} Tage sind zu lang; kürzer ist erlaubt.");
        }

        $x = Variante::withTrashed()->where('recipe_id', $recipe->id)->where('preservation_method_id', $verfahren->id)->first()
            ?? new Variante(['team_id' => $recipe->team_id, 'recipe_id' => $recipe->id, 'preservation_method_id' => $verfahren->id, 'created_via' => $via]);
        $neuAngehaengt = ! $x->exists || $x->deleted_at !== null;
        $x->deleted_at = null;
        $x->haltbarkeit_tage = $tage;
        foreach (['zusatz_min_je_ansatz', 'verpackung_eur_je_ansatz', 'garverlust_pct', 'ph_wert', 'ph_gemessen_am', 'ph_gemessen_von', 'note'] as $f) {
            if (array_key_exists($f, $in)) {
                $x->{$f} = $this->leerZuNull($in[$f]);
            }
        }
        $x->zusatz_min_je_ansatz = max(0, (int) ($x->zusatz_min_je_ansatz ?? 0));
        if ($x->garverlust_pct !== null && ((float) $x->garverlust_pct < 0 || (float) $x->garverlust_pct >= 100)) {
            throw new \InvalidArgumentException('Garverlust muss zwischen 0 und 100 Prozent liegen.');
        }
        if (array_key_exists('is_standard', $in)) {
            $x->is_standard = (bool) $in['is_standard'];
        }
        $x->setRelation('verfahren', $verfahren);
        // Vorlage-Schritte des Verfahrens nur beim ersten Anhängen und nur, wenn die Variante noch keine Schritte hat
        $vorlage = ($in['vorlage'] ?? true) !== false && $neuAngehaengt && ! empty($verfahren->vorlage_schritte)
            && ($x->id === null || ! Schritt::where('recipe_preservation_id', $x->id)->exists());

        if (! $dryRun) {
            DB::transaction(function () use ($x, $recipe, $vorlage, $verfahren) {
                if ($x->is_standard) {   // höchstens ein Standard je Rezept
                    Variante::where('recipe_id', $recipe->id)->when($x->exists, fn ($q) => $q->whereKeyNot($x->id))
                        ->update(['is_standard' => false]);
                }
                $x->save();
                if ($vorlage && ! Schritt::where('recipe_preservation_id', $x->id)->exists()) {
                    foreach (array_values((array) $verfahren->vorlage_schritte) as $i => $r) {
                        Schritt::create(['team_id' => $x->team_id, 'recipe_preservation_id' => $x->id, 'position' => $i + 1] + $r + ['rolle_id' => null, 'geraet' => null]);
                    }
                }
            });
            $x->refresh()->load(['verfahren', 'schritte']);
        } elseif ($vorlage) {
            $x->setRelation('schritte', collect(array_values((array) $verfahren->vorlage_schritte))->map(fn ($r, $i) => new Schritt(['position' => $i + 1] + $r)));
        }

        return $this->varianteArr($x) + ['dry_run' => $dryRun];
    }

    /** Variante entfernen; offene Auftragszeilen, die sie gewählt hatten, fallen auf „ohne“ zurück. */
    public function varianteEntfernen(Team $team, int $variantenId): void
    {
        $x = Variante::visibleToTeam($team)->whereKey($variantenId)->first()
            ?? throw new NichtGefundenException('Haltbarmachung nicht gefunden.');
        GeerbtNurLesenException::wennNichtEigen($x, $team, 'Haltbarmachung');

        DB::transaction(function () use ($x) {
            DB::table('foodalchemist_production_order_lines')->where('recipe_preservation_id', $x->id)
                ->update(['recipe_preservation_id' => null]);
            $x->delete();
        });
    }

    /**
     * Schritte einer Variante ersetzen (ganze Liste, Reihenfolge = Position). `dry_run` prüft nur.
     *
     * @param  list<array{text:string, zeit_art?:string, zeit_min?:mixed, zeit_je_kg_min?:mixed, rolle_id?:mixed, geraet?:?string}>  $rows
     * @return array<string,mixed>
     */
    public function schritteSetzen(Team $team, int $variantenId, array $rows, bool $dryRun = false): array
    {
        $x = Variante::visibleToTeam($team)->whereKey($variantenId)->with('verfahren')->first()
            ?? throw new NichtGefundenException('Haltbarmachung nicht gefunden.');
        GeerbtNurLesenException::wennNichtEigen($x, $team, 'Haltbarmachung');

        $neu = [];
        foreach ($this->schrittZeilen($rows) as $i => $r) {
            $neu[] = ['team_id' => $x->team_id, 'recipe_preservation_id' => $x->id, 'position' => $i + 1] + $r;
        }

        if ($dryRun) {
            $x->setRelation('schritte', collect($neu)->map(fn ($r) => new Schritt($r)));

            return $this->varianteArr($x) + ['dry_run' => true];
        }
        DB::transaction(function () use ($x, $neu) {
            Schritt::where('recipe_preservation_id', $x->id)->delete();
            foreach ($neu as $r) {
                Schritt::create($r);
            }
        });

        return $this->varianteArr($x->refresh()->load(['verfahren', 'schritte'])) + ['dry_run' => false];
    }

    /**
     * KI-Vorschlag aus der Anreicherung übernehmen: nur freigegebene Verfahren, Tage auf die Grenze gekappt, höchstens ein Standard
     * (der erste genannte), Schritte mit gültiger Zeit-Art. Ungültiges wird verworfen und genannt, nie geraten.
     *
     * @param  list<array<string,mixed>>  $varianten
     * @return array{angelegt: int, verworfen: list<string>}
     */
    public function kiVorschlagUebernehmen(Team $team, int $recipeId, array $varianten): array
    {
        $angelegt = 0;
        $verworfen = [];
        $standardVergeben = false;
        foreach ($varianten as $i => $v) {
            $vid = filter_var($v['verfahren_id'] ?? null, FILTER_VALIDATE_INT);
            try {
                $verfahren = $vid !== false ? $this->verfahrenFinden($team, (int) $vid) : null;
            } catch (NichtGefundenException) {
                $verfahren = null;
            }
            if ($verfahren === null || $verfahren->status !== 'freigegeben') {
                $verworfen[] = 'Variante ' . ($i + 1) . ': Verfahren ' . json_encode($v['verfahren_id'] ?? null) . ' nicht freigegeben oder unbekannt';

                continue;
            }
            $tage = filter_var($v['haltbarkeit_tage'] ?? null, FILTER_VALIDATE_INT);
            $tage = ($tage === false || $tage < 1) ? null : min((int) $tage, (int) $verfahren->max_haltbarkeit_tage);
            $standard = ! $standardVergeben && filter_var($v['is_standard'] ?? false, FILTER_VALIDATE_BOOL);
            $schritte = collect((array) ($v['schritte'] ?? []))
                ->filter(fn ($st) => is_array($st) && trim((string) ($st['text'] ?? '')) !== '')
                ->map(fn ($st) => [
                    'text' => mb_strimwidth(trim((string) $st['text']), 0, 500),
                    'zeit_art' => in_array($st['zeit_art'] ?? null, Schritt::ZEIT_ARTEN, true) ? $st['zeit_art'] : 'je_durchgang',
                    'zeit_min' => is_numeric($st['zeit_min'] ?? null) && (float) $st['zeit_min'] >= 0 ? (float) $st['zeit_min'] : null,
                    'zeit_je_kg_min' => is_numeric($st['zeit_je_kg_min'] ?? null) && (float) $st['zeit_je_kg_min'] >= 0 ? (float) $st['zeit_je_kg_min'] : null,
                ])->values()->all();
            // Testbefund 22.12.2026 (Massenlauf): die KI kürzte die Vorlage trotz Prompt auf einen 1-Minuten-Schritt.
            // Liefert sie weniger Schritte als die Vorlage, gilt die Vorlage; mehr (produktspezifisch ergänzt) bleibt erlaubt.
            $vorlage = array_values((array) ($verfahren->vorlage_schritte ?? []));
            if ($vorlage !== [] && count($schritte) < count($vorlage)) {
                $schritte = [];
            }
            try {
                $gespeichert = $this->varianteSpeichern($team, $recipeId, [
                    'verfahren_id' => (int) $verfahren->id, 'haltbarkeit_tage' => $tage, 'is_standard' => $standard,
                    'note' => isset($v['begruendung']) ? mb_strimwidth(trim((string) $v['begruendung']), 0, 500) : null,
                    'vorlage' => $schritte === [],   // ohne eigene Schritte: Vorlage des Verfahrens
                ], false, 'ki');
            } catch (\Throwable $e) {
                $verworfen[] = 'Variante ' . ($i + 1) . ': ' . $e->getMessage();

                continue;
            }
            $standardVergeben = $standardVergeben || $standard;
            if ($schritte !== []) {
                $this->schritteSetzen($team, (int) $gespeichert['id'], $schritte);
            }
            $angelegt++;
        }

        return ['angelegt' => $angelegt, 'verworfen' => $verworfen];
    }

    /**
     * Zeit-Bausteine einer Variante: aus den Schritten (aktive Zeit) oder pauschal `zusatz_min_je_ansatz`.
     *
     * @return array{einmal_min: float, je_ansatz_min: float, je_kg_min: float, quelle: string}
     */
    public function zeitBausteine(Variante $x): array
    {
        $schritte = $x->relationLoaded('schritte') ? $x->schritte : $x->schritte()->get();
        if ($schritte->isEmpty()) {
            return ['einmal_min' => 0.0, 'je_ansatz_min' => (float) $x->zusatz_min_je_ansatz, 'je_kg_min' => 0.0, 'quelle' => 'pauschal'];
        }
        $aktiv = $schritte->reject(fn ($s) => $s->zeit_art === 'passiv');

        return [
            'einmal_min' => (float) $aktiv->where('zeit_art', 'einmal')->sum('zeit_min'),
            'je_ansatz_min' => (float) $aktiv->where('zeit_art', 'je_durchgang')->sum('zeit_min'),
            'je_kg_min' => (float) $aktiv->sum('zeit_je_kg_min'),
            'quelle' => 'schritte',
        ];
    }

    /** Zusatzzeit in Minuten für eine Zeile mit so vielen Ansätzen und so viel kg. */
    public static function zusatzMin(array $bausteine, float $ansaetze, float $kg): int
    {
        return (int) round($bausteine['einmal_min'] + $bausteine['je_ansatz_min'] * max(1, ceil($ansaetze)) + $bausteine['je_kg_min'] * max(0, $kg));
    }

    /**
     * Für Produktionsauftrag und Küchenzettel: Verfahren und Schritte der gewählten Haltbarmachung (live gelesen).
     *
     * @return array<string,mixed>|null
     */
    public function fuerBlatt(?int $variantenId): ?array
    {
        if ($variantenId === null) {
            return null;
        }
        $x = Variante::withTrashed()->ohneTeamSicht('verweis')->with(['verfahren', 'schritte'])->find($variantenId);
        if ($x === null || $x->verfahren === null) {
            return null;
        }

        return [
            'id' => (int) $x->id,
            'name' => $x->verfahren->name,
            'lagerart' => $x->verfahren->lagerart,
            'max_temp_c' => $x->verfahren->max_temp_c !== null ? (float) $x->verfahren->max_temp_c : null,
            'haltbarkeit_tage' => $this->haltbarkeitTage($x),
            'auftau_tage' => (int) $x->verfahren->auftau_tage,
            'schritte' => $x->schritte->values()->map(fn ($s, $i) => ['nr' => $i + 1, 'phase' => null, 'text' => $s->text, 'fotos' => []])->all(),
        ];
    }

    // ── Regeln für Planer und Auftragszeile ──────────────────────────────────────────────────────────────────

    /** @return array{0: bool, 1: ?string} nutzbar + Grund, wenn nicht */
    public function nutzbar(Variante $x): array
    {
        $v = $x->verfahren;
        if ($v === null || ! $v->istFreigegeben()) {
            return [false, 'Verfahren ist nicht freigegeben'];
        }
        if ($v->ph_pflicht) {
            if ($x->ph_wert === null) {
                return [false, 'pH-Messung fehlt'];
            }
            if ((float) $x->ph_wert >= (float) $v->ph_grenzwert) {
                return [false, 'pH-Wert liegt nicht unter ' . $this->zahl($v->ph_grenzwert)];
            }
        }

        return [true, null];
    }

    /** Wirksame Haltbarkeit: nie länger als die aktuelle Grenze des Verfahrens (Regel 2 auch nach Verkürzung). */
    public function haltbarkeitTage(Variante $x): int
    {
        $grenze = $x->verfahren?->max_haltbarkeit_tage;

        return $grenze !== null ? min((int) $x->haltbarkeit_tage, (int) $grenze) : (int) $x->haltbarkeit_tage;
    }

    public function vorlaufTage(Variante $x): int
    {
        return max(0, $this->haltbarkeitTage($x) - self::RESTHALTBARKEIT_PUFFER_TAGE);
    }

    /**
     * Nutzbare Haltbarmachungen je Rezept für den Planer.
     *
     * @param  list<int>  $recipeIds
     * @return array<int, list<array{id:int, name:string, vorlauf:int, zusatz_min_je_ansatz:int, zeit:array, is_standard:bool, auftau_tage:int, lagerart:string}>>
     */
    public function optionen(array $recipeIds): array
    {
        if ($recipeIds === []) {
            return [];
        }
        $out = [];
        Variante::whereIn('recipe_id', array_values(array_unique($recipeIds)))->with(['verfahren', 'schritte'])->get()
            ->each(function (Variante $x) use (&$out) {
                [$ok] = $this->nutzbar($x);
                if (! $ok) {
                    return;
                }
                $out[(int) $x->recipe_id][] = [
                    'id' => (int) $x->id,
                    'name' => (string) $x->verfahren->name,
                    'vorlauf' => $this->vorlaufTage($x),
                    'zusatz_min_je_ansatz' => (int) $x->zusatz_min_je_ansatz,
                    'zeit' => $this->zeitBausteine($x),
                    'is_standard' => (bool) $x->is_standard,
                    'auftau_tage' => (int) $x->verfahren->auftau_tage,
                    'lagerart' => (string) $x->verfahren->lagerart,
                ];
            });

        return $out;
    }

    /**
     * Für die Auftragszeile: Variante muss zum Rezept gehören und nutzbar sein.
     *
     * @throws \RuntimeException mit verständlicher Meldung
     */
    public function fuerZeile(Team $team, int $variantenId, ?int $recipeId): Variante
    {
        $x = Variante::visibleToTeam($team)->whereKey($variantenId)->with('verfahren')->first();
        if ($x === null || $recipeId === null || (int) $x->recipe_id !== $recipeId) {
            throw new \RuntimeException('Diese Haltbarmachung gehört nicht zum Rezept der Zeile.');
        }
        [$ok, $grund] = $this->nutzbar($x);
        if (! $ok) {
            throw new \RuntimeException("Haltbarmachung „{$x->verfahren?->name}“ ist nicht nutzbar: {$grund}.");
        }

        return $x;
    }

    // ── Ausgabe ──────────────────────────────────────────────────────────────────────────────────────────────

    /** @return array<string,mixed> */
    /**
     * Schritt-Zeilen prüfen und säubern (Variante und Vorlage gleich): Text Pflicht, gültige Zeit-Art, Zahlen nicht negativ.
     *
     * @return list<array{text:string, zeit_art:string, zeit_min:?float, zeit_je_kg_min:?float, rolle_id:?int, geraet:?string}>
     */
    public function schrittZeilen(array $rows, string $wort = 'Schritt'): array
    {
        $out = [];
        foreach (array_values($rows) as $i => $row) {
            $row = (array) $row;
            $text = trim((string) ($row['text'] ?? ''));
            if ($text === '') {
                throw new \InvalidArgumentException("{$wort} " . ($i + 1) . ': Text fehlt.');
            }
            $art = (string) ($row['zeit_art'] ?? 'je_durchgang');
            if ($art === '') {
                $art = 'je_durchgang';
            }
            if (! in_array($art, Schritt::ZEIT_ARTEN, true)) {
                throw new \InvalidArgumentException("{$wort} " . ($i + 1) . ': zeit_art muss einmal, je_durchgang oder passiv sein.');
            }
            $zahl = function ($v, string $feld) use ($i, $wort) {
                if ($v === null || $v === '') {
                    return null;
                }
                $f = (float) str_replace(',', '.', (string) $v);
                if ($f < 0) {
                    throw new \InvalidArgumentException("{$wort} " . ($i + 1) . ": {$feld} darf nicht negativ sein.");
                }

                return $f;
            };
            $out[] = [
                'text' => mb_strimwidth($text, 0, 500), 'zeit_art' => $art,
                'zeit_min' => $zahl($row['zeit_min'] ?? null, 'zeit_min'),
                'zeit_je_kg_min' => $zahl($row['zeit_je_kg_min'] ?? null, 'zeit_je_kg_min'),
                'rolle_id' => isset($row['rolle_id']) && $row['rolle_id'] !== '' ? (int) $row['rolle_id'] : null,
                'geraet' => isset($row['geraet']) ? (trim((string) $row['geraet']) ?: null) : null,
            ];
        }

        return $out;
    }

    public function verfahrenArr(Verfahren $v): array
    {
        return [
            'id' => (int) $v->id, 'slug' => $v->slug, 'name' => $v->name, 'status' => $v->status,
            'lagerart' => $v->lagerart, 'max_temp_c' => $v->max_temp_c !== null ? (float) $v->max_temp_c : null,
            'max_haltbarkeit_tage' => (int) $v->max_haltbarkeit_tage, 'nach_oeffnen_tage' => $v->nach_oeffnen_tage,
            'auftau_tage' => (int) $v->auftau_tage, 'erhitzung' => $v->erhitzung,
            'ph_pflicht' => (bool) $v->ph_pflicht, 'ph_grenzwert' => $v->ph_grenzwert !== null ? (float) $v->ph_grenzwert : null,
            'quelle' => $v->quelle, 'team_id' => (int) $v->team_id,
            'freigegeben_am' => $v->freigegeben_am?->toIso8601String(),
            'vorlage_schritte' => array_values((array) ($v->vorlage_schritte ?? [])),
        ];
    }

    /** @return array<string,mixed> */
    public function varianteArr(Variante $x): array
    {
        [$ok, $grund] = $this->nutzbar($x);

        return [
            'id' => $x->id !== null ? (int) $x->id : null,
            'recipe_id' => (int) $x->recipe_id,
            'verfahren_id' => (int) $x->preservation_method_id,
            'verfahren' => $x->verfahren?->name,
            'verfahren_status' => $x->verfahren?->status,
            'lagerart' => $x->verfahren?->lagerart,
            'max_temp_c' => $x->verfahren?->max_temp_c !== null ? (float) $x->verfahren->max_temp_c : null,
            'auftau_tage' => (int) ($x->verfahren?->auftau_tage ?? 0),
            'nach_oeffnen_tage' => $x->verfahren?->nach_oeffnen_tage !== null ? (int) $x->verfahren->nach_oeffnen_tage : null,
            'verfahren_status' => $x->verfahren?->status,
            'lagerart' => $x->verfahren?->lagerart,
            'haltbarkeit_tage' => (int) $x->haltbarkeit_tage,
            'haltbarkeit_wirksam_tage' => $this->haltbarkeitTage($x),
            'vorlauf_tage' => $this->vorlaufTage($x),
            'zusatz_min_je_ansatz' => (int) $x->zusatz_min_je_ansatz,
            'verpackung_eur_je_ansatz' => $x->verpackung_eur_je_ansatz !== null ? (float) $x->verpackung_eur_je_ansatz : null,
            'garverlust_pct' => $x->garverlust_pct !== null ? (float) $x->garverlust_pct : null,
            'ph_wert' => $x->ph_wert !== null ? (float) $x->ph_wert : null,
            'ph_gemessen_am' => $x->ph_gemessen_am?->toDateString(),
            'ph_gemessen_von' => $x->ph_gemessen_von,
            'is_standard' => (bool) $x->is_standard,
            'zeit' => $x->exists || $x->relationLoaded('schritte') ? $this->zeitBausteine($x) : null,
            'schritte' => ($x->exists || $x->relationLoaded('schritte') ? ($x->relationLoaded('schritte') ? $x->schritte : $x->schritte()->get()) : collect())
                ->values()->map(fn ($st, $i) => ['nr' => $i + 1, 'text' => $st->text, 'zeit_art' => $st->zeit_art, 'zeit_min' => $st->zeit_min,
                    'zeit_je_kg_min' => $st->zeit_je_kg_min, 'rolle_id' => $st->rolle_id, 'geraet' => $st->geraet])->all(),
            'nutzbar' => $ok,
            'nicht_nutzbar_weil' => $grund,
            'note' => $x->note,
        ];
    }

    // ── intern ───────────────────────────────────────────────────────────────────────────────────────────────

    private function rezept(Team $team, int $recipeId, bool $schreiben): FoodAlchemistRecipe
    {
        $r = FoodAlchemistRecipe::visibleToTeam($team)->whereKey($recipeId)->first()
            ?? throw new NichtGefundenException('Rezept nicht gefunden.');
        if ($schreiben) {
            GeerbtNurLesenException::wennNichtEigen($r, $team, 'Rezept');
        }

        return $r;
    }

    private function freierSlug(Team $team, string $name): string
    {
        $basis = Str::slug($name) ?: 'verfahren';
        $slug = $basis;
        $i = 2;
        while (Verfahren::withTrashed()->ohneTeamSicht('eindeutigkeit')->where('team_id', $team->id)->where('slug', $slug)->exists()) {
            $slug = $basis . '-' . $i++;
        }

        return $slug;
    }

    private function leerZuNull(mixed $v): mixed
    {
        return is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v);
    }

    private function zahl(mixed $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    }
}
