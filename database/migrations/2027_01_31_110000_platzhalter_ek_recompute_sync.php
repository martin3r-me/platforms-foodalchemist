<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Nachtrag 21.12.2026: der per Queue gestellte Platzhalter-Recompute kam live nicht an (Rezepte mit Wasser blieben „EK unvollständig").
 * Jetzt direkt im Deploy rechnen — idempotent; ein Fehler wird gemeldet, hält den Deploy aber nicht an.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('foodalchemist_recipe_ingredients') || ! Schema::hasTable('foodalchemist_gps')) {
            return;
        }
        try {
            \Platform\FoodAlchemist\Jobs\RecomputePlatzhalterRezepteJob::dispatchSync();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function down(): void {}
};
