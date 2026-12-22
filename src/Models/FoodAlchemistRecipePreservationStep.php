<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/**
 * @ai.description Stufe 4 · Arbeitsschritt einer Haltbarmachung (nach der Herstellung): Portionieren, Vakuumieren,
 * Nachgaren, Abkühlen, Etikettieren. Zeit-Art wie bei Produktionsschritten: `einmal` (je Auftragszeile),
 * `je_durchgang` (je Ansatz), `passiv` (läuft nebenher, belastet den Posten nicht). Daraus rechnet der Planer die Zusatzzeit.
 */
class FoodAlchemistRecipePreservationStep extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    public const ZEIT_ARTEN = ['einmal', 'je_durchgang', 'passiv'];

    protected $table = 'foodalchemist_recipe_preservation_steps';

    protected $guarded = ['id'];

    protected $casts = [
        'uuid' => 'string',
        'position' => 'integer',
        'zeit_min' => 'float',
        'zeit_je_kg_min' => 'float',
        'rolle_id' => 'integer',
    ];
}
