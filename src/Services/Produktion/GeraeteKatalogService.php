<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment;

/**
 * Spec „Geräte, Ansatz und Arbeitszeit" §5.1 — Gerätetypen mit Größen-Varianten.
 *
 * Ein Gerätetyp (parent_id NULL) trägt die Kapazitätsart (`volumen` | `einschuebe`) und den optionalen Zuschlag je Durchgang (E7).
 * Eine Variante (parent_id = Typ) trägt ihre Größe: `volumen_l` oder `einschuebe` (GN-1/1). Am Rezept hakt man Typen an, im
 * Teamprofil Varianten. Die globalen Standard-Varianten legt {@see standardVariantenAnlegen} idempotent an.
 */
class GeraeteKatalogService
{
    public const ART_VOLUMEN = 'volumen';

    public const ART_EINSCHUEBE = 'einschuebe';

    public const ARTEN = [self::ART_VOLUMEN, self::ART_EINSCHUEBE];

    /**
     * Globale Standard-Varianten (Spec §5.1). Schlüssel = Typname (wie im globalen Vokabular), `namen` = weitere bekannte
     * Schreibweisen, `neu` = Typ wird angelegt, wenn es ihn noch nicht gibt (iVario ist ein eigener Typ, E3).
     *
     * @var array<string, array{slug:string, gruppe:string, art:string, varianten:list<float|int>, namen?:list<string>}>
     */
    public const STANDARD = [
        'Topf' => ['slug' => 'topf', 'gruppe' => 'Garen', 'art' => self::ART_VOLUMEN, 'varianten' => [5, 10, 20, 50]],
        'iVario' => ['slug' => 'ivario', 'gruppe' => 'Garen', 'art' => self::ART_VOLUMEN, 'varianten' => [100, 150]],
        'Kippbratpfanne' => ['slug' => 'kippbratpfanne', 'gruppe' => 'Garen', 'art' => self::ART_VOLUMEN, 'varianten' => [150, 290]],
        'Kochkessel' => ['slug' => 'kochkessel', 'gruppe' => 'Garen', 'art' => self::ART_VOLUMEN, 'varianten' => [150, 200]],
        'Thermomix' => ['slug' => 'thermomix', 'gruppe' => 'Vorbereitung', 'art' => self::ART_VOLUMEN, 'varianten' => [2]],
        'Küchenmaschine / Planetenrührwerk' => ['slug' => 'kuechenmaschine-planetenruehrwerk', 'gruppe' => 'Vorbereitung',
            'art' => self::ART_VOLUMEN, 'varianten' => [30], 'namen' => ['Planetenrührwerk', 'Küchenmaschine']],
        'Kombidämpfer' => ['slug' => 'kombidaempfer', 'gruppe' => 'Garen', 'art' => self::ART_EINSCHUEBE, 'varianten' => [6, 10, 20]],
    ];

    /**
     * Legt fehlende Typen und Standard-Varianten an und setzt die Kapazitätsart am Typ (nur, wenn sie leer ist).
     * Idempotent: bestehende Varianten (gleicher Typ, gleiche Größe) bleiben unberührt.
     *
     * `$besitzer` = wem das Standard-Vokabular gehört: null = global (Neuinstallation), sonst das Team, dem der Import das
     * Vokabular gegeben hat (foodalchemist.io: BHG.DIGITAL). Typen und Varianten bekommen denselben Besitzer, damit sie
     * für dieselben Teams sichtbar sind wie der Rest des Vokabulars. {@see standardBesitzer()}
     *
     * @return array{typen_neu:int, varianten_neu:int}
     */
    public function standardVariantenAnlegen(?int $besitzer = null): array
    {
        $tabelle = 'foodalchemist_vocab_kitchen_equipment';
        $typenNeu = 0;
        $variantenNeu = 0;
        $jetzt = now();

        foreach (self::STANDARD as $name => $def) {
            $namen = array_map('mb_strtolower', [$name, ...($def['namen'] ?? [])]);
            $typ = $this->vonBesitzer(DB::table($tabelle), $besitzer)->whereNull('parent_id')->whereNull('deleted_at')->get()
                ->first(fn ($z) => in_array(mb_strtolower(trim((string) $z->name)), $namen, true) || $z->slug === $def['slug']);
            if ($typ === null) {
                $slug = $this->freierSlug($def['slug'], $besitzer);
                $id = DB::table($tabelle)->insertGetId([
                    'uuid' => (string) Str::uuid(), 'team_id' => $besitzer, 'slug' => $slug, 'name' => $name,
                    'group_name' => $def['gruppe'], 'sort_order' => 100, 'is_inactive' => false,
                    'kapazitaet_art' => $def['art'], 'zuschlag_je_durchgang_min' => 0,
                    'created_at' => $jetzt, 'updated_at' => $jetzt,
                ]);
                $typ = DB::table($tabelle)->find($id);
                $typenNeu++;
            } elseif ($typ->kapazitaet_art === null) {
                DB::table($tabelle)->where('id', $typ->id)->update(['kapazitaet_art' => $def['art'], 'updated_at' => $jetzt]);
            }

            foreach ($def['varianten'] as $groesse) {
                $spalte = $def['art'] === self::ART_EINSCHUEBE ? 'einschuebe' : 'volumen_l';
                $gibt = $this->vonBesitzer(DB::table($tabelle)->where('parent_id', $typ->id), $besitzer)->whereNull('deleted_at')
                    ->where($spalte, $groesse)->exists();
                if ($gibt) {
                    continue;
                }
                $label = self::variantenName($typ->name, $def['art'], $groesse);
                DB::table($tabelle)->insert([
                    'uuid' => (string) Str::uuid(), 'team_id' => $besitzer, 'parent_id' => $typ->id,
                    'slug' => $this->freierSlug(Str::slug($label), $besitzer), 'name' => $label,
                    'group_name' => $typ->group_name, 'sort_order' => (int) round((float) $groesse), 'is_inactive' => false,
                    $spalte => $groesse, 'zuschlag_je_durchgang_min' => 0,
                    'created_at' => $jetzt, 'updated_at' => $jetzt,
                ]);
                $variantenNeu++;
            }
        }

        return ['typen_neu' => $typenNeu, 'varianten_neu' => $variantenNeu];
    }

    /** „Topf 50 l", „Kombidämpfer 20-1/1", „Planetenrührwerk 30 l" (der Doppelname wird gekürzt). */
    public static function variantenName(string $typName, ?string $art, float|int|string|null $groesse): string
    {
        $kurz = str_contains($typName, 'Planetenrührwerk') ? 'Planetenrührwerk' : $typName;
        $zahl = rtrim(rtrim(number_format((float) $groesse, 1, ',', ''), '0'), ',');

        return $art === self::ART_EINSCHUEBE ? "{$kurz} {$zahl}-1/1" : "{$kurz} {$zahl} l";
    }

    /** Kapazitäts-Text einer Variante: „50 l" bzw. „20 Einschübe". */
    public static function kapazitaetText(object $variante, ?string $art): string
    {
        if ($art === self::ART_EINSCHUEBE) {
            return ((int) $variante->einschuebe).' Einschübe GN 1/1';
        }

        return rtrim(rtrim(number_format((float) $variante->volumen_l, 1, ',', ''), '0'), ',').' l';
    }

    /**
     * Sichtbare Gerätetypen mit ihren sichtbaren Varianten (für Einstellungen, Teamprofil, Rezept-Reiter).
     *
     * @return Collection<int, array{id:int, name:string, gruppe:?string, kapazitaet_art:?string, zuschlag_je_durchgang_min:float, varianten:list<array<string,mixed>>}>
     */
    public function typenMitVarianten(Team $team, bool $nurMitKapazitaet = false): Collection
    {
        $alle = FoodAlchemistVocabKochequipment::visibleToTeam($team)->where('is_inactive', false)
            ->orderBy('sort_order')->orderBy('name')->get();
        $varianten = $alle->whereNotNull('parent_id')->groupBy('parent_id');

        return $alle->whereNull('parent_id')
            ->filter(fn ($t) => ! $nurMitKapazitaet || $t->kapazitaet_art !== null)
            ->map(fn ($t) => [
                'id' => (int) $t->id, 'name' => (string) $t->name, 'gruppe' => $t->group_name,
                'kapazitaet_art' => $t->kapazitaet_art, 'zuschlag_je_durchgang_min' => (float) ($t->zuschlag_je_durchgang_min ?? 0),
                'varianten' => ($varianten->get($t->id) ?? collect())
                    ->sortBy(fn ($v) => (float) ($v->volumen_l ?? $v->einschuebe ?? 0))
                    ->map(fn ($v) => [
                        'id' => (int) $v->id, 'name' => (string) $v->name, 'team_id' => $v->team_id,
                        'volumen_l' => $v->volumen_l !== null ? (float) $v->volumen_l : null,
                        'einschuebe' => $v->einschuebe !== null ? (int) $v->einschuebe : null,
                        'kapazitaet' => self::kapazitaetText($v, $t->kapazitaet_art),
                    ])->values()->all(),
            ])->values();
    }

    /**
     * Eigene Variante eines Teams anlegen (Teams können Varianten ergänzen, §5.1). Typ muss sichtbar sein und eine Kapazitätsart tragen.
     */
    public function varianteAnlegen(Team $team, int $typId, float $groesse, ?string $name = null): FoodAlchemistVocabKochequipment
    {
        $typ = FoodAlchemistVocabKochequipment::visibleToTeam($team)->whereNull('parent_id')->whereKey($typId)->first();
        if ($typ === null) {
            throw new \RuntimeException("Gerätetyp {$typId} ist nicht sichtbar.");
        }
        if (! in_array($typ->kapazitaet_art, self::ARTEN, true)) {
            throw new \RuntimeException("Gerätetyp „{$typ->name}“ hat keine Kapazitätsart (volumen | einschuebe) — erst am Typ setzen.");
        }
        if ($groesse <= 0) {
            throw new \RuntimeException('Die Größe einer Variante muss größer als 0 sein.');
        }
        $spalte = $typ->kapazitaet_art === self::ART_EINSCHUEBE ? 'einschuebe' : 'volumen_l';
        $label = trim((string) $name) !== '' ? trim((string) $name) : self::variantenName($typ->name, $typ->kapazitaet_art, $groesse);

        return FoodAlchemistVocabKochequipment::create([
            'team_id' => $team->id, 'parent_id' => $typ->id, 'slug' => $this->freierSlug(Str::slug($label).'-t'.$team->id),
            'name' => $label, 'group_name' => $typ->group_name, 'sort_order' => (int) round($groesse), 'is_inactive' => false,
            $spalte => $spalte === 'einschuebe' ? (int) round($groesse) : $groesse,
        ]);
    }

    /**
     * Wem gehört das Standard-Vokabular? Der Besitzer des Typs „Topf" (ohne Eltern): null = global. Gibt es keinen Topf,
     * aber Vokabular überhaupt, der häufigste Besitzer; ohne Vokabular `false` (dann nichts anlegen).
     */
    public function standardBesitzer(): int|null|false
    {
        $t = DB::table('foodalchemist_vocab_kitchen_equipment')->whereNull('deleted_at')->whereNull('parent_id');
        $topf = (clone $t)->where(fn ($q) => $q->where('slug', 'topf')->orWhere('name', 'Topf'))->orderByRaw('team_id IS NOT NULL')->first();
        if ($topf !== null) {
            return $topf->team_id !== null ? (int) $topf->team_id : null;
        }
        $haeufig = (clone $t)->selectRaw('team_id, COUNT(*) AS n')->groupBy('team_id')->orderByDesc('n')->first();

        return $haeufig === null ? false : ($haeufig->team_id !== null ? (int) $haeufig->team_id : null);
    }

    private function vonBesitzer(\Illuminate\Database\Query\Builder $q, ?int $besitzer): \Illuminate\Database\Query\Builder
    {
        return $besitzer === null ? $q->whereNull('team_id') : $q->where('team_id', $besitzer);
    }

    private function freierSlug(string $basis, ?int $besitzer = null): string
    {
        $slug = $basis !== '' ? $basis : 'geraet';
        $i = 2;
        while ($this->vonBesitzer(DB::table('foodalchemist_vocab_kitchen_equipment'), $besitzer)->where('slug', $slug)->exists()) {
            $slug = $basis.'-'.$i++;
        }

        return $slug;
    }
}
