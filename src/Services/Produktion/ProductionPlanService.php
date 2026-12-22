<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;

/**
 * Stufe 3 P3.3 — Auto-Produktionsplaner (Verteiler).
 *
 * Schlägt vor, an welchem Tag an welchem Posten produziert wird — kapazitäts- und kostenbewusst.
 * Rein: `schlage()` SCHREIBT NICHTS, es liefert einen Vorschlag zum Review. Erst `uebernehmen()`
 * setzt ihn per `ProductionOrderService::assignLine()` (überlebt Recompute, `syncPlanDates`).
 *
 * Zwei Hebel je Zeile: `station_id` (aus `recipe.default_station_id` geroutet) und `vorlauf_tage`
 * (vorproduzierbare Zeilen werden auf frühere, freie Tage gezogen). Frische Zeilen
 * (`max_vorlauf_tage` 0/NULL) bleiben am Liefertag.
 *
 * Stufe 4 (Dominique 22.12.2026) · Haltbarmachung als dritter Hebel: Hat ein Basisrezept freigegebene
 * Haltbarmachungen (vakuumiert, tiefgekühlt, …), darf der Planer die Zeile weiter vorziehen. Er nimmt je Tag die
 * Option mit dem wenigsten Aufwand, die passt: erst ohne Haltbarmachung im Rahmen von `max_vorlauf_tage`, dann die
 * Variante mit der kleinsten Zusatzzeit. Die Zusatzzeit (Vakuumieren, Nachgaren, Einfrieren) belastet den Posten am
 * Produktionstag und geht in die Kosten. Hat der Mensch an der Zeile schon eine Haltbarmachung gewählt, gilt nur diese.
 * Hat das Rezept eine nutzbare Standard-Haltbarmachung, ist sie der Ausgangspunkt statt „frisch“: ihre Zusatzzeit zählt
 * immer, andere Varianten nimmt der Planer nur, wenn der Standard den Termin nicht schafft.
 */
class ProductionPlanService
{
    private const AKTIVE_STATUS = ['planned', 'in_progress'];

    public function __construct(
        private ProductionOrderService $orders,
        private \Platform\FoodAlchemist\Services\TeamSettingsService $settings,
        private HaltbarmachungService $haltbar,
    ) {}

    /**
     * @return array{
     *   vorschlag: list<array<string,mixed>>,
     *   last: array<string, array<string, array{geplant:int,kapazitaet:?int,stufe:string}>>,
     *   kosten: array{gesamt_eur: float, je_tag: array<string,float>},
     *   nicht_zugeteilt: list<array<string,mixed>>,
     *   aenderungen: int
     * }
     */
    public function schlage(Team $team, string $von, string $bis): array
    {
        $zeilen = $this->zeilenImFenster($team, $von, $bis);
        $stationen = FoodAlchemistProductionStation::where('team_id', $team->id)
            ->whereNull('deleted_at')->get()->keyBy('id');
        $rateProMin = $this->rateProMin($team);
        $optionen = $this->haltbar->optionen($zeilen->pluck('recipe_id')->filter()->map(fn ($id) => (int) $id)->all());

        // 1. Routen + natürlichen Tag (Vorlauf 0) setzen; Last je Tag×Posten aufbauen.
        $plan = [];          // line_id => [station_id, vorlauf, tag(plan_date), arbeitszeit, max_vorlauf, ...]
        $last = [];          // "tag|station" => geplant_min
        foreach ($zeilen as $z) {
            $station = $z->default_station_id ?: $z->station_id;   // Routing: Rezept-Default > bestehende Zuteilung
            $tag = Carbon::parse($z->production_date)->toDateString();
            $arbeit = (int) ($z->arbeitszeit_min ?? 0);
            $istGericht = (int) ($z->ist_verkaufsrezept ?? 0) === 1 || (bool) ($z->is_sales_recipe ?? false);
            $ansaetze = (bool) ($z->is_manual_ansaetze ?? false) && $z->manual_ansaetze !== null
                ? (float) $z->manual_ansaetze : (float) ($z->ansaetze ?? 0);
            $kg = $z->produzierte_menge_kg !== null ? (float) $z->produzierte_menge_kg
                : ($z->basis_yield_kg !== null ? (float) $z->basis_yield_kg * $ansaetze : 0.0);
            $opts = $this->zeilenOptionen(
                $istGericht ? 0 : ($z->max_vorlauf_tage !== null ? (int) $z->max_vorlauf_tage : 0),
                $istGericht ? [] : ($optionen[(int) $z->recipe_id] ?? []),
                $z->recipe_preservation_id !== null ? (int) $z->recipe_preservation_id : null,
                $ansaetze, $kg,
            );
            // Ausgangspunkt = erste Option (gewählte, sonst Standard, sonst frisch); ihre Zusatzzeit belastet den Liefertag
            $altOption = $opts[0]['id'] !== null ? $opts[0] : null;
            $zusatzAlt = $opts[0]['zusatz_min'];
            $plan[$z->id] = [
                'line_id' => (int) $z->id,
                'station_id' => $station ? (int) $station : null,
                'vorlauf_tage' => 0,
                'tag' => $tag,
                'liefertag' => $tag,
                'arbeitszeit_min' => $arbeit,
                // Entscheid 2026-09-04: am Gericht kein Vorlauf — vorgezogen werden seine
                // Komponenten (eigene Auftragszeilen mit eigenem `max_vorlauf_tage`).
                'max_vorlauf' => collect($opts)->max('vorlauf') ?? 0,
                'optionen' => $opts,
                'haltbarmachung' => $altOption,
                'zusatz_min' => $zusatzAlt,
                'rezept' => $z->rezept,
                'auftrag' => $z->auftrag,
                'alt_station' => $z->station_id ? (int) $z->station_id : null,
                'alt_vorlauf' => (int) ($z->vorlauf_tage ?? 0),
                'alt_haltbarmachung' => $z->recipe_preservation_id !== null ? (int) $z->recipe_preservation_id : null,
            ];
            if ($station !== null) {
                $last[$tag . '|' . $station] = ($last[$tag . '|' . $station] ?? 0) + $arbeit + $zusatzAlt;
            }
        }

        // 2. Glätten: überlastete (Tag,Posten) entlasten, indem vorproduzierbare Zeilen nach vorn ziehen.
        $this->glaette($plan, $last, $stationen);

        // 3. Ergebnis aufbereiten.
        return $this->ergebnis($plan, $stationen, $rateProMin);
    }

    /** Übernahme nach Review: setzt Posten + Vorlauf je Zeile. Optional auf eine Teilmenge (line_ids). */
    public function uebernehmen(Team $team, array $vorschlag, ?array $nurLinien = null): int
    {
        $n = 0;
        foreach ($vorschlag as $v) {
            if ($nurLinien !== null && ! in_array($v['line_id'], $nurLinien, true)) {
                continue;
            }
            if ($v['station_id'] === null) {
                continue;   // ohne Ziel-Posten nichts zu setzen (bleibt Review-Fall)
            }
            $this->orders->assignLine($team, (int) $v['line_id'], [
                'station_id' => $v['station_id'],
                // Haltbarmachung vor dem Vorlauf setzen: erst sie erlaubt mehr als 14 Tage
                'recipe_preservation_id' => $v['haltbarmachung_id'] ?? null,
                'vorlauf_tage' => (int) $v['vorlauf_tage'],
            ]);
            $n++;
        }

        return $n;
    }

    /** Zeilen aus aktiven Aufträgen mit Liefertag im Fenster + Rezept-Planer-Attributen. */
    private function zeilenImFenster(Team $team, string $von, string $bis)
    {
        return DB::table('foodalchemist_production_order_lines as l')
            ->join('foodalchemist_production_orders as o', 'o.id', '=', 'l.production_order_id')
            ->leftJoin('foodalchemist_recipes as r', 'r.id', '=', 'l.recipe_id')
            ->whereNull('l.deleted_at')->whereNull('o.deleted_at')
            ->where('o.team_id', $team->id)
            ->whereIn('o.status', self::AKTIVE_STATUS)
            ->where('l.is_struck', false)
            ->whereDate('o.production_date', '>=', $von)->whereDate('o.production_date', '<=', $bis)
            ->orderBy('o.production_date')->orderBy('l.position')
            ->select([
                'l.id', 'l.station_id', 'l.arbeitszeit_min', 'l.vorlauf_tage', 'l.recipe_id', 'l.recipe_preservation_id',
                'l.ansaetze', 'l.manual_ansaetze', 'l.is_manual_ansaetze', 'l.produzierte_menge_kg', 'l.basis_yield_kg',
                'o.production_date', 'o.name as auftrag',
                'r.name as rezept', 'r.default_station_id', 'r.max_vorlauf_tage', 'r.is_sales_recipe',
            ])->get();
    }

    /** Greedy-Glättung: pro (Tag,Posten) über Kapazität → vorziehbare Zeilen auf frühere freie Tage. */
    private function glaette(array &$plan, array &$last, $stationen): void
    {
        // Kandidaten je (Tag,Posten), absteigend nach Haltbarkeit (längste zuerst vorziehen).
        $tage = collect($plan)->pluck('tag')->unique()->sort()->values();

        foreach ($stationen as $sid => $station) {
            $kap = fn (string $tag) => $station->kapazitaetAm(Carbon::parse($tag));

            foreach ($tage as $D) {
                $capD = $kap($D);
                if ($capD === null) {
                    continue;   // Posten ohne Kapazität warnt/plant nie
                }

                $sicherung = 0;
                while (($last[$D . '|' . $sid] ?? 0) > $capD && $sicherung++ < 500) {
                    $kandidat = $this->pullKandidat($plan, $sid, $D);
                    if ($kandidat === null) {
                        break;   // nichts mehr vorziehbar an diesem Tag/Posten
                    }

                    $arbeit = $plan[$kandidat]['arbeitszeit_min'];
                    $belastungHeute = $arbeit + $plan[$kandidat]['zusatz_min'];
                    $verschoben = false;
                    for ($k = 1; $k <= $plan[$kandidat]['max_vorlauf']; $k++) {
                        $d = Carbon::parse($D)->subDays($k)->toDateString();
                        $capd = $kap($d);
                        if ($capd === null) {
                            continue;
                        }
                        // Günstigste Option, die k Tage trägt (Optionen sind nach Zusatzzeit sortiert)
                        $option = collect($plan[$kandidat]['optionen'])->first(fn ($o) => $o['vorlauf'] >= $k
                            && $capd - ($last[$d . '|' . $sid] ?? 0) >= $arbeit + $o['zusatz_min']);
                        if ($option !== null) {
                            $last[$D . '|' . $sid] -= $belastungHeute;
                            $last[$d . '|' . $sid] = ($last[$d . '|' . $sid] ?? 0) + $arbeit + $option['zusatz_min'];
                            $plan[$kandidat]['tag'] = $d;
                            $plan[$kandidat]['vorlauf_tage'] = $k;
                            $plan[$kandidat]['haltbarmachung'] = $option['id'] !== null ? $option : null;
                            $plan[$kandidat]['zusatz_min'] = $option['zusatz_min'];
                            $verschoben = true;
                            break;
                        }
                    }
                    if (! $verschoben) {
                        // Diese Zeile lässt sich nicht entlasten → als „bearbeitet" markieren, sonst Endlosschleife.
                        $plan[$kandidat]['_fix'] = true;
                    }
                }
            }
        }
    }

    /** Vorziehbare Zeile an (Tag,Posten): max_vorlauf>0, noch am Tag, längste Haltbarkeit zuerst. */
    private function pullKandidat(array $plan, int $sid, string $D): ?int
    {
        $best = null;
        $bestVorlauf = 0;
        foreach ($plan as $id => $p) {
            if ($p['station_id'] === $sid && $p['tag'] === $D && $p['vorlauf_tage'] === 0
                && $p['max_vorlauf'] > 0 && ($p['_fix'] ?? false) === false && $p['arbeitszeit_min'] > 0) {
                if ($p['max_vorlauf'] > $bestVorlauf) {
                    $best = $id;
                    $bestVorlauf = $p['max_vorlauf'];
                }
            }
        }

        return $best;
    }

    private function ergebnis(array $plan, $stationen, array $rateProMin): array
    {
        $vorschlag = [];
        $nichtZugeteilt = [];
        $last = [];
        $kostenJeTag = [];
        $gesamt = 0.0;
        $aenderungen = 0;

        foreach ($plan as $p) {
            $station = $p['station_id'] !== null ? $stationen->get($p['station_id']) : null;
            $h = $p['haltbarmachung'] ?? null;
            $belastung = $p['arbeitszeit_min'] + $p['zusatz_min'];
            $eintrag = [
                'line_id' => $p['line_id'],
                'station_id' => $p['station_id'],
                'station' => $station?->name,
                'vorlauf_tage' => $p['vorlauf_tage'],
                'plan_date' => $p['tag'],
                'liefertag' => $p['liefertag'],
                'rezept' => $p['rezept'],
                'auftrag' => $p['auftrag'],
                'arbeitszeit_min' => $p['arbeitszeit_min'],
                // Stufe 4: gewählte Haltbarmachung (null = ohne) mit Zusatzzeit und Auftautermin
                'haltbarmachung_id' => $h['id'] ?? null,
                'haltbarmachung' => $h['name'] ?? null,
                'zusatz_min' => $p['zusatz_min'],
                'auftauen_am' => $h !== null && $h['auftau_tage'] > 0
                    ? Carbon::parse($p['liefertag'])->subDays($h['auftau_tage'])->toDateString() : null,
                'moegliche_haltbarmachungen' => collect($p['optionen'])->whereNotNull('id')
                    ->map(fn ($o) => ['id' => $o['id'], 'name' => $o['name'], 'vorlauf_tage' => $o['vorlauf'], 'zusatz_min' => $o['zusatz_min']])
                    ->values()->all(),
            ];

            if ($p['station_id'] === null) {
                $nichtZugeteilt[] = $eintrag;
            } else {
                $vorschlag[] = $eintrag;
                $last[$p['tag']][$p['station_id']]['geplant'] = ($last[$p['tag']][$p['station_id']]['geplant'] ?? 0) + $belastung;

                $kosten = $belastung * ($rateProMin[$p['station_id']] ?? $rateProMin['_flat']);
                $kostenJeTag[$p['tag']] = ($kostenJeTag[$p['tag']] ?? 0.0) + $kosten;
                $gesamt += $kosten;
            }

            if ($p['station_id'] !== $p['alt_station'] || $p['vorlauf_tage'] !== $p['alt_vorlauf']
                || ($h['id'] ?? null) !== $p['alt_haltbarmachung']) {
                $aenderungen++;
            }
        }

        // Last mit Kapazität + Ampelstufe anreichern.
        $lastOut = [];
        foreach ($last as $tag => $proStation) {
            foreach ($proStation as $sid => $werte) {
                $station = $stationen->get($sid);
                $cap = $station?->kapazitaetAm(Carbon::parse($tag));
                $lastOut[$tag][$sid] = [
                    'geplant' => $werte['geplant'],
                    'kapazitaet' => $cap,
                    'stufe' => $this->stufe($werte['geplant'], $cap),
                ];
            }
        }

        return [
            'vorschlag' => $vorschlag,
            'last' => $lastOut,
            'kosten' => ['gesamt_eur' => round($gesamt, 2), 'je_tag' => array_map(fn ($v) => round($v, 2), $kostenJeTag)],
            'nicht_zugeteilt' => $nichtZugeteilt,
            'aenderungen' => $aenderungen,
        ];
    }

    /**
     * Optionen einer Zeile, nach Aufwand sortiert: zuerst „ohne Haltbarmachung“ (Vorlauf = `max_vorlauf_tage`),
     * dann die freigegebenen Varianten nach Zusatzzeit. Hat der Mensch eine Variante gewählt, gilt nur sie.
     *
     * @param  list<array<string,mixed>>  $varianten  aus {@see HaltbarmachungService::optionen}
     * @return list<array{id:?int, name:?string, vorlauf:int, zusatz_min:int, auftau_tage:int}>
     */
    private function zeilenOptionen(int $grundVorlauf, array $varianten, ?int $gewaehlt, float $ansaetze, float $kg): array
    {
        $opts = collect($varianten)->map(fn ($v) => [
            'id' => $v['id'], 'name' => $v['name'], 'vorlauf' => $v['vorlauf'],
            'zusatz_min' => HaltbarmachungService::zusatzMin($v['zeit'], $ansaetze, $kg), 'auftau_tage' => $v['auftau_tage'],
            'is_standard' => $v['is_standard'],
        ]);
        if ($gewaehlt !== null) {
            $fest = $opts->firstWhere('id', $gewaehlt);
            if ($fest !== null) {
                return [$fest];
            }
        }
        $sortiert = $opts->sortBy([['zusatz_min', 'asc'], ['vorlauf', 'desc']]);

        // Standard vorhanden: er ist die Grundform (kein „frisch“), die übrigen sind Ausweichen für längeren Vorlauf
        $standard = $opts->firstWhere('is_standard', true);
        if ($standard !== null) {
            return collect([$standard])->concat($sortiert->reject(fn ($o) => $o['id'] === $standard['id'])
                ->filter(fn ($o) => $o['vorlauf'] > $standard['vorlauf']))->values()->all();
        }

        return collect([['id' => null, 'name' => null, 'vorlauf' => $grundVorlauf, 'zusatz_min' => 0, 'auftau_tage' => 0, 'is_standard' => false]])
            ->concat($sortiert)
            ->values()->all();
    }

    private function stufe(int $geplant, ?int $kapazitaet): string
    {
        if ($kapazitaet === null || $kapazitaet <= 0) {
            return 'ohne_kapazitaet';
        }
        $pct = $geplant / $kapazitaet * 100;

        return $pct > 100 ? 'ueberlast' : ($pct >= 85 ? 'eng' : 'ok');
    }

    /**
     * €/Personen-Minute je Posten: aus der Rollen-Besetzung (Σ Anzahl × Rollensatz / Σ Köpfe),
     * Fallback flacher Team-Stundensatz. Key '_flat' trägt den Fallback für Posten ohne Besetzung.
     */
    private function rateProMin(Team $team): array
    {
        $flatMin = $this->settings->stundensatz($team) / 60;
        $rollenSatzMin = FoodAlchemistKitchenRole::where('team_id', $team->id)->whereNull('deleted_at')
            ->pluck('stundensatz_eur', 'id')
            ->map(fn ($s) => $s !== null ? (float) $s / 60 : $flatMin);

        $out = ['_flat' => $flatMin];
        foreach (FoodAlchemistProductionStation::where('team_id', $team->id)->whereNull('deleted_at')->get() as $station) {
            $besetzung = $station->besetzung ?? [];
            $koepfe = array_sum(array_map('intval', $besetzung));
            if ($koepfe <= 0) {
                $out[$station->id] = $flatMin;

                continue;
            }
            $summe = 0.0;
            foreach ($besetzung as $roleId => $anzahl) {
                $summe += (int) $anzahl * ($rollenSatzMin[(int) $roleId] ?? $flatMin);
            }
            $out[$station->id] = $summe / $koepfe;   // Durchschnitt je Personen-Minute
        }

        return $out;
    }
}
