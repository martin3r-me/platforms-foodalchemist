<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItem;
use Platform\FoodAlchemist\Services\Preis\PreisbasisService;
use Platform\FoodAlchemist\Support\MasterTeam;

/**
 * Preisbasis setzen (21.12.2026). Zwei Wege: `id` + `preisbasis` = Entscheidung von Hand an einem Artikel (bleibt bei späteren
 * Importen stehen); `ids` = Bestand aus foodalchemist.preisbasis.PRUEFEN (teil bestand) nach der Erkennungsregel übernehmen.
 * Beides rechnet die Necta-Preise des Artikels in den Preis je Bestelleinheit um (gelieferter Wert bleibt in price_geliefert).
 */
class PreisbasisPutTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.preisbasis.PUT';
    }

    public function getDescription(): string
    {
        return 'Setzt, ob der gelieferte Preis eines Lieferantenartikels je Bestelleinheit oder je Stück gilt. Mit id + preisbasis '
            .'(stueck | bestelleinheit, optional stueck_je_bestelleinheit): Entscheidung von Hand, bleibt bei Importen stehen. Mit ids: '
            .'genau diese Artikel aus der Bestandsliste von foodalchemist.preisbasis.PRUEFEN nach der Erkennungsregel übernehmen. '
            .'Necta-Preise werden danach × Stück je Bestelleinheit in den Kartonpreis umgerechnet; Mindestmenge und Gebinde rechnen weiter mit dem Karton. '
            .'Nur das Besitzer-Team bzw. der Master.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer', 'description' => 'Artikel-Id (Entscheidung von Hand).'],
            'preisbasis' => ['type' => 'string', 'enum' => ['stueck', 'bestelleinheit']],
            'stueck_je_bestelleinheit' => ['type' => 'number', 'minimum' => 1, 'description' => 'Stück je Bestelleinheit; ohne Angabe aus Bezeichnung/Menge.'],
            'ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'maxItems' => 2000, 'description' => 'Bestand nach Regel übernehmen (IDs aus PRUEFEN).'],
        ], 'required' => []];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $svc = app(PreisbasisService::class);
        if (isset($arguments['ids'])) {
            if (! MasterTeam::istMaster($team)) {
                return ToolResult::error('Den Bestand übernimmt nur der Master.', 'FORBIDDEN');
            }
            $ids = array_values(array_unique(array_map('intval', (array) $arguments['ids'])));

            return ToolResult::success($svc->bestand($ids, true, 2000) + ['team_id' => (int) $team->id]);
        }
        $item = FoodAlchemistSupplierItem::visibleToTeam($team)->whereKey((int) ($arguments['id'] ?? 0))->first();
        if ($item === null) {
            return ToolResult::error('Artikel nicht sichtbar/vorhanden.', 'NOT_FOUND');
        }
        if (! $item->isOwnedBy($team) && ! MasterTeam::istMaster($team)) {
            return ToolResult::error('Die Preisbasis pflegt das Besitzer-Team bzw. der Master.', 'FORBIDDEN');
        }
        try {
            $r = $svc->setzen($item, (string) ($arguments['preisbasis'] ?? ''),
                isset($arguments['stueck_je_bestelleinheit']) ? (float) $arguments['stueck_je_bestelleinheit'] : null);
        } catch (\InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }

        return ToolResult::success(['id' => (int) $item->id, 'team_id' => (int) $team->id] + $r);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'preisbasis', 'preis', 'lieferantenartikel', 'write'],
            'read_only' => false, 'idempotent' => true, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['Necta-Preise des Artikels werden in den Preis je Bestelleinheit umgerechnet'],
            'related_tools' => ['foodalchemist.preisbasis.PRUEFEN'],
            'examples' => ['Artikel 401984: Preis gilt je Stück, 48 Stück im Karton.'],
        ];
    }
}
