<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * 21.12.2026 (Basisrezept #2865): Platzhalter-GP ohne Preis zählt mit 0 € als bepreist — betroffene Rezepte einmal neu rechnen.
 * Keine Schemaänderung; der Lauf geht als Job in die Queue.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('foodalchemist_recipe_ingredients') && Schema::hasTable('foodalchemist_gps')) {
            \Platform\FoodAlchemist\Jobs\RecomputePlatzhalterRezepteJob::dispatch();
        }
    }

    public function down(): void {}
};
