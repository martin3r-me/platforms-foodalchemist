<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Produktion\EquipmentStandardService;

/** Spec 82 §6 · Standardausstattung im Equipment-Vokabular setzen (nur Plattform-Admin), mit Trockenlauf als Standard. */
class EquipmentStandardPutTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.equipment_standard.PUT';
    }

    public function getDescription(): string
    {
        return 'Setzt das Flag Standardausstattung am Equipment-Vokabular (nur Gerätetypen, nie Größen-Varianten). Ohne liste: die bestätigte Liste '
            .'(Grundgeräte wie Topf, Pfanne, Stabmixer, Küchenmaschine / Planetenrührwerk plus Handwerkzeug wie Kochmesser, Schneebesen, Küchenwaage, Schüssel, Gastronorm-Behälter). '
            .'liste = IDs oder Namen; modus ersetzen (Standard: die Liste IST die Standardausstattung, alle anderen aus) | hinzufuegen | entfernen. Inaktive Einträge (Dubletten) werden nie Standard. '
            .'Standardausstattung gilt in jedem Teamprofil als vorhanden, solange ein Team sie nicht ausdrücklich als fehlend markiert. '
            .'dry_run ist STANDARD (true): zeigt nur neu gesetzt, schon gesetzt, zurückgesetzt, nicht gefunden. Mit dry_run=false wird wirklich geschrieben und protokolliert (idempotent). '
            .'Nur Plattform-Admin, sonst FORBIDDEN. Das Vokabular gilt plattformweit.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'dry_run' => ['type' => 'boolean', 'description' => 'Standard true (nur anzeigen).'],
            'liste' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'IDs oder Namen der Gerätetypen; leer = bestätigte Standardliste'],
            'modus' => ['type' => 'string', 'enum' => EquipmentStandardService::MODI, 'description' => 'ersetzen (Standard) | hinzufuegen | entfernen'],
        ]];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team) use ($arguments, $context) {
            $svc = app(EquipmentStandardService::class);
            $dry = (bool) ($arguments['dry_run'] ?? true);
            $liste = is_array($arguments['liste'] ?? null) && $arguments['liste'] !== [] ? array_values($arguments['liste']) : null;
            $modus = (string) ($arguments['modus'] ?? 'ersetzen');
            if ($liste === null && $modus !== 'ersetzen') {
                throw new \RuntimeException('modus hinzufuegen/entfernen braucht eine liste.');
            }
            if ($dry) {
                $svc->nurPlattformAdminOeffentlich($context->user, 'Standardausstattung einsehen');

                return $svc->setzen(true, $liste, $modus);
            }

            return $svc->schreiben($context->user, $liste, $modus) + ['hinweis' => 'Geschrieben und protokolliert.'];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(true, ['equipment_standard'], ['Welche Geräte würden zur Standardausstattung?'], ['foodalchemist.team_profile.GET']), [
            'tags' => ['foodalchemist', 'equipment_standard', 'plattform', 'write'],
        ]);
    }
}
