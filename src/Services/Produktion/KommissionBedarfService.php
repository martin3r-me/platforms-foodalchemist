<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistGp;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;
use Platform\FoodAlchemist\Services\Planung\PlanungsblattService;
use Platform\FoodAlchemist\Services\Rezept\DarreichungService;

/**
 * Was für eine Veranstaltung gepackt wird (nur lesend). Mengen kommen aus dem Produktionsblatt genau dieser Ziele:
 *
 *  - in der Küche fertig abgefülltes Gericht → eine Position in Stück, Komponenten nur darunter, Glas und Deckel nicht noch einmal
 *  - sonst jede Komponente in kg über alle Gerichte zusammen; der BEDARF, nicht die aufgerundete Produktion
 *  - Vorprodukte von Komponenten (Fond, Grundmasse) stehen nicht auf der Liste
 *  - Geschirr der nicht abgefüllten Gerichte als eigene Position
 */
class KommissionBedarfService
{
    public function __construct(private PlanungsblattService $blatt, private DarreichungService $darreichungen) {}

    /** @return array{positionen: list<array<string,mixed>>, warnungen: list<string>, label: list<string>} */
    public function bedarf(Team $team, array $ziele): array
    {
        $b = $this->blatt->produktionsblattFuerZiele($team, $ziele);
        $zeilen = collect($b['rezepte']);
        $warnungen = $b['warnungen'];
        $ids = $zeilen->pluck('recipe_id')->merge($zeilen->flatMap(fn ($z) => array_column($z['zutaten'] ?? [], 'ref_recipe_id')))->filter()->unique();
        $stamm = FoodAlchemistRecipe::query()->ohneTeamSicht('verweis')->whereIn('id', $ids)->get()->keyBy('id');
        $gerichtIds = $zeilen->where('ist_basisrezept', false)->pluck('recipe_id')->map(fn ($i) => (int) $i)->all();
        $warm = $this->warm($stamm);

        $glas = $kg = $geschirr = [];
        foreach ($zeilen as $z) {
            if ($z['ist_basisrezept']) {
                if ((int) ($z['tiefe'] ?? 0) === 0) {   // Basisrezept direkt bestellt
                    $this->komponente($kg, 'r:'.$z['recipe_id'], ['art' => 'komponente', 'recipe_id' => (int) $z['recipe_id'], 'name' => $z['name']],
                        $z['bedarf_kg'] ?? $z['produzierte_menge_kg'] ?? null, $stamm, $warm);
                }

                continue;
            }
            $formen = $this->formen($z, $stamm);
            $summe = $formen->sum('portionen');
            foreach ($formen as $f) {
                $anteil = $summe > 0 ? $f['portionen'] / $summe : 1.0;
                $d = $f['dar'];
                if ($d !== null && $this->inKuecheAbgefuellt($d)) {
                    $glas[] = $this->glas($team, $z, $f, $anteil, $stamm, $warm[$z['recipe_id']] ?? false);
                    foreach ($z['zutaten'] ?? [] as $zu) {
                        if (in_array((int) ($zu['ref_recipe_id'] ?? 0), $gerichtIds, true)) {
                            $warnungen[] = "„{$zu['name']}“ ist in „{$z['name']}“ abgefüllt und steht zusätzlich als eigene Position. Bitte prüfen.";
                        }
                    }

                    continue;
                }
                foreach ($z['zutaten'] ?? [] as $zu) {
                    $ref = (int) ($zu['ref_recipe_id'] ?? 0);
                    if ($ref > 0 && in_array($ref, $gerichtIds, true)) {
                        continue;   // enthaltenes Gericht hat seine eigene Zeile im Blatt
                    }
                    if ($zu['optional'] ?? false) {
                        $warnungen[] = "„{$zu['name']}“ in „{$z['name']}“ ist optional oder ohne feste Menge und steht nicht auf der Liste.";

                        continue;
                    }
                    $menge = $this->kg($zu, $anteil);
                    if ($ref > 0) {
                        $this->komponente($kg, 'r:'.$ref, ['art' => 'komponente', 'recipe_id' => $ref, 'name' => $zu['name']], $menge, $stamm, $warm);
                    } else {
                        $gp = (int) ($zu['gp_id'] ?? 0);
                        $this->komponente($kg, $gp > 0 ? 'gp:'.$gp : 'z:'.substr(sha1(mb_strtolower((string) $zu['name'])), 0, 20),
                            ['art' => 'grundprodukt', 'gp_id' => $gp ?: null, 'name' => $zu['name']], $menge, $stamm, $warm);
                    }
                }
                if ($d !== null) {
                    $this->geschirr($geschirr, $team, $d, (float) $f['portionen']);
                }
            }
        }

        $positionen = [...$glas, ...collect($kg)->map(fn ($p) => ['soll' => $p['luecke'] ? null : round($p['soll'], 3)] + $p)->sortByDesc('soll')->values(), ...array_values($geschirr)];
        foreach ($positionen as &$p) {
            unset($p['luecke']);
        }

        return ['positionen' => $positionen, 'warnungen' => array_values(array_unique($warnungen)), 'label' => $b['ziele']];
    }

    /** Bedarf in kg; eine Menge ohne Gewicht ist eine Lücke (null), keine 0. */
    private function kg(array $zutat, float $anteil): ?float
    {
        $g = (float) ($zutat['menge_g'] ?? 0);

        return $g > 0 ? round($g / 1000 * $anteil, 3) : null;
    }

    /** @return Collection<int, array{dar: ?FoodAlchemistRecipeDarreichung, portionen: float}> */
    private function formen(array $z, Collection $stamm): Collection
    {
        $formen = collect($z['formen'] ?? [])->map(fn ($f) => [
            'dar' => isset($f['darreichung_id']) ? FoodAlchemistRecipeDarreichung::query()->whereKey((int) $f['darreichung_id'])->first() : null,
            'portionen' => (float) ($f['portionen_roh'] ?? $f['portionen'] ?? 0),
        ])->filter(fn ($f) => $f['portionen'] > 0)->values();
        if ($formen->isNotEmpty()) {
            return $formen;
        }
        $r = $stamm->get($z['recipe_id']);

        return collect([['dar' => $r !== null ? $this->darreichungen->standardFuer($r) : null, 'portionen' => (float) ($z['portionen'] ?? 0)]]);
    }

    private function inKuecheAbgefuellt(FoodAlchemistRecipeDarreichung $d): bool
    {
        $zeiten = is_string($d->arbeitszeiten) ? json_decode($d->arbeitszeiten, true) : $d->arbeitszeiten;

        return collect(is_array($zeiten) ? $zeiten : [])->contains(fn ($a) => ($a['use_case'] ?? null) === 'abfuellen' && ($a['ort'] ?? null) === 'kueche');
    }

    private function glas(Team $team, array $z, array $f, float $anteil, Collection $stamm, bool $warm): array
    {
        $teile = collect($z['zutaten'] ?? [])->map(fn ($zu) => ['recipe_id' => $zu['ref_recipe_id'] ?? null, 'name' => $zu['name'],
            'kg' => ($zu['optional'] ?? false) ? 0.0 : $this->kg($zu, $anteil), 'optional' => (bool) ($zu['optional'] ?? false)]);
        // Im Glas reist alles zusammen: eine gekühlte Komponente kühlt das ganze Glas. Unbekanntes wird nicht geraten.
        $arten = $teile->map(fn ($t) => $t['recipe_id'] !== null ? $stamm->get($t['recipe_id'])?->storage_type : null);
        $lager = $arten->contains('gekuehlt') ? 'gekuehlt' : ($arten->unique()->count() === 1 ? $arten->first() : null);
        $stueck = (float) ceil(round($f['portionen'] * (float) ($f['dar']->unit_count ?: 1), 3));
        $mit = $this->darreichungen->gefaessMitgeben($f['dar'], $f['portionen'], $team);
        $gefaess = collect($mit)->firstWhere('rolle', 'gefaess');

        return ['schluessel' => 'g:'.$z['recipe_id'].':'.$f['dar']->id, 'art' => 'glas', 'recipe_id' => (int) $z['recipe_id'], 'name' => $z['name'],
            'soll' => $stueck, 'einheit' => 'Stück', 'verbrauch_kg' => $teile->contains('kg', null) ? null : round((float) $teile->sum('kg'), 3), 'warm' => $warm,
            'lagerart' => $lager, 'komponenten' => [...$teile->all(), ...array_map(fn ($m) => ['gefaess' => true, 'gp_id' => $m['gp_id'], 'name' => $m['name'], 'stueck' => (float) ceil(round($m['menge'], 3))], $mit)],
            'ruecklauf_stueck' => $gefaess !== null && $this->extern($team, $f['dar'], (int) $gefaess['gp_id']) ? $stueck : null];
    }

    private function komponente(array &$kg, string $key, array $kopf, ?float $menge, Collection $stamm, array $warm): void
    {
        $r = isset($kopf['recipe_id']) ? $stamm->get($kopf['recipe_id']) : null;
        $kg[$key] ??= $kopf + ['schluessel' => $key, 'soll' => 0.0, 'einheit' => 'kg', 'verbrauch_kg' => null, 'warm' => $r !== null && ($warm[$r->id] ?? false),
            'lagerart' => $r?->storage_type, 'luecke' => false];
        $kg[$key]['soll'] += (float) $menge;
        $kg[$key]['luecke'] = $kg[$key]['luecke'] || $menge === null;
        $kg[$key]['verbrauch_kg'] = $kg[$key]['luecke'] ? null : round($kg[$key]['soll'], 3);
    }

    private function geschirr(array &$liste, Team $team, FoodAlchemistRecipeDarreichung $d, float $portionen): void
    {
        foreach ($this->darreichungen->gefaessMitgeben($d, $portionen, $team) as $m) {
            $key = 'gs:'.$m['gp_id'];
            $zurueck = $this->extern($team, $m['rolle'] === 'gefaess' ? $d : null, (int) $m['gp_id']);
            $liste[$key] ??= ['schluessel' => $key, 'art' => 'geschirr', 'gp_id' => (int) $m['gp_id'], 'name' => $m['name'], 'soll' => 0.0, 'einheit' => 'Stück', 'ruecklauf_stueck' => null];
            $liste[$key]['soll'] = (float) ceil(round($liste[$key]['soll'] + $m['menge'], 3));
            $liste[$key]['ruecklauf_stueck'] = $zurueck ? $liste[$key]['soll'] : $liste[$key]['ruecklauf_stueck'];
        }
    }

    private function extern(Team $team, ?FoodAlchemistRecipeDarreichung $d, int $gpId): bool
    {
        $gp = FoodAlchemistGp::query()->find($gpId);

        return $gp !== null && $this->darreichungen->stueckKosten($gp, $team, $d?->vessel_cost_type)['kostenart'] === GefaessKostenartService::EXTERN;
    }

    /** Warm = Regeneration mit Gerät; ohne Regenerations-Zeile zählt die Serviertemperatur (gleiche Regel wie im Lückenbericht). @return array<int,bool> */
    private function warm(Collection $stamm): array
    {
        $reg = DB::table('foodalchemist_recipe_regenerations')->whereIn('recipe_id', $stamm->keys())->whereNull('deleted_at')->whereNull('ingredient_id')->get(['recipe_id', 'device_vocab_id'])->groupBy('recipe_id');

        return $stamm->map(fn ($r) => $reg->has($r->id)
            ? $reg[$r->id]->contains(fn ($z) => $z->device_vocab_id !== null)
            : preg_match('/warm|hei(ß|ss)/u', mb_strtolower((string) $r->temperature)) === 1)->all();
    }
}
