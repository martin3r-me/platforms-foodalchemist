<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/**
 * @ai.description Foodbook-Kapitel (M11) — Makro-Struktur des Foodbooks als BAUM
 * (self-FK parent_id). Preis pro Person + Versand-Snapshot (status=sent friert
 * snapshot_json ein). Interne (titel) vs. Konsumenten-Felder (konsumententitel/claim).
 */
class FoodAlchemistFoodbookKapitel extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    protected $table = 'foodalchemist_foodbook_chapters';

    protected $guarded = ['id'];

    /** Preis-/Anlage-Modus des Kapitels (Spec 19, M3) — weiche Prüfung, Vokabular-Pflicht. */
    public const PRICING_MODES = ['paket', 'einzel', 'gemischt'];

    /**
     * Manueller Bearbeitungs-Fortschritt (Dominique 2026-08-27) — je Kapitel per Board-Dropdown gesetzt.
     * `offen` (grau) → `in_arbeit` (gelb) → `fertig` (grün). „fertig" treibt Board-Punkt + KPI „Fertig X/Y".
     * Getrennt von released_at (materialisiert) und status (Versand).
     */
    public const FORTSCHRITT_STUFEN = ['offen', 'in_arbeit', 'fertig'];

    /**
     * Kreativ-Modus (Spec 19, E9.1) — kanonisch, Vokabular-Pflicht (kein Freitext).
     * voll_kreativ = leere Leinwand · hybrid = Pairing + Verfügbarkeits-Marker · datenbank = vom Bestand.
     * NULL am Kapitel ⇒ erbt Foodbook-Default; nirgends gesetzt ⇒ CREATIVE_MODE_DEFAULT.
     */
    public const CREATIVE_MODES = ['voll_kreativ', 'hybrid', 'datenbank'];
    public const CREATIVE_MODE_DEFAULT = 'hybrid';

    protected $casts = [
        'uuid' => 'string',
        'position' => 'integer',
        'price_per_person' => 'decimal:2',
        'snapshot_at' => 'datetime',
        'snapshot_json' => 'array',
        // SOLL-Ziele (Spec 19, M3)
        'target_count' => 'integer',
        'price_anchor' => 'decimal:2',
        'price_min' => 'decimal:2',
        'price_max' => 'decimal:2',
        'target_food_cost_pct' => 'decimal:2',
        // Anlage-Stand (Kapitel-Go, E7.3)
        'is_struktur' => 'boolean',
        'hidden_for_customers' => 'boolean',   // nicht in Kundenansicht, Menü und Kundenpreis; Küchen-Handbuch und interne Sicht zeigen es
        'released_at' => 'datetime',
        'release_result' => 'array',
    ];

    public function foodbook(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistFoodbook::class, 'foodbook_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    // B (Dominique 2026-08-31): LEBENDES Format-Kapitel — ein Kapitel mit gesetztem `format_id` rendert
    // Identität + Editionen LIVE aus dem verknüpften Format ({@see FoodbookService::dokumentDaten}); die
    // Format-Zusammensetzung (Editionen rein/raus) wirkt durch, statt einer Einmal-Expansion. Reaktiviert
    // die 2026-08-24 entfernte Mechanik, jetzt über format_slots (nicht die abgelöste editions-Relation).
    public function format(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistFormat::class, 'format_id')
            ->withoutGlobalScope(\Platform\FoodAlchemist\Models\Scopes\OhneFassungenScope::class)->ohneTeamSicht('verweis');   // Spec 82: Verweis löst auch Fassungen auf
    }

    /** Diskriminator: rendert dieses Kapitel seinen Inhalt live aus dem verknüpften Format? */
    public function istFormatKapitel(): bool
    {
        return $this->format_id !== null;
    }

    /** Optionaler Outlet-Tag (Spec 19, E3.6) — lose BelongsTo, keine harte FK. */
    public function outlet(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistOutlet::class, 'outlet_id')->ohneTeamSicht('verweis');
    }

    /** Kapitel-Servierform-Override (Spec 19, M3) — Scharnier DarreichungResolver::fuerBlock (E7.1). */
    public function servingForm(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistServierform::class, 'serving_form_id')->ohneTeamSicht('verweis');
    }

    /** Kapitel-Einsatzmoment-Override (Spec 19, M3) — sonst Foodbook-Default in der Kaskade. */
    public function serviceMoment(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistEinsatzmoment::class, 'service_moment_id')->ohneTeamSicht('verweis');
    }

    /**
     * Foodbook #2: Schreibstil-Override PRO KAPITEL. NULL = erbt den Standard aus den Concepten.
     * Gesetzt = die Concept-Wordings dieses Kapitels werden in diesem Stil neu betextet und
     * foodbook-lokal als Block-Override gespeichert (Snapshot; das Concept bleibt unangetastet).
     */
    public function writingStyle(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistWritingStyle::class, 'writing_style_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(FoodAlchemistFoodbookBlock::class, 'chapter_id')->orderBy('position');
    }

    /** Spec 43: zusätzliche Präsentations-Bilder (kleine Galerie neben dem Kapitel-Bild image_*). */
    public function images(): HasMany
    {
        return $this->hasMany(FoodAlchemistFoodbookChapterImage::class, 'chapter_id')->orderBy('sort_order')->orderBy('id');
    }

    /** Zielgruppen des Kapitels (Spec 19, M1) — 1–n, überschreiben Foodbook-Default in der Kaskade. */
    public function targetGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            FoodAlchemistTargetGroup::class,
            'foodalchemist_chapter_target_groups',
            'chapter_id',
            'target_group_id'
        );
    }

    /** Kreativ-Skizzen dieses Kapitels (Spec 19, M4). */
    public function dishIdeas(): HasMany
    {
        return $this->hasMany(FoodAlchemistDishIdea::class, 'chapter_id');
    }

    /** Paket-Skizzengruppen dieses Kapitels (Spec 19, M4). */
    public function dishIdeaGroups(): HasMany
    {
        return $this->hasMany(FoodAlchemistDishIdeaGroup::class, 'chapter_id');
    }
}
