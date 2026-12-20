<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Preis\VollkostenVorschauService;

/** VK-Vorschlag auf Vollkosten (20.12.2026): lesende Vorschau, was sich an den Auto-Preisen ändern würde — zur Freigabe vor dem Umschalten. */
class VkVollkostenVorschauTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.vk_vollkosten.VORSCHAU';
    }

    public function getDescription(): string
    {
        return 'Nur lesend: rechnet je Darreichung der Gerichte den VK-Vorschlag auf Vollkosten (HK2 der Darreichung bei 100 Portionen × (1 + Marge) '
            . '× Klassenfaktor, Einweg-Gefäß und -Zubehör separat mit Verpackungszuschlag, Lohn vor Ort nur bei Preisklasse mit Service inklusive) und '
            . 'vergleicht mit dem heutigen VK. Liefert Zähler (geändert, höher, niedriger, Rückfall Basissatz weil Zeiten fehlen, fix), Rückfall-Gründe '
            . 'und die größten Änderungen (alt → neu, Formel). Seitenweise über offset/limit (Standard 300) — für alle Gerichte next_offset folgen. '
            . 'Mit recipe_ids nur diese Gerichte, dann alle Zeilen. Umschalten danach mit team_settings.PUT vk_methode=vollkosten, erst nach Freigabe.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'recipe_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Nur diese Gerichte (Stichprobe).'],
            'offset' => ['type' => 'integer', 'description' => 'Start (Standard 0).'],
            'limit' => ['type' => 'integer', 'description' => 'Darreichungen je Aufruf (Standard 300, max 1000).'],
            'top' => ['type' => 'integer', 'description' => 'Wie viele größte Änderungen (Standard 20).'],
        ]];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }

        return ToolResult::success(app(VollkostenVorschauService::class)->vorschau($team,
            array_values(array_map('intval', (array) ($arguments['recipe_ids'] ?? []))),
            (int) ($arguments['offset'] ?? 0), (int) ($arguments['limit'] ?? 300), (int) ($arguments['top'] ?? 20)) + ['team_id' => $team->id]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'query', 'tags' => ['foodalchemist', 'vk', 'preis', 'vollkosten', 'vorschau'],
            'read_only' => true, 'idempotent' => true, 'risk_level' => 'safe',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db', 'side_effects' => [],
            'related_tools' => ['foodalchemist.team_settings.PUT', 'foodalchemist.vk_aenderungen.GET', 'foodalchemist.verkaufsrezepte.GET'],
            'examples' => ['Welche Auto-Preise ändern sich mit Vollkosten-VK?'],
        ];
    }
}
