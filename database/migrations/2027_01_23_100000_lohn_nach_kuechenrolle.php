<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lohn nach Küchenrolle je Arbeitsschritt (Auftrag Dominique 19.12.2026). Alle Felder leer = Rechnung wie bisher (Team-Satz).
 *
 *   recipe_steps:        rolle_id, personen (NULL = 1), aufsicht_pct (nur passiv, NULL = 0), aufsicht_rolle_id
 *   production_stations: standard_rolle_id (Rückfall, wenn der Schritt keine Rolle hat)
 *   vocab_kitchen_equipment (Typ): zuschlag_rolle_id (wer den Gerätezuschlag macht, z. B. Reinigen durch die Küchenhilfe)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_recipe_steps', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_recipe_steps', 'rolle_id')) {
                $t->unsignedBigInteger('rolle_id')->nullable()->after('belegt_geraet')->comment('Küchenrolle, die den Schritt macht; NULL = Standardrolle des Postens bzw. Team-Satz');
                $t->decimal('personen', 4, 2)->nullable()->after('rolle_id')->comment('Personen gleichzeitig; NULL = 1');
                $t->unsignedTinyInteger('aufsicht_pct')->nullable()->after('personen')->comment('nur passiv: Anteil der passiven Zeit mit Aufsicht (0–100), NULL = 0');
                $t->unsignedBigInteger('aufsicht_rolle_id')->nullable()->after('aufsicht_pct')->comment('Rolle der Aufsicht; NULL = Rückfall-Kette');
            }
        });
        Schema::table('foodalchemist_production_stations', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_production_stations', 'standard_rolle_id')) {
                $t->unsignedBigInteger('standard_rolle_id')->nullable()->comment('Standardrolle des Postens für den Lohn je Schritt');
            }
        });
        Schema::table('foodalchemist_vocab_kitchen_equipment', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_vocab_kitchen_equipment', 'zuschlag_rolle_id')) {
                $t->unsignedBigInteger('zuschlag_rolle_id')->nullable()->comment('am Typ: Rolle des Gerätezuschlags; NULL = Rückfall-Kette');
            }
        });
    }

    public function down(): void
    {
        foreach (['foodalchemist_recipe_steps' => ['rolle_id', 'personen', 'aufsicht_pct', 'aufsicht_rolle_id'],
            'foodalchemist_production_stations' => ['standard_rolle_id'],
            'foodalchemist_vocab_kitchen_equipment' => ['zuschlag_rolle_id']] as $tabelle => $spalten) {
            $da = array_values(array_filter($spalten, fn ($s) => Schema::hasColumn($tabelle, $s)));
            if ($da !== []) {
                Schema::table($tabelle, fn (Blueprint $t) => $t->dropColumn($da));
            }
        }
    }
};
