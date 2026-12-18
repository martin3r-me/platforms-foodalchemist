<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Übergabe A1.2 (18.12.2026): Fremdschlüssel aus Importen (z. B. `necta:9183493`) je Team und Objektart.
 * Ein zweiter POST mit demselben Schlüssel liefert das bestehende Objekt statt einer Dublette.
 *
 * Eigene Tabelle statt Spalte am Rezept/Konzept: Fassungs-Hash und Kopien (Fassungen, Angebotskopien) bleiben unberührt,
 * und der eindeutige Index kann nicht durch eine Kopie verletzt werden.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('foodalchemist_external_refs')) {
            return;
        }
        Schema::create('foodalchemist_external_refs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('team_id');
            $table->string('objekt', 20);          // recipe | concept
            $table->string('external_ref', 191);
            $table->unsignedBigInteger('objekt_id');
            $table->timestamps();
            $table->unique(['team_id', 'objekt', 'external_ref'], 'fa_external_refs_team_objekt_ref_unique');
            $table->index(['objekt', 'objekt_id'], 'fa_external_refs_objekt_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foodalchemist_external_refs');
    }
};
