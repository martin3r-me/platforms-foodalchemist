<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/** Eine Zeile der Packliste. `soll` NULL ist eine Lücke, keine Null. */
class FoodAlchemistKommissionPosition extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    /** Arten, die Lebensmittel sind: brauchen eine Zone und, außer trocken, einen Temperaturnachweis. */
    public const LEBENSMITTEL = ['glas', 'komponente', 'grundprodukt'];

    protected $table = 'foodalchemist_kommission_positionen';

    protected $guarded = ['id'];

    protected $casts = ['soll' => 'float', 'soll_berechnet' => 'float', 'verbrauch_kg' => 'float', 'gepackt' => 'float', 'ruecklauf_stueck' => 'float',
        'soll_von_hand' => 'boolean', 'zone_von_hand' => 'boolean', 'warm' => 'boolean', 'nachtrag' => 'boolean', 'gestrichen' => 'boolean',
        'komponenten' => 'array', 'gepackt_am' => 'datetime', 'gesperrt_am' => 'datetime', 'recipe_id' => 'integer', 'gp_id' => 'integer', 'equipment_id' => 'integer'];

    public function istLebensmittel(): bool
    {
        return in_array($this->art, self::LEBENSMITTEL, true);
    }

    public function brauchtTemperatur(): bool
    {
        return $this->istLebensmittel() && $this->zone !== 'trocken' && ! $this->gestrichen && (float) ($this->gepackt ?? $this->soll ?? 1) > 0;
    }
}
