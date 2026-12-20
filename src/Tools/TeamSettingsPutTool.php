<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * MCP-Steuerbarkeit · Phase 0: Team-Einstellungen (Skalar-Config) schreiben.
 *
 * Gegenstück zu settings.GET. Deckt die „sichere Config"-Fläche der Einstellungs-Panels
 * ab (Kennzahlen/Küche/Kalkulation/Ki-Kill-Switch/Herstellkosten-Skalare/Topf-Deckel/
 * Trendradar/Einkauf-Journal). Schreibt IMMER nur die eigene Team-Zeile
 * (`TeamSettingsService::update` → firstOrNew(team_id)); es gibt hier keine fremden
 * Datensätze. Genau EINE FK — `default_markup_class_id` — wird team-scoped re-autorisiert.
 *
 * Seit 19.12.2026 auch `calculation_schema` und `calculation_reference_bases` (gleiche Prüfung wie outlet_settings.PUT),
 * damit Teams ohne Kalkulationsprofil ihr Zuschlagsschema per MCP pflegen.
 * Bewusst NICHT hier: Vokabular-/Taxonomie-CRUD, `lead_la_*`, `vat_defaults`, `rundungsregeln`, `type_colors`.
 * Das Löschen/Umbenennen von Vokabular bleibt human-only.
 */
class TeamSettingsPutTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    /** Boolean-Schalter. */
    private const BOOL_KEYS = ['ai_active', 'show_fallback_chain', 'standorte_uebernehmen_leitartikel', 'standorte_uebernehmen_favoriten', 'trend_dataforseo_enabled', 'voice_agent_dauerhaft_aktiv', 'voice_agent_panel_planung', 'voice_tts_vorlesen'];

    /** Numerische Skalare (float, ≥ 0). */
    private const NUM_KEYS = [
        'target_food_cost_pct', 'stundensatz_eur', 'margin_pct', 'hk2_surcharge_pct', 'labor_overhead_pct',
        'price_alarm_threshold_pct', 'season_margin_band_min_pct', 'season_margin_band_max_pct',
        'max_vk_delta_pct', 'min_margin_pct', 'default_batch_max_pieces',
        'trend_dataforseo_budget_usd', 'verpackung_zuschlag_pct', 'ziel_db_pct',
    ];

    /** Ganzzahlige Skalare (≥ 0). */
    private const INT_KEYS = ['trend_dataforseo_connection_id', 'portionen_je_platte'];

    /** Enum-Felder → erlaubte Werte. */
    private const ENUM_KEYS = [
        'labor_cost_source' => ['team_flat', 'station_roles'],
        'vk_methode' => ['basissatz', 'vollkosten'],
        'purchase_journal_trigger' => ['sent', 'delivered'],
        'voice_agent_mode' => TeamSettingsService::VOICE_AGENT_MODES,
        'voice_tts_stimme' => TeamSettingsService::VOICE_TTS_STIMMEN,
    ];

    /** WG-Code → %-Verlust-Maps (assoziatives Array, Werte numerisch). */
    private const LOSS_MAP_KEYS = ['cooking_loss_defaults', 'trimming_loss_defaults'];

    public function getName(): string
    {
        return 'foodalchemist.team_settings.PUT';
    }

    public function getDescription(): string
    {
        return 'Schreibt Team-Einstellungen (nur eigene Team-Zeile): Ki-Kill-Switch, Küchen-Typ, '
            . 'Ziel-Wareneinsatz-%, Stundensatz/Marge/Zuschläge, Topf-Deckel-Defaults, Trendradar (Google Trends/DataForSEO), '
            . 'Einkaufsjournal-Trigger, Garverlust-/Putzverlust-Defaults, Standard-Preisklasse (team-scoped geprüft), '
            . 'Sprachbefehl-Agenten-Modus + dauerhaft-aktiv-Schalter + Vorlesen/Stimme. '
            . 'Nur die im Schema gelisteten Keys sind erlaubt; unbekannte Keys werden abgewiesen. '
            . 'Zuschlagsschema des Teams: calculation_schema (ganze Blockliste [{key, label, type basis|pct_mek|pct_fek|pct_hk|eur_pro_portion|arbeitszeit, value, active, mode}], '
            . 'ersetzt das Team-Schema; null = zurück auf das Standard-Schema) und calculation_reference_bases {mek, fek, hk}. Gilt für Kalkulation, Konzepte und Angebote '
            . 'ohne Kalkulationsprofil; ein Profil (outlet_settings.PUT) überschreibt es. Den alten Stand vorher mit settings.GET lesen. '
            . 'Nach Änderungen an Satz, Marge, Zuschlägen oder Schema rechnen Darreichungen, Konzepte und Auto-Angebote des Teams im Hintergrund neu. '
            . 'Idempotent (PUT). Vokabular/Taxonomie laufen über eigene Tools bzw. die UI.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'settings' => [
                    'type' => 'object',
                    'description' => 'Zu schreibende Einstellungen. Nur diese Keys sind erlaubt.',
                    'properties' => [
                        'ai_active' => ['type' => 'boolean', 'description' => 'KI-Kill-Switch (false stoppt alle KI-Calls des Teams).'],
                        'kitchen_type' => ['type' => 'string', 'description' => 'Küchen-Typ: restaurant|grosskueche|catering|hotel|boutique_patisserie.'],
                        'target_food_cost_pct' => ['type' => 'number', 'description' => 'Ziel-Wareneinsatzquote (%, gastro-üblich 28–35).'],
                        'stundensatz_eur' => ['type' => 'number', 'description' => 'Default-Lohnsatz €/h für den Arbeitszeit-Block.'],
                        'margin_pct' => ['type' => 'number', 'description' => 'Marge % auf die HK → VK-Vorschlag.'],
                        'hk2_surcharge_pct' => ['type' => 'number', 'description' => 'Material-Gemeinkosten % auf den Wareneinsatz — wirkt NUR als Wert des Blocks „Material-Gemeinkosten“ (gemeinkosten) im Standard-Schema, also solange das Team kein eigenes calculation_schema hat. Mit eigenem Schema ändert er weder kalkulation.GET noch concepts.KALKULATION noch den VK-Vorschlag; dann den Block im Schema ändern.'],
                        'labor_overhead_pct' => ['type' => 'number', 'description' => 'Lohnnebenkosten-Zuschlag % auf den Produktionslohn.'],
                        'labor_cost_source' => ['type' => 'string', 'description' => 'Lohnquelle: team_flat|station_roles.'],
                        'vk_methode' => ['type' => 'string', 'description' => 'VK-Vorschlag: basissatz (MEK × Basissatz × Klasse) | vollkosten (HK2 × (1 + Marge) × Klasse, Einweg-Gefäß separat). Umschalten rechnet alle Auto-Preise neu — vorher vk_vollkosten.VORSCHAU lesen und freigeben lassen.'],
                        'verpackung_zuschlag_pct' => ['type' => 'number', 'description' => 'Zuschlag % auf Einweg-Gefäß und Zubehör im Vollkosten-VK (Standard 10).'],
                        'portionen_je_platte' => ['type' => 'integer', 'description' => 'Portionen je Ausgabeplatte/Behälter, wenn am Gericht keine Ausgabe-Behälter hinterlegt sind (Standard 20). Für Darreichungszeiten je Platte.'],
                        'price_alarm_threshold_pct' => ['type' => 'number', 'description' => 'Preis-Alarm-Schwelle (relative LA-Preisänderung %).'],
                        'season_margin_band_min_pct' => ['type' => 'number', 'description' => 'Margen-Zielband Untergrenze %.'],
                        'season_margin_band_max_pct' => ['type' => 'number', 'description' => 'Margen-Zielband Obergrenze %.'],
                        'max_vk_delta_pct' => ['type' => 'number', 'description' => 'Max. VK-Delta % ggü. freigegebenem Snapshot.'],
                        'min_margin_pct' => ['description' => 'Zahl oder null — „Gewinn rot unter“ % — Rot-Grenze des Gewinns nach Vollkosten am Gericht, gemessen am VK (leer = 0 %, rot erst bei Verlust).'],
                        'ziel_db_pct' => ['description' => 'Zahl oder null — „Ziel-Gewinn“ % nach Vollkosten am Gericht, gemessen am VK: grün ab hier, gelb bis „Gewinn rot unter“ (null = aus der Marge: Marge ÷ (1 + Marge), bei 10 % also 9,1 %).'],
                        'default_batch_max_pieces' => ['type' => 'number', 'description' => 'Standard-Topf-Deckel je Koch-Vorgang (Stück).'],
                        'default_markup_class_id' => ['type' => 'integer', 'description' => 'ID der Standard-Aufschlagsklasse (team-scoped geprüft).'],
                'gerichte_station_id' => ['description' => 'Ganzzahl oder null (null hebt auf) — Posten für Gerichte (Pass): Auftragszeilen von Gerichten ohne Rezept-Posten bekommen ihn. ID aus production_stations.GET, für das Team sichtbar und aktiv. 0, null oder leer löscht die Vorgabe. Ohne type im Schema, damit null den Core-Executor passiert (Spec 83 L2).'],
                        'calculation_schema' => ['description' => 'Liste oder null — ganzes Zuschlagsschema des Teams [{key, label, type, value, active, mode}]; type basis|pct_mek|pct_fek|pct_hk|eur_pro_portion|arbeitszeit, value ≥ 0, key eindeutig; null = Standard-Schema. Ohne type im Schema, damit null den Core-Executor passiert.'],
                        'calculation_reference_bases' => ['description' => 'Objekt oder null — Monats-Bezugsbasen {mek, fek, hk} für abgeleitete %-Sätze; null = keine.'],
                        'show_fallback_chain' => ['type' => 'boolean', 'description' => 'Ausweich-Kette (Lead-LA) anzeigen.'],
                        'standorte_uebernehmen_favoriten' => ['type' => 'boolean', 'description' => 'Am Kunden-Hauptteam: Standorte übernehmen unsere Favoriten; eigene Favoriten/Ausschlüsse eines Standorts gehen vor. Standard AN.'],
                        'standorte_uebernehmen_leitartikel' => ['type' => 'boolean', 'description' => 'Am Kunden-Hauptteam: Standorte (Unter-Teams) übernehmen unsere Leitartikel (Pins) und Sperren; eigener Pin eines Standorts gewinnt. Standard AN.'],
                        'trend_dataforseo_enabled' => ['type' => 'boolean', 'description' => 'Spec 79: wöchentliche Google-Trends-Messung über DataForSEO an/aus (kostet je Abfrage).'],
                        'trend_dataforseo_budget_usd' => ['type' => 'number', 'description' => 'Spec 79: Monatsbudget Google Trends in USD (Standard 5).'],
                        'trend_dataforseo_connection_id' => ['type' => 'integer', 'description' => 'Spec 79: DataForSEO-Verbindung (Integrationen); 0 = automatisch die des Teams.'],
                        'voice_agent_dauerhaft_aktiv' => ['type' => 'boolean', 'description' => 'VERALTET (Spec 55) — das schwebende Element auf jeder Seite gibt es nicht mehr, dieser Schlüssel wird nirgends mehr gelesen. Für die Panel-Sichtbarkeit in der Planung: voice_agent_panel_planung.'],
                        'voice_agent_panel_planung' => ['type' => 'boolean', 'description' => 'Agenten-Panel in der Planungs-Leitstelle sichtbar (Default AN, wenn nie gesetzt).'],
                        'purchase_journal_trigger' => ['type' => 'string', 'description' => 'Einkaufsjournal-Buchung ab Status: sent|delivered.'],
                        'voice_agent_mode' => ['type' => 'string', 'description' => 'Agenten-Modus des Sprachbefehls: fragen (Default, jede Schreibaktion nur Vorschlag) | auto_sicher (reversible Vorschläge laufen direkt) | nur_lesen (keine Vorschläge).'],
                        'voice_tts_vorlesen' => ['type' => 'boolean', 'description' => 'Antworten des Sprach-Agenten laut vorlesen (Konversations-Modus, Default AUS).'],
                        'voice_tts_stimme' => ['type' => 'string', 'description' => 'OpenAI-TTS-Stimme: alloy (Default) | echo | fable | onyx | nova | shimmer.'],
                        'cooking_loss_defaults' => ['type' => 'object', 'description' => 'Garverlust-Default % je WG-Code ("*" = global). Werte numerisch. Ersetzt die ganze Map; Kind-Teams ohne eigene Map erben sie. Löst Neuberechnung der Rezepte aus.'],
                        'trimming_loss_defaults' => ['type' => 'object', 'description' => 'Putzverlust-Default % je WG-Code ("*" = global). Werte numerisch. Ersetzt die ganze Map; Kind-Teams ohne eigene Map erben sie. Löst Neuberechnung der Rezepte aus.'],
                    ],
                    'additionalProperties' => false,
                ],
            ],
            'required' => ['settings'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }

        $settings = $arguments['settings'] ?? null;
        if (! is_array($settings) || $settings === []) {
            return ToolResult::error('settings muss ein nicht-leeres Objekt sein.', 'VALIDATION_ERROR');
        }

        $erlaubt = array_merge(
            self::BOOL_KEYS,
            self::NUM_KEYS,
            self::INT_KEYS,
            array_keys(self::ENUM_KEYS),
            self::LOSS_MAP_KEYS,
            ['kitchen_type', 'default_markup_class_id', 'gerichte_station_id', 'calculation_schema', 'calculation_reference_bases'],
        );
        $unbekannt = array_values(array_diff(array_keys($settings), $erlaubt));
        if ($unbekannt !== []) {
            return ToolResult::error(
                'Unbekannte/nicht erlaubte Keys: ' . implode(', ', $unbekannt) . '. Erlaubt: ' . implode(', ', $erlaubt),
                'VALIDATION_ERROR'
            );
        }

        $clean = [];
        foreach ($settings as $key => $wert) {
            if (in_array($key, self::BOOL_KEYS, true)) {
                $clean[$key] = (bool) $wert;
            } elseif (in_array($key, ['ziel_db_pct', 'min_margin_pct'], true) && ($wert === null || $wert === '')) {
                $clean[$key] = null;   // Gewinn-Ziel/-Grenze zurück auf den Standard (Ziel aus der Marge, rot unter 0 %)
            } elseif (in_array($key, self::NUM_KEYS, true)) {
                if (! is_numeric($wert) || (float) $wert < 0) {
                    return ToolResult::error("Feld {$key} muss eine Zahl ≥ 0 sein.", 'VALIDATION_ERROR');
                }
                $clean[$key] = (float) $wert;
            } elseif (in_array($key, self::INT_KEYS, true)) {
                if (! is_numeric($wert) || (int) $wert < 0) {
                    return ToolResult::error("Feld {$key} muss eine Ganzzahl ≥ 0 sein.", 'VALIDATION_ERROR');
                }
                $clean[$key] = (int) $wert;
            } elseif ($key === 'kitchen_type') {
                if (! array_key_exists((string) $wert, TeamSettingsService::KUECHEN_TYPEN)) {
                    return ToolResult::error('kitchen_type unbekannt. Erlaubt: ' . implode(', ', array_keys(TeamSettingsService::KUECHEN_TYPEN)), 'VALIDATION_ERROR');
                }
                $clean[$key] = (string) $wert;
            } elseif (isset(self::ENUM_KEYS[$key])) {
                if (! in_array((string) $wert, self::ENUM_KEYS[$key], true)) {
                    return ToolResult::error("Feld {$key} muss einer von: " . implode(', ', self::ENUM_KEYS[$key]) . ' sein.', 'VALIDATION_ERROR');
                }
                $clean[$key] = (string) $wert;
            } elseif (in_array($key, self::LOSS_MAP_KEYS, true)) {
                if (! is_array($wert)) {
                    return ToolResult::error("Feld {$key} muss ein Objekt {WG-Code: %} sein.", 'VALIDATION_ERROR');
                }
                $map = [];
                foreach ($wert as $wg => $pct) {
                    if (! is_numeric($pct)) {
                        return ToolResult::error("Feld {$key}: Wert für \"{$wg}\" muss numerisch sein.", 'VALIDATION_ERROR');
                    }
                    $map[(string) $wg] = (float) $pct;
                }
                $clean[$key] = $map;
            } elseif ($key === 'calculation_schema') {
                try {
                    $clean[$key] = $wert === null ? null : TeamSettingsService::pruefeSchema($wert);
                } catch (\InvalidArgumentException $e) {
                    return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
                }
            } elseif ($key === 'calculation_reference_bases') {
                if ($wert !== null && (! is_array($wert) || array_is_list($wert) && $wert !== [])) {
                    return ToolResult::error('calculation_reference_bases muss ein Objekt {mek, fek, hk} oder null sein.', 'VALIDATION_ERROR');
                }
                $clean[$key] = $wert === null ? null : ['mek' => (float) ($wert['mek'] ?? 0), 'fek' => (float) ($wert['fek'] ?? 0), 'hk' => (float) ($wert['hk'] ?? 0)];
            } elseif ($key === 'gerichte_station_id') {
                if ($wert === null || $wert === '' || (is_numeric($wert) && (int) $wert === 0)) {   // null, '' oder 0 löscht die Vorgabe
                    $clean[$key] = null;

                    continue;
                }
                $id = (int) $wert;
                if ($id <= 0 || ! \Platform\FoodAlchemist\Models\FoodAlchemistProductionStation::visibleToTeam($team)->whereKey($id)->where('is_inactive', false)->exists()) {
                    return ToolResult::error('gerichte_station_id: Posten nicht sichtbar/aktiv im Team (IDs: production_stations.GET).', 'NOT_FOUND');
                }
                $clean[$key] = $id;
            } elseif ($key === 'default_markup_class_id') {
                $id = (int) $wert;
                if ($id <= 0) {
                    return ToolResult::error('default_markup_class_id muss eine positive ID sein.', 'VALIDATION_ERROR');
                }
                $sichtbar = FoodAlchemistMarkupClass::visibleToTeam($team)->bereich('speisen')->whereKey($id)->where('is_inactive', false)->exists();
                if (! $sichtbar) {
                    return ToolResult::error('Aufschlagsklasse nicht sichtbar/aktiv im Team.', 'NOT_FOUND');
                }
                $clean[$key] = $id;
            }
        }

        $gespeichert = app(TeamSettingsService::class)->update($team, $clean);

        // Verlust-Maps ändern Ausbeute → EK/kg: Rezepte des Teams + der erbenden Kind-Teams neu
        // rechnen (gleicher Weg wie Settings/Kalkulation). Ohne das bliebe der Wert wirkungslos.
        $neuGerechnet = null;
        if (array_intersect(array_keys($clean), self::LOSS_MAP_KEYS) !== []) {
            $neuGerechnet = \Platform\FoodAlchemist\Jobs\RecomputeTeamRecipesJob::anzahlRezepte((int) $team->id);
            \Platform\FoodAlchemist\Jobs\RecomputeTeamRecipesJob::dispatch((int) $team->id);
        }

        // Kalkulationswerte geändert → Preise der Darreichungen, Konzepte und Auto-Angebote nachziehen wie beim Speichern in der App
        // (Herstellkosten-Einstellungen). Nach der Antwort, damit der MCP-Aufruf nicht auf die Team-Kaskade wartet.
        $kalk = ['calculation_schema', 'calculation_reference_bases', 'stundensatz_eur', 'margin_pct', 'hk2_surcharge_pct', 'labor_overhead_pct',
            'target_food_cost_pct', 'labor_cost_source', 'vk_methode', 'verpackung_zuschlag_pct', 'portionen_je_platte'];
        $preiseNeu = array_intersect(array_keys($clean), $kalk) !== [];
        if ($preiseNeu) {
            $teamId = (int) $team->id;
            \Platform\FoodAlchemist\Jobs\PreiseTeamNeuJob::versenden((int) $teamId);
        }

        return ToolResult::success(array_filter([
            'preise_werden_neu_gerechnet' => $preiseNeu ?: null,
            'team_id' => (int) $team->id,
            'updated' => array_keys($clean),
            'settings' => $clean,
            'setting_id' => (int) $gespeichert->id,
            'rezepte_neu_berechnet' => $neuGerechnet,
        ], fn ($v) => $v !== null));
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'settings', 'einstellungen', 'team', 'config', 'write'],
            'read_only' => false, 'idempotent' => true, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['updates'],
            'related_tools' => ['foodalchemist.settings.GET', 'foodalchemist.kalkulation.GET'],
            'examples' => [
                'Setze das Ziel für den Wareneinsatz auf 30 %.',
                'Schalte die KI für dieses Team ab.',
                'Ändere den Küchen-Typ auf catering.',
            ],
        ];
    }
}
