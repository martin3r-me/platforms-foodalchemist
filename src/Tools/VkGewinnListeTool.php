<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Preis\GewinnListeService;

/** Übersicht „Preise gegen Vollkosten“: Gewinn je Darreichung, v. a. welche Festpreise unter Ziel oder im Verlust liegen. */
class VkGewinnListeTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.vk_gewinn.LISTE';
    }

    public function getDescription(): string
    {
        return 'Nur lesend: Preise gegen Vollkosten je Darreichung (Gerichte) — Gericht, Form, Preismodus (fixed/auto), VK netto, Vollkosten, '
            . 'Gewinn nach Vollkosten in € und % vom VK, Ampel (gruen ab Ziel-Gewinn, gelb, rot unter „Gewinn rot unter“; offen = keine Vollkosten mit Grund; ohne_vk), '
            . 'Abstand zum Ziel in € und VK für das Ziel. Sortiert nach Gewinn % aufsteigend (schwächste zuerst). Zähler je Ampel getrennt nach fixed/auto. '
            . 'Beispiel: {preis_modus:"fixed", ampel:"rot"} = alle Festpreise im Verlust. Ändert keine Preise; Ziel/Grenze in team_settings.PUT (ziel_db_pct, min_margin_pct).';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'preis_modus' => ['type' => 'string', 'enum' => ['fixed', 'auto', 'alle'], 'description' => 'fixed = Festpreise, auto = gerechnete, alle (Standard)'],
            'ampel' => ['type' => 'string', 'enum' => ['rot', 'gelb', 'gruen', 'offen', 'ohne_vk'], 'description' => 'Nur diese Ampel'],
            'recipe_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Nur diese Gerichte'],
            'offset' => ['type' => 'integer', 'description' => 'Ab Zeile (Standard 0)'],
            'limit' => ['type' => 'integer', 'description' => 'Höchstens (Standard 100, max 2000)'],
        ]];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $modus = (string) ($arguments['preis_modus'] ?? 'alle');
        if (! in_array($modus, ['fixed', 'auto', 'alle'], true)) {
            return ToolResult::error('preis_modus muss fixed, auto oder alle sein.', 'VALIDATION_ERROR');
        }
        $ampel = isset($arguments['ampel']) && $arguments['ampel'] !== '' ? (string) $arguments['ampel'] : null;
        if ($ampel !== null && ! in_array($ampel, ['rot', 'gelb', 'gruen', 'offen', 'ohne_vk'], true)) {
            return ToolResult::error('ampel muss rot, gelb, gruen, offen oder ohne_vk sein.', 'VALIDATION_ERROR');
        }

        return ToolResult::success(app(GewinnListeService::class)->liste($team, $modus, $ampel,
            array_values(array_map('intval', (array) ($arguments['recipe_ids'] ?? []))),
            (int) ($arguments['offset'] ?? 0), (int) ($arguments['limit'] ?? 100)) + ['team_id' => $team->id]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'query', 'tags' => ['foodalchemist', 'vk', 'preis', 'gewinn', 'vollkosten', 'festpreis'],
            'read_only' => true, 'idempotent' => true, 'risk_level' => 'safe',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db', 'side_effects' => [],
            'related_tools' => ['foodalchemist.vk_vollkosten.VORSCHAU', 'foodalchemist.vk_aenderungen.GET', 'foodalchemist.team_settings.PUT'],
            'examples' => ['Welche Festpreise liegen im Verlust? {preis_modus:"fixed", ampel:"rot"}'],
        ];
    }
}
