<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Produktion\KommissionService;

/** Packliste je Veranstaltung ({@see KommissionService}). */
class KommissionPositionenPostTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.kommission_positionen.POST';
    }

    public function getDescription(): string
    {
        return 'Position von Hand auf die Packliste setzen: equipment (equipment_id aus dem Gerätepark), geschirr (gp_id eines Non-Food-Grundprodukts), grundprodukt (gp_id, Lebensmittel, z. B. Brot; nach der Freigabe mit zone) oder frei (name, kein Lebensmittel). Nach der Freigabe zählt sie als Nachtrag.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer', 'description' => 'Packliste (kommissionen.GET)'],
            'art' => ['type' => 'string', 'enum' => ['equipment', 'geschirr', 'grundprodukt', 'frei']],
            'equipment_id' => ['type' => 'integer'],
            'gp_id' => ['type' => 'integer'],
            'name' => ['type' => 'string'],
            'soll' => ['type' => 'number', 'description' => 'Menge, > 0'],
            'einheit' => ['type' => 'string', 'description' => 'Standard Stück, bei grundprodukt kg'],
            'zone' => ['type' => 'string', 'enum' => array_keys(KommissionService::ZONEN)],
        ], 'required' => ['id', 'art', 'soll']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $svc = app(KommissionService::class);
            $id = (int) ($a['id'] ?? 0);
            $svc->positionHinzu($team, $id, $a, $userId);

            return ['packliste' => $svc->zeigen($team, $id)];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(true, ['produktion'], ['Zwei Chafing Dishes auf die Packliste 12.'], ['foodalchemist.kommissionen.GET', 'foodalchemist.kommissionen.POST', 'foodalchemist.kommissionen.PUT', 'foodalchemist.kommission_positionen.PUT', 'foodalchemist.kommission_temperaturen.POST']), [
            'tags' => ['foodalchemist', 'produktion', 'packliste', 'kommissionierung'],
            'side_effects' => ['creates'],
        ]);
    }
}
