<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/**
 * @ai.description Bildausschnitt (Fokuspunkt in Prozent) einer Bilddatei: welcher Punkt beim Zuschneiden in der
 * Präsentation sichtbar bleibt. Schlüssel ist die Datei, nicht das Objekt. Ohne Zeile gilt die Mitte (50/50).
 */
class FoodAlchemistImageFocus extends Model
{
    use HasUuidV7, LogsActivity, SoftDeletes, BelongsToTeamHierarchy;

    protected $table = 'foodalchemist_image_focus';

    protected $guarded = ['id'];

    protected $casts = ['uuid' => 'string', 'x' => 'integer', 'y' => 'integer'];
}
