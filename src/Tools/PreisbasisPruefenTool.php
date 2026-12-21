<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Preis\PreisbasisService;

/** Preisbasis „je Stück“ prüfen (21.12.2026): Ausreißer unter X % des GP-Durchschnitts und Bestand der Erkennungsregel, nur lesend. */
class PreisbasisPruefenTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.preisbasis.PRUEFEN';
    }

    public function getDescription(): string
    {
        return 'Prüft die Preisbasis der Lieferantenartikel, nur lesend. ausreisser: lieferbare Artikel mit aktivem Preis, deren Preis je '
            .'Basis-Einheit (€/kg, €/l, €/Stk) unter schwelle_pct (Standard 10) % des Durchschnitts der übrigen Artikel desselben '
            .'Grundprodukts liegt — typisch ein Stückpreis, der als Kartonpreis gelesen wird. bestand: Artikel, bei denen die Regel '
            .'„Bezeichnung endet auf , ST (85 GR) und die Menge beschreibt mehrere Stück“ greift, die Preisbasis aber noch nicht gesetzt ist '
            .'(mit IDs für foodalchemist.preisbasis.PUT).';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'schwelle_pct' => ['type' => 'number', 'minimum' => 0.1, 'maximum' => 100, 'default' => 10, 'description' => 'Grenze in % des GP-Durchschnitts.'],
            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 1000, 'default' => 100, 'description' => 'Höchstzahl Zeilen je Liste.'],
            'teil' => ['type' => 'string', 'enum' => ['beide', 'ausreisser', 'bestand'], 'default' => 'beide'],
        ], 'required' => []];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $teil = (string) ($arguments['teil'] ?? 'beide');
        $limit = min(1000, max(1, (int) ($arguments['limit'] ?? 100)));
        $svc = app(PreisbasisService::class);
        $out = [];
        if ($teil !== 'bestand') {
            $out['ausreisser'] = $svc->pruefen($team, ((float) ($arguments['schwelle_pct'] ?? 10)) / 100, $limit);
        }
        if ($teil !== 'ausreisser') {
            $out['bestand'] = $svc->bestand(null, false, $limit);
        }

        return ToolResult::success($out);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'query',
            'tags' => ['foodalchemist', 'preisbasis', 'preis', 'lieferantenartikel', 'pruefung', 'read'],
            'read_only' => true, 'idempotent' => true, 'risk_level' => 'safe',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => [],
            'related_tools' => ['foodalchemist.preisbasis.PUT'],
            'examples' => ['Wie viele Artikel liegen unter 10 % ihres Grundprodukt-Durchschnitts?'],
        ];
    }
}
