<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\GpStamm\VocabularyService;

/** Rezept-Taxonomie lesen: alle Hauptgruppen und Kategorien, auch die ohne Rezepte (recipes.LIST zeigt nur belegte). */
class VocabRecipeCategoriesGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.vocab_recipe_categories.GET';
    }

    public function getDescription(): string
    {
        return 'Listet alle Hauptgruppen der Basisrezepte mit ihren Kategorien, auch leere: id, label, Reihenfolge und Anzahl der sichtbaren Basisrezepte. '
            . 'global = Plattform-Eintrag; pflegbar = dieses Team darf ihn ändern. Vor vocab_recipe_categories.POST lesen.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'main_group_id' => ['type' => 'integer', 'description' => 'Optional: nur diese Hauptgruppe.'],
                'nur_leere' => ['type' => 'boolean', 'description' => 'true = nur Kategorien ohne Rezepte (und Hauptgruppen ganz ohne Kategorie).'],
            ],
            'required' => [],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $id = isset($arguments['main_group_id']) ? (int) $arguments['main_group_id'] : null;
        $gruppen = app(VocabularyService::class)->rezeptTaxonomie($team, $id);
        if ($id !== null && $gruppen === []) {
            return ToolResult::error('Hauptgruppe nicht sichtbar/vorhanden.', 'NOT_FOUND');
        }
        if (! empty($arguments['nur_leere'])) {
            $gruppen = array_values(array_filter(array_map(function (array $g) {
                $leer = array_values(array_filter($g['kategorien'], fn (array $k) => $k['anzahl_rezepte'] === 0));

                return $leer === [] && $g['kategorien'] !== [] ? null : ['kategorien' => $leer] + $g;
            }, $gruppen)));
        }

        return $this->erfolgMitWarnungen([
            'anzahl_hauptgruppen' => count($gruppen),
            'anzahl_kategorien' => array_sum(array_map(fn (array $g) => count($g['kategorien']), $gruppen)),
            'hauptgruppen' => $gruppen,
        ], $arguments);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'query',
            'tags' => ['foodalchemist', 'vocab', 'taxonomie', 'recipe', 'kategorie', 'list'],
            'read_only' => true, 'idempotent' => true, 'risk_level' => 'safe',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'related_tools' => ['foodalchemist.vocab_recipe_categories.POST', 'foodalchemist.vocab_recipe_categories.PUT', 'foodalchemist.vocab_recipe_categories.REORDER', 'foodalchemist.recipes.LIST'],
            'examples' => ['Welche Rezept-Kategorien gibt es, auch ohne Rezepte?'],
        ];
    }
}
