<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Produktion\ZeitMessungService;

/** Gemessene Zeiten ({@see ZeitMessungService}). */
class ZeitMessungenDeleteTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.zeitmessungen.DELETE';
    }

    public function getDescription(): string
    {
        return 'Eine falsch eingetragene Zeitmessung des eigenen Teams löschen (id aus zeitmessungen.GET). Erfordert confirm=true. Rezepte und übernommene Zeiten bleiben unverändert.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer'],
            'confirm' => ['type' => 'boolean', 'description' => 'Muss true sein'],
        ], 'required' => ['id']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        if (($arguments['confirm'] ?? false) !== true) {
            return ToolResult::error('Löschen erfordert confirm=true (destruktive Aktion).', 'CONFIRM_REQUIRED');
        }

        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $id = (int) ($a['id'] ?? 0);
            if (! \Platform\FoodAlchemist\Models\FoodAlchemistZeitMessung::where('team_id', $team->id)->whereKey($id)->exists()) {
                throw new \RuntimeException('Messung nicht gefunden.');
            }
            app(ZeitMessungService::class)->loeschen($team, $id);

            return ['id' => $id, 'deleted' => true];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(true, ['produktion'], ['Lösche Messung 12 (confirm=true).'], ['foodalchemist.zeitmessungen.POST', 'foodalchemist.zeitmessungen.GET', 'foodalchemist.recipe_steps.GET', 'foodalchemist.recipe_steps.PUT']), [
            'tags' => ['foodalchemist', 'produktion', 'arbeitszeit', 'messung'],
            'risk_level' => 'destructive', 'confirmation_required' => true, 'side_effects' => ['deletes'],
        ]);
    }
}
