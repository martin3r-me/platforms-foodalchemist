<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/**
 * @ai.description Koch-Equipment-Vokabular (D-5 §2.3, 40 Einträge) —
 * Equipment-Chips im Rezept-Editor; CRUD folgt mit V-20 (D-1).
 */
class FoodAlchemistVocabKochequipment extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    protected $table = 'foodalchemist_vocab_kitchen_equipment';

    protected $guarded = ['id'];

    protected $casts = ['is_inactive' => 'boolean', 'is_standard' => 'boolean', 'volumen_l' => 'float',
        'einschuebe' => 'integer', 'zuschlag_je_durchgang_min' => 'float', 'parent_id' => 'integer'];

    /** Spec Geräte/Ansatz §5.1: nur Gerätetypen (keine Größen-Varianten). Rezept-Chips, KI-Vokabular und Typ-Listen filtern hiermit. */
    public function scopeTypen($query)
    {
        return $query->whereNull('parent_id');
    }

    /** Größen-Varianten dieses Gerätetyps (Topf 50 l, Kombidämpfer 20-1/1 …). */
    public function varianten(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** Gerätetyp dieser Variante (NULL am Typ selbst). */
    public function typ(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function istVariante(): bool
    {
        return $this->parent_id !== null;
    }

    /** Spec 82 §13 I: Basis-Katalog — global lesen alle, schreiben nur der Master (siehe BelongsToTeamHierarchy::isOwnedBy). */
    public static function istBasisKatalog(): bool
    {
        return true;
    }
}
