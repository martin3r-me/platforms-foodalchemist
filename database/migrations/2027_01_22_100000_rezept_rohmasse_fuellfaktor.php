<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plausibilitätstest 19.12.2026: das Gerät fasst die Füllmenge (Rohmasse vor Garverlust), nicht den Ertrag. Brühe: 1,85 kg Rohmasse → 0,585 kg Ertrag.
 * Spalte rohmasse_kg (vom Recompute gepflegt wie yield_kg) + einmaliger Nachtrag für Basisrezepte (nur diese Spalte, ohne Recompute-Kaskade).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('foodalchemist_recipes', 'rohmasse_kg')) {
            Schema::table('foodalchemist_recipes', fn (Blueprint $t) => $t->decimal('rohmasse_kg', 12, 3)->nullable()->after('yield_kg'));
        }

        $svc = app(\Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService::class);
        \Platform\FoodAlchemist\Models\FoodAlchemistRecipe::ohneTeamSicht('migration rohmasse')
            ->withoutGlobalScopes()
            ->where('is_sales_recipe', false)->whereNull('rohmasse_kg')->whereNotNull('yield_kg')
            ->select(['id', 'team_id'])->orderBy('id')
            ->chunkById(200, function ($rezepte) use ($svc) {
                foreach ($rezepte as $r) {
                    try {
                        $kg = $svc->rohmasseKg($r);
                    } catch (\Throwable $e) {
                        continue;                                  // Nachtrag ist Komfort; der nächste Recompute setzt den Wert
                    }
                    if ($kg !== null) {
                        DB::table('foodalchemist_recipes')->where('id', $r->id)->update(['rohmasse_kg' => $kg]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('foodalchemist_recipes', 'rohmasse_kg')) {
            Schema::table('foodalchemist_recipes', fn (Blueprint $t) => $t->dropColumn('rohmasse_kg'));
        }
    }
};
