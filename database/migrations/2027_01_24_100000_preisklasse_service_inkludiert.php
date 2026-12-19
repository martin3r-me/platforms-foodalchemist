<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preisklassen neu (Auftrag Dominique 19.12.2026): eine Preisklasse ist Margen-Stufe (class_factor_pct) plus
 * „Service inkludiert“ ja/nein. Das Feld wirkt erst mit dem VK-Vorschlag auf Vollkosten; bis dahin nur gepflegt und lesbar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_markup_classes', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_markup_classes', 'service_inkludiert')) {
                $t->boolean('service_inkludiert')->default(false)->after('class_factor_pct')
                    ->comment('ja = Lohn vor Ort (Service, Station) steckt im Speisenpreis (Restaurant); nein = nur Küchen-Lohn');
            }
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_markup_classes', function (Blueprint $t) {
            if (Schema::hasColumn('foodalchemist_markup_classes', 'service_inkludiert')) {
                $t->dropColumn('service_inkludiert');
            }
        });
    }
};
