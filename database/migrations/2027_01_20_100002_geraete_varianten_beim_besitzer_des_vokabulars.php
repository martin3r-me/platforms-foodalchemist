<?php

use Illuminate\Database\Migrations\Migration;
use Platform\FoodAlchemist\Services\Produktion\GeraeteKatalogService;

/**
 * Nachtrag zu 2027_01_20_100001: Dort wurden die Standard-Varianten nur angelegt, wenn das Geräte-Vokabular global ist
 * (team_id leer). Auf foodalchemist.io gehört das Vokabular aber dem Team BHG.DIGITAL — der Seed stieg still aus, und
 * jedes Rezept rechnete mangels Gerät mit seinem Ertrag als Ansatz. Jetzt: Varianten beim Besitzer des Vokabulars.
 * Idempotent (bestehende Varianten bleiben), Teamprofile werden nicht angefasst.
 */
return new class extends Migration
{
    public function up(): void
    {
        $katalog = app(GeraeteKatalogService::class);
        $besitzer = $katalog->standardBesitzer();
        if ($besitzer === false) {
            return;   // leere Datenbank (Neuinstallation, Tests): die Varianten kommen mit dem Vokabular
        }
        $katalog->standardVariantenAnlegen($besitzer);
    }

    public function down(): void
    {
        // Varianten bleiben stehen: sie könnten schon in Teamprofilen angehakt sein.
    }
};
