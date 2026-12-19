<?php

use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation as Station;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class);

/**
 * Posten-Kapazität aus der Rollen-Besetzung (Stufe 3 P3.1). Die alte Modell-Rechnung der Koch-Vorgänge mit dem 20-kg-Kessel
 * ist am 19.12.2026 entfallen: kg-Basisrezepte rechnen über Gerät und Teamprofil (ProductionTimeService, GeraeteAnsatzService).
 */

it('leitet die Posten-Kapazität aus Köpfen × Schicht ab, Besetzung gewinnt', function () {
    $s = new Station();
    $s->forceFill(['besetzung' => ['1' => 2, '2' => 1], 'schicht_minuten' => 480]);   // 3 Köpfe × 480
    expect($s->koepfe())->toBe(3)
        ->and($s->abgeleiteteKapazitaet())->toBe(1440)
        ->and($s->kapazitaetAm(new DateTime('2026-08-05')))->toBe(1440);

    // Besetzung überschreibt den manuellen Tageswert (Spec 35 K1)
    $s->kapazitaet_min_pro_tag = 900;
    expect($s->kapazitaetAm(new DateTime('2026-08-05')))->toBe(1440);

    // Wochentag-Override gewinnt über alles
    $s->kapazitaet_wochentag = ['3' => 300];   // Mi
    expect($s->kapazitaetAm(new DateTime('2026-08-05')))->toBe(300);  // 2026-08-05 ist ein Mittwoch
});
