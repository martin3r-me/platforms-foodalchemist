<?php

namespace Platform\FoodAlchemist\Tools;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Exceptions\GeerbtNurLesenException;
use Platform\FoodAlchemist\Services\GpStamm\VocabularyService;

/** Kategorien einer Hauptgruppe neu ordnen — vollständige Liste der pflegbaren, sonst Fehler statt stillem Überspringen. */
class VocabRecipeCategoriesReorderTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.vocab_recipe_categories.REORDER';
    }

    public function getDescription(): string
    {
        return 'Ordnet die Kategorien einer Hauptgruppe neu: ids = alle pflegbaren Kategorien dieser Hauptgruppe in Zielreihenfolge. Fehlende, doppelte oder '
            . 'fremde ids werden abgewiesen, dann ändert sich nichts. Geerbte Kategorien bleiben vor den eigenen stehen.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'main_group_id' => ['type' => 'integer', 'description' => 'Hauptgruppen-Id.'],
                'ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Kategorie-Ids in Zielreihenfolge.'],
            ],
            'required' => ['main_group_id', 'ids'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $ids = $arguments['ids'] ?? null;
        if (! is_array($ids) || $ids === []) {
            return ToolResult::error('ids muss ein nicht-leeres Array sein.', 'VALIDATION_ERROR');
        }
        $ids = array_values(array_map('intval', $ids));

        try {
            app(VocabularyService::class)->sortiereRezeptKategorien($team, (int) ($arguments['main_group_id'] ?? 0), $ids);
        } catch (GeerbtNurLesenException $e) {
            return ToolResult::error($e->getMessage(), 'ACCESS_DENIED');
        } catch (ModelNotFoundException) {
            return ToolResult::error('Hauptgruppe nicht sichtbar/vorhanden.', 'NOT_FOUND');
        } catch (\RuntimeException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }

        return ToolResult::success(['main_group_id' => (int) $arguments['main_group_id'], 'ids' => $ids]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'vocab', 'taxonomie', 'recipe', 'kategorie', 'reorder', 'write'],
            'read_only' => false, 'idempotent' => true, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['updates'],
            'related_tools' => ['foodalchemist.vocab_recipe_categories.GET', 'foodalchemist.vocab_recipe_categories.PUT'],
            'examples' => ['Ordne die Kategorien der Hauptgruppe 59 als [368, 366, 367].'],
        ];
    }
}
