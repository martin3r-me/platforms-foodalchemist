<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stufe 4 Auto-Produktionsplaner · Haltbarmachung am Basisrezept (Dominique 22.12.2026).
 *
 * - `foodalchemist_preservation_methods`: Katalog der Verfahren (vakuumiert und nachgegart, tiefgekühlt, …) mit
 *   Höchst-Haltbarkeit, Lagerart und Freigabe-Status. Vererbt über die Team-Kette (Master pflegt, Kinder lesen).
 *   Nur `freigegeben` wirkt in der Planung; `entwurf` und `gesperrt` nie.
 * - `foodalchemist_recipe_preservations`: dünne Varianten-Zeilen am Basisrezept (Muster Darreichung): Verfahren,
 *   eigene Haltbarkeit (≤ Verfahren), Zusatzzeit je Ansatz, Standard-Kennzeichen. Zutaten, Allergene, Nährwerte bleiben am Rezept.
 * - `foodalchemist_recipe_preservation_steps`: die Arbeitsschritte NACH der Herstellung je Variante (Portionieren,
 *   Vakuumieren, Nachgaren, Abkühlen, Etikettieren) mit Zeit-Art wie die Produktionsschritte. Eigene Tabelle statt
 *   dritter Ebene in `foodalchemist_recipe_steps`: dort hängen Markdown-Spiegel und Zeit-Rechnung an `ebene`.
 * - `foodalchemist_production_order_lines.recipe_preservation_id`: gewählte Haltbarmachung der Auftragszeile
 *   (NULL = ohne, also wie bisher). Overlay-Feld: überlebt den Recompute.
 *
 * Ohne Varianten ändert sich nichts: Rezepte, Aufträge und Planer rechnen weiter mit `max_vorlauf_tage`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('foodalchemist_preservation_methods')) {
            Schema::create('foodalchemist_preservation_methods', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('team_id')->index();
                $table->string('slug', 80);
                $table->string('name', 120);
                $table->string('lagerart', 16)->default('gekuehlt');           // gekuehlt | tiefgekuehlt | trocken
                $table->decimal('max_temp_c', 5, 1)->nullable();              // höchste Lagertemperatur
                $table->unsignedInteger('max_haltbarkeit_tage');               // Grenze für jede Variante
                $table->unsignedInteger('nach_oeffnen_tage')->nullable();      // Frist nach dem Öffnen / Auftauen
                $table->unsignedInteger('auftau_tage')->default(0);            // Vorlauf fürs Auftauen vor dem Liefertag
                $table->string('erhitzung', 255)->nullable();                  // Kerntemperatur/Haltezeit, P- oder F-Wert
                $table->boolean('ph_pflicht')->default(false);
                $table->decimal('ph_grenzwert', 4, 2)->nullable();             // Messwert muss darunter liegen
                $table->string('quelle', 255)->nullable();
                $table->string('status', 16)->default('entwurf');              // entwurf | freigegeben | gesperrt
                $table->unsignedBigInteger('freigegeben_von')->nullable();
                $table->timestamp('freigegeben_am')->nullable();
                $table->string('created_via', 24)->nullable();                 // fa_ui | mcp
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['team_id', 'slug'], 'fa_preservation_methods_team_slug_unique');
            });
        }

        if (! Schema::hasTable('foodalchemist_recipe_preservations')) {
            Schema::create('foodalchemist_recipe_preservations', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('team_id')->index();
                $table->foreignId('recipe_id')->constrained('foodalchemist_recipes')->cascadeOnDelete();
                $table->unsignedBigInteger('preservation_method_id')->index();
                $table->foreign('preservation_method_id', 'fa_recipe_preservations_method_fk')
                    ->references('id')->on('foodalchemist_preservation_methods')->cascadeOnDelete();
                $table->unsignedInteger('haltbarkeit_tage');
                $table->unsignedInteger('zusatz_min_je_ansatz')->default(0);   // Vakuumieren, Nachgaren, Einfrieren …
                $table->decimal('verpackung_eur_je_ansatz', 10, 2)->nullable();
                $table->decimal('garverlust_pct', 5, 2)->nullable();
                $table->decimal('ph_wert', 4, 2)->nullable();
                $table->date('ph_gemessen_am')->nullable();
                $table->string('ph_gemessen_von', 120)->nullable();
                $table->boolean('is_standard')->default(false);
                $table->text('note')->nullable();
                $table->string('created_via', 24)->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unique(['recipe_id', 'preservation_method_id'], 'fa_recipe_preservations_recipe_method_unique');
            });
        }

        if (! Schema::hasTable('foodalchemist_recipe_preservation_steps')) {
            Schema::create('foodalchemist_recipe_preservation_steps', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('team_id')->index();
                $table->unsignedBigInteger('recipe_preservation_id')->index();
                $table->foreign('recipe_preservation_id', 'fa_recipe_preservation_steps_variant_fk')
                    ->references('id')->on('foodalchemist_recipe_preservations')->cascadeOnDelete();
                $table->unsignedInteger('position')->default(1);
                $table->text('text');
                $table->string('zeit_art', 16)->default('je_durchgang');   // einmal | je_durchgang | passiv
                $table->decimal('zeit_min', 8, 2)->nullable();               // je Vorkommen (einmal: je Zeile, je_durchgang: je Ansatz)
                $table->decimal('zeit_je_kg_min', 8, 2)->nullable();         // zusätzlich je kg Ausbeute
                $table->unsignedBigInteger('rolle_id')->nullable();
                $table->string('geraet', 120)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('foodalchemist_production_order_lines')
            && ! Schema::hasColumn('foodalchemist_production_order_lines', 'recipe_preservation_id')) {
            Schema::table('foodalchemist_production_order_lines', function (Blueprint $table) {
                $table->unsignedBigInteger('recipe_preservation_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('foodalchemist_production_order_lines', 'recipe_preservation_id')) {
            Schema::table('foodalchemist_production_order_lines', function (Blueprint $table) {
                $table->dropIndex(['recipe_preservation_id']);
                $table->dropColumn('recipe_preservation_id');
            });
        }
        Schema::dropIfExists('foodalchemist_recipe_preservation_steps');
        Schema::dropIfExists('foodalchemist_recipe_preservations');
        Schema::dropIfExists('foodalchemist_preservation_methods');
    }
};
