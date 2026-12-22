<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/**
 * @ai.description Stufe 4 Auto-Produktionsplaner · Verfahren der Haltbarmachung (vakuumiert und nachgegart,
 * tiefgekühlt, Halbkonserve …) mit Höchst-Haltbarkeit, Lagerart und Freigabe-Status. Vererbt über die Team-Kette:
 * das Master-Team pflegt den Katalog, Kind-Teams lesen ihn.
 *
 * Sicherheitsregel: In Planung und Auftragszeilen wirkt nur `freigegeben`. Freigeben kann nur ein Mensch mit
 * FA-Stufe „freigeben“ über die Einstellungen, nie ein Agent über MCP ({@see \Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService::freigeben}).
 */
class FoodAlchemistPreservationMethod extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    public const STATUS = ['entwurf', 'freigegeben', 'gesperrt'];

    public const LAGERARTEN = ['gekuehlt', 'tiefgekuehlt', 'trocken'];

    protected $table = 'foodalchemist_preservation_methods';

    protected $guarded = ['id'];

    protected $casts = [
        'uuid' => 'string',
        'max_temp_c' => 'decimal:1',
        'max_haltbarkeit_tage' => 'integer',
        'nach_oeffnen_tage' => 'integer',
        'auftau_tage' => 'integer',
        'ph_pflicht' => 'boolean',
        'ph_grenzwert' => 'decimal:2',
        'freigegeben_am' => 'datetime',
        'vorlage_schritte' => 'array',
    ];

    public function istFreigegeben(): bool
    {
        return $this->status === 'freigegeben' && $this->deleted_at === null;
    }
}
