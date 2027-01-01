<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Zeiten belastbar machen (Auftrag Dominique 01.01.2027). Alles neu und leer erlaubt, keine bestehende Zahl ändert sich.
 *
 *   recipe_steps:       equipment_id, geraet_zwingend, haengt_ab_von (Schritt desselben Rezepts)
 *   zeit_messungen:     mit der Uhr gemessene Minuten; ab drei Messungen ein Vorschlag, nie eine automatische Änderung
 */
return new class extends Migration
{
    private const SPALTEN = ['equipment_id', 'geraet_zwingend', 'haengt_ab_von'];

    public function up(): void
    {
        Schema::table('foodalchemist_recipe_steps', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_recipe_steps', 'equipment_id')) {
                $t->unsignedBigInteger('equipment_id')->nullable()->comment('Gerät des Schritts (Küchengeräte-Vokabular), bewusst ohne FK; NULL = nicht gepflegt');
            }
            if (! Schema::hasColumn('foodalchemist_recipe_steps', 'geraet_zwingend')) {
                $t->boolean('geraet_zwingend')->nullable()->comment('true = nur mit diesem Gerät; NULL = nicht gepflegt');
            }
            if (! Schema::hasColumn('foodalchemist_recipe_steps', 'haengt_ab_von')) {
                $t->unsignedBigInteger('haengt_ab_von')->nullable()->comment('Schritt desselben Rezepts, der vorher fertig sein muss; NULL = nicht gepflegt');
            }
        });

        if (! Schema::hasTable('foodalchemist_zeit_messungen')) {
            Schema::create('foodalchemist_zeit_messungen', function (Blueprint $t) {
                $t->id();
                $t->uuid('uuid')->unique();
                $t->unsignedBigInteger('team_id')->index();
                $t->unsignedBigInteger('recipe_id');
                $t->unsignedBigInteger('step_id')->nullable()->comment('nur taetigkeit = schritt');
                $t->string('taetigkeit', 32)->comment('schritt oder Tätigkeit der Darreichung (packen, abfuellen …)');
                $t->string('bezug_text', 255)->nullable()->comment('Schritt-Text zum Messzeitpunkt, bleibt lesbar, wenn der Schritt ersetzt wird');
                $t->decimal('menge', 10, 3);
                $t->string('einheit', 24);
                $t->decimal('minuten', 8, 2)->comment('gestoppte Dauer, nicht mal Personen');
                $t->decimal('personen', 4, 2)->default(1);
                $t->date('gemessen_am');
                $t->string('notiz', 500)->nullable();
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamps();
                $t->softDeletes();
                $t->index(['recipe_id', 'taetigkeit'], 'fa_zm_recipe_taetigkeit_ix');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('foodalchemist_zeit_messungen');
        $da = array_values(array_filter(self::SPALTEN, fn ($s) => Schema::hasColumn('foodalchemist_recipe_steps', $s)));
        if ($da !== []) {
            Schema::table('foodalchemist_recipe_steps', fn (Blueprint $t) => $t->dropColumn($da));
        }
    }
};
