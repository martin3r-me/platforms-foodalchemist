<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preisbasis „je Stück“ (Dominique 21.12.2026): Delta Fleisch liefert über Necta den Preis je Stück, bestellt wird im Karton
 * (401984 „Kartoffelwaffel, ST (85 GR)“: 1,17 € je Stück, Karton 48 Stück). Am Artikel steht, ob der gelieferte Preis je
 * Bestelleinheit (NULL, Standard) oder je Stück gilt; je Stück rechnet der Import ihn × Stück je Bestelleinheit in den
 * Kartonpreis um und hält den gelieferten Wert in `price_geliefert` fest.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_supplier_items', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_supplier_items', 'preisbasis')) {
                $t->string('preisbasis', 12)->nullable()->comment('NULL = Preis je Bestelleinheit, stueck = Lieferant liefert den Preis je Stück');
                $t->string('preisbasis_quelle', 12)->nullable()->comment('erkannt (Import-Regel) | manuell');
                $t->decimal('stueck_je_bestelleinheit', 10, 3)->nullable()->comment('Faktor Stückpreis → Preis je Bestelleinheit');
            }
        });
        foreach (['foodalchemist_prices', 'foodalchemist_price_history'] as $tabelle) {
            if (! Schema::hasTable($tabelle)) {
                continue;
            }
            Schema::table($tabelle, function (Blueprint $t) use ($tabelle) {
                if (! Schema::hasColumn($tabelle, 'price_geliefert')) {
                    $t->decimal('price_geliefert', 12, 4)->nullable()->comment('Vom Lieferanten gelieferter Stückpreis, wenn price umgerechnet wurde');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('foodalchemist_supplier_items', function (Blueprint $t) {
            $t->dropColumn(['preisbasis', 'preisbasis_quelle', 'stueck_je_bestelleinheit']);
        });
        foreach (['foodalchemist_prices', 'foodalchemist_price_history'] as $tabelle) {
            if (Schema::hasColumn($tabelle, 'price_geliefert')) {
                Schema::table($tabelle, fn (Blueprint $t) => $t->dropColumn('price_geliefert'));
            }
        }
    }
};
