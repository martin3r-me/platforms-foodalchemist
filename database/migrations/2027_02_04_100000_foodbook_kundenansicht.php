<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foodbook-Kundenansicht (24.12.2026): Kapitel für Kunden ausblenden und Bildausschnitt je Bilddatei.
 * Der Fokuspunkt hängt an der Datei (`datei_key` = cf<context_file_id> oder p<md5 des Pfads>), damit er an jeder Stelle
 * gilt, die dasselbe Bild zeigt, und nicht jede Bildtabelle eigene Spalten braucht.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('foodalchemist_foodbook_chapters', 'hidden_for_customers')) {
            Schema::table('foodalchemist_foodbook_chapters', function (Blueprint $table) {
                $table->boolean('hidden_for_customers')->default(false);
            });
        }
        if (! Schema::hasTable('foodalchemist_image_focus')) {
            Schema::create('foodalchemist_image_focus', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('team_id')->index();
                $table->string('datei_key', 64)->unique();
                $table->unsignedTinyInteger('x')->default(50);   // Prozent von links
                $table->unsignedTinyInteger('y')->default(50);   // Prozent von oben
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('foodalchemist_image_focus');
        if (Schema::hasColumn('foodalchemist_foodbook_chapters', 'hidden_for_customers')) {
            Schema::table('foodalchemist_foodbook_chapters', fn (Blueprint $table) => $table->dropColumn('hidden_for_customers'));
        }
    }
};
