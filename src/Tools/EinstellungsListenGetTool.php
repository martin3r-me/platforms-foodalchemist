<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Einstellungen\EinstellungsListenService;

/** Einstellungen per MCP (17.12.2026): Listen und ihre Einträge lesen. Schreibt über denselben Service wie die Einstellungsseite. */
class EinstellungsListenGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.einstellungs_listen.GET';
    }

    public function getDescription(): string
    {
        return 'Liest die einfachen Listen aus den Einstellungen. Ohne liste: welche Listen es gibt, mit ihren Feldern und ob Ändern geht. Mit liste: alle für das Team sichtbaren Einträge (id, name, gruppe, aktiv, eigen), auch inaktive; Küchenrollen zusätzlich satz (€/Std ohne Lohnnebenkosten, fehlt = Team-Satz), Gerätetypen zuschlag_rolle_id. Listen: Koch-Equipment, Behälter, Regenerations-Geräte, Servier-Vehikel, Preisklassen, Leistungskategorien, Schreibstile, Küchenrollen, Wissens-Kategorien, Konzept-Merkmale (Einsatzmomente, Eventtypen, Saisons, Servierformen, Service-Arten, Zielgruppen).';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => ['liste' => ['type' => 'string', 'description' => 'Schlüssel der Liste, z. B. equipment, behaelter, preisklassen, schreibstile (alle: GET ohne liste).']], 'required' => []];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $svc = app(EinstellungsListenService::class);
        try {
            $liste = trim((string) ($arguments['liste'] ?? ''));

            return ToolResult::success($liste === ''
                ? ['listen' => $svc->listen(), 'hinweis' => 'Mit liste die Einträge lesen; anlegen POST, ändern PUT, aktiv/inaktiv TOGGLE. Gelöscht wird per MCP nie.']
                : ['liste' => $liste, 'eintraege' => $svc->zeilen($team, $liste)]);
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
            'category' => 'query',
            'tags' => ['foodalchemist', 'einstellungen', 'einstellungs_listen', 'vocab', 'read'],
            'read_only' => true, 'idempotent' => true, 'risk_level' => 'read',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => [],
            'related_tools' => ['foodalchemist.einstellungs_listen.GET', 'foodalchemist.einstellungs_listen.POST', 'foodalchemist.einstellungs_listen.PUT', 'foodalchemist.einstellungs_listen.TOGGLE'],
            'examples' => ['Welches Koch-Equipment gibt es?', 'Welche Einstellungslisten kann ich per MCP pflegen?'],
        ];
    }
}
