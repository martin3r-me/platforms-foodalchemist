<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/** Packliste einer Veranstaltung ({@see \Platform\FoodAlchemist\Services\Produktion\KommissionService}). Gehört strikt dem eigenen Team. */
class FoodAlchemistKommission extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    protected $table = 'foodalchemist_kommissionen';

    protected $guarded = ['id'];

    protected $casts = ['ziele' => 'array', 'warnungen' => 'array', 'datum' => 'date', 'plan_date' => 'date', 'freigegeben_am' => 'datetime',
        'station_id' => 'integer', 'offer_id' => 'integer', 'arbeitszeit_min' => 'integer'];

    public function positionen(): HasMany
    {
        return $this->hasMany(FoodAlchemistKommissionPosition::class, 'kommission_id')->orderBy('position')->orderBy('id');
    }
}
