<?php

namespace Platform\FoodAlchemist\Tools\Concerns;

use Platform\Core\Contracts\ToolContext;

/**
 * „Anlegen heißt Anreichern" an recipes.POST, verkaufsrezepte.POST und recipe_ingredients.PUT (erste Zutaten).
 * Abgedeckt durch McpAnlegenHeisstAnreichernTest (externer Weg, Zurückstellen, Plattform-Weg unverändert).
 */
trait AnreicherungNachAnlage
{
    /** Schema-Eintrag für den Schalter `anreichern` an recipes.POST / verkaufsrezepte.POST. */
    protected function anreichernSchema(): array
    {
        return ['type' => 'boolean', 'default' => true, 'description' => 'Nur über MCP (externer KI-Weg): nach dem Anlegen startet sofort die Anreicherung '
            .'(wie recipes.ENRICH); die Antwort nennt unter `anreicherung` die cascade_run_id — dann planung_kaskade.WEITER(run_id, compact:true) '
            .'bis die Fragen beantwortet sind. false nur bei Sammelimporten: dann am Ende je Rezept recipes.ENRICH, bis dahin zeigt die Reife die Lücken.'];
    }

    /**
     * „Anlegen heißt Anreichern" (Dominique 18.12.2026: „später“ heißt meist nie): ein über MCP angelegtes Rezept startet seine Anreicherung
     * sofort, im externen Weg (Claude beantwortet die Fragen). Nie werfen — das Anlegen ist geschehen, ein Startfehler steht in der Antwort.
     *
     * @return array{anreicherung?: array<string, mixed>}
     */
    protected function anreicherungStarten(ToolContext $context, \Platform\Core\Models\Team $team, int $recipeId, bool $istVk, array $arguments): array
    {
        if (! \Platform\FoodAlchemist\Support\KiUmleitung::externFuerLauf($context)) {
            return [];                                              // Plattform-Weg: unverändert
        }
        if (($arguments['anreichern'] ?? true) === false) {
            return ['anreicherung' => ['status' => 'zurueckgestellt',
                'hinweis' => 'Anreicherung zurückgestellt (Sammelimport): am Ende foodalchemist.'.($istVk ? 'verkaufsrezepte' : 'recipes').'.ENRICH je Rezept, bis dahin zeigt die Reife die Lücken.']];
        }
        // Ohne Zutaten bzw. Komponenten gibt es nichts anzureichern: der Start kommt dann mit den ersten Zutaten (recipe_ingredients.PUT).
        if (! \Platform\FoodAlchemist\Models\FoodAlchemistRecipeIngredient::where('recipe_id', $recipeId)->whereNull('deleted_at')->exists()) {
            return ['anreicherung' => ['status' => 'wartet_auf_zutaten',
                'hinweis' => 'Noch keine Zutaten — die Anreicherung startet von selbst, sobald foodalchemist.recipe_ingredients.PUT die ersten Zutaten setzt.']];
        }
        try {
            $run = app(\Platform\FoodAlchemist\Services\Kaskade\PlanningCascadeService::class)
                ->enrichBestehendesRezept($team, $recipeId, $istVk, null, true, false, extern: true);
        } catch (\Throwable $e) {
            return ['anreicherung' => ['status' => 'fehler', 'fehler' => mb_strimwidth($e->getMessage(), 0, 300),
                'hinweis' => 'Anreicherung nicht gestartet — mit foodalchemist.'.($istVk ? 'verkaufsrezepte' : 'recipes').'.ENRICH nachholen.']];
        }

        return ['anreicherung' => ['status' => 'gestartet', 'cascade_run_id' => (int) $run->id,
            'naechster_schritt' => 'Jetzt foodalchemist.planung_kaskade.WEITER(run_id='.(int) $run->id.', compact=true) aufrufen und die Fragen beantworten, '
                .'bis zustand=tor oder fertig. Das Rezept ist erst danach vollständig.',
            'ablauf' => app(\Platform\FoodAlchemist\Services\Planung\VorgangsRegisterService::class)->zeiger($istVk ? 'gericht_anreichern' : 'basisrezept_anreichern', $team)]];
    }
}
