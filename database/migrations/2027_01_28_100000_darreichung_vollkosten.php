<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gewinn nach Vollkosten (20.12.2026): die Vollkosten je Darreichung (HK2 + Einweg je Verkaufseinheit) werden bei jeder
 * Preis-Neuberechnung mitgeschrieben, damit die Übersicht „Preise gegen Vollkosten“ alle Darreichungen ohne Neuberechnung
 * filtern und sortieren kann. vollkosten_grund = warum keine Vollkosten (z. B. „Zeiten fehlen: …“).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_recipe_presentations', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_recipe_presentations', 'vollkosten_portion')) {
                $t->decimal('vollkosten_portion', 10, 4)->nullable();
                $t->string('vollkosten_grund', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_recipe_presentations', function (Blueprint $t) {
            $t->dropColumn(['vollkosten_portion', 'vollkosten_grund']);
        });
    }
};
