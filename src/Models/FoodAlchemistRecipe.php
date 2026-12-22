<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Enums\EkPriceBasis;
use Platform\FoodAlchemist\Enums\RecipeStatus;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/**
 * @ai.description Rezept (D-5 Basisrezept / D-6 Verkaufsrezept — EIN Modell, zwei
 * Service-Sichten über is_sales_recipe). Aggregat-Spalten (Allergene GL-01,
 * Zusatzstoffe GL-09, Kosten/Yield GL-02, Nährwerte GL-08, Spec-Flags) schreibt
 * NUR der RecipeRecomputeService. team_id NOT NULL (⚠D1: immer team-eigen).
 */
class FoodAlchemistRecipe extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    /** Spec 82 §12 B: Fassungs-Zeilen standardmäßig ausblenden (Ausnahmen siehe OhneFassungenScope). */
    protected static function booted(): void
    {
        static::addGlobalScope(new \Platform\FoodAlchemist\Models\Scopes\OhneFassungenScope);
    }

    /** Ausdrücklich MIT Fassungs-Zeilen lesen (FassungService, Änderungsprotokoll, Recompute). */
    public static function mitFassungen(): \Illuminate\Database\Eloquent\Builder
    {
        return static::withoutGlobalScope(\Platform\FoodAlchemist\Models\Scopes\OhneFassungenScope::class);
    }

    /** Bezug der variablen Arbeitszeit (`variable_work_time_min` je …): kg, Stück, Portion (wie Rezept-Modal und Verkaufs-Editor). */
    public const ZEIT_BASEN = ['kg', 'piece', 'portion'];

    protected $table = 'foodalchemist_recipes';

    protected $guarded = ['id'];

    protected $casts = [
        'uuid' => 'string',
        'status' => RecipeStatus::class,
        'is_sales_recipe' => 'boolean',
        'storage_types' => 'array',          // Spec 76: mögliche Lagerarten (Mehrfachauswahl)
        'is_template' => 'boolean',
        'is_split_result' => 'boolean',
        'is_user_stub' => 'boolean',
        'yield_kg' => 'decimal:3',
        'rohmasse_kg' => 'decimal:3',
        'yield_kg_manual' => 'decimal:3',
        'yield_pieces' => 'decimal:2',   // Basisrezept-Ertrag in Stück (kg↔Stück)
        // Stufe 3 (Auto-Produktionsplaner)
        'default_station_id' => 'integer',
        'max_vorlauf_tage' => 'integer',
        'setup_time_min' => 'integer',
        'variable_work_time_min' => 'decimal:3',
        'standzeit_min' => 'integer',   // passive Gar-/Standzeit (Durchlaufzeit, bindet keinen Posten)
        'batch_max_kg' => 'decimal:3',
        'ansatz_min_kg' => 'decimal:3',
        'batch_max_pieces' => 'decimal:2',
        'ek_total_eur' => 'decimal:4',
        'ek_per_kg_eur' => 'decimal:4',
        'ek_price_basis' => EkPriceBasis::class,   // V-014: woher die EK-Zahl kommt (lead/avg/mixed/unknown)
        'additional_costs_eur' => 'decimal:4',
        'n_ingredients_total' => 'integer',
        'n_ingredients_unmapped' => 'integer',
        'ai_confidence' => 'decimal:3',
        'allergens_aggregated_at' => 'datetime',
        'additive_aggregated_at' => 'datetime',
        'nutri_aggregated_at' => 'datetime',
        'spec_aggregated_at' => 'datetime',
        'spec_is_vegan' => 'boolean',
        'spec_is_vegetarian' => 'boolean',
        'spec_is_halal' => 'boolean',
        'spec_contains_pork' => 'boolean',
        'spec_contains_alcohol' => 'boolean',
        'spec_contains_beef' => 'boolean',
        'spec_is_gluten_free' => 'boolean',
        'spec_is_lactose_free' => 'boolean',
        'context_hooks_json' => 'array',
    ];

    /** Standard-Deckel je Koch-Vorgang für Stück-Rezepte (Team-Setting default_batch_max_pieces überschreibt). kg rechnet über Gerät und Teamprofil. */
    public const DEFAULT_BATCH_MAX_PIECES = 200.0;

    // ── D-5/D-6-Sichten (Services erzwingen ihren Scope in JEDER Query) ──

    public function scopeBasis(Builder $q): Builder
    {
        return $q->where('is_sales_recipe', false);
    }

    public function scopeVerkauf(Builder $q): Builder
    {
        return $q->where('is_sales_recipe', true);
    }

    /** In Auswahllisten ausgeblendet (1.1f, E1 19.11.2026): Platzhalter und Veraltet. Entwurf/Prüfen sind wählbar und werden gekennzeichnet. */
    public const PICKER_AUSGEBLENDET = ['stub', 'deprecated', 'archived'];

    /** Picker-Regel (1.1f): eine Stelle für Liste UND Chip-Zähler, damit sie nicht auseinanderlaufen. */
    public function scopeWaehlbar(Builder $q): Builder
    {
        return $q->whereNotIn($q->qualifyColumn('status'), self::PICKER_AUSGEBLENDET);
    }

    /**
     * Spec 85 D-1: VK netto der Standard-Darreichung als Spalte `vk_netto` mitselektieren (eine Unterabfrage,
     * kein N+1) — für Listen und Picker, die früher `recipes.sales_net` lasen. Vorher die gewünschten
     * Rezept-Spalten per `select()` setzen, sonst lädt `addSelect` alle Spalten.
     */
    public function scopeMitStandardVk(Builder $q): Builder
    {
        return $q->addSelect(['vk_netto' => FoodAlchemistRecipeDarreichung::query()
            ->select('sales_net')
            ->whereColumn('recipe_id', $this->getTable() . '.id')
            ->where('is_standard', true)
            ->orderBy('id')
            ->limit(1)]);
    }

    /**
     * Spec 85 D-1: VK netto für Anzeigen (`$rezept->vk_netto`). Kommt die Spalte aus {@see scopeMitStandardVk()},
     * gilt sie; sonst liest die Preisleiter die Standard-Darreichung ({@see \Platform\FoodAlchemist\Services\Rezept\DarreichungResolver::vkNetto()}).
     * Für Listen `standardPresentation` vorher eager laden, sonst eine Query je Gericht.
     */
    public function getVkNettoAttribute($value): ?float
    {
        if (array_key_exists('vk_netto', $this->attributes)) {
            return $value !== null ? (float) $value : null;
        }

        return app(\Platform\FoodAlchemist\Services\Rezept\DarreichungResolver::class)->vkNetto($this);
    }

    /** Spec 85: EK EINER Portion für Anzeigen (`$rezept->ek_pro_portion`) — {@see \Platform\FoodAlchemist\Services\Rezept\DarreichungResolver::ekProPortion()}. */
    public function getEkProPortionAttribute(): ?float
    {
        return app(\Platform\FoodAlchemist\Services\Rezept\DarreichungResolver::class)->ekProPortion($this);
    }

    /** Spec 85 D-1 PR-B: Aufschlagsklasse für Anzeigen (`$rezept->vk_klasse`) — die der Standard-Darreichung. */
    public function getVkKlasseAttribute(): ?FoodAlchemistMarkupClass
    {
        return app(\Platform\FoodAlchemist\Services\Rezept\DarreichungResolver::class)->klasseFuer($this);
    }

    /** Basisrezepte, die diese Teller-Rolle tragen können (Dominique 11.10.). */
    public function scopeMitRolle(Builder $q, string $rolle): Builder
    {
        return $q->whereIn('id', FoodAlchemistRecipeRolle::query()->where('rolle', $rolle)->select('recipe_id'));
    }

    // ── Relationen ───────────────────────────────────────────────────────

    /** Mögliche Teller-Rollen eines Basisrezepts, Hauptrolle zuerst. */
    public function rollen(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeRolle::class, 'recipe_id')->orderBy('position');
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeIngredient::class, 'recipe_id')->orderBy('position');
    }

    /** Zubereitungs-Schritte (Spec 27) — Master, `preparation` ist nur ihr gerenderter Spiegel. */
    /**
     * Schritte der Ebene `produktion` — Herstellung (Basisrezept) bzw. Fertigstellen (Gericht).
     *
     * Bewusst gefiltert (2026-09-04): seit die Anrichte-Anleitung in derselben Tabelle liegt
     * (Regelwerk Verkaufsgerichte §3), würde eine ungefilterte Relation Produktions- und
     * Anrichte-Schritte in EINE Nummerierung mischen — beide beginnen bei 1.
     */
    public function steps(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeStep::class, 'recipe_id')
            ->where('ebene', FoodAlchemistRecipeStep::EBENE_PRODUKTION)
            ->orderBy('position');
    }

    /** Schritte der Ebene `anrichten` — Teller-Aufbau am Pass (§3.3). */
    public function platingSteps(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeStep::class, 'recipe_id')
            ->where('ebene', FoodAlchemistRecipeStep::EBENE_ANRICHTEN)
            ->orderBy('position');
    }

    /** Stufe 3 — Default-Posten des Rezepts (weiche Referenz, team-scoped, kein DB-FK). */
    public function defaultStation(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistProductionStation::class, 'default_station_id')->ohneTeamSicht('verweis');
    }

    /** Stück-Ertrag statt kg: wenn kein kg-Yield, aber ein Stück-Yield gepflegt ist (z. B. Törtchen). */
    public function istStueckErtrag(): bool
    {
        return ($this->yield_kg_manual ?? $this->yield_kg) === null && (float) ($this->yield_pieces ?? 0) > 0;
    }

    /**
     * Passive Gar-/Standzeit (Köcheln, Ziehen, Kühlen) — Teil der Durchlaufzeit, bindet aber KEINEN
     * Posten und geht NICHT in die Kapazität. Bewusst mengenunabhängig (1× je Lauf): mehrere Töpfe
     * köcheln unbeaufsichtigt/überlappend, das vervielfacht die Standzeit nicht. `null` = keine.
     */
    public function standzeitMin(): ?int
    {
        $s = (int) ($this->standzeit_min ?? 0);

        return $s > 0 ? $s : null;
    }

    /** Alle Fotos des Rezepts (Media-Pool) — verlinkt an Schritte oder „allgemein". */
    public function stepPhotos(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeStepPhoto::class, 'recipe_id')
            ->orderBy('sort_order')->orderBy('id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistRecipeCategory::class, 'category_id')->ohneTeamSicht('verweis');
    }

    /** @deprecated #486 deutscher Alias → category() */
    public function kategorie(): BelongsTo
    {
        \Platform\FoodAlchemist\Support\VeralteterAlias::melde($this, __FUNCTION__, 'category');
        return $this->category();
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(FoodAlchemistVocabKochequipment::class, 'foodalchemist_recipe_equipment', 'recipe_id', 'equipment_id')
            ->withPivot('note', 'source', 'ai_confidence', 'ai_reasoning', 'fuellgrad_pct', 'ist_standard')->ohneTeamSicht('verweis');
    }

    /** Eltern-Rezepte = Rezepte, die DIESES als Sub-Rezept referenzieren (↑-Navigation). */
    public function parentIngredients(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeIngredient::class, 'referenced_recipe_id');
    }

    public function levelSuitabilities(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeNiveauEignung::class, 'recipe_id');
    }

    /** @deprecated #486 deutscher Alias → levelSuitabilities() */
    public function niveauEignungen(): HasMany
    {
        \Platform\FoodAlchemist\Support\VeralteterAlias::melde($this, __FUNCTION__, 'levelSuitabilities');
        return $this->levelSuitabilities();
    }

    public function sectorSuitabilities(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeSektorEignung::class, 'recipe_id');
    }

    /** @deprecated #486 deutscher Alias → sectorSuitabilities() */
    public function sektorEignungen(): HasMany
    {
        \Platform\FoodAlchemist\Support\VeralteterAlias::melde($this, __FUNCTION__, 'sectorSuitabilities');
        return $this->sectorSuitabilities();
    }

    // ── M6-03: Verkaufslayer (D-6) ───────────────────────────────────────

    public function dishClass(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistDishClass::class, 'dish_class_id')->ohneTeamSicht('verweis');
    }

    /** @deprecated #486 deutscher Alias → dishClass() */
    public function speisenKlasse(): BelongsTo
    {
        \Platform\FoodAlchemist\Support\VeralteterAlias::melde($this, __FUNCTION__, 'dishClass');
        return $this->dishClass();
    }

    /**
     * VK-Taxonomie Modell A (Regelwerk_Verkaufsgerichte v1.1): Die Hauptgruppe ist die
     * Kategorie und wird direkt am Rezept geführt (Klasse = nur noch Diätform).
     */
    public function dishMainGroup(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistDishMainGroup::class, 'dish_main_group_id')->ohneTeamSicht('verweis');
    }

    /** @deprecated #486 deutscher Alias → dishMainGroup() */
    public function speisenHauptgruppe(): BelongsTo
    {
        \Platform\FoodAlchemist\Support\VeralteterAlias::melde($this, __FUNCTION__, 'dishMainGroup');
        return $this->dishMainGroup();
    }

    // 98 · 3.5 6c: salesUnit()/vkEinheit() entfallen — die Einheit steht an der Darreichung (standardPresentation.unit)

    /** Darreichungs-Varianten des Gerichts (Umbau-Spec Phase 3). */
    public function presentations(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeDarreichung::class, 'recipe_id');
    }

    /** Stufe 4 · Haltbarmachungen als Varianten am Basisrezept (vakuumiert, tiefgekühlt, …). */
    public function haltbarmachungen(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipePreservation::class, 'recipe_id');
    }

    /** @deprecated #486 deutscher Alias → presentations() */
    public function darreichungen(): HasMany
    {
        \Platform\FoodAlchemist\Support\VeralteterAlias::melde($this, __FUNCTION__, 'presentations');
        return $this->presentations();
    }

    /** Die Standard-Darreichung (genau eine pro Gericht; Preis-Wahrheit). */
    public function standardPresentation(): HasOne
    {
        return $this->hasOne(FoodAlchemistRecipeDarreichung::class, 'recipe_id')
            ->where('is_standard', true);
    }

    /** @deprecated #486 deutscher Alias → standardPresentation() */
    public function standardDarreichung(): HasOne
    {
        \Platform\FoodAlchemist\Support\VeralteterAlias::melde($this, __FUNCTION__, 'standardPresentation');
        return $this->standardPresentation();
    }

    public function customerNames(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeCustomerName::class, 'recipe_id');
    }

    public function regenerations(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeRegeneration::class, 'recipe_id')->orderBy('sort_order');
    }

    /**
     * Spec 51: welcher Behälter für welchen Zweck (abfuellen | regenerieren | ausgabe | transport).
     * Gilt für JEDES Rezept — ein Basisrezept trägt hier seinen Default, ein Gericht seinen Override.
     */
    public function containers(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeContainer::class, 'recipe_id');
    }

    /** Deutscher Alias (Modul-Konvention). */
    public function behaelter(): HasMany
    {
        return $this->containers();
    }

    /** R2.6: Praxis-Feedback (Küche/Kunde/Event), neueste zuerst. */
    public function feedbacks(): HasMany
    {
        return $this->hasMany(FoodAlchemistRecipeFeedback::class, 'recipe_id')->latest();
    }

    // ── Spec 76: Lagerarten (Mehrfachauswahl) ─────────────────────────────────

    public const LAGERARTEN = ['gekuehlt', 'tiefgekuehlt', 'trocken'];

    /** Mögliche Lagerarten. Ohne Angabe abgeleitet aus Standard-Lagerart + vorhandenen Haltbarkeiten. @return list<string> */
    public function lagerarten(): array
    {
        $explizit = array_values(array_intersect(self::LAGERARTEN, (array) ($this->storage_types ?? [])));
        if ($explizit !== []) {
            return $explizit;
        }

        return array_values(array_filter(self::LAGERARTEN, fn ($a) => $this->storage_type === $a
            || ($a === 'gekuehlt' && $this->shelf_life_chilled_days !== null)
            || ($a === 'tiefgekuehlt' && $this->shelf_life_frozen_days !== null)
            || ($a === 'trocken' && $this->shelf_life_dry_days !== null)));
    }

    /** Standard-Lagerart: storage_type, sofern möglich; sonst die erste mögliche; sonst gekühlt. */
    public function standardLagerart(): string
    {
        $arten = $this->lagerarten();
        if ($this->storage_type !== null && ($arten === [] || in_array($this->storage_type, $arten, true))) {
            return (string) $this->storage_type;
        }

        return $arten[0] ?? 'gekuehlt';
    }

    /** Haltbarkeit in Tagen je Lagerart (TK: ab Einfrieren). */
    public function haltbarTage(string $lagerart): ?int
    {
        $v = match ($lagerart) {
            'tiefgekuehlt' => $this->shelf_life_frozen_days,
            'trocken' => $this->shelf_life_dry_days,
            default => $this->shelf_life_chilled_days,
        };

        return $v !== null ? (int) $v : null;
    }
}
