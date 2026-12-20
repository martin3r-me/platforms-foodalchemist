<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Preis\VollkostenVorschauService;

/** Preisänderungs-Protokoll der Darreichungen lesen (alt → neu je Neuberechnung), z. B. Vorher/Nachher einer Umstellung. */
class VkAenderungenGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.vk_aenderungen.GET';
    }

    public function getDescription(): string
    {
        return 'Nur lesend: Preisänderungs-Protokoll der Darreichungen (Gerichte), neueste zuerst — je Neuberechnung mit geändertem VK eine Zeile '
            . 'mit Zeit, Gericht, Form, VK alt → neu (netto), Preismodus und Quelle. Filter: seit/bis (Datum oder Datum Uhrzeit), recipe_id, limit (Standard 200).';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'seit' => ['type' => 'string', 'description' => 'Ab, z. B. 2026-12-19 23:00'],
            'bis' => ['type' => 'string', 'description' => 'Bis'],
            'recipe_id' => ['type' => 'integer', 'description' => 'Nur dieses Gericht'],
            'limit' => ['type' => 'integer', 'description' => 'Höchstens (Standard 200, max 2000)'],
        ]];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }

        return ToolResult::success(app(VollkostenVorschauService::class)->aenderungen($team, $arguments['seit'] ?? null, $arguments['bis'] ?? null,
            isset($arguments['recipe_id']) ? (int) $arguments['recipe_id'] : null, (int) ($arguments['limit'] ?? 200)) + ['team_id' => $team->id]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'query', 'tags' => ['foodalchemist', 'vk', 'preis', 'historie', 'protokoll'],
            'read_only' => true, 'idempotent' => true, 'risk_level' => 'safe',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db', 'side_effects' => [],
            'related_tools' => ['foodalchemist.vk_vollkosten.VORSCHAU', 'foodalchemist.verkaufsrezepte.GET'],
            'examples' => ['Vorher/Nachher-Preise der Preisklassen-Umstellung vom 19.12.'],
        ];
    }
}
