<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * Produktionszeit und Lohn eines Basisrezepts für eine Menge — eine Rechnung für produktionszeit.PREVIEW und das
 * Basisrezept-PDF (Block „Produktion & Lohn für Zielmenge", Dominique 21.12.2026). Grundlage: {@see ProductionTimeService}
 * (Gerät, Ansatz, Durchgänge, Lohnzeit je Art) und {@see LohnRollenService} (Satz je Rolle, Posten, Team).
 */
class ProduktionLohnVorschau
{
    /** @return array<string, mixed> Lohn für eine Menge (ohne recipe_id/name/menge_kg) */
    public function menge(Team $kueche, FoodAlchemistRecipe $r, float $mengeKg): array
    {
        [$satz, $bewerte] = $this->bewerter($kueche, $r);

        return $this->zeile($c = app(ProductionTimeService::class)->calculate($kueche, $r, $mengeKg, 'kg'), $satz, $bewerte($c));
    }

    /** @return array{0: array<string, mixed>, 1: array<string, mixed>} [gesamt, lauf] — mehrere Aufträge in einem Lauf */
    public function lauf(Team $kueche, FoodAlchemistRecipe $r, array $mengen): array
    {
        [$satz, $bewerte] = $this->bewerter($kueche, $r);
        $lauf = app(ProductionTimeService::class)->lauf($kueche, $r, $mengen, null, 'vor');
        $b = $bewerte($lauf['gesamt']);
        $out = $this->zeile($lauf['gesamt'], $satz, $b);
        // Bündelung: der je Rolle bewertete Lohn (inkl. Aufsicht) folgt dem Anteil an der Lohnzeit — ohne Rollen = Lohnzeit × Satz
        $min = (float) $lauf['gesamt']['active_person_minutes'];
        $out['auftraege'] = array_map(fn ($a) => $a + ['lohn_eur' => round($min > 0 ? $a['lohnzeit_min'] / $min * $b['eur'] : $b['eur'] * $a['anteil'], 2)],
            array_values($lauf['anteile']));

        return [$out, $lauf];
    }

    /** @return array{0: float, 1: \Closure} */
    private function bewerter(Team $kueche, FoodAlchemistRecipe $r): array
    {
        $settings = app(TeamSettingsService::class);
        // Gleicher Grundsatz wie die Kalkulation: Besetzung des Postens am Rezept, ohne Posten der Team-Satz (Auftrag 19.12.2026)
        $grund = app(LohnRollenService::class)->grundsatz($kueche, $r);
        $teamSatz = $grund['satz'];
        $lnk = 1 + $settings->lohnnebenkostenPct($kueche) / 100;
        $posten = $grund['posten'];
        $gq = $grund['quelle'] === 'posten' ? 'posten_besetzung' : 'team';
        $bewerte = fn (array $c) => app(LohnRollenService::class)->bewerten($kueche, $c['lohn_teile'] ?? [], $posten, $teamSatz, $lnk, null, $gq)
            + ['stundensatz_quelle' => $grund['quelle'], 'posten' => $grund['posten_name']];

        return [$teamSatz * $lnk, $bewerte];
    }

    /** @return array<string, mixed> */
    private function zeile(array $c, float $satz, array $bewertung): array
    {
        $g = $c['geraet'] ?? [];
        $lohn = (float) $c['active_person_minutes'];

        return [
            'geraet' => $g['geraet'] ?? null,
            'variante' => $g['variante'] ?? null,
            'kapazitaet' => $g['kapazitaet_info'] ?? null,
            'ansatz_kg' => $g['ansatz_kg'] ?? null,
            'fuellfaktor' => $g['fuellfaktor'] ?? null,          // Rohmasse ÷ Ertrag (was in den Topf kommt je kg Ertrag)
            'fuellmenge_kg' => $g['fuellmenge_kg'] ?? null,      // Füllmenge je Durchgang
            'durchgaenge' => (int) $c['operations'],
            'lohnzeit_min' => round($lohn, 1),
            'lohnzeit_je_art_min' => $c['minuten_je_art'],
            'min_je_kg' => $c['quantity'] > 0 ? round($lohn / (float) $c['quantity'], 2) : null,
            'durchlauf_min' => round((float) $c['elapsed_minutes'], 1),
            'aufsicht_min' => $bewertung['aufsicht_min'],         // Lohn, aber nicht in lohnzeit_min
            'lohn_eur' => $bewertung['eur_gerundet'],
            'lohn_je_kg_eur' => $c['quantity'] > 0 ? round($bewertung['eur'] / (float) $c['quantity'], 2) : null,
            'lohn_je_rolle' => $bewertung['lohn_je_rolle'],       // [{rolle, minuten, eur, satz, satz_quelle schritt|posten|geraet|team, art arbeit|aufsicht}]
            'stundensatz_inkl_lnk' => round($satz, 2),
            'stundensatz_quelle' => $bewertung['stundensatz_quelle'],   // posten (Besetzung des Postens am Rezept) | team
            'posten' => $bewertung['posten'],
            'zeiten_quelle' => $c['zeiten_quelle'],
            'ablauf' => 'nacheinander, ohne Parallelbetrieb',
            'hinweise' => array_values(array_unique([...($g['hinweise'] ?? []), ...$c['warnings']])),
        ];
    }
}
