<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Preis\PackzeitPreisVorschauService;

/** Was ändert eine Packzeit an den Preisen? ({@see PackzeitPreisVorschauService}). Nur lesen. */
class PackzeitPreisePreviewTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.packzeit_preise.PREVIEW';
    }

    public function getDescription(): string
    {
        return 'Preisvorschau zur Packzeit (nur lesen, VOR dem Eintragen): zeigt je Gericht Packzeit, Packlohn je Portion, Vollkosten und automatischen '
            .'Preis heute und neu, wenn die Standard-Darreichung eine Packzeit bekäme. Gerichte im Glas rechnen sekunden_je_glas, alle anderen '
            .'minuten_je_behaelter × Transportbehälter der Komponenten (sonst Abfüllbehälter). Feste Preise ändern sich nicht. Bezugsmenge 100 '
            .'Portionen, Stundensatz des Teams (Postensätze können leicht abweichen). Eintragen danach mit recipe_darreichung.PUT (arbeitszeiten, '
            .'use_case packen; die bisherigen Zeilen mitschicken, die Liste ersetzt alles). Viele Gerichte: limit und offset.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'minuten_je_behaelter' => ['type' => 'number', 'description' => 'Angenommene Packzeit je Transportbehälter in Minuten'],
            'sekunden_je_glas' => ['type' => 'number', 'description' => 'Angenommene Packzeit je Glas in Sekunden'],
            'concept_id' => ['type' => 'integer', 'description' => 'Optional: nur Gerichte dieses Konzepts'],
            'recipe_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Optional: nur diese Gerichte'],
            'limit' => ['type' => 'integer', 'description' => '1–50 (Standard 25)'],
            'offset' => ['type' => 'integer'],
        ], 'required' => ['minuten_je_behaelter', 'sekunden_je_glas']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team) use ($arguments) {
            foreach (['minuten_je_behaelter', 'sekunden_je_glas'] as $f) {
                if (! is_numeric($arguments[$f] ?? null)) {
                    throw new \RuntimeException("{$f} fehlt (Zahl ≥ 0).");
                }
            }

            return app(PackzeitPreisVorschauService::class)->vorschau($team, (float) $arguments['minuten_je_behaelter'], (float) $arguments['sekunden_je_glas'],
                ZeitenLueckenGetTool::rezeptIds($team, $arguments), min(50, max(1, (int) ($arguments['limit'] ?? 25))), max(0, (int) ($arguments['offset'] ?? 0)));
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(false, ['preis'], ['Was ändert sich am Preis, wenn wir 3 Minuten je Behälter fürs Packen rechnen?'],
            ['foodalchemist.recipe_darreichung.PUT', 'foodalchemist.zeiten_luecken.GET', 'foodalchemist.kalkulation.GET']), [
            'tags' => ['foodalchemist', 'preis', 'packen', 'vollkosten', 'arbeitszeit'],
        ]);
    }
}
