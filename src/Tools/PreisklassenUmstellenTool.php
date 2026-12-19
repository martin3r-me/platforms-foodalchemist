<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Einstellungen\PreisklassenUmstellungService;
use Platform\FoodAlchemist\Services\PricingCascadeService;

/** Preisklassen neu (19.12.2026): neue Klassen anlegen, alte umhängen und löschen. Ohne anwenden nur Probelauf (Zählung). */
class PreisklassenUmstellenTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.preisklassen.UMSTELLEN';
    }

    public function getDescription(): string
    {
        return 'Stellt die Speisen-Preisklassen um: legt neue Klassen an (code, label, class_factor_pct, service_inkludiert) oder aktualisiert sie, '
            . 'hängt alle Verweise der alten Klassen um (Darreichungen, Gerichte, Speisen-Klassen/-Hauptgruppen, Team-/Betriebs-Standard, Konfigurator; '
            . 'eingefrorene Angebote bleiben) und löscht die alten Klassen (soft). MwSt. und Rundung bleiben an der Klasse; die neue übernimmt sie von '
            . 'ihrer ersten alten Klasse, und wo sich für eine Darreichung die MwSt. ändern würde, wird das bisherige Profil an der Darreichung festgeschrieben. '
            . 'Ohne anwenden=true nur Probelauf mit Anzahl je Mapping. Danach werden die Preise im Hintergrund neu gerechnet. '
            . 'Bedeutung Faktor: 100 % = Vollkosten plus Marge, mehr = bewusster Aufschlag, weniger = bewusster Verzicht.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'neu' => ['type' => 'array', 'description' => 'Neue Klassen: [{code, label, class_factor_pct, service_inkludiert, note?}]', 'items' => ['type' => 'object']],
            'mapping' => ['type' => 'object', 'description' => 'alter Code → neuer Code, z. B. {"MAV": "KOS", "ALC": "RES", "BUF": "STD"}'],
            'alte_loeschen' => ['type' => 'boolean', 'description' => 'Alte Klassen nach dem Umhängen löschen (soft). Standard true.'],
            'anwenden' => ['type' => 'boolean', 'description' => 'true = ausführen; sonst Probelauf.'],
        ], 'required' => ['neu', 'mapping']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $neu = array_values(array_filter((array) ($arguments['neu'] ?? []), 'is_array'));
        foreach ($neu as $n) {
            if (trim((string) ($n['code'] ?? '')) === '' || trim((string) ($n['label'] ?? '')) === '' || ! is_numeric($n['class_factor_pct'] ?? null) || (float) $n['class_factor_pct'] <= 0) {
                return ToolResult::error('Jede neue Klasse braucht code, label und class_factor_pct > 0.', 'VALIDATION_ERROR');
            }
        }
        $mapping = array_map('strval', (array) ($arguments['mapping'] ?? []));
        $anwenden = (bool) ($arguments['anwenden'] ?? false);
        try {
            $bericht = app(PreisklassenUmstellungService::class)->umstellen($team, array_map(fn ($n) => [
                'code' => (string) $n['code'], 'label' => (string) $n['label'], 'class_factor_pct' => (float) $n['class_factor_pct'],
                'service_inkludiert' => filter_var($n['service_inkludiert'] ?? false, FILTER_VALIDATE_BOOLEAN), 'note' => $n['note'] ?? null,
            ], $neu), $mapping, $anwenden, (bool) ($arguments['alte_loeschen'] ?? true));
        } catch (\InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }
        if ($anwenden) {
            $teamId = $team->id;
            dispatch(fn () => app(PricingCascadeService::class)->recomputeTeam(\Platform\Core\Models\Team::findOrFail($teamId)))->afterResponse();
            $bericht['preise_werden_neu_gerechnet'] = true;
        }

        return ToolResult::success($bericht);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'einstellungen', 'preisklassen', 'aufschlagsklassen', 'umstellen'],
            'read_only' => false, 'idempotent' => true, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['updates', 'deletes'],
            'related_tools' => ['foodalchemist.einstellungs_listen.GET'],
            'examples' => ['Preisklassen auf Kostendeckend/Standard/Premium/Restaurant umstellen (erst Probelauf)'],
        ];
    }
}
