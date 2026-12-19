<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Produktion\LohnRollenService;
use Platform\FoodAlchemist\Services\Produktion\ProductionTimeService;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * Spec Geräte/Ansatz §10a: Vorschau der Produktionszeit eines Basisrezepts für eine Menge — Gerät, Variante, Ansatz,
 * Durchgänge, Lohnzeit je Art, Durchlauf und Lohn in €. Nur lesen; dieselbe Rechnung wie Produktionsblatt und Auftrag
 * ({@see ProductionTimeService::calculate} bzw. {@see ProductionTimeService::lauf} bei mehreren Mengen).
 */
class ProduktionszeitPreviewTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.produktionszeit.PREVIEW';
    }

    public function getDescription(): string
    {
        return 'Vorschau, wie lange ein BASISREZEPT in der Produktion braucht und was der Lohn kostet — für eine Menge in kg (Ertrag). Das Gerät fasst die Füllmenge = Ertrag × fuellfaktor (Rohmasse vor Garverlust ÷ Ertrag, z. B. Brühe ≈ 3). '
            .'Liefert Gerät und Größe aus dem Teamprofil (kleinstes Gerät, in das die Menge in einem Durchgang passt, sonst das größte), '
            .'Ansatz je Durchgang (Volumen × Füllgrad × Dichte bzw. GN-Einschübe beim Kombidämpfer), Durchgänge, Lohnzeit je Art '
            .'(einmal je Auftrag · je Durchgang · passiv, nicht Lohn), Durchlauf inkl. Garzeit, Lohn in € (Stundensatz × (1 + Lohnnebenkosten)) '
            .'lohn_je_rolle [{rolle, minuten, eur, satz_quelle schritt|posten|geraet|team}] — Satz der Rolle am Schritt, sonst Standardrolle des Postens, sonst Team-Satz; Personen je Schritt vervielfachen die Minuten; aufsicht_min = Aufsicht bei passiver Zeit (Lohn, nicht in lohnzeit_min) — '
            .'und Hinweise (Gerät fehlt, Behälter fehlt, Dichte fehlt). Durchgänge laufen nacheinander. Optional mengen_kg: mehrere Aufträge '
            .'werden zu EINEM Lauf gebündelt und der Lohn nach kg-Anteil verteilt. Gerichte: nicht hier (Darreichung). Nur lesen.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'recipe_id' => ['type' => 'integer', 'description' => 'Basisrezept'],
            'menge_kg' => ['type' => 'number', 'description' => 'Menge in kg (fehlt sie und mengen_kg auch: Standardansatz)'],
            'mengen_kg' => ['type' => 'array', 'items' => ['type' => 'number'], 'description' => 'Optional: mehrere Aufträge desselben Rezepts, gebündelt in einen Lauf'],
            'team_id' => ['type' => 'integer', 'description' => 'Optional: Unter-Team, dessen Küche rechnet (Teamprofil, Stundensatz)'],
        ], 'required' => ['recipe_id']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team) use ($arguments) {
            $kueche = ! empty($arguments['team_id']) ? Team::findOrFail((int) $arguments['team_id']) : $team;
            if ((int) $kueche->id !== (int) $team->id && ! $this->istUnterTeam($team, $kueche)) {
                throw new \RuntimeException('team_id: nur das eigene Team oder ein Unter-Team.');
            }
            $r = FoodAlchemistRecipe::visibleToTeam($team)->findOrFail((int) ($arguments['recipe_id'] ?? 0));
            if ($r->is_sales_recipe) {
                throw new \RuntimeException('Nur Basisrezepte: die Zeit eines Gerichts steht an seiner Darreichung.');
            }
            $pts = app(ProductionTimeService::class);
            $settings = app(TeamSettingsService::class);
            // Gleicher Grundsatz wie die Kalkulation: Besetzung des Postens am Rezept, ohne Posten der Team-Satz (Auftrag 19.12.2026)
            $grund = app(LohnRollenService::class)->grundsatz($kueche, $r);
            $teamSatz = $grund['satz'];
            $lnk = 1 + $settings->lohnnebenkostenPct($kueche) / 100;
            $satz = $teamSatz * $lnk;
            $posten = $grund['posten'];
            $gq = $grund['quelle'] === 'posten' ? 'posten_besetzung' : 'team';
            $bewerte = fn (array $c) => app(LohnRollenService::class)->bewerten($kueche, $c['lohn_teile'] ?? [], $posten, $teamSatz, $lnk, null, $gq)
                + ['stundensatz_quelle' => $grund['quelle'], 'posten' => $grund['posten_name']];

            $mengen = array_values(array_filter(array_map('floatval', (array) ($arguments['mengen_kg'] ?? [])), fn ($m) => $m > 0));
            if ($mengen !== []) {
                $lauf = $pts->lauf($kueche, $r, $mengen, null, 'vor');
                $b = $bewerte($lauf['gesamt']);
                $out = $this->zeile($lauf['gesamt'], $satz, $b);
                // Bündelung: der je Rolle bewertete Lohn (inkl. Aufsicht) folgt dem Anteil an der Lohnzeit — ohne Rollen = Lohnzeit × Satz wie bisher
                $min = (float) $lauf['gesamt']['active_person_minutes'];
                $out['auftraege'] = array_map(fn ($a) => $a + ['lohn_eur' => round($min > 0 ? $a['lohnzeit_min'] / $min * $b['eur'] : $b['eur'] * $a['anteil'], 2)],
                    array_values($lauf['anteile']));

                return ['recipe_id' => $r->id, 'name' => $r->name, 'team_id' => $kueche->id, 'menge_kg' => $lauf['menge_kg'], 'sicht' => 'vor'] + $out;
            }
            $menge = (float) ($arguments['menge_kg'] ?? 0);
            if ($menge <= 0) {
                $std = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->standard($kueche, $r);
                $menge = (float) ($std['ansatz_kg'] ?? 0);
                if ($menge <= 0) {
                    throw new \RuntimeException('menge_kg fehlt, und das Rezept hat keinen Standardansatz.');
                }
            }

            return ['recipe_id' => $r->id, 'name' => $r->name, 'team_id' => $kueche->id, 'menge_kg' => round($menge, 3)]
                + $this->zeile($c = $pts->calculate($kueche, $r, $menge, 'kg'), $satz, $bewerte($c));
        });
    }

    /** @return array<string, mixed> */
    private function zeile(array $c, float $satz, array $bewertung): array
    {
        $g = $c['geraet'] ?? [];
        unset($c['geraet']['kandidaten']);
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

    private function istUnterTeam(Team $oben, Team $unten): bool
    {
        for ($t = $unten, $i = 0; $t !== null && $i < 10; $t = $t->parent_team_id ? Team::find($t->parent_team_id) : null, $i++) {
            if ((int) $t->id === (int) $oben->id) {
                return true;
            }
        }

        return false;
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(false, ['produktion'], ['Wie lange brauchen 600 kg Gulasch und was kostet der Lohn?'],
            ['foodalchemist.recipes.GET', 'foodalchemist.recipe_steps.PUT', 'foodalchemist.team_profile.GET']), [
            'tags' => ['foodalchemist', 'produktion', 'geraete', 'ansatz', 'arbeitszeit', 'lohn'],
        ]);
    }
}
