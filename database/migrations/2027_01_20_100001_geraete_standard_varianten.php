<?php

use Illuminate\Database\Migrations\Migration;
use Platform\FoodAlchemist\Services\Produktion\GeraeteKatalogService;

/**
 * Spec „Geräte, Ansatz und Arbeitszeit" §5.1 — globale Standard-Varianten (Seeder als Migration, idempotent).
 * Topf 5/10/20/50 l, iVario 100/150 l (neuer Typ, E3), Kippbratpfanne 150/290 l, Kochkessel 150/200 l, Thermomix 2 l,
 * Planetenrührwerk 30 l, Kombidämpfer 6-1/1, 10-1/1, 20-1/1 (Art einschuebe). Teamprofile werden NICHT angefasst (§12.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nur in einer Installation mit Geräte-Vokabular (Produktion): eine leere Datenbank (Neuinstallation, Tests) bekommt
        // die Varianten erst mit dem Vokabular — sonst stünden Typen ohne den Rest des Katalogs da.
        if (! \Illuminate\Support\Facades\DB::table('foodalchemist_vocab_kitchen_equipment')->whereNull('team_id')->whereNull('deleted_at')->exists()) {
            return;
        }
        app(GeraeteKatalogService::class)->standardVariantenAnlegen();
    }

    public function down(): void
    {
        // Varianten bleiben stehen: sie könnten schon in Teamprofilen angehakt sein.
    }
};
