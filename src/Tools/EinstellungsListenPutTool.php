<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Einstellungen\EinstellungsListenService;

/** Einstellungen per MCP (17.12.2026): Eintrag ändern. Schreibt über denselben Service wie die Einstellungsseite. */
class EinstellungsListenPutTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.einstellungs_listen.PUT';
    }

    public function getDescription(): string
    {
        return 'Ändert einen eigenen Eintrag einer Einstellungsliste (liste, id, felder); nur die genannten Felder ändern sich. Geerbte oder globale Einträge sind nur lesbar (ACCESS_DENIED). Für Koch-Equipment, Regenerations-Geräte, Servier-Vehikel und Konzept-Merkmale gibt es kein Ändern, auch nicht in der Oberfläche: neu anlegen und den alten deaktivieren.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => ['liste' => ['type' => 'string', 'description' => 'Schlüssel der Liste, z. B. equipment, behaelter, preisklassen, schreibstile (alle: GET ohne liste).'], 'id' => ['type' => 'integer', 'description' => 'Id des Eintrags (aus GET).'], 'felder' => ['type' => 'object', 'description' => 'Felder des Eintrags; welche, zeigt GET ohne liste.']], 'required' => ['liste', 'id', 'felder']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $svc = app(EinstellungsListenService::class);
        try {
            return ToolResult::success($svc->aendern($team, (string) ($arguments['liste'] ?? ''), (int) ($arguments['id'] ?? 0), (array) ($arguments['felder'] ?? [])));
        } catch (\Platform\FoodAlchemist\Exceptions\GeerbtNurLesenException $e) {
            return ToolResult::error($e->getMessage(), 'ACCESS_DENIED');
        } catch (\Platform\FoodAlchemist\Exceptions\NichtGefundenException|\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ToolResult::error($e->getMessage() ?: 'Diesen Eintrag gibt es nicht.', 'NOT_FOUND');
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'einstellungen', 'einstellungs_listen', 'vocab', 'write'],
            'read_only' => false, 'idempotent' => true, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['updates'],
            'related_tools' => ['foodalchemist.einstellungs_listen.GET', 'foodalchemist.einstellungs_listen.POST', 'foodalchemist.einstellungs_listen.PUT', 'foodalchemist.einstellungs_listen.TOGGLE'],
            'examples' => ['Setze den Stundensatz der Küchenrolle Koch auf 42 €.'],
        ];
    }
}
