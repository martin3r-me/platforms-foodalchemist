<?php

namespace Platform\FoodAlchemist\Services\Rezept;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;

/**
 * Spec Geräte/Ansatz §10a — Eingaben aus Editor und recipes.PUT, die Geräte und Zeitquelle eines Rezepts betreffen
 * (aus {@see RecipeService} herausgelöst, Spec 85 §1: Dateigröße). Geräte sind eine menschliche Entscheidung (`source` manual).
 */
class RezeptGeraeteEingabe
{
    /**
     * `geraete` = [{equipment_id, fuellgrad_pct, ist_standard}] oder `equipment_ids` (kompatibel, Füllgrad/Standard bleiben).
     * null = nicht übergeben. Neue Geräte müssen sichtbar sein (CQ 2.1d).
     *
     * @return array<int, array{source:string, fuellgrad_pct:?int, ist_standard:bool}>|null
     */
    public function zeilen(Team $team, array $in, ?FoodAlchemistRecipe $bisher = null): ?array
    {
        // Spec Geräte/Ansatz §10a: `geraete` = [{equipment_id, fuellgrad_pct, ist_standard}] (Füllgrad und Standard je Typ);
        // `equipment_ids` bleibt kompatibel (Füllgrad/Standard bestehender Zeilen bleiben dabei erhalten).
        $alt = $bisher !== null
            ? \Illuminate\Support\Facades\DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $bisher->id)->get()->keyBy('equipment_id')
            : collect();
        if (is_array($in['geraete'] ?? null)) {
            $zeilen = [];
            foreach ($in['geraete'] as $g) {
                $id = (int) (is_array($g) ? ($g['equipment_id'] ?? 0) : $g);
                if ($id <= 0) {
                    continue;
                }
                $fg = is_array($g) && array_key_exists('fuellgrad_pct', $g) ? $g['fuellgrad_pct'] : ($alt->get($id)?->fuellgrad_pct);
                if ($fg !== null && (! is_numeric($fg) || (int) $fg < 5 || (int) $fg > 100)) {
                    throw new \RuntimeException('fuellgrad_pct: 5 bis 100 (Prozent).');
                }
                $zeilen[$id] = ['source' => 'manual', 'fuellgrad_pct' => $fg !== null ? (int) $fg : null,
                    'ist_standard' => is_array($g) ? (bool) ($g['ist_standard'] ?? false) : (bool) ($alt->get($id)?->ist_standard ?? false)];
            }
            if (count(array_filter($zeilen, fn ($z) => $z['ist_standard'])) > 1) {
                throw new \RuntimeException('Höchstens ein Standardgerät je Rezept (ist_standard).');
            }
        } elseif (is_array($in['equipment_ids'] ?? null)) {
            $zeilen = [];
            foreach (array_unique(array_filter(array_map('intval', $in['equipment_ids']), fn ($id) => $id > 0)) as $id) {
                $zeilen[$id] = ['source' => 'manual', 'fuellgrad_pct' => $alt->get($id)?->fuellgrad_pct,
                    'ist_standard' => (bool) ($alt->get($id)?->ist_standard ?? false)];
            }
        } else {
            return null;
        }
        $ids = array_keys($zeilen);
        \Platform\FoodAlchemist\Support\Verweisziel::pruefeIds(\Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment::class, $team, array_diff($ids, $bisher?->equipment()->allRelatedIds()->map(fn ($id) => (int) $id)->all() ?? []), 'Gerät');
        app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->vergiss();

        return $zeilen;
    }

    /** Von Hand geänderte Zeitfelder gewinnen über die Schrittsummen (§5.5); `zeiten_quelle` setzt die Quelle ausdrücklich. */
    public function zeitenQuelle(FoodAlchemistRecipe $recipe, array $in): void
    {
        if ($recipe->wasChanged(['setup_time_min', 'work_time_min', 'variable_work_time_min', 'standzeit_min'])
            && ($in['zeiten_quelle'] ?? null) !== 'schritte') {
            app(\Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService::class)->markiereManuell($recipe);
        } elseif (($in['zeiten_quelle'] ?? null) === 'manuell') {
            \Illuminate\Support\Facades\DB::table('foodalchemist_recipes')->where('id', $recipe->id)->update(['zeiten_quelle' => 'manuell']);
        } elseif (($in['zeiten_quelle'] ?? null) === 'schritte') {
            \Illuminate\Support\Facades\DB::table('foodalchemist_recipes')->where('id', $recipe->id)->update(['zeiten_quelle' => 'schritte']);
            app(\Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService::class)->aktualisiere($recipe->fresh());
        }
    }
}
