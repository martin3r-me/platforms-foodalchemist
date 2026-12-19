<?php

namespace Platform\FoodAlchemist\Services\Rezept;

use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;

/** Duplizieren: alles, was die Produktion rechnet, geht mit in die Kopie. */
class RezeptKopieProduktion
{
    /**
     * Testbefund 19.12.2026: die Kopie rechnet wie das Original — Geräte (Füllgrad, Standard),
     * Schritte mit Zeiten (beide Ebenen), Dichteklasse, Zeit- und Planer-Felder.
     */
    public function kopiere(Team $team, FoodAlchemistRecipe $original, FoodAlchemistRecipe $kopie): void
    {
        $felder = ['dichteklasse', 'dichteklasse_source', 'yield_kg_manual', 'work_time_min', 'setup_time_min',
            'variable_work_time_min', 'variable_work_time_basis', 'standzeit_min', 'batch_max_kg', 'batch_max_pieces',
            'default_station_id', 'max_vorlauf_tage', 'temperature', 'function'];
        $werte = [];
        foreach ($felder as $f) {
            if (\Illuminate\Support\Facades\Schema::hasColumn($original->getTable(), $f)) {
                $werte[$f] = $original->getAttribute($f);
            }
        }
        $kopie->forceFill($werte)->saveQuietly();

        foreach (DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $original->id)->get() as $g) {
            $zeile = (array) $g;
            unset($zeile['id']);
            DB::table('foodalchemist_recipe_equipment')->insertOrIgnore(
                ['recipe_id' => $kopie->id, 'created_at' => now(), 'updated_at' => now()] + $zeile,
            );
        }
        foreach (\Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::where('recipe_id', $original->id)->orderBy('id')->get() as $schritt) {
            $neu = $schritt->replicate(['uuid']);
            $neu->recipe_id = $kopie->id;
            $neu->team_id = $team->id;
            $neu->save();
        }
    }
}
