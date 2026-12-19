<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;

class ProductionStationsGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.production_stations.GET';
    }

    public function getDescription(): string
    {
        return 'Listet sichtbare aktive Küchenposten mit Besetzung [{rolle, anzahl, satz}] und mischsatz (€/Std ohne Lohnnebenkosten; damit rechnen Kalkulation und produktionszeit.PREVIEW im Modus lohnquelle=station_roles), standard_rolle_id (mit ist_sammelposten: Pass ohne eigenes Personal) und die Team-Vorgabe "Posten für Gerichte" (gerichte_station_id). '
            .'Die id kann über recipes.PUT als default_station_id am Rezept gesetzt werden; Sammelposten-Flag über production_stations.PUT, die Vorgabe über team_settings.PUT.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        // 19.12.2026: Besetzung (Rolle, Anzahl) und Mischsatz je Posten — derselbe Satz, mit dem Kalkulation und Vorschau rechnen
        $flat = app(\Platform\FoodAlchemist\Services\TeamSettingsService::class)->stundensatz($team);
        $rollen = \Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole::visibleToTeam($team)->get(['id', 'name', 'stundensatz_eur'])->keyBy('id');
        $besetzung = function ($p) use ($rollen, $flat) {
            $zeilen = [];
            foreach ($p->besetzung ?? [] as $rid => $n) {
                if ((int) $n > 0) {
                    $r = $rollen->get((int) $rid);
                    $zeilen[] = ['rolle_id' => (int) $rid, 'rolle' => $r?->name, 'anzahl' => (int) $n,
                        'satz' => (float) ($r?->stundensatz_eur ?? $flat)];
                }
            }
            $koepfe = array_sum(array_column($zeilen, 'anzahl'));

            return ['besetzung' => $zeilen,
                'mischsatz' => $koepfe > 0 ? round(array_sum(array_map(fn ($z) => $z['anzahl'] * $z['satz'], $zeilen)) / $koepfe, 2) : null];
        };

        return ToolResult::success([
            'lohnquelle' => app(\Platform\FoodAlchemist\Services\TeamSettingsService::class)->laborCostSource($team),   // station_roles: Mischsatz zählt
            'stundensatz_team' => $flat,
            'posten' => FoodAlchemistProductionStation::visibleToTeam($team)
                ->where('is_inactive', false)->orderBy('sort_order')->orderBy('name')
                ->get(['id', 'name', 'slug', 'group_name', 'ist_sammelposten', 'standard_rolle_id', 'besetzung'])
                ->map(fn ($p) => ['id' => (int) $p->id, 'name' => $p->name, 'slug' => $p->slug, 'group_name' => $p->group_name, 'ist_sammelposten' => (bool) $p->ist_sammelposten,
                    'standard_rolle_id' => $p->standard_rolle_id] + $besetzung($p))->all(),
            'gerichte_station_id' => app(\Platform\FoodAlchemist\Services\TeamSettingsService::class)->gerichtePostenId($team),   // Spec 83 B2: Team-Vorgabe (Pass)
        ]);
    }

    public function getMetadata(): array
    {
        return ['category' => 'query', 'read_only' => true, 'idempotent' => true,
            'risk_level' => 'safe', 'requires_auth' => true, 'requires_team' => true,
            'cost_class' => 'local_db', 'tags' => ['foodalchemist', 'posten', 'produktion'],
            'related_tools' => ['foodalchemist.recipes.PUT']];
    }
}
