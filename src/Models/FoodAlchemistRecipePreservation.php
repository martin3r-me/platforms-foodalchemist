<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/**
 * @ai.description Stufe 4 · Haltbarmachung als Variante am Basisrezept (Muster Darreichung: dünne Zeile, kein
 * Kopieren der Rezeptur). Verweist auf ein Verfahren und trägt die eigene Haltbarkeit (höchstens die des Verfahrens)
 * und die Zusatzzeit je Ansatz. Der Planer leitet daraus den möglichen Vorlauf ab.
 */
class FoodAlchemistRecipePreservation extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    protected $table = 'foodalchemist_recipe_preservations';

    protected $guarded = ['id'];

    protected $casts = [
        'uuid' => 'string',
        'haltbarkeit_tage' => 'integer',
        'zusatz_min_je_ansatz' => 'integer',
        'verpackung_eur_je_ansatz' => 'decimal:2',
        'garverlust_pct' => 'decimal:2',
        'ph_wert' => 'decimal:2',
        'ph_gemessen_am' => 'date',
        'is_standard' => 'boolean',
    ];

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistRecipe::class, 'recipe_id');
    }

    /** Arbeitsschritte nach der Herstellung, in Reihenfolge. */
    public function schritte(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FoodAlchemistRecipePreservationStep::class, 'recipe_preservation_id')->orderBy('position')->orderBy('id');
    }

    public function verfahren(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistPreservationMethod::class, 'preservation_method_id')->withTrashed();
    }
}
