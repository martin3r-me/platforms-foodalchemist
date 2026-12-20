<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * Phase C: Team-Einstellungen lesen — die fürs LLM relevanten Rahmenparameter.
 *
 * Schreiben der Skalar-Config läuft über `team_settings.PUT` (MCP-Steuerbarkeit Phase 0).
 * Vokabular/Taxonomie werden weiterhin nur von Menschen in der UI angelegt/gelöscht.
 */
class SettingsGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.settings.GET';
    }

    public function getDescription(): string
    {
        return 'Liefert die Team-Einstellungen (read-only): KI aktiv, Küchen-Typ, Lead-LA-Strategie '
            . '(gesamt + pro Warengruppe), Garverlust-Default. Rahmen für alle Kalkulations- und Rezept-Aufgaben.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => new \stdClass()];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $svc = app(TeamSettingsService::class);

        return ToolResult::success([
            'ai_active' => $svc->kiAktiv($team),
            'kitchen_type' => $svc->kuechenTyp($team),
            'lead_la_strategie' => $svc->leadLaStrategie($team)->value ?? (string) $svc->leadLaStrategie($team),
            'lead_la_strategie_pro_wg' => collect($svc->leadLaStrategiePerWg($team))
                ->map(fn ($s) => $s instanceof \BackedEnum ? $s->value : (string) $s)->all(),
            'cooking_loss_default_pct' => $svc->garverlustDefault($team),
            // Effektive Verlust-Maps je WG ('*' = global), org-vererbt; *_von_team_id = liefernde Zeile.
            'cooking_loss_defaults' => $svc->rohWert($team, 'cooking_loss_defaults') ?? (object) [],
            'cooking_loss_defaults_von_team_id' => $svc->quelleTeamId($team, 'cooking_loss_defaults'),
            'trimming_loss_defaults' => $svc->rohWert($team, 'trimming_loss_defaults') ?? (object) [],
            'trimming_loss_defaults_von_team_id' => $svc->quelleTeamId($team, 'trimming_loss_defaults'),
            // Spec 83 B2: Team-Vorgabe "Posten für Gerichte" (Pass), org-vererbt; null = nicht gesetzt (oder Posten für das Team nicht nutzbar).
            'gerichte_station_id' => $svc->gerichtePostenId($team),
            'gerichte_station_id_von_team_id' => $svc->quelleTeamId($team, 'gerichte_station_id'),
            // Team-Standard je Koch-Vorgang nur noch für Stück-Rezepte; kg-Basisrezepte rechnen über Gerät und Teamprofil (19.12.2026)
            'default_topf_deckel_stueck' => $svc->defaultTopfDeckelStueck($team),
            // 19.12.2026: Kalkulationswerte des Team-Standards (ohne Kalkulationsprofil) — vor team_settings.PUT den alten Stand lesen
            'kalkulation' => [
                'stundensatz_eur' => $svc->stundensatz($team),
                'margin_pct' => $svc->margePct($team),
                'labor_overhead_pct' => $svc->lohnnebenkostenPct($team),
                'labor_cost_source' => $svc->laborCostSource($team),
                'target_food_cost_pct' => $svc->rohWert($team, 'target_food_cost_pct'),
                'hk2_surcharge_pct' => $svc->hk2Zuschlag($team),
                'hk2_surcharge_hinweis' => 'Wirkt nur im Standard-Schema (Block gemeinkosten); mit eigenem calculation_schema zählt der Block im Schema.',
                'calculation_schema_eigen' => is_array($svc->rohWert($team, 'calculation_schema')) && $svc->rohWert($team, 'calculation_schema') !== [],
                'calculation_schema' => $svc->kalkulationSchema($team),   // gespeichert oder Standard, normalisiert
                'calculation_reference_bases' => $svc->bezugsbasen($team),
                // Preisklassen neu: Team-Standard für Gerichte ohne eigene Klasse (Einträge: einstellungs_listen.GET liste=preisklassen)
                'default_markup_class_id' => $svc->defaultMarkupClassId($team),
                'vk_methode' => $svc->vkMethode($team),
                'verpackung_zuschlag_pct' => $svc->verpackungZuschlagPct($team),
                'portionen_je_platte' => $svc->portionenJePlatte($team),
                // Gewinn nach Vollkosten: Lese-Keys = Schreib-Keys von team_settings.PUT (wirksamer Wert)
                'ziel_db_pct' => $svc->zielDbPct($team),          // „Ziel-Gewinn“ %
                'ziel_db_quelle' => $svc->rohWert($team, 'ziel_db_pct') !== null ? 'eingestellt' : 'aus Marge',
                'min_margin_pct' => $svc->dbRotUnterPct($team),   // „Gewinn rot unter“ %
            ],
            'note' => 'Skalar-Config via team_settings.PUT. Vokabular/Taxonomie additiv/reversibel via vocab_*.POST/PUT/'
                . 'TOGGLE/REORDER (nur eigene Team-Zeilen; globale/kanonische read-only; KEIN hartes DELETE — Entfernen = TOGGLE inaktiv).',
        ]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'query',
            'tags' => ['foodalchemist', 'settings', 'einstellungen', 'team', 'strategie'],
            'read_only' => true, 'idempotent' => true, 'risk_level' => 'safe',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'related_tools' => ['foodalchemist.kalkulation.GET'],
            'examples' => ['Welche Lead-LA-Strategie fährt das Team?'],
        ];
    }
}
