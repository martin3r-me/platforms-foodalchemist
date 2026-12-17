<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Einstellungen\EinstellungsListenService;

/** Einstellungen per MCP (17.12.2026): Eintrag anlegen. Schreibt über denselben Service wie die Einstellungsseite. */
class EinstellungsListenPostTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.einstellungs_listen.POST';
    }

    public function getDescription(): string
    {
        return 'Legt einen Eintrag in einer Einstellungsliste an (liste, felder) — mit denselben Regeln wie die Einstellungsseite: Pflichtfelder, keine Dubletten im sichtbaren Bestand, der Eintrag gehört dem aktiven Team. Beispiel Koch-Equipment: felder {name, group_name}. Die Standardausstattung setzt dieses Werkzeug nicht (dafür equipment_standard.PUT).';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => ['liste' => ['type' => 'string', 'description' => 'Schlüssel der Liste, z. B. equipment, behaelter, preisklassen, schreibstile (alle: GET ohne liste).'], 'felder' => ['type' => 'object', 'description' => 'Felder des Eintrags; welche, zeigt GET ohne liste.']], 'required' => ['liste', 'felder']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $svc = app(EinstellungsListenService::class);
        try {
            return ToolResult::success($svc->anlegen($team, (string) ($arguments['liste'] ?? ''), (array) ($arguments['felder'] ?? [])));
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
            'read_only' => false, 'idempotent' => false, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['creates'],
            'related_tools' => ['foodalchemist.einstellungs_listen.GET', 'foodalchemist.einstellungs_listen.POST', 'foodalchemist.einstellungs_listen.PUT', 'foodalchemist.einstellungs_listen.TOGGLE'],
            'examples' => ['Lege das Koch-Equipment „Pacojet“ im Bereich Geräte an.'],
        ];
    }
}
