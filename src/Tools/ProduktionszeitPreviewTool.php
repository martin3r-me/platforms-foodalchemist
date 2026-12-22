<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Produktion\ProductionTimeService;
use Platform\FoodAlchemist\Services\Produktion\ProduktionLohnVorschau;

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
            $vorschau = app(ProduktionLohnVorschau::class);
            $mengen = array_values(array_filter(array_map('floatval', (array) ($arguments['mengen_kg'] ?? [])), fn ($m) => $m > 0));
            if ($mengen !== []) {
                [$out, $lauf] = $vorschau->lauf($kueche, $r, $mengen);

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

            $out = $vorschau->menge($kueche, $r, $menge);

            return ['recipe_id' => $r->id, 'name' => $r->name, 'team_id' => $kueche->id, 'menge_kg' => round($menge, 3)]
                + $out + ['haltbarmachung' => $this->haltbarmachung($team, (int) $r->id, $menge, (float) ($out['durchgaenge'] ?? 1))];
        });
    }

    /**
     * Testbefund 22.12.2026: die Vorschau zeigte die Standard-Haltbarmachung nicht. Sie steht hier GETRENNT
     * (nicht in lohnzeit_min), so wie der Planer sie als zusatz_min je Zeile dazurechnet.
     */
    private function haltbarmachung(Team $team, int $recipeId, float $kg, float $durchgaenge): ?array
    {
        try {
            $svc = app(\Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService::class);
            $std = collect($svc->variantenFuerRezept($team, $recipeId))->firstWhere('is_standard', true);
        } catch (\Throwable) {
            return null;
        }
        if ($std === null) {
            return null;
        }
        $passiv = (float) collect($std['schritte'] ?? [])->where('zeit_art', 'passiv')->sum('zeit_min');

        return [
            'variante_id' => $std['id'], 'verfahren' => $std['verfahren'], 'nutzbar' => $std['nutzbar'] ?? null,
            'vorlauf_tage' => $std['vorlauf_tage'],
            'zusatz_min' => \Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService::zusatzMin($std['zeit'] ?? ['einmal_min' => 0, 'je_ansatz_min' => 0, 'je_kg_min' => 0], $durchgaenge, $kg),
            'passiv_min' => $passiv,
            'hinweis' => 'Zusatzzeit der Standard-Haltbarmachung, nicht in lohnzeit_min enthalten; der Produktionsplaner zählt sie je Zeile dazu. Passive Schritte kosten keinen Lohn.',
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
