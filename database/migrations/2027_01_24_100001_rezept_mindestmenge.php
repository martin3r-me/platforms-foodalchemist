<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wareneinsatz nach Bedarf (Auftrag Dominique 19.12.2026): Basisrezepte werden nicht mehr auf ganze Ansätze aufgerundet.
 * Statt dessen die Mindestmenge je Basisrezept (Pflicht in REIFE): 0 = beliebig teilbar. Zukauf = Gebinde des Leit-Artikels (live).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_recipes', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_recipes', 'ansatz_min_kg')) {
                $t->decimal('ansatz_min_kg', 10, 3)->nullable()->after('batch_max_kg')
                    ->comment('Mindestmenge je Produktion in kg; 0 = beliebig teilbar; NULL = nicht gepflegt');
                $t->string('ansatz_min_quelle', 16)->nullable()->after('ansatz_min_kg')->comment('gebinde | technik | manuell | ki');
            }
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_recipes', function (Blueprint $t) {
            if (Schema::hasColumn('foodalchemist_recipes', 'ansatz_min_kg')) {
                $t->dropColumn(['ansatz_min_kg', 'ansatz_min_quelle']);
            }
        });
    }
};
