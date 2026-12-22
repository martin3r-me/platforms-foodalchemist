<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stufe 4 · Haltbarmachung: Vorlage-Schritte am Verfahren (Dominique 22.12.2026).
 *
 * `vorlage_schritte` (JSON, Liste von {text, zeit_art, zeit_min, zeit_je_kg_min}) füllt die Schritte vor, wenn ein Verfahren neu an ein
 * Basisrezept gehängt wird; danach gehören die Schritte der Variante und sind dort änderbar. Sicherheitsrelevante Schritte
 * (Kerntemperatur messen, abkühlen, etikettieren) stehen so immer drin. Die KI bekommt die Vorlage als Grundgerüst.
 * Nur eine neue, leere Spalte: bestehende Daten bleiben unverändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('foodalchemist_preservation_methods')
            && ! Schema::hasColumn('foodalchemist_preservation_methods', 'vorlage_schritte')) {
            Schema::table('foodalchemist_preservation_methods', function (Blueprint $table) {
                $table->json('vorlage_schritte')->nullable()->after('quelle');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('foodalchemist_preservation_methods', 'vorlage_schritte')) {
            Schema::table('foodalchemist_preservation_methods', function (Blueprint $table) {
                $table->dropColumn('vorlage_schritte');
            });
        }
    }
};
