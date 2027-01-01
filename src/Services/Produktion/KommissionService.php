<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Enums\FaRolle;
use Platform\FoodAlchemist\Models\FoodAlchemistAngebot;
use Platform\FoodAlchemist\Models\FoodAlchemistGp;
use Platform\FoodAlchemist\Models\FoodAlchemistKommission as Kommission;
use Platform\FoodAlchemist\Models\FoodAlchemistKommissionPosition as Position;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment;
use Platform\FoodAlchemist\Services\Ausgabe\OfferCompositionService;
use Platform\FoodAlchemist\Services\FaRechte;
use Platform\FoodAlchemist\Services\Regeln\Arten\Schwelle;
use Platform\FoodAlchemist\Services\Regeln\RegelBuch;
use Platform\FoodAlchemist\Support\Profiltraeger;

/**
 * Packliste je Veranstaltung (Dominique 01.01.2027): planen, freigeben, packen, verladen, übergeben, Rücklauf.
 *
 *  - Mengen kommen aus {@see KommissionBedarfService}; ab der Freigabe sind sie fest, mehr Bedarf wird ein Nachtrag.
 *  - Was fehlt, bleibt sichtbar: Menge ohne Gewicht, Zone ohne Angabe, Temperatur ohne Regel. Nichts wird geraten.
 *  - Temperatur außerhalb der Regel sperrt die Position. Aufheben kann das nur ein Mensch mit Name und Grund, nur in der Oberfläche.
 *  - Ändert keine Produktion, keinen Bestand und keinen Preis. Strikt auf das eigene Team.
 */
class KommissionService
{
    public const STATUS = ['geplant' => 'Geplant', 'freigegeben' => 'Freigegeben', 'kommissioniert' => 'Gepackt', 'verladen' => 'Verladen',
        'uebergeben' => 'Übergeben', 'zurueck' => 'Zurück', 'storniert' => 'Storniert'];

    private const WECHSEL = ['geplant' => ['freigegeben', 'storniert'], 'freigegeben' => ['kommissioniert', 'geplant', 'storniert'],
        'kommissioniert' => ['verladen', 'freigegeben', 'storniert'], 'verladen' => ['uebergeben'], 'uebergeben' => ['zurueck'], 'zurueck' => [], 'storniert' => []];

    public const ZONEN = ['heiss' => 'Heiß', 'gekuehlt' => 'Gekühlt', 'tiefgekuehlt' => 'Tiefgekühlt', 'trocken' => 'Trocken'];

    public const LIEFERARTEN = ['heiss' => 'Heiß geliefert', 'kalt' => 'Kalt geliefert, vor Ort regeneriert'];

    public const MOMENTE = ['packen' => 'Beim Packen', 'laden' => 'Beim Verladen', 'uebergabe' => 'Bei der Übergabe'];

    public const HYGIENE_HINWEIS = 'Testbetrieb: Die Hygieneregeln für Packen und Transport sind noch nicht freigegeben. Bis dahin ersetzt diese Liste keinen Hygienenachweis.';

    /** Zone → Regel im Regelbuch. Tiefgekühlt hat keine: dort wird nur notiert. */
    private const REGEL = ['heiss' => 'haccp.heisshalten', 'gekuehlt' => 'haccp.kuehlkette'];

    private const KOPF = ['name', 'datum', 'ort', 'ausgabe_zeit', 'abfahrt_zeit', 'aufbau_zeit', 'lieferart', 'plan_date', 'station_id', 'verantwortlich', 'arbeitszeit_min', 'notiz'];

    public function __construct(private KommissionBedarfService $bedarf) {}

    /** @return Collection<int, Kommission> */
    public function liste(Team $team, ?string $status = null, ?string $von = null, ?string $bis = null, int $limit = 100): Collection
    {
        return Kommission::where('team_id', $team->id)->with('positionen')
            ->when($status !== null && $status !== '', fn ($q) => $q->where('status', $status))
            ->when($von !== null, fn ($q) => $q->whereDate('datum', '>=', $von))->when($bis !== null, fn ($q) => $q->whereDate('datum', '<=', $bis))
            ->orderByDesc('datum')->orderByDesc('id')->limit(max(1, min(200, $limit)))->get();
    }

    public function finde(Team $team, int $id): Kommission
    {
        return Kommission::where('team_id', $team->id)->find($id) ?? throw new \RuntimeException('Packliste nicht gefunden.');
    }

    /** @param array<string,mixed> $daten Kopf + ziele | concept_id+persons | offer_id */
    public function anlegen(Team $team, array $daten, ?int $userId = null): Kommission
    {
        $this->darf($team, $userId);
        [$ziele, $offerId, $vorgabe] = $this->ziele($team, $daten);
        $kopf = $this->kopf($team, $daten + $vorgabe);
        if (($kopf['name'] ?? null) === null || ($kopf['datum'] ?? null) === null) {
            throw new \RuntimeException('name und datum (Tag der Veranstaltung) angeben.');
        }

        return DB::transaction(function () use ($team, $kopf, $ziele, $offerId, $userId) {
            $k = Kommission::create($kopf + ['team_id' => $team->id, 'ziele' => $ziele, 'offer_id' => $offerId, 'status' => 'geplant',
                'plan_date' => $kopf['plan_date'] ?? $kopf['datum'], 'created_by' => $userId]);
            $this->protokoll($k, null, 'angelegt', ['ziele' => $ziele], $userId);
            $this->rechnen($team, $k, $userId);

            return $k->fresh('positionen');
        });
    }

    /** Kopfdaten und/oder Ziele ändern. Neue Ziele rechnen die Liste neu; nach der Freigabe wird Mehrbedarf ein Nachtrag. */
    public function aendern(Team $team, int $id, array $daten, ?int $userId = null): Kommission
    {
        return $this->mit($team, $id, $userId, function (Kommission $k) use ($team, $daten, $userId) {
            $this->offen($k);
            $kopf = $this->kopf($team, $daten);
            if (array_key_exists('lieferart', $kopf) && $kopf['lieferart'] !== $k->lieferart && $k->status !== 'geplant') {
                throw new \RuntimeException('Die Lieferart steht seit der Freigabe fest. Erst auf „Geplant“ zurücksetzen.');
            }
            foreach (['name', 'datum'] as $pflicht) {
                if (array_key_exists($pflicht, $kopf) && $kopf[$pflicht] === null) {
                    throw new \RuntimeException($pflicht.' darf nicht leer sein.');
                }
            }
            $vorher = $k->only(array_keys($kopf));
            $k->fill($kopf);
            $neu = array_intersect_key($daten, array_flip(['ziele', 'concept_id', 'offer_id'])) !== [];
            if ($neu) {
                if (! in_array($k->status, ['geplant', 'freigegeben', 'kommissioniert'], true)) {
                    throw new \RuntimeException('Nach dem Verladen lassen sich die Mengen nicht mehr ändern.');
                }
                [$k->ziele, $k->offer_id] = $this->ziele($team, $daten);
            }
            $k->save();
            $this->protokoll($k, null, $neu ? 'ziele_geaendert' : 'kopf_geaendert', ['vorher' => $vorher, 'nachher' => $kopf, 'ziele' => $neu ? $k->ziele : null], $userId);
            if ($neu) {
                $this->rechnen($team, $k, $userId);
            } elseif (array_key_exists('lieferart', $kopf)) {
                $this->zonen($k);
            }
        });
    }

    /** Mengen neu aus den Rezepten holen (gleiche Ziele). */
    public function neuRechnen(Team $team, int $id, ?int $userId = null): Kommission
    {
        return $this->mit($team, $id, $userId, function (Kommission $k) use ($team, $userId) {
            if (! in_array($k->status, ['geplant', 'freigegeben', 'kommissioniert'], true)) {
                throw new \RuntimeException('Nach dem Verladen lassen sich die Mengen nicht mehr ändern.');
            }
            $this->protokoll($k, null, 'neu_gerechnet', [], $userId);
            $this->rechnen($team, $k, $userId);
        });
    }

    /** Von Hand ergänzen: equipment (Gerätepark), geschirr (Non-Food-Grundprodukt), grundprodukt (Lebensmittel) oder frei (kein Lebensmittel). */
    public function positionHinzu(Team $team, int $id, array $d, ?int $userId = null): Kommission
    {
        return $this->mit($team, $id, $userId, function (Kommission $k) use ($team, $d, $userId) {
            $this->packbar($k);
            $art = (string) ($d['art'] ?? '');
            if (! in_array($art, ['equipment', 'geschirr', 'grundprodukt', 'frei'], true)) {
                throw new \RuntimeException('art: equipment | geschirr | grundprodukt | frei.');
            }
            $p = ['art' => $art, 'soll' => $this->menge($d['soll'] ?? null, 'soll'), 'einheit' => $this->text($d['einheit'] ?? null, 32) ?? ($art === 'grundprodukt' ? 'kg' : 'Stück')];
            if ($art === 'equipment') {
                $g = FoodAlchemistVocabKochequipment::visibleToTeam($team)->find((int) ($d['equipment_id'] ?? 0)) ?? throw new \RuntimeException('equipment_id: Gerät nicht gefunden.');
                $p += ['equipment_id' => $g->id, 'name' => $g->name];
            } elseif ($art !== 'frei') {
                $gp = FoodAlchemistGp::visibleToTeam($team)->find((int) ($d['gp_id'] ?? 0)) ?? throw new \RuntimeException('gp_id: Grundprodukt nicht gefunden.');
                if ($gp->istNonFood() !== ($art === 'geschirr')) {
                    throw new \RuntimeException($art === 'geschirr' ? '„'.$gp->name.'“ ist ein Lebensmittel, bitte art grundprodukt.' : '„'.$gp->name.'“ ist Non-Food, bitte art geschirr.');
                }
                $p += ['gp_id' => $gp->id, 'name' => $gp->name];
            } else {
                $p += ['name' => $this->text($d['name'] ?? null, 255) ?? throw new \RuntimeException('name angeben.')];
            }
            if ($p['soll'] === null || $p['soll'] <= 0) {
                throw new \RuntimeException('soll: Menge über 0 angeben.');
            }
            $zone = $art === 'grundprodukt' ? $this->wahl($d['zone'] ?? null, self::ZONEN, 'zone') : null;
            if ($art === 'grundprodukt' && $zone === null && $k->status !== 'geplant') {
                throw new \RuntimeException('zone angeben: '.implode(' | ', array_keys(self::ZONEN)).'.');
            }
            $pos = Position::create($p + ['team_id' => $team->id, 'kommission_id' => $k->id, 'soll_von_hand' => true, 'zone' => $zone, 'zone_von_hand' => $zone !== null,
                'nachtrag' => $k->status !== 'geplant', 'position' => 1 + (int) Position::where('kommission_id', $k->id)->max('position')]);
            $this->nachtragOeffnet($k, $userId);
            $this->protokoll($k, $pos->id, 'position_hinzu', $p, $userId);
        });
    }

    /** Planung: soll, einheit, zone, lieferart, gestrichen. Packen: gepackt, fehl_grund. */
    public function positionAendern(Team $team, int $id, int $posId, array $d, ?int $userId = null): Kommission
    {
        return $this->mit($team, $id, $userId, function (Kommission $k) use ($posId, $d, $userId) {
            $p = $this->position($k, $posId);
            $planung = array_intersect_key($d, array_flip(['soll', 'einheit', 'zone', 'lieferart', 'gestrichen']));
            $packen = array_intersect_key($d, array_flip(['gepackt', 'fehl_grund']));
            if ($planung === [] && $packen === []) {
                throw new \RuntimeException('Nichts zu ändern: soll, einheit, zone, lieferart, gestrichen, gepackt oder fehl_grund angeben.');
            }
            $vorher = $p->only(array_keys($planung + $packen));
            if ($planung !== []) {
                $this->planen($k, $p, $planung);
            }
            if ($packen !== []) {
                $this->packen($k, $p, $packen, $userId);
            }
            $p->save();
            $this->protokoll($k, $p->id, $packen !== [] ? 'gepackt' : 'position_geaendert', ['vorher' => $vorher, 'nachher' => $p->only(array_keys($planung + $packen))], $userId);
        });
    }

    /** Messung speichern und gegen die Regel der Zone prüfen. Außerhalb = gesperrt; eine zweite gute Messung hebt die Sperre nicht auf. */
    public function temperatur(Team $team, int $id, int $posId, array $d, ?int $userId = null): Kommission
    {
        return $this->mit($team, $id, $userId, function (Kommission $k) use ($team, $posId, $d, $userId) {
            if (! in_array($k->status, ['freigegeben', 'kommissioniert', 'verladen'], true)) {
                throw new \RuntimeException('Temperaturen gibt es ab der Freigabe bis zur Übergabe.');
            }
            $p = $this->position($k, $posId);
            if (! $p->istLebensmittel() || $p->zone === null || $p->zone === 'trocken') {
                throw new \RuntimeException('Diese Position braucht keine Temperatur (kein Lebensmittel, trocken oder ohne Zone).');
            }
            $wert = str_replace(',', '.', trim((string) ($d['temperatur_c'] ?? '')));
            if (! is_numeric($wert) || (float) $wert < -60 || (float) $wert > 150) {
                throw new \RuntimeException('temperatur_c: Zahl zwischen -60 und 150.');
            }
            $moment = $this->wahl($d['moment'] ?? 'packen', self::MOMENTE, 'moment') ?? 'packen';
            $von = $this->text($d['gemessen_von'] ?? null, 120) ?? throw new \RuntimeException('gemessen_von: Name angeben.');
            $um = $this->zeitpunkt($d['gemessen_um'] ?? null);
            $regel = isset(self::REGEL[$p->zone]) ? RegelBuch::falls(self::REGEL[$p->zone], $team) : null;
            $ok = $regel !== null ? app(Schwelle::class)->erfuellt($regel, (float) $wert) : null;
            $text = $regel !== null ? $regel->titel.' '.Schwelle::text((array) $regel->params) : null;
            DB::table('foodalchemist_kommission_temperaturen')->insert(['team_id' => $team->id, 'kommission_id' => $k->id, 'position_id' => $p->id, 'moment' => $moment,
                'temperatur_c' => round((float) $wert, 1), 'gemessen_um' => $um, 'gemessen_von' => $von, 'zone' => $p->zone, 'regel' => $text, 'in_ordnung' => $ok,
                'user_id' => $userId, 'created_at' => now()]);
            if ($ok === false) {
                $p->forceFill(['gesperrt_am' => now(), 'sperr_grund' => str_replace('.', ',', (string) round((float) $wert, 1)).' °C, erlaubt: '.$text])->save();
            }
            $this->protokoll($k, $p->id, $ok === false ? 'gesperrt' : 'temperatur', ['temperatur_c' => (float) $wert, 'moment' => $moment, 'regel' => $text, 'in_ordnung' => $ok], $userId);
        });
    }

    /**
     * Gesperrte Position freigeben oder verwerfen. Entscheidung über Lebensmittelsicherheit: nur ein angemeldeter Mensch in der
     * Oberfläche, deshalb bewusst OHNE MCP-Werkzeug.
     */
    public function sperreEntscheiden(Team $team, int $id, int $posId, string $entscheidung, string $name, string $grund, int $userId): Kommission
    {
        return $this->mit($team, $id, $userId, function (Kommission $k) use ($posId, $entscheidung, $name, $grund, $userId) {
            $this->offen($k);
            $p = $this->position($k, $posId);
            if ($p->gesperrt_am === null) {
                throw new \RuntimeException('Diese Position ist nicht gesperrt.');
            }
            if (! in_array($entscheidung, ['freigeben', 'verwerfen'], true) || trim($name) === '' || trim($grund) === '') {
                throw new \RuntimeException('Entscheidung, Name und Grund angeben.');
            }
            $alt = $p->sperr_grund;
            $p->forceFill(['gesperrt_am' => null, 'sperr_grund' => null]);
            if ($entscheidung === 'verwerfen') {
                $p->forceFill(['gepackt' => 0, 'fehl_grund' => mb_strimwidth('Verworfen: '.trim($grund), 0, 250, '…'), 'gepackt_am' => now(), 'gepackt_von' => $userId]);
            }
            $p->save();
            $this->protokoll($k, $p->id, $entscheidung === 'verwerfen' ? 'verworfen' : 'sperre_freigegeben', ['sperre' => $alt, 'name' => trim($name), 'grund' => trim($grund)], $userId);
        });
    }

    public function status(Team $team, int $id, string $neu, ?int $userId = null): Kommission
    {
        return $this->mit($team, $id, $userId, function (Kommission $k) use ($neu, $userId) {
            if (! in_array($neu, self::WECHSEL[$k->status] ?? [], true)) {
                throw new \RuntimeException('Von „'.self::STATUS[$k->status].'“ geht es nur nach: '.(implode(', ', array_map(fn ($s) => self::STATUS[$s], self::WECHSEL[$k->status] ?? [])) ?: 'nichts mehr').'.');
            }
            $hindernisse = $this->hindernisse($k, $neu);
            if ($hindernisse !== []) {
                throw new \RuntimeException('Noch offen: '.implode(' ', $hindernisse));
            }
            $alt = $k->status;
            $k->forceFill(['status' => $neu, 'freigegeben_am' => $neu === 'geplant' ? null : ($neu === 'freigegeben' ? ($k->freigegeben_am ?? now()) : $k->freigegeben_am)])->save();
            $this->protokoll($k, null, 'status', ['von' => $alt, 'nach' => $neu], $userId);
        });
    }

    /** Was den nächsten Schritt verhindert, in ganzen Sätzen. @return list<string> */
    public function hindernisse(Kommission $k, string $neu): array
    {
        $pos = Position::where('kommission_id', $k->id)->where('gestrichen', false)->orderBy('position')->get();
        $namen = fn (Collection $c) => $c->pluck('name')->take(5)->implode(', ').($c->count() > 5 ? ' und '.($c->count() - 5).' weitere' : '');
        $o = [];
        $fehlt = function (Collection $c, string $satz) use (&$o, $namen) {
            if ($c->isNotEmpty()) {
                $o[] = $satz.': '.$namen($c).'.';
            }
        };
        if ($neu === 'freigegeben') {
            if ($pos->isEmpty()) {
                $o[] = 'Die Liste hat keine Position.';
            }
            if ($k->lieferart === null) {
                $o[] = 'Lieferart wählen (heiß oder kalt).';
            }
            $fehlt($pos->filter(fn ($p) => $p->soll === null), 'Menge fehlt');
            $fehlt($pos->filter(fn ($p) => $p->istLebensmittel() && $p->zone === null), 'Zone fehlt');
        } elseif ($neu === 'geplant') {
            if ($pos->contains(fn ($p) => $p->gepackt !== null) || DB::table('foodalchemist_kommission_temperaturen')->where('kommission_id', $k->id)->exists()) {
                $o[] = 'Es wurde schon gepackt oder gemessen, deshalb geht es nicht mehr zurück auf „Geplant“.';
            }
        } elseif (in_array($neu, ['kommissioniert', 'verladen', 'uebergeben'], true)) {
            $fehlt($pos->filter(fn ($p) => $p->gesperrt_am !== null), 'Gesperrt wegen Temperatur');
            $fehlt($pos->filter(fn ($p) => $p->gepackt === null), 'Noch nicht gepackt');
            $fehlt($pos->filter(fn ($p) => $this->fehlmenge($p) > 0 && $p->fehl_grund === null), 'Fehlmenge ohne Grund');
        }

        return $o;
    }

    /** Eine Darstellung für Oberfläche, Druck und MCP. @return array<string,mixed> */
    public function zeigen(Team $team, int $id): array
    {
        $k = $this->finde($team, $id);
        $pos = $k->positionen()->get();
        $temps = DB::table('foodalchemist_kommission_temperaturen')->where('kommission_id', $k->id)->orderBy('gemessen_um')->orderBy('id')->get()->groupBy('position_id');
        $bestand = $this->bestand($team, $pos->pluck('equipment_id')->filter()->unique()->all());
        $herkunft = $this->herkunft($team, $k, $pos->pluck('recipe_id')->filter()->unique()->all());
        $zeilen = $pos->map(fn ($p) => $this->zeile($p, $temps->get($p->id, collect()), $bestand, $herkunft))->all();
        $naechste = collect(self::WECHSEL[$k->status])->map(fn ($s) => ['status' => $s, 'label' => self::STATUS[$s], 'hindernisse' => $this->hindernisse($k, $s)])->all();
        $ohneTemp = collect($pos)->filter(fn ($p) => $p->brauchtTemperatur() && $k->status !== 'geplant' && ! $temps->has($p->id))->pluck('name')->values()->all();

        return self::kopfzeile($k) + [
            'ziele' => $k->ziele, 'ausgabe_zeit' => $k->ausgabe_zeit, 'abfahrt_zeit' => $k->abfahrt_zeit, 'aufbau_zeit' => $k->aufbau_zeit,
            'station_id' => $k->station_id, 'posten' => $k->station_id !== null ? FoodAlchemistProductionStation::visibleToTeam($team)->whereKey($k->station_id)->value('name') : null,
            'verantwortlich' => $k->verantwortlich, 'arbeitszeit_min' => $k->arbeitszeit_min, 'notiz' => $k->notiz,
            'positionen' => $zeilen,
            'ruecklauf' => collect($zeilen)->filter(fn ($z) => ($z['ruecklauf_stueck'] ?? 0) > 0 && ! $z['gestrichen'])->map(fn ($z) => ['position_id' => $z['id'], 'name' => $z['gefaess'] ?? $z['name'], 'stueck' => $z['ruecklauf_stueck']])->values()->all(),
            'naechste_schritte' => $naechste, 'ohne_temperatur' => $ohneTemp, 'warnungen' => $k->warnungen ?? [], 'hygiene_hinweis' => self::HYGIENE_HINWEIS,
            'protokoll' => DB::table('foodalchemist_kommission_ereignisse')->where('kommission_id', $k->id)->orderByDesc('id')->limit(100)->get()
                ->map(fn ($e) => ['am' => (string) $e->created_at, 'art' => $e->art, 'position_id' => $e->position_id, 'daten' => json_decode((string) $e->daten, true), 'user_id' => $e->user_id])->all(),
        ];
    }

    /** @return array<string,mixed> */
    public static function kopfzeile(Kommission $k): array
    {
        $aktiv = $k->positionen->where('gestrichen', false);

        return ['id' => (int) $k->id, 'name' => $k->name, 'status' => $k->status, 'status_label' => self::STATUS[$k->status] ?? $k->status, 'datum' => $k->datum?->toDateString(),
            'plan_date' => $k->plan_date?->toDateString(), 'ort' => $k->ort, 'lieferart' => $k->lieferart, 'offer_id' => $k->offer_id,
            'gepackt' => $aktiv->whereNotNull('gepackt')->count(), 'gesamt' => $aktiv->count(), 'gesperrt' => $aktiv->whereNotNull('gesperrt_am')->count()];
    }

    /** Packlisten, deren Küchentag im Zeitraum liegt (Tagesplan und Auslastung). Nur offene Arbeit ab der Freigabe. @return Collection<int, Kommission> */
    public function imZeitraum(Team $team, string $von, string $bis): Collection
    {
        return Kommission::where('team_id', $team->id)->whereIn('status', ['freigegeben', 'kommissioniert'])->with('positionen')
            ->whereDate('plan_date', '>=', $von)->whereDate('plan_date', '<=', $bis)->orderBy('plan_date')->orderBy('abfahrt_zeit')->get();
    }

    // ── intern ─────────────────────────────────────────────────────────────

    private function rechnen(Team $team, Kommission $k, ?int $userId): void
    {
        $b = $this->bedarf->bedarf($team, $k->ziele);
        $warnungen = $b['warnungen'];
        $da = Position::where('kommission_id', $k->id)->whereNotNull('schluessel')->get()->groupBy('schluessel');
        $geplant = $k->status === 'geplant';
        $neuDazu = false;
        foreach ($b['positionen'] as $i => $n) {
            $alt = $da->pull($n['schluessel']);
            $werte = ['soll_berechnet' => $n['soll'], 'soll' => $n['soll']] + $n;
            if ($alt === null) {
                $pos = Position::create($werte + ['team_id' => $team->id, 'kommission_id' => $k->id, 'position' => $i + 1, 'nachtrag' => ! $geplant]);
                if (! $geplant) {
                    $neuDazu = true;
                    $this->protokoll($k, $pos->id, 'nachtrag', ['soll' => $n['soll']], $userId);
                }

                continue;
            }
            if ($geplant) {
                $p = $alt->first();
                if ($p->soll_von_hand) {
                    if ($n['soll'] !== $p->soll_berechnet) {
                        $warnungen[] = "„{$p->name}“: Der berechnete Bedarf hat sich geändert, die Menge steht von Hand. Bitte prüfen.";
                    }
                    unset($werte['soll'], $werte['einheit']);
                }
                $p->fill($werte + ['position' => $i + 1])->save();

                continue;
            }
            $bisher = (float) $alt->sum('soll_berechnet');
            $mehr = round((float) $n['soll'] - $bisher, 3);
            if ($n['soll'] === null) {
                $warnungen[] = "„{$n['name']}“: Die Menge lässt sich nicht mehr berechnen. Bitte von Hand prüfen.";
            } elseif ($mehr > 0) {
                // Komponenten eines Glases sind je Gesamtmenge gerechnet; der Nachtrag nennt nur Stück bzw. kg.
                $pos = Position::create(['soll' => $mehr, 'soll_berechnet' => $mehr, 'verbrauch_kg' => $n['einheit'] === 'kg' ? $mehr : null, 'komponenten' => null,
                    'ruecklauf_stueck' => ($n['ruecklauf_stueck'] ?? null) !== null ? $mehr : null, 'team_id' => $team->id, 'kommission_id' => $k->id,
                    'nachtrag' => true, 'position' => 1000 + $i] + $werte);
                $neuDazu = true;
                $this->protokoll($k, $pos->id, 'nachtrag', ['mehr' => $mehr], $userId);
            } elseif ($mehr < 0) {
                $warnungen[] = "„{$n['name']}“: Es werden ".$this->zahl(-$mehr)." {$n['einheit']} weniger gebraucht als freigegeben. Die Liste bleibt unverändert.";
            }
        }
        foreach ($da->flatten() as $weg) {
            if ($geplant) {
                $weg->delete();
            } elseif (! $weg->gestrichen) {
                $warnungen[] = "„{$weg->name}“ wird nach den neuen Zielen nicht mehr gebraucht. Bitte streichen, falls es wegfällt.";
            }
        }
        $k->forceFill(['warnungen' => array_values(array_unique($warnungen))])->save();
        $this->zonen($k);
        if ($neuDazu) {
            $this->nachtragOeffnet($k, $userId);
        }
    }

    /** Zone aus Lieferart und Lagerart ableiten; was sich nicht ableiten lässt, bleibt offen. Handeingaben bleiben. */
    private function zonen(Kommission $k): void
    {
        foreach (Position::where('kommission_id', $k->id)->where('zone_von_hand', false)->whereNull('gepackt')->get() as $p) {
            if (! $p->istLebensmittel()) {
                continue;
            }
            $art = $p->lieferart ?? $k->lieferart;
            $zone = $p->warm && $art === null ? null : ($p->warm && $art === 'heiss' ? 'heiss' : $p->lagerart);
            $p->forceFill(['zone' => isset(self::ZONEN[$zone]) ? $zone : null])->save();
        }
    }

    private function planen(Kommission $k, Position $p, array $d): void
    {
        $this->packbar($k);
        $frei = $k->status === 'geplant' || ($p->nachtrag && $p->gepackt === null);
        if (! $frei && array_diff(array_keys($d), ['zone', 'gestrichen']) !== []) {
            throw new \RuntimeException('Menge und Lieferart stehen seit der Freigabe fest. Abweichungen beim Packen als Fehlmenge mit Grund eintragen.');
        }
        if (isset($d['gestrichen']) && $p->gesperrt_am !== null) {
            throw new \RuntimeException('Gesperrte Position: erst freigeben oder verwerfen.');
        }
        if (array_key_exists('zone', $d) && DB::table('foodalchemist_kommission_temperaturen')->where('position_id', $p->id)->exists()) {
            throw new \RuntimeException('Es wurde schon gemessen, die Zone steht deshalb fest.');
        }
        if (array_key_exists('soll', $d)) {
            $soll = $this->menge($d['soll'], 'soll');
            if ($soll !== null && $soll <= 0) {
                throw new \RuntimeException('soll muss über 0 liegen. Was wegfällt, bitte streichen.');
            }
            $p->soll = $soll ?? $p->soll_berechnet;
            $p->soll_von_hand = $soll !== null || $p->schluessel === null;
            if ($soll === null && $p->schluessel !== null && ! array_key_exists('einheit', $d)) {
                $p->einheit = in_array($p->art, ['komponente', 'grundprodukt'], true) ? 'kg' : 'Stück';
            }
        }
        if (array_key_exists('einheit', $d)) {
            $p->einheit = $this->text($d['einheit'], 32) ?? throw new \RuntimeException('einheit angeben.');
            $p->soll_von_hand = true;
        }
        if (array_key_exists('lieferart', $d)) {
            $p->lieferart = $this->wahl($d['lieferart'], self::LIEFERARTEN, 'lieferart');
        }
        if (array_key_exists('zone', $d)) {
            if (! $p->istLebensmittel()) {
                throw new \RuntimeException('Eine Zone haben nur Lebensmittel.');
            }
            $p->zone = $this->wahl($d['zone'], self::ZONEN, 'zone');
            $p->zone_von_hand = $p->zone !== null;
            if ($p->zone === null && $k->status !== 'geplant') {
                throw new \RuntimeException('zone: '.implode(' | ', array_keys(self::ZONEN)).'.');
            }
        }
        if (array_key_exists('gestrichen', $d)) {
            $p->gestrichen = (bool) $d['gestrichen'];
        }
        $p->save();
        $this->zonen($k);
        $p->refresh();
    }

    private function packen(Kommission $k, Position $p, array $d, ?int $userId): void
    {
        if ($k->status !== 'freigegeben') {
            throw new \RuntimeException('Packen geht erst nach der Freigabe und nur, solange die Liste nicht abgeschlossen ist.');
        }
        if ($p->gestrichen || $p->soll === null || ($p->istLebensmittel() && $p->zone === null)) {
            throw new \RuntimeException('Diese Position ist gestrichen oder hat noch keine Menge oder Zone.');
        }
        if ($p->gesperrt_am !== null) {
            throw new \RuntimeException('Gesperrte Position: erst freigeben oder verwerfen.');
        }
        if (array_key_exists('gepackt', $d)) {
            $p->gepackt = $this->menge($d['gepackt'], 'gepackt');
            $p->gepackt_am = $p->gepackt !== null ? now() : null;
            $p->gepackt_von = $p->gepackt !== null ? $userId : null;
        }
        if (array_key_exists('fehl_grund', $d)) {
            $p->fehl_grund = $this->text($d['fehl_grund'], 250);
        }
        if ($p->gepackt === null || $this->fehlmenge($p) <= 0) {
            $p->fehl_grund = null;
        } elseif ($p->fehl_grund === null) {
            throw new \RuntimeException('Es fehlen '.$this->zahl($this->fehlmenge($p)).' '.$p->einheit.'. Bitte einen Grund angeben (fehl_grund).');
        }
    }

    private function nachtragOeffnet(Kommission $k, ?int $userId): void
    {
        if ($k->status === 'kommissioniert') {
            $k->forceFill(['status' => 'freigegeben'])->save();
            $this->protokoll($k, null, 'status', ['von' => 'kommissioniert', 'nach' => 'freigegeben', 'grund' => 'Nachtrag'], $userId);
        }
    }

    private function fehlmenge(Position $p): float
    {
        return $p->gepackt === null || $p->soll === null ? 0.0 : max(0.0, round($p->soll - $p->gepackt, 3));
    }

    /** @return array<string,mixed> */
    private function zeile(Position $p, Collection $temps, array $bestand, array $herkunft): array
    {
        $gefaess = collect($p->komponenten ?? [])->firstWhere('gefaess', true);
        $hinweise = [];
        if ($p->soll === null) {
            $hinweise[] = 'Menge fehlt: Im Rezept steht eine Zutat ohne Gewicht.';
        }
        if ($p->istLebensmittel() && $p->zone === null) {
            $hinweise[] = 'Zone fehlt: Lagerart am Rezept ist nicht gepflegt oder Lieferart nicht gewählt.';
        }
        if ($p->equipment_id !== null) {
            $n = $bestand[$p->equipment_id] ?? null;
            $hinweise = [...$hinweise, ...($n === null ? ['Anzahl im Gerätepark nicht gepflegt.'] : ($p->soll > $n ? ["Im Gerätepark stehen nur {$n}."] : []))];
        }
        if ($p->zone === 'tiefgekuehlt') {
            $hinweise[] = 'Für Tiefgekühltes gibt es noch keine Transportregel, die Temperatur wird nur notiert.';
        }
        if ($p->zone === 'gekuehlt' && $temps->contains(fn ($t) => $t->in_ordnung && (float) $t->temperatur_c >= 4)) {
            $hinweise[] = 'Zwischen 4 und 7 °C: erlaubt nach Kühlkette, aber über dem Kühlziel der Küche.';
        }

        return ['id' => (int) $p->id, 'art' => $p->art, 'recipe_id' => $p->recipe_id, 'gp_id' => $p->gp_id, 'equipment_id' => $p->equipment_id, 'name' => $p->name,
            'soll' => $p->soll, 'einheit' => $p->einheit, 'soll_berechnet' => $p->soll_berechnet, 'soll_von_hand' => $p->soll_von_hand, 'verbrauch_kg' => $p->verbrauch_kg,
            'warm' => $p->warm, 'lieferart' => $p->lieferart, 'zone' => $p->zone, 'lebensmittel' => $p->istLebensmittel(), 'komponenten' => $p->komponenten ?? [],
            'gefaess' => $gefaess['name'] ?? null, 'ruecklauf_stueck' => $p->ruecklauf_stueck, 'nachtrag' => $p->nachtrag, 'gestrichen' => $p->gestrichen,
            'gepackt' => $p->gepackt, 'fehlmenge' => $this->fehlmenge($p), 'fehl_grund' => $p->fehl_grund, 'gepackt_am' => $p->gepackt_am?->toDateTimeString(),
            'gesperrt' => $p->gesperrt_am !== null, 'sperr_grund' => $p->sperr_grund, 'braucht_temperatur' => $p->brauchtTemperatur(),
            'temperaturen' => $temps->map(fn ($t) => ['moment' => $t->moment, 'temperatur_c' => (float) $t->temperatur_c, 'gemessen_um' => (string) $t->gemessen_um,
                'gemessen_von' => $t->gemessen_von, 'regel' => $t->regel, 'in_ordnung' => $t->in_ordnung === null ? null : (bool) $t->in_ordnung])->values()->all(),
            'produktion' => $herkunft[$p->recipe_id] ?? [], 'hinweise' => $hinweise];
    }

    /** Anzahl laut Gerätepark im Teamprofil. @return array<int,?int> */
    private function bestand(Team $team, array $ids): array
    {
        return $ids === [] ? [] : DB::table('foodalchemist_team_profile_equipment')->where(Profiltraeger::team($team)->schluessel())->whereNull('deleted_at')
            ->where('status', 'vorhanden')->whereIn('equipment_id', $ids)->pluck('anzahl', 'equipment_id')->map(fn ($n) => $n !== null ? (int) $n : null)->all();
    }

    /** Produktionszeilen desselben Rezepts in den sieben Tagen bis zur Veranstaltung, nur als Hinweis. @return array<int, list<array<string,mixed>>> */
    private function herkunft(Team $team, Kommission $k, array $recipeIds): array
    {
        if ($recipeIds === [] || $k->datum === null) {
            return [];
        }

        return DB::table('foodalchemist_production_order_lines as l')->join('foodalchemist_production_orders as o', 'o.id', '=', 'l.production_order_id')
            ->whereNull('l.deleted_at')->whereNull('o.deleted_at')->where('o.team_id', $team->id)->whereIn('o.status', ['planned', 'in_progress', 'done'])
            ->where('l.is_struck', false)->whereIn('l.recipe_id', $recipeIds)
            ->whereDate('l.plan_date', '>=', $k->datum->copy()->subDays(7)->toDateString())->whereDate('l.plan_date', '<=', $k->datum->toDateString())
            ->orderBy('l.plan_date')->get(['l.recipe_id', 'l.plan_date', 'o.id', 'o.name'])
            ->groupBy('recipe_id')->map(fn ($z) => $z->map(fn ($l) => ['order_id' => (int) $l->id, 'auftrag' => $l->name, 'tag' => Carbon::parse($l->plan_date)->toDateString()])->unique()->values()->all())->all();
    }

    /** @return array{0: list<array<string,mixed>>, 1: ?int, 2: array<string,mixed>} */
    private function ziele(Team $team, array $d): array
    {
        if (! empty($d['offer_id'])) {
            $a = FoodAlchemistAngebot::visibleToTeam($team)->find((int) $d['offer_id']) ?? throw new \RuntimeException('Angebot nicht gefunden.');
            $pax = (int) ($d['persons'] ?? $a->personen ?? 0);
            if ($pax <= 0) {
                throw new \RuntimeException('Das Angebot hat keine Personenzahl. Bitte persons angeben.');
            }
            $ziele = app(OfferCompositionService::class)->preisEinheiten($team, $a)['concepts']->unique('id')
                ->map(fn ($c) => ['concept_id' => (int) $c->id, 'persons' => $pax])->values()->all();

            return [$ziele !== [] ? $ziele : throw new \RuntimeException('Im Angebot steht kein Konzept.'), (int) $a->id,
                array_filter(['name' => $a->name, 'datum' => $a->event_date?->toDateString()])];
        }
        $roh = is_array($d['ziele'] ?? null) ? $d['ziele'] : [array_intersect_key($d, array_flip(['concept_id', 'persons', 'recipe_id', 'portions']))];
        $ziele = [];
        foreach ($roh as $z) {
            $c = (int) ($z['concept_id'] ?? 0);
            $r = (int) ($z['recipe_id'] ?? 0);
            $n = (float) ($z[$c > 0 ? 'persons' : 'portions'] ?? 0);
            if (($c > 0) === ($r > 0) || $n <= 0 || $n > 100000) {
                throw new \RuntimeException('Ziele: je Eintrag concept_id mit persons oder recipe_id mit portions, Menge über 0.');
            }
            $sichtbar = $c > 0 ? \Platform\FoodAlchemist\Models\FoodAlchemistConcept::visibleToTeam($team)->whereKey($c)->exists()
                : \Platform\FoodAlchemist\Models\FoodAlchemistRecipe::visibleToTeam($team)->whereKey($r)->exists();
            if (! $sichtbar) {
                throw new \RuntimeException(($c > 0 ? "Konzept {$c}" : "Rezept {$r}").' nicht gefunden.');
            }
            $ziele[] = $c > 0 ? ['concept_id' => $c, 'persons' => (int) $n] : ['recipe_id' => $r, 'portions' => $n];
        }

        return [$ziele, null, []];
    }

    /** @return array<string,mixed> nur die übergebenen Felder, geprüft */
    private function kopf(Team $team, array $d): array
    {
        $out = [];
        foreach (array_intersect(self::KOPF, array_keys($d)) as $f) {
            $w = is_string($d[$f]) ? trim($d[$f]) : $d[$f];
            $w = $w === '' ? null : $w;
            $out[$f] = $w === null ? null : match ($f) {
                'datum', 'plan_date' => $this->datum($w, $f),
                'ausgabe_zeit', 'abfahrt_zeit', 'aufbau_zeit' => preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', (string) $w) === 1 ? str_pad((string) $w, 5, '0', STR_PAD_LEFT) : throw new \RuntimeException($f.': Uhrzeit als HH:MM.'),
                'lieferart' => $this->wahl($w, self::LIEFERARTEN, 'lieferart'),
                'station_id' => FoodAlchemistProductionStation::visibleToTeam($team)->whereKey((int) $w)->value('id') ?? throw new \RuntimeException('station_id: Posten nicht gefunden.'),
                'arbeitszeit_min' => is_numeric($w) && $w >= 0 && $w <= 10000 ? (int) $w : throw new \RuntimeException('arbeitszeit_min: ganze Minuten ab 0.'),
                'verantwortlich' => $this->text($w, 120),
                'notiz' => $this->text($w, 5000),
                default => $this->text($w, 255),
            };
        }

        return $out;
    }

    private function mit(Team $team, int $id, ?int $userId, callable $fn): Kommission
    {
        $this->darf($team, $userId);

        return DB::transaction(function () use ($team, $id, $fn) {
            $k = Kommission::where('team_id', $team->id)->lockForUpdate()->find($id) ?? throw new \RuntimeException('Packliste nicht gefunden.');
            $fn($k);

            return $k->fresh('positionen');
        });
    }

    private function darf(Team $team, ?int $userId): void
    {
        app(FaRechte::class)->pruefeAngemeldet($team, FaRolle::Kuratieren, 'Packliste bearbeiten');
    }

    private function offen(Kommission $k): void
    {
        if (in_array($k->status, ['uebergeben', 'zurueck', 'storniert'], true)) {
            throw new \RuntimeException('Diese Packliste ist abgeschlossen.');
        }
    }

    private function packbar(Kommission $k): void
    {
        if (! in_array($k->status, ['geplant', 'freigegeben', 'kommissioniert'], true)) {
            throw new \RuntimeException('Nach dem Verladen lässt sich die Liste nicht mehr ändern.');
        }
    }

    private function position(Kommission $k, int $posId): Position
    {
        return Position::where('kommission_id', $k->id)->find($posId) ?? throw new \RuntimeException('Position nicht gefunden.');
    }

    private function protokoll(Kommission $k, ?int $posId, string $art, array $daten, ?int $userId): void
    {
        DB::table('foodalchemist_kommission_ereignisse')->insert(['team_id' => $k->team_id, 'kommission_id' => $k->id, 'position_id' => $posId, 'art' => $art,
            'daten' => json_encode($daten, JSON_UNESCAPED_UNICODE), 'user_id' => $userId, 'created_at' => now()]);
    }

    private function menge(mixed $w, string $feld): ?float
    {
        $t = str_replace(',', '.', trim((string) ($w ?? '')));
        if ($t === '') {
            return null;
        }

        return is_numeric($t) && (float) $t >= 0 && (float) $t <= 999999 ? round((float) $t, 3) : throw new \RuntimeException($feld.': Zahl ab 0 angeben.');
    }

    private function text(mixed $w, int $max): ?string
    {
        $t = trim((string) ($w ?? ''));

        return $t === '' ? null : (mb_strlen($t) <= $max ? $t : throw new \RuntimeException("Text zu lang (höchstens {$max} Zeichen)."));
    }

    private function wahl(mixed $w, array $erlaubt, string $feld): ?string
    {
        if ($w === null || $w === '') {
            return null;
        }

        return is_string($w) && isset($erlaubt[$w]) ? $w : throw new \RuntimeException($feld.': '.implode(' | ', array_keys($erlaubt)).'.');
    }

    private function datum(mixed $w, string $feld): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $w);

        return $d !== false && $d->format('Y-m-d') === (string) $w ? (string) $w : throw new \RuntimeException($feld.': Datum als JJJJ-MM-TT.');
    }

    private function zeitpunkt(mixed $w): Carbon
    {
        try {
            $z = $w === null || $w === '' ? now() : Carbon::parse((string) $w);
        } catch (\Throwable) {
            throw new \RuntimeException('gemessen_um: Datum und Uhrzeit angeben.');
        }

        return $z->lte(now()->addMinutes(5)) ? $z : throw new \RuntimeException('gemessen_um liegt in der Zukunft.');
    }

    private function zahl(float $w): string
    {
        return rtrim(rtrim(number_format($w, 3, ',', '.'), '0'), ',');
    }
}
