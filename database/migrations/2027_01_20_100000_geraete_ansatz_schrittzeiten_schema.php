<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec „Geräte, Ansatz und Arbeitszeit je Arbeitsschritt" (18.12.2026), Abschnitt 5 — nur Schema.
 *
 * - Geräteliste: Varianten hängen per `parent_id` an ihrem Gerätetyp. Bestehende Einträge bleiben Typen (parent_id NULL).
 *   `kapazitaet_art` (volumen | einschuebe) steht am Typ, `volumen_l` bzw. `einschuebe` an der Variante,
 *   `zuschlag_je_durchgang_min` (E7, Standard 0) am Typ.
 * - Rezept ↔ Gerätetyp: `fuellgrad_pct` (NULL = 80 %) und `ist_standard` (höchstens eins je Rezept, der Service hält das).
 * - Arbeitsschritte (nur Ebene produktion): `zeit_art` (einmal | je_durchgang | passiv), feste Minuten, Minuten je kg, Quelle.
 * - Rezept: `zeiten_quelle` (schritte | manuell) — ob die Zeitfelder aus den Schritten gerechnet oder von Hand gepflegt sind.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_vocab_kitchen_equipment', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_vocab_kitchen_equipment', 'parent_id')) {
                $t->unsignedBigInteger('parent_id')->nullable()->index()->comment('Variante → Gerätetyp; NULL = Gerätetyp');
                $t->string('kapazitaet_art', 12)->nullable()->comment('nur am Typ: volumen | einschuebe');
                $t->decimal('volumen_l', 8, 2)->nullable()->comment('Variante, z. B. Topf 50 l');
                $t->unsignedSmallInteger('einschuebe')->nullable()->comment('Variante: GN-1/1-Einschübe, z. B. Kombi 20-1/1 = 20');
                $t->decimal('zuschlag_je_durchgang_min', 6, 2)->default(0)->comment('am Typ, E7: optionaler Gerätezuschlag je Durchgang');
            }
        });

        Schema::table('foodalchemist_recipe_equipment', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_recipe_equipment', 'fuellgrad_pct')) {
                $t->unsignedTinyInteger('fuellgrad_pct')->nullable()->comment('NULL = 80 %; nur Volumen-Geräte');
                $t->boolean('ist_standard')->default(false)->comment('Standardgerät, höchstens eins je Rezept');
            }
        });

        Schema::table('foodalchemist_recipe_steps', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_recipe_steps', 'zeit_art')) {
                $t->string('zeit_art', 16)->nullable()->comment('einmal | je_durchgang | passiv (nur Ebene produktion)');
                $t->decimal('zeit_fix_min', 8, 2)->nullable()->comment('feste Minuten: einmal je Auftrag bzw. je Durchgang');
                $t->decimal('zeit_je_kg_min', 8, 3)->nullable()->comment('Minuten je kg Gesamtmenge');
                $t->string('zeit_quelle', 8)->nullable()->comment('ki | manual — die KI überschreibt manual nie');
            }
        });

        Schema::table('foodalchemist_recipes', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_recipes', 'zeiten_quelle')) {
                $t->string('zeiten_quelle', 12)->nullable()->comment('schritte | manuell — Herkunft der Zeitfelder');
            }
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_recipes', fn (Blueprint $t) => $t->dropColumn('zeiten_quelle'));
        Schema::table('foodalchemist_recipe_steps', fn (Blueprint $t) => $t->dropColumn(['zeit_art', 'zeit_fix_min', 'zeit_je_kg_min', 'zeit_quelle']));
        Schema::table('foodalchemist_recipe_equipment', fn (Blueprint $t) => $t->dropColumn(['fuellgrad_pct', 'ist_standard']));
        Schema::table('foodalchemist_vocab_kitchen_equipment', function (Blueprint $t) {
            $t->dropIndex(['parent_id']);
            $t->dropColumn(['parent_id', 'kapazitaet_art', 'volumen_l', 'einschuebe', 'zuschlag_je_durchgang_min']);
        });
    }
};
