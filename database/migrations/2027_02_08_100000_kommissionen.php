<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Packliste je Veranstaltung (Auftrag Dominique 01.01.2027). Vier neue Tabellen, keine bestehende Tabelle wird geändert.
 * Verweise auf Rezept, Grundprodukt, Gerät, Posten und Angebot bewusst ohne FK: eine Packliste bleibt als Nachweis lesbar.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('foodalchemist_kommissionen')) {
            Schema::create('foodalchemist_kommissionen', function (Blueprint $t) {
                $t->id();
                $t->uuid('uuid')->unique();
                $t->unsignedBigInteger('team_id');
                $t->string('name');
                $t->string('status', 24)->default('geplant');
                $t->json('ziele')->comment('wie Produktionsziele: [{concept_id, persons}] oder [{recipe_id, portions}]');
                $t->unsignedBigInteger('offer_id')->nullable();
                $t->date('datum')->comment('Tag der Veranstaltung');
                $t->string('ort')->nullable();
                $t->string('ausgabe_zeit', 5)->nullable();
                $t->string('abfahrt_zeit', 5)->nullable();
                $t->string('aufbau_zeit', 5)->nullable();
                $t->string('lieferart', 8)->nullable()->comment('heiss | kalt; NULL = noch nicht gewählt');
                $t->date('plan_date')->nullable()->comment('Tag, an dem die Küche kommissioniert');
                $t->unsignedBigInteger('station_id')->nullable();
                $t->string('verantwortlich', 120)->nullable();
                $t->unsignedInteger('arbeitszeit_min')->nullable();
                $t->json('warnungen')->nullable();
                $t->text('notiz')->nullable();
                $t->dateTime('freigegeben_am')->nullable();
                $t->unsignedBigInteger('created_by')->nullable();
                $t->timestamps();
                $t->softDeletes();
                $t->index(['team_id', 'datum'], 'fa_komm_team_datum_ix');
                $t->index(['team_id', 'plan_date'], 'fa_komm_team_plan_ix');
            });
        }

        if (! Schema::hasTable('foodalchemist_kommission_positionen')) {
            Schema::create('foodalchemist_kommission_positionen', function (Blueprint $t) {
                $t->id();
                $t->uuid('uuid')->unique();
                $t->unsignedBigInteger('team_id');
                $t->foreignId('kommission_id')->constrained('foodalchemist_kommissionen')->cascadeOnDelete();
                $t->string('schluessel', 64)->nullable()->comment('stabil je berechneter Position; NULL = von Hand');
                $t->string('art', 16)->comment('glas | komponente | grundprodukt | geschirr | equipment | frei');
                $t->unsignedBigInteger('recipe_id')->nullable();
                $t->unsignedBigInteger('gp_id')->nullable();
                $t->unsignedBigInteger('equipment_id')->nullable();
                $t->string('name');
                $t->decimal('soll', 12, 3)->nullable()->comment('NULL = Lücke, nie 0');
                $t->decimal('soll_berechnet', 12, 3)->nullable();
                $t->string('einheit', 32);
                $t->boolean('soll_von_hand')->default(false);
                $t->decimal('verbrauch_kg', 12, 3)->nullable();
                $t->boolean('warm')->default(false);
                $t->string('lagerart', 16)->nullable();
                $t->string('lieferart', 8)->nullable()->comment('Ausnahme zur Lieferart der Kommission');
                $t->string('zone', 16)->nullable();
                $t->boolean('zone_von_hand')->default(false);
                $t->json('komponenten')->nullable();
                $t->decimal('ruecklauf_stueck', 12, 3)->nullable();
                $t->boolean('nachtrag')->default(false);
                $t->boolean('gestrichen')->default(false);
                $t->decimal('gepackt', 12, 3)->nullable();
                $t->string('fehl_grund')->nullable();
                $t->dateTime('gepackt_am')->nullable();
                $t->unsignedBigInteger('gepackt_von')->nullable();
                $t->dateTime('gesperrt_am')->nullable();
                $t->string('sperr_grund')->nullable();
                $t->unsignedInteger('position')->default(0);
                $t->timestamps();
                $t->softDeletes();
                $t->index(['kommission_id', 'position'], 'fa_komm_pos_ix');
            });
        }

        if (! Schema::hasTable('foodalchemist_kommission_temperaturen')) {
            Schema::create('foodalchemist_kommission_temperaturen', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('team_id');
                $t->foreignId('kommission_id')->constrained('foodalchemist_kommissionen')->cascadeOnDelete();
                $t->unsignedBigInteger('position_id')->index('fa_komm_temp_pos_ix');
                $t->string('moment', 16)->comment('packen | laden | uebergabe');
                $t->decimal('temperatur_c', 5, 1);
                $t->dateTime('gemessen_um');
                $t->string('gemessen_von', 120);
                $t->string('zone', 16);
                $t->string('regel')->nullable()->comment('geprüfte Grenze als Text zum Messzeitpunkt');
                $t->boolean('in_ordnung')->nullable()->comment('NULL = keine Regel vorhanden, nicht bewertet');
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('foodalchemist_kommission_ereignisse')) {
            Schema::create('foodalchemist_kommission_ereignisse', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('team_id');
                $t->foreignId('kommission_id')->constrained('foodalchemist_kommissionen')->cascadeOnDelete();
                $t->unsignedBigInteger('position_id')->nullable();
                $t->string('art', 32);
                $t->json('daten')->nullable();
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamp('created_at')->useCurrent();
                $t->index(['kommission_id', 'created_at'], 'fa_komm_ereig_ix');
            });
        }
    }

    public function down(): void
    {
        foreach (['ereignisse', 'temperaturen', 'positionen'] as $t) {
            Schema::dropIfExists('foodalchemist_kommission_'.$t);
        }
        Schema::dropIfExists('foodalchemist_kommissionen');
    }
};
