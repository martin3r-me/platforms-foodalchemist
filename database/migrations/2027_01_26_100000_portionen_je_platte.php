<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Standard „Portionen je Ausgabeplatte“ (20.12.2026): Darreichungszeit je Platte/Behälter rechnet ohne hinterlegte Ausgabe-Behälter
 * über diesen Team-Wert (Standard 20) statt die Zeit wegzulassen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_team_settings', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_team_settings', 'portionen_je_platte')) {
                $t->unsignedInteger('portionen_je_platte')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_team_settings', function (Blueprint $t) {
            $t->dropColumn('portionen_je_platte');
        });
    }
};
