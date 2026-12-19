<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Rezept\RecipeService;

/** M8-01: Basisrezept-Detail inkl. Zutaten + GL-02-Aggregate. */
class RecipesGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.recipes.GET';
    }

    public function getDescription(): string
    {
        return 'Liefert ein Basisrezept im Detail: Kopf, Zutaten (mit GP-/Sub-Rezept-Verknüpfung), '
            . 'Yield/EK-Aggregate (GL-02) und Allergen-Konfidenz. `ek_price_basis` nennt die '
            . 'Herkunft des EK (lead = gewählte Lieferantenartikel, avg = Lieferanten-Durchschnitt '
            . 'und damit eine Schätzung, mixed = teils, unknown = nicht nachvollziehbar). '
            . 'Zutaten-IDs und Garverluste sind für recipe_ingredients.PUT enthalten; Default-Posten für recipes.PUT. '
            . 'PDF direkt über foodalchemist.recipes.PDF, verfügbare Posten über production_stations.GET.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            // Nachtest #1041: alle anderen Rezept-Tools nehmen recipe_id — hier beides (id bleibt für Bestandsaufrufe)
            'properties' => ['id' => ['type' => 'integer'], 'recipe_id' => ['type' => 'integer']],   // Basiskatalog: knapp halten
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $id = (int) ($arguments['id'] ?? $arguments['recipe_id'] ?? 0);
        if ($id <= 0) {
            return ToolResult::error("Feld 'id' ist erforderlich (alternativ recipe_id).", 'VALIDATION_ERROR');
        }
        $r = app(RecipeService::class)->detail($team, $id);
        if ($r === null) {
            return ToolResult::error('Rezept nicht sichtbar/vorhanden (Basis-Sicht).', 'NOT_FOUND');
        }

        // Spec 82 Stufe 3b (E4): Kosten aus Sicht DIESES Teams — Besitzer: Rezept-Spalten (unverändert), sonst
        // Team-Kosten-Cache (eigene Preise/Pins). Eine Fassung trägt nie Master-Kosten.
        $kosten = app(\Platform\FoodAlchemist\Services\Rezept\KostenCacheService::class)->fuer($r, $team);
        $daten = [
            'id' => $r->id, 'name' => $r->name, 'status' => $r->status->value,
            'description' => $r->description, 'yield_kg' => $r->yield_kg,
            'vorgabe_convenience' => $r->vorgabe_convenience, 'vorgabe_niveau' => $r->vorgabe_niveau,   // Leitplanken-Vorgabe (29.10.), null = keine
            'ek_total_eur' => $kosten['ek_summe'], 'ek_per_kg_eur' => $kosten['ek_per_kg'],
            // vollständig=false: ek_total_eur ist eine TEILSUMME (Zutaten ohne Preis) und nie als Preis zu verwenden
            'ek_vollstaendig' => $kosten['vollstaendig'], 'ek_quelle' => $kosten['quelle'],
            'ek_fehlend_anteil_anzahl' => $kosten['anteil_fehlend_anzahl'], 'ek_fehlend_anteil_masse' => $kosten['anteil_fehlend_masse'],
            'ek_fehlende_zutaten' => array_slice($kosten['fehlende'], 0, 20),
            // V-014: woher der EK kommt — `lead` = gewählte Artikel, `avg` = Lieferanten-
            // Durchschnitt (Schätzung!), `mixed` = teils, `unknown` = nicht nachvollziehbar,
            // NULL = kein EK oder vor Einführung des Feldes gerechnet. Ohne diese Angabe
            // liest jede KI einen gemittelten EK als entschieden.
            'ek_price_basis' => $kosten['basis'],
            'ek_price_basis_label' => \Platform\FoodAlchemist\Enums\EkPriceBasis::tryFrom((string) $kosten['basis'])?->label(),
            'allergens_confidence' => $r->allergens_confidence,
            // Freiwillige Angaben (Jod), getrennt von der Pflicht-Kennzeichnung (ALL-MAXIMAL über die Zutaten)
            'freiwillig' => \Platform\FoodAlchemist\Models\FoodAlchemistItemDeclaration::freiwilligFuerMcp(fn ($f) => $r->{"additive_{$f}"}),
            // MCP-Lockstep zum Produktionszeit-Feature: aktive Belegzeit (work/setup) + passive
            // Standzeit (= Durchlaufzeit) + Topf-Deckel je Koch-Vorgang. NULL = nicht gepflegt
            // (Deckel fällt dann auf Posten-/Team-/Code-Default zurück).
            // Nachtest #1041: Lagerung lesbar (Anreicherung A2.6 schreibt sie)
            'lagerung' => ['storage_type' => $r->storage_type, 'lagerarten' => $r->lagerarten(),
                'shelf_life_chilled_days' => $r->shelf_life_chilled_days, 'shelf_life_frozen_days' => $r->shelf_life_frozen_days,
                'shelf_life_dry_days' => $r->shelf_life_dry_days],
            'work_time_min' => $r->work_time_min,
            'setup_time_min' => $r->setup_time_min,
            'standzeit_min' => $r->standzeit_min,
            'variable_work_time_min' => $r->variable_work_time_min,
            'variable_work_time_basis' => $r->variable_work_time_basis,
            'batch_max_kg' => $r->batch_max_kg,
            // Wareneinsatz nach Bedarf (19.12.2026): wirksame Mindestmenge (Zukauf: Gebinde des Leit-Artikels, live)
            ...(! $r->is_sales_recipe ? (function () use ($r, $team) {
                $mm = app(\Platform\FoodAlchemist\Services\Produktion\MindestmengeService::class)->fuer($team, $r);

                return ['ansatz_min_kg' => $mm['kg'], 'ansatz_min_quelle' => $mm['quelle'], 'ansatz_min_volle_gebinde' => $mm['volle_gebinde'],
                    'ansatz_min_gebinde' => $mm['gebinde'], 'ansatz_min_hinweis' => $mm['hinweis']];
            })() : []),
            'batch_max_pieces' => $r->batch_max_pieces,
            'default_station_id' => $r->default_station_id,
            'max_vorlauf_tage' => $r->max_vorlauf_tage,
            // Mögliche Teller-Rollen des Basisrezepts (Dominique 11.10.), Hauptrolle zuerst, mit Quelle.
            'rollen' => $r->rollen()->get(['rolle', 'source'])->map(fn ($x) => ['rolle' => $x->rolle, 'source' => $x->source])->all(),
            'zutaten' => $r->ingredients->map(fn ($z) => [
                'id' => $z->id,
                'cooking_loss_pct' => $z->cooking_loss_pct,
                'cooking_loss_source' => $z->cooking_loss_source,
                'trimming_loss_pct' => $z->trimming_loss_pct,
                'quantity_max' => $z->quantity_max,
                'is_optional' => (bool) $z->is_optional,
                // §18.7: gesetzte Zeilenart (null = ungesetzt) + wirksame (mit GP-Vorschlag)
                'zeilenart' => $z->zeilenart,
                'ist_kochmedium' => $z->istKochmedium(),
                'note' => $z->note, 'role' => $z->role,
                'referenced_recipe_id' => $z->referenced_recipe_id,
                'quantity' => $z->quantity, 'unit' => $z->unit?->slug,
                'name' => $z->referencedRecipe?->name ?? $z->gp?->name ?? $z->display_name,
                'gp_id' => $z->gp_id, 'sub_recipe_id' => $z->referenced_recipe_id,
            ])->all(),
        ];
        // M1: Darreichungen/Formen je Gericht (bei VK-Gerichten gefüllt, bei Basisrezepten leer).
        $presentations = $this->darreichungenSummary($r);
        if ($presentations !== []) {
            $daten['presentations'] = $presentations;
        }
        $daten += $this->geraeteUndZeiten($team, $r);   // Spec Geräte/Ansatz §10a
        $daten += $this->zutatenOhneGewicht($team, (int) $r->id);   // Entscheid Dominique 23.11.: Pflegehinweis Stückgewicht

        return ToolResult::success($daten);
    }

    /**
     * Spec Geräte/Ansatz §10a: Gerätetypen mit Füllgrad und Standard, Zeitsummen aus den Schritten, Quelle der Zeitfelder und
     * der Produktionslohn bei Standardansatz (nur Anzeige, E9). Am Gericht leer.
     *
     * @return array<string, mixed>
     */
    private function geraeteUndZeiten(\Platform\Core\Models\Team $team, $r): array
    {
        if ($r->is_sales_recipe) {
            return [];
        }
        $zeiten = app(\Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService::class);
        $s = $zeiten->summen($r);

        return [
            'geraete' => \Illuminate\Support\Facades\DB::table('foodalchemist_recipe_equipment as re')
                ->join('foodalchemist_vocab_kitchen_equipment as e', 'e.id', '=', 're.equipment_id')
                ->where('re.recipe_id', $r->id)->orderByDesc('re.ist_standard')->orderBy('e.name')
                ->get(['e.id', 'e.name', 'e.kapazitaet_art', 're.fuellgrad_pct', 're.ist_standard', 're.source'])
                ->map(fn ($g) => ['equipment_id' => (int) $g->id, 'name' => $g->name, 'kapazitaet_art' => $g->kapazitaet_art,
                    'fuellgrad_pct' => $g->fuellgrad_pct !== null ? (int) $g->fuellgrad_pct : null, 'ist_standard' => (bool) $g->ist_standard,
                    'source' => $g->source])->all(),
            // Testbefund 19.12.2026: die Dichte, mit der die Produktion den Ansatz rechnet, war im GET unsichtbar
            'dichteklasse' => $r->dichteklasse,
            'dichteklasse_source' => $r->dichteklasse_source ?? null,
            'zeiten_quelle' => $r->zeiten_quelle,
            'schritt_summen' => $s !== null ? ['setup_min' => round($s['setup'], 2), 'je_kg_min' => round($s['je_kg'], 3),
                'je_durchgang_min' => round($s['je_durchgang'], 2), 'passiv_min' => round($s['passiv'], 2), 'schritte_ohne_zeit' => $s['ohne_zeit']] : null,
            'zeiten_abweichung' => $zeiten->abweichung($r, $s),
            'standard_lohn' => app(\Platform\FoodAlchemist\Services\Preis\KalkulationService::class)->standardLohn($team, $r),
        ];
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'query',
            'read_only' => true,
            'idempotent' => true,
            'risk_level' => 'safe',
            'requires_auth' => true,
            'requires_team' => true,
            'cost_class' => 'local_db',
            'tags' => ['foodalchemist', 'recipe', 'rezept', 'detail', 'zutaten', 'allergene', 'geraete', 'arbeitszeit'],
            'examples' => ['Zeig mir Rezept 456 mit Zutaten'],
        ];
    }
}
