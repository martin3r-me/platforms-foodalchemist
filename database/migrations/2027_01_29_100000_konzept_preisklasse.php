<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Konzept-Kalkulation nach Preisklasse (20.12.2026): ein Konzept bekommt eine Preisklasse (leer = Team-Standard).
 * Sie legt fest, ob der Service-Lohn im Speisenpreis steckt (service_inkludiert) und welcher Klassenfaktor im Zielpreis gilt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foodalchemist_concepts', function (Blueprint $t) {
            if (! Schema::hasColumn('foodalchemist_concepts', 'markup_class_id')) {
                $t->unsignedBigInteger('markup_class_id')->nullable()->index()->comment('Preisklasse; NULL = Team-Standard');
            }
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_concepts', function (Blueprint $t) {
            $t->dropColumn('markup_class_id');
        });
    }
};
