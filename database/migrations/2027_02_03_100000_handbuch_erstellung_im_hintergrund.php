<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Handbuch für große Foodbooks (Coding-Auftrag 24.12.2026): der Snapshot entsteht in einem Hintergrund-Job.
 * `erstellung_status` in_arbeit | fertig | fehler, `erstellung_auftrag` hält Ablauf und Kapitel bis der Job fertig ist
 * (erst dann werden sie zum veröffentlichten Stand). Bis dahin bleibt ein vorhandener Snapshot unverändert erreichbar.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('foodalchemist_handbuecher', 'erstellung_status')) {
            return;
        }
        Schema::table('foodalchemist_handbuecher', function (Blueprint $table) {
            $table->string('erstellung_status', 16)->nullable()->after('expires_at');
            $table->json('erstellung_auftrag')->nullable()->after('erstellung_status');
            $table->text('erstellung_fehler')->nullable()->after('erstellung_auftrag');
            $table->timestamp('erstellung_gestartet_at')->nullable()->after('erstellung_fehler');
            $table->timestamp('erstellung_fertig_at')->nullable()->after('erstellung_gestartet_at');
        });
    }

    public function down(): void
    {
        Schema::table('foodalchemist_handbuecher', function (Blueprint $table) {
            $table->dropColumn(['erstellung_status', 'erstellung_auftrag', 'erstellung_fehler', 'erstellung_gestartet_at', 'erstellung_fertig_at']);
        });
    }
};
