<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole;
use Platform\FoodAlchemist\Models\FoodAlchemistOutlet;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * Lohn nach Küchenrolle je Arbeitsschritt (Auftrag Dominique 19.12.2026). Bewertet die Lohn-Teile einer Zeitrechnung
 * ({@see ProductionTimeService::calculate}, Schlüssel `lohn_teile`) mit dem Satz der Rolle, die den Teil macht.
 *
 * Rückfall-Kette je Teil: Rolle am Schritt (bzw. Aufsichts-/Zuschlagsrolle) → Standardrolle des Postens → Team-Satz.
 * Der Team-Satz ist der Satz, den der Aufrufer bisher genommen hat (flacher Stundensatz bzw. Posten-Besetzung im Modus
 * station_roles) — ohne gepflegte Rollen bleibt jedes Ergebnis auf den Cent wie vorher. Ein Rollensatz ist wie der Team-Satz
 * OHNE Lohnnebenkosten; die schlägt der Aufrufer einmal auf. Eine Rolle ohne Satz rechnet mit dem Team-Satz.
 */
class LohnRollenService
{
    public function __construct(private readonly TeamSettingsService $settings) {}

    /**
     * @param  list<array{rolle_id:?int, minuten:float, art:string}>  $teile
     * @return array{lohn_je_rolle: list<array{rolle_id:?int, rolle:string, art:string, minuten:float, satz:float, satz_quelle:string, eur:float}>,
     *               eur:float, eur_gerundet:float, aufsicht_min:float}
     *   `eur` ungerundet (für die Kalkulation), `eur_gerundet` = Summe der je Rolle gerundeten Beträge (für die Anzeige).
     */
    public function bewerten(Team $team, array $teile, ?FoodAlchemistProductionStation $posten, float $teamSatz, float $lnkFaktor = 1.0, ?FoodAlchemistOutlet $outlet = null, string $grundQuelle = 'team'): array
    {
        $rollenIds = array_values(array_unique(array_filter([...array_column($teile, 'rolle_id'), $posten?->standard_rolle_id])));
        $rollen = $rollenIds === [] ? collect()
            : FoodAlchemistKitchenRole::visibleToTeam($team)->whereIn('id', $rollenIds)->get(['id', 'name', 'stundensatz_eur'])->keyBy('id');
        $outletSaetze = $rollenIds === [] ? [] : $this->settings->outletRoleRates($team, $outlet);
        $standard = $posten?->standard_rolle_id !== null ? $rollen->get((int) $posten->standard_rolle_id) : null;

        $gruppen = [];
        foreach ($teile as $t) {
            $min = (float) $t['minuten'];
            if ($min <= 0.0) {
                continue;
            }
            $rolle = $t['rolle_id'] !== null ? $rollen->get((int) $t['rolle_id']) : null;
            // ohne Rolle: Standardrolle des Postens, sonst der Grundsatz (Posten-Besetzung = „posten_besetzung“ bzw. Team-Satz)
            $quelle = $rolle !== null ? ($t['art'] === 'zuschlag' ? 'geraet' : 'schritt') : ($standard !== null ? 'posten' : $grundQuelle);
            $rolle ??= $standard;
            $satz = $rolle !== null
                ? (float) ($outletSaetze[(int) $rolle->id] ?? $outletSaetze[(string) $rolle->id] ?? $rolle->stundensatz_eur ?? $teamSatz)
                : $teamSatz;
            $key = ($rolle?->id ?? 0).'|'.$quelle.'|'.($t['art'] === 'aufsicht' ? 'aufsicht' : 'arbeit');
            $gruppen[$key] ??= ['rolle_id' => $rolle !== null ? (int) $rolle->id : null, 'rolle' => $rolle?->name ?? ($grundQuelle === 'posten_besetzung' ? 'Posten '.($posten?->name ?? '') : 'Team'),
                'art' => $t['art'] === 'aufsicht' ? 'aufsicht' : 'arbeit', 'minuten' => 0.0, 'satz' => round($satz * $lnkFaktor, 4),
                'satz_quelle' => $quelle, 'eur_roh' => 0.0];
            $gruppen[$key]['minuten'] += $min;
            $gruppen[$key]['eur_roh'] += $min / 60 * $satz * $lnkFaktor;
        }

        $zeilen = array_map(fn ($g) => ['rolle_id' => $g['rolle_id'], 'rolle' => $g['rolle'], 'art' => $g['art'], 'minuten' => round($g['minuten'], 1),
            'satz' => round($g['satz'], 2), 'satz_quelle' => $g['satz_quelle'], 'eur' => round($g['eur_roh'], 2)], array_values($gruppen));

        return [
            'lohn_je_rolle' => $zeilen,
            'eur' => array_sum(array_column($gruppen, 'eur_roh')),
            'eur_gerundet' => round(array_sum(array_column($zeilen, 'eur')), 2),
            'aufsicht_min' => round(array_sum(array_map(fn ($g) => $g['art'] === 'aufsicht' ? $g['minuten'] : 0.0, $gruppen)), 1),
        ];
    }

    /**
     * Grundsatz je Stunde (ohne LNK) für ein Rezept — EINE Quelle für Vorschau, standard_lohn und Kalkulation (Auftrag 19.12.2026):
     * Besetzung des Postens am Rezept (Modus station_roles, {@see StationLaborRateService}), ohne Posten bzw. im Modus team_flat der
     * Team-Satz. Rolle am Schritt bzw. Standardrolle des Postens gehen darüber ({@see bewerten}).
     *
     * @return array{satz:float, quelle:string, posten:?FoodAlchemistProductionStation, posten_name:?string}
     */
    public function grundsatz(Team $team, FoodAlchemistRecipe $recipe, ?FoodAlchemistProductionStation $station = null, ?FoodAlchemistOutlet $outlet = null): array
    {
        $posten = $this->posten($recipe, $station);
        $r = app(StationLaborRateService::class)->rate($team, $posten, $outlet);

        return ['satz' => (float) $r['hourly_rate'], 'quelle' => $r['source'] === 'station_roles' ? 'posten' : 'team',
            'posten' => $posten, 'posten_name' => $posten?->name];
    }

    /** Posten, über den die Rückfall-Kette läuft: der übergebene, sonst der Standardposten des Rezepts. */
    public function posten(FoodAlchemistRecipe $recipe, ?FoodAlchemistProductionStation $station = null): ?FoodAlchemistProductionStation
    {
        return $station ?? ($recipe->default_station_id !== null ? FoodAlchemistProductionStation::find($recipe->default_station_id) : null);
    }
}
