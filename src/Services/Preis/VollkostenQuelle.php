<?php

namespace Platform\FoodAlchemist\Services\Preis;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass;
use Platform\FoodAlchemist\Models\FoodAlchemistOutlet;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;

/**
 * Vollkosten-VK einer Darreichung für die Preisfindung (Muster K3: die Basis kennt nur diese Schnittstelle, die Rechnung mit Lohn
 * aus dem Produktionsblatt liegt oben in {@see VollkostenVkService}; Bindung im ServiceProvider). Ohne Kreis Darreichung ↔ Planung.
 */
interface VollkostenQuelle
{
    /** @return array<string,mixed> siehe {@see VollkostenVkService::fuer} */
    public function fuer(Team $team, FoodAlchemistRecipeDarreichung $d, ?FoodAlchemistMarkupClass $klasse, float $classFactorPct, ?FoodAlchemistOutlet $outlet = null): array;
}
