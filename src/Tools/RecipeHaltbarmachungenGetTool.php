<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService;

/** Stufe 4 · Haltbarmachungen eines Basisrezepts mit Haltbarkeit, möglichem Vorlauf und Nutzbarkeit. */
class RecipeHaltbarmachungenGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.recipe_haltbarmachungen.GET';
    }

    public function getDescription(): string
    {
        return 'Liest die Haltbarmachungen eines Basisrezepts: Verfahren, Haltbarkeit (eigene und wirksame), möglicher Vorlauf im '
            . 'Produktionsplaner (Haltbarkeit minus 1 Tag Rest), Zusatzzeit je Ansatz, pH-Messung und ob die Variante nutzbar ist (mit Grund). '
            . 'Ohne Variante plant das Rezept wie bisher mit max_vorlauf_tage.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => ['recipe_id' => ['type' => 'integer']], 'required' => ['recipe_id']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        try {
            $liste = app(HaltbarmachungService::class)->variantenFuerRezept($team, (int) ($arguments['recipe_id'] ?? 0));
        } catch (\RuntimeException $e) {
            return ToolResult::error($e->getMessage(), 'NOT_FOUND');
        }

        return ToolResult::success(['recipe_id' => (int) $arguments['recipe_id'], 'haltbarmachungen' => $liste]);
    }

    public function getMetadata(): array
    {
        return ['category' => 'query', 'read_only' => true, 'idempotent' => true,
            'risk_level' => 'safe', 'requires_auth' => true, 'requires_team' => true,
            'cost_class' => 'local_db', 'tags' => ['foodalchemist', 'haltbarmachung', 'rezept', 'vorlauf'],
            'related_tools' => ['foodalchemist.recipe_haltbarmachungen.PUT', 'foodalchemist.haltbarmachung_verfahren.GET']];
    }
}
