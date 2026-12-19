<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plausibilitätstest 19.12.2026 (Entscheid Dominique): passive Zeit zählt nur je Durchgang, wenn sie das Gerät belegt
 * (Schmoren im Kipper). Kühlen, Ziehen, Ruhen laufen parallel und zählen einmal je Lauf. NULL = aus dem Schritttext abgeleitet.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('foodalchemist_recipe_steps', 'belegt_geraet')) {
            Schema::table('foodalchemist_recipe_steps', function (Blueprint $t) {
                $t->boolean('belegt_geraet')->nullable()->after('zeit_je_kg_min')
                    ->comment('nur passiv: true = belegt das Gerät (je Durchgang), false = parallel (einmal je Lauf), NULL = aus dem Text');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('foodalchemist_recipe_steps', 'belegt_geraet')) {
            Schema::table('foodalchemist_recipe_steps', fn (Blueprint $t) => $t->dropColumn('belegt_geraet'));
        }
    }
};
