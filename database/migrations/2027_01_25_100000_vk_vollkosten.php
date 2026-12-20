<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * VK-Vorschlag auf Vollkosten (20.12.2026): Schalter je Team (basissatz = bisher, vollkosten = neu) und Zuschlag auf
 * Einweg-Gefäß und Zubehör, die nicht durch Marge und Klassenfaktor laufen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_team_settings', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_team_settings', 'vk_methode')) {
                $t->string('vk_methode', 16)->nullable();
            }
            if (! Schema::hasColumn('foodalchemist_team_settings', 'verpackung_zuschlag_pct')) {
                $t->decimal('verpackung_zuschlag_pct', 6, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_team_settings', function (Blueprint $t) {
            $t->dropColumn(['vk_methode', 'verpackung_zuschlag_pct']);
        });
    }
};
