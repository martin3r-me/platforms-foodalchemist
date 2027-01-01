<?php

namespace Platform\FoodAlchemist\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Platform\ActivityLog\Traits\LogsActivity;
use Platform\FoodAlchemist\Models\Concerns\BelongsToTeamHierarchy;
use Platform\FoodAlchemist\Models\Concerns\HasUuidV7;

/**
 * @ai.description Ein Zubereitungs-Schritt (Spec 27 „Step-by-Step-Zubereitung", Phase 1).
 * Master der Zubereitung: Nummer = `position` (1-basiert, entsteht aus der Reihenfolge),
 * Abschnitts-Überschrift = `phase` (ersetzt `##` im alten Markdown), Anweisung = `text`.
 * Fotos hängen many-to-many am Schritt-Datensatz (Pivot `..._recipe_step_photo_links`),
 * nicht mehr an einer getippten Nummer.
 *
 * Schreibweg ist AUSSCHLIESSLICH der RecipeStepService — er hält nach jedem Schreiben den
 * gerenderten Lese-Spiegel nach (EINBAHN Schritte → Markdown): `recipes.preparation` für die
 * Ebene `produktion`, `recipes.plating_text` für die Ebene `anrichten`.
 *
 * `ebene` (2026-09-04, Regelwerk Verkaufsgerichte §3) trennt die beiden Anleitungs-Ebenen in
 * DERSELBEN Tabelle: `produktion` = Herstellung (Basisrezept) bzw. Fertigstellen (Gericht),
 * `anrichten` = Teller-Aufbau am Pass. `position` läuft je Ebene bei 1 los.
 */
class FoodAlchemistRecipeStep extends Model
{
    use HasUuidV7, LogsActivity, BelongsToTeamHierarchy, SoftDeletes;

    protected $table = 'foodalchemist_recipe_steps';

    protected $guarded = ['id'];

    protected $casts = [
        'uuid' => 'string',
        'position' => 'integer',
        'zeit_fix_min' => 'float',
        'zeit_je_kg_min' => 'float',
        'belegt_geraet' => 'boolean',
        'rolle_id' => 'integer',
        'personen' => 'float',
        'aufsicht_pct' => 'integer',
        'aufsicht_rolle_id' => 'integer',
        'equipment_id' => 'integer',
        'geraet_zwingend' => 'boolean',
        'haengt_ab_von' => 'integer',
    ];

    /**
     * Passive Schritte, die das Gerät NICHT belegen (laufen parallel, einmal je Lauf): Kühlen, Ruhen, Durchziehen, Marinieren …
     * Alles andere Passive (Schmoren, Garen, Simmern, „ziehen lassen“ im Topf) belegt das Gerät und zählt je Durchgang.
     */
    public const MUSTER_PASSIV_FREI = '/k(ü|ue)hl|kalt stell|ruhen|rasten|durchzieh|marinier|quell|gehen lassen|auftau|einfrier|frost|(ü|ue)ber nacht|fest werden|stocken lassen|setzen lassen|abtropf|trockn/u';

    /** Belegt dieser (passive) Schritt das Gerät? Gepflegter Wert, sonst aus dem Text abgeleitet. */
    public function belegtGeraet(): bool
    {
        if ($this->belegt_geraet !== null) {
            return (bool) $this->belegt_geraet;
        }

        return preg_match(self::MUSTER_PASSIV_FREI, mb_strtolower((string) $this->text)) !== 1;
    }

    /** Spec Geräte/Ansatz §5.4: wie ein Produktionsschritt mit der Menge wächst. */
    /** Lohn nach Küchenrolle (19.12.2026): Rolle, Personen und Aufsicht des Schritts für die Tool-Ausgaben. @return array<string, mixed> */
    public function lohnFelder(): array
    {
        return [
            'rolle_id' => $this->rolle_id, 'personen' => $this->personen ?? 1.0,
            'aufsicht_pct' => $this->zeit_art === self::ZEIT_PASSIV ? (int) ($this->aufsicht_pct ?? 0) : null,
            'aufsicht_rolle_id' => $this->zeit_art === self::ZEIT_PASSIV ? $this->aufsicht_rolle_id : null,
        ];
    }

    /** Gerät und Reihenfolge des Schritts für die Tool-Ausgaben (01.01.2027). @return array<string, mixed> */
    public function geraeteFelder(): array
    {
        return ['equipment_id' => $this->equipment_id, 'geraet_zwingend' => $this->geraet_zwingend, 'haengt_ab_von' => $this->haengt_ab_von];
    }

    public const ZEIT_EINMAL = 'einmal';

    public const ZEIT_JE_DURCHGANG = 'je_durchgang';

    public const ZEIT_PASSIV = 'passiv';

    /** Herkunft der Zeit; `manual` und `gemessen` überschreibt die KI nie. */
    public const QUELLE_KI = 'ki';

    public const QUELLE_MANUAL = 'manual';

    public const QUELLE_GEMESSEN = 'gemessen';

    /** @var list<string> */
    public const QUELLEN = [self::QUELLE_KI, self::QUELLE_MANUAL, self::QUELLE_GEMESSEN];

    /** @var list<string> */
    public const QUELLEN_GESCHUETZT = [self::QUELLE_MANUAL, self::QUELLE_GEMESSEN];

    /** @var list<string> */
    public const ZEIT_ARTEN = [self::ZEIT_EINMAL, self::ZEIT_JE_DURCHGANG, self::ZEIT_PASSIV];

    /** Herstellung (Basisrezept) bzw. Fertigstellen (Gericht) — Adressat ist die Küche. */
    public const EBENE_PRODUKTION = 'produktion';

    /** Teller-Aufbau — Adressat ist der Pass. */
    public const EBENE_ANRICHTEN = 'anrichten';

    /** @var list<string> */
    public const EBENEN = [self::EBENE_PRODUKTION, self::EBENE_ANRICHTEN];

    /** Spiegel-Feld je Ebene (EINBAHN Schritte → Markdown). */
    public const SPIEGEL_FELD = [
        self::EBENE_PRODUKTION => 'preparation',
        self::EBENE_ANRICHTEN => 'plating_text',
    ];

    /** @param  \Illuminate\Database\Eloquent\Builder<self>  $query */
    public function scopeEbene($query, string $ebene)
    {
        return $query->where('ebene', $ebene);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(FoodAlchemistRecipe::class, 'recipe_id')
            ->withoutGlobalScope(\Platform\FoodAlchemist\Models\Scopes\OhneFassungenScope::class)->ohneTeamSicht('verweis');   // Spec 82: Verweis löst auch Fassungen auf
    }

    /**
     * Fotos dieses Schritts. M:N — ein Foto darf an mehreren Schritten hängen
     * (z.B. dasselbe Mise-en-Place-Bild bei Vorbereitung und Anrichten).
     */
    public function photos(): BelongsToMany
    {
        return $this->belongsToMany(
            FoodAlchemistRecipeStepPhoto::class,
            'foodalchemist_recipe_step_photo_links',
            'step_id',
            'photo_id'
        )->withPivot('position')->withTimestamps()
            ->orderBy('foodalchemist_recipe_step_photo_links.position');
    }
}
