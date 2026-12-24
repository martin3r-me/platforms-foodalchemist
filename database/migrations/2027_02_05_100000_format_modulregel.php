<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tauschregel am Format (Dominique 24.12.2026): dürfen Module (Pakete) verschiedener Editionen gemischt werden? Leer = fest wie bisher. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('foodalchemist_formats', 'module_rule')) {
            Schema::table('foodalchemist_formats', function (Blueprint $table) {
                $table->string('module_rule', 16)->nullable();        // null = fest | frei | je_gang
                $table->unsignedTinyInteger('module_min')->nullable();   // nur bei frei: kleinste Zahl Module je Gast
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('foodalchemist_formats', 'module_rule')) {
            Schema::table('foodalchemist_formats', fn (Blueprint $table) => $table->dropColumn(['module_rule', 'module_min']));
        }
    }
};
