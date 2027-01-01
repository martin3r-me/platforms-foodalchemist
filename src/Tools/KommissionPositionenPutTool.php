<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Produktion\KommissionService;

/** Packliste je Veranstaltung ({@see KommissionService}). */
class KommissionPositionenPutTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.kommission_positionen.PUT';
    }

    public function getDescription(): string
    {
        return 'Eine Position ändern. Vor der Freigabe: soll und einheit (z. B. 0,5 Laib statt kg; verbrauch_kg bleibt sichtbar; soll null = wieder berechnet), lieferart (Ausnahme zur Packliste), zone, gestrichen. Nach der Freigabe: gepackt, bei weniger als soll mit fehl_grund; zone nur vor der ersten Messung. Gesperrte Positionen gibt nur ein Mensch in der Oberfläche frei, dafür gibt es kein Werkzeug.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer', 'description' => 'Packliste (kommissionen.GET)'],
            'position_id' => ['type' => 'integer', 'description' => 'positionen[].id'],
            'soll' => ['description' => 'Zahl oder null: Menge in einheit; null = wieder berechnet'],
            'einheit' => ['type' => 'string'],
            'lieferart' => ['enum' => [...array_keys(KommissionService::LIEFERARTEN), null], 'description' => 'null = wie die Packliste'],
            'zone' => ['enum' => [...array_keys(KommissionService::ZONEN), null], 'description' => 'null = wieder abgeleitet'],
            'gestrichen' => ['type' => 'boolean'],
            'gepackt' => ['description' => 'Zahl oder null: tatsächlich gepackte Menge in einheit; null = Haken zurücknehmen'],
            'fehl_grund' => ['type' => 'string'],
        ], 'required' => ['id', 'position_id']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $svc = app(KommissionService::class);
            $id = (int) ($a['id'] ?? 0);
            $svc->positionAendern($team, $id, (int) ($a['position_id'] ?? 0), array_diff_key($a, array_flip(['id', 'position_id'])), $userId);

            return ['packliste' => $svc->zeigen($team, $id)];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(true, ['produktion'], ['Position 40: 64 von 66 Gläsern gepackt, zwei zerbrochen.'], ['foodalchemist.kommissionen.GET', 'foodalchemist.kommissionen.POST', 'foodalchemist.kommissionen.PUT', 'foodalchemist.kommission_positionen.POST', 'foodalchemist.kommission_temperaturen.POST']), [
            'tags' => ['foodalchemist', 'produktion', 'packliste', 'kommissionierung'],
            'side_effects' => ['updates'],
        ]);
    }
}
