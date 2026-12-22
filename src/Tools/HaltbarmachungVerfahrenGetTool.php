<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService;

/**
 * Stufe 4 · Verfahren der Haltbarmachung lesen (Katalog, vererbt über die Team-Kette). Mit `id`: dazu, welche
 * Rezepte und offenen Auftragszeilen an diesem Verfahren hängen (Sicherheitsregel 5).
 */
class HaltbarmachungVerfahrenGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.haltbarmachung_verfahren.GET';
    }

    public function getDescription(): string
    {
        return 'Listet die Verfahren der Haltbarmachung (vakuumiert und nachgegart, tiefgekühlt, Halbkonserve …) mit Lagerart, '
            . 'höchster Lagertemperatur, höchster Haltbarkeit in Tagen, Auftau-Vorlauf, pH-Pflicht und Status (entwurf | freigegeben | gesperrt). '
            . 'Nur freigegebene Verfahren wirken im Produktionsplaner. Mit id: zusätzlich die betroffenen Rezepte und offenen Auftragszeilen. '
            . 'Anlegen/ändern: haltbarmachung_verfahren.POST; an ein Basisrezept hängen: recipe_haltbarmachungen.PUT.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer', 'description' => 'Optional: ein Verfahren mit betroffenen Rezepten und Auftragszeilen'],
        ]];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $svc = app(HaltbarmachungService::class);
        if (isset($arguments['id'])) {
            try {
                return ToolResult::success($svc->betroffene($team, (int) $arguments['id']));
            } catch (\RuntimeException $e) {
                return ToolResult::error($e->getMessage(), 'NOT_FOUND');
            }
        }

        return ToolResult::success([
            'verfahren' => $svc->verfahren($team)->map(fn ($v) => $svc->verfahrenArr($v) + ['eigen' => $v->isOwnedBy($team)])->values()->all(),
            'resthaltbarkeit_puffer_tage' => HaltbarmachungService::RESTHALTBARKEIT_PUFFER_TAGE,
        ]);
    }

    public function getMetadata(): array
    {
        return ['category' => 'query', 'read_only' => true, 'idempotent' => true,
            'risk_level' => 'safe', 'requires_auth' => true, 'requires_team' => true,
            'cost_class' => 'local_db', 'tags' => ['foodalchemist', 'haltbarmachung', 'haltbarkeit', 'produktion', 'vorlauf'],
            'related_tools' => ['foodalchemist.haltbarmachung_verfahren.POST', 'foodalchemist.recipe_haltbarmachungen.PUT']];
    }
}
