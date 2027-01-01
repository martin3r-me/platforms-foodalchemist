<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Produktion\KommissionService;

/** Packliste je Veranstaltung ({@see KommissionService}). */
class KommissionTemperaturenPostTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.kommission_temperaturen.POST';
    }

    public function getDescription(): string
    {
        return 'Eine von einem Menschen gemessene Temperatur zu einer Position speichern. Nie schätzen oder erfinden. Geprüft wird gegen die Hygieneregel der Zone (heiß, gekühlt); außerhalb wird die Position gesperrt, und nur ein Mensch hebt das in der Oberfläche auf. Tiefgekühlt: nur notiert, es gibt noch keine Regel. Messungen lassen sich nicht ändern oder löschen.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer', 'description' => 'Packliste (kommissionen.GET)'],
            'position_id' => ['type' => 'integer', 'description' => 'positionen[].id'],
            'temperatur_c' => ['type' => 'number'],
            'gemessen_von' => ['type' => 'string', 'description' => 'Name der Person, die gemessen hat'],
            'gemessen_um' => ['type' => 'string', 'description' => 'Datum und Uhrzeit, Standard jetzt'],
            'moment' => ['type' => 'string', 'enum' => array_keys(KommissionService::MOMENTE), 'description' => 'Standard packen'],
        ], 'required' => ['id', 'position_id', 'temperatur_c', 'gemessen_von']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $svc = app(KommissionService::class);
            $id = (int) ($a['id'] ?? 0);
            $svc->temperatur($team, $id, (int) ($a['position_id'] ?? 0), $a, $userId);

            return ['packliste' => $svc->zeigen($team, $id)];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(true, ['produktion'], ['Ragout auf Packliste 12: 68 Grad beim Verladen, gemessen von Lea.'], ['foodalchemist.kommissionen.GET', 'foodalchemist.kommissionen.POST', 'foodalchemist.kommissionen.PUT', 'foodalchemist.kommission_positionen.POST', 'foodalchemist.kommission_positionen.PUT']), [
            'tags' => ['foodalchemist', 'produktion', 'packliste', 'kommissionierung'],
            'side_effects' => ['creates'],
        ]);
    }
}
