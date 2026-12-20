<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ziel-DB (20.12.2026): Deckungsbeitrag auf Vollkosten als Kennzahl am Gericht. Ziel in den Einstellungen (leer = Marge);
 * die Rot-Grenze ist die bestehende Mindestmarge (min_margin_pct, leer = 0 %).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_team_settings', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_team_settings', 'ziel_db_pct')) {
                $t->decimal('ziel_db_pct', 6, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_team_settings', function (Blueprint $t) {
            $t->dropColumn('ziel_db_pct');
        });
    }
};
