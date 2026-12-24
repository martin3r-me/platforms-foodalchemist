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

/** Rezept-Kategorie umbenennen oder umsortieren — nur eigene, das Master-Team auch globale. */
class VocabRecipeCategoriesPutTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.vocab_recipe_categories.PUT';
    }

    public function getDescription(): string
    {
        return 'Ändert eine Rezept-Kategorie (felder: label, technik, sort_order); nicht genannte Felder bleiben. Nur eigene Kategorien, das Master-Team auch '
            . 'globale, sonst ACCESS_DENIED. Rezepte behalten ihre Zuordnung. Mehrere sortieren: vocab_recipe_categories.REORDER.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer', 'description' => 'Kategorie-Id.'],
                'felder' => ['type' => 'object', 'description' => 'label, technik, sort_order.'],
            ],
            'required' => ['id', 'felder'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $felder = $arguments['felder'] ?? null;
        $in = is_array($felder) ? array_intersect_key($felder, array_flip(['label', 'technik', 'sort_order'])) : [];
        if ($in === []) {
            return ToolResult::error('felder braucht mindestens eines von: label, technik, sort_order.', 'VALIDATION_ERROR');
        }
        if (array_key_exists('label', $in) && (! is_string($in['label']) || trim($in['label']) === '' || mb_strlen(trim($in['label'])) > 255)) {
            return ToolResult::error('label darf nicht leer sein (höchstens 255 Zeichen).', 'VALIDATION_ERROR');
        }
        if (array_key_exists('sort_order', $in) && (! is_numeric($in['sort_order']) || (int) $in['sort_order'] < 0)) {
            return ToolResult::error('sort_order: ganze Zahl ab 0.', 'VALIDATION_ERROR');
        }

        try {
            $kat = app(VocabularyService::class)->updateRecipeCategory($team, (int) ($arguments['id'] ?? 0), $in);
        } catch (GeerbtNurLesenException $e) {
            return ToolResult::error($e->getMessage(), 'ACCESS_DENIED');
        } catch (KategorieDubletteException $e) {
            return ToolResult::error($e->getMessage(), 'DUPLICATE');
        } catch (ModelNotFoundException) {
            return ToolResult::error('Kategorie nicht sichtbar/vorhanden.', 'NOT_FOUND');
        } catch (\RuntimeException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }

        return ToolResult::success(['id' => (int) $kat->id, 'label' => $kat->label, 'sort_order' => (int) $kat->sort_order, 'updated' => array_keys($in)]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'vocab', 'taxonomie', 'recipe', 'kategorie', 'write'],
            'read_only' => false, 'idempotent' => true, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['updates'],
            'related_tools' => ['foodalchemist.vocab_recipe_categories.GET', 'foodalchemist.vocab_recipe_categories.REORDER'],
            'examples' => ['Benenne Rezept-Kategorie 368 um.'],
        ];
    }
}
