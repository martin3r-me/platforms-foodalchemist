<?php

namespace Platform\FoodAlchemist\Tools;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Exceptions\GeerbtNurLesenException;
use Platform\FoodAlchemist\Exceptions\KategorieDubletteException;
use Platform\FoodAlchemist\Services\GpStamm\VocabularyService;

/** Rezept-Kategorie unter einer Hauptgruppe anlegen — Master-Team global, andere Teams team-eigen. */
class VocabRecipeCategoriesPostTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.vocab_recipe_categories.POST';
    }

    public function getDescription(): string
    {
        return 'Legt eine Rezept-Kategorie unter einer Hauptgruppe an (main_group_id, label; optional technik), ans Ende sortiert. Das Master-Team legt unter '
            . 'globalen Hauptgruppen global an, andere Teams nur für sich. Gleicher Name in der Hauptgruppe → DUPLICATE mit der vorhandenen ID.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'main_group_id' => ['type' => 'integer', 'description' => 'Hauptgruppen-Id (vocab_recipe_categories.GET).'],
                'label' => ['type' => 'string', 'description' => 'Anzeigename der Kategorie.'],
                'technik' => ['type' => 'string', 'description' => 'Optional: Technik-Hinweis.'],
            ],
            'required' => ['main_group_id', 'label'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $label = trim((string) ($arguments['label'] ?? ''));
        if ($label === '' || mb_strlen($label) > 255) {
            return ToolResult::error('label ist Pflicht (höchstens 255 Zeichen).', 'VALIDATION_ERROR');
        }

        try {
            $kat = app(VocabularyService::class)->createRecipeCategory($team, (int) ($arguments['main_group_id'] ?? 0),
                ['label' => $label, 'technik' => $arguments['technik'] ?? null]);
        } catch (GeerbtNurLesenException $e) {
            return ToolResult::error($e->getMessage(), 'ACCESS_DENIED');
        } catch (KategorieDubletteException $e) {
            return ToolResult::error($e->getMessage(), 'DUPLICATE');
        } catch (ModelNotFoundException) {
            return ToolResult::error('Hauptgruppe nicht sichtbar/vorhanden.', 'NOT_FOUND');
        } catch (\RuntimeException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }

        return ToolResult::success(['id' => (int) $kat->id, 'main_group_id' => (int) $kat->main_group_id, 'label' => $kat->label,
            'sort_order' => (int) $kat->sort_order, 'global' => $kat->team_id === null]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'vocab', 'taxonomie', 'recipe', 'kategorie', 'write'],
            'read_only' => false, 'idempotent' => false, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['creates'],
            'related_tools' => ['foodalchemist.vocab_recipe_categories.GET', 'foodalchemist.vocab_recipe_categories.PUT', 'foodalchemist.vocab_recipe_categories.REORDER'],
            'examples' => ['Lege unter Hauptgruppe 59 die Kategorie „Salzmischung“ an.'],
        ];
    }
}
