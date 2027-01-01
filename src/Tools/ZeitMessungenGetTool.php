<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Produktion\ZeitMessungService;

/** Gemessene Zeiten ({@see ZeitMessungService}). */
class ZeitMessungenGetTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.zeitmessungen.GET';
    }

    public function getDescription(): string
    {
        return 'Gemessene Zeiten eines Rezepts (nur lesen): messungen, auswertung je Schritt bzw. Tätigkeit (Median in Minuten) und durchlauf aus Produktionsaufträgen. Ab '.ZeitMessungService::AB_MESSUNGEN.' Messungen derselben Einheit steht in auswertung ein vorschlag; er ändert nichts von selbst. Übernehmen nach Freigabe: recipe_steps.PUT mit zeiten und zeit_quelle=gemessen. durchlauf ist Start bis fertig samt Pausen, keine Arbeitszeit.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'recipe_id' => ['type' => 'integer'],
        ], 'required' => ['recipe_id']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $id = (int) ($a['recipe_id'] ?? 0);
            FoodAlchemistRecipe::visibleToTeam($team)->findOr($id, ['id'], fn () => throw new \RuntimeException('Rezept nicht sichtbar oder nicht vorhanden.'));
            $svc = app(ZeitMessungService::class);

            return ['recipe_id' => $id, 'messungen' => $svc->liste($team, $id)->map(fn ($m) => ZeitMessungenPostTool::zeile($m))->all(),
                'auswertung' => $svc->auswertung($team, $id), 'durchlauf' => $svc->durchlauf($team, $id)];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(false, ['produktion'], ['Welche Zeiten haben wir an der Currysauce gemessen?'], ['foodalchemist.zeitmessungen.DELETE', 'foodalchemist.zeitmessungen.POST', 'foodalchemist.recipe_steps.GET', 'foodalchemist.recipe_steps.PUT']), [
            'tags' => ['foodalchemist', 'produktion', 'arbeitszeit', 'messung'],
        ]);
    }
}
