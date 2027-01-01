<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/** Mit der Uhr gemessene Zeit in Minuten, nie als Faktor auf die Schätzung ({@see \Platform\FoodAlchemist\Services\Produktion\ZeitMessungService}). */
class FoodAlchemistZeitMessung extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    protected $table = 'foodalchemist_zeit_messungen';

    protected $guarded = ['id'];

    protected $casts = ['menge' => 'float', 'minuten' => 'float', 'personen' => 'float', 'gemessen_am' => 'date', 'step_id' => 'integer', 'recipe_id' => 'integer'];
}
