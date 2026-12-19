<?php

namespace Platform\FoodAlchemist\Livewire\Concerns;

use Platform\FoodAlchemist\Services\Plattform\TeamProfilService;

/**
 * Ausstattung im Team- und Standortprofil (Spec 82, Spec Geräte/Ansatz §9): Zustand je Gerät und — für Größen-Varianten
 * (Topf 50 l, iVario 150 l) — die Anzahl. Ein Zustandswechsel behält die Anzahl; eine Anzahl > 0 hakt die Variante als
 * vorhanden an, 0 oder leer lässt den Zustand stehen. Erwartet `aktion(callable($svc, $ziel, $user))` der Komponente.
 */
trait PflegtProfilAusstattung
{
    /** $wert: vorhanden | nicht_vorhanden | unbekannt (leer = unbekannt). */
    public function equipmentSetzen(int $equipmentId, string $wert): void
    {
        $this->aktion(function ($svc, $ziel, $user) use ($equipmentId, $wert) {
            $z = $this->ausstattungsZeile($svc, $ziel, $equipmentId);
            $svc->setzeEquipment($ziel, $user, $equipmentId, in_array($wert, ['vorhanden', 'nicht_vorhanden'], true) ? $wert : null,
                $z['anzahl'] ?? null, $z['note'] ?? null);
            $this->meldung = 'Gespeichert.';
        });
    }

    public function anzahlSetzen(int $equipmentId, string $wert): void
    {
        $this->aktion(function ($svc, $ziel, $user) use ($equipmentId, $wert) {
            $z = $this->ausstattungsZeile($svc, $ziel, $equipmentId);
            $anzahl = is_numeric(trim($wert)) && (int) $wert > 0 ? min(999, (int) $wert) : null;
            $status = $anzahl !== null ? 'vorhanden' : (($z['status'] ?? 'unbekannt') === 'unbekannt' ? null : $z['status']);
            $svc->setzeEquipment($ziel, $user, $equipmentId, $status, $anzahl, $z['note'] ?? null);
            $this->meldung = 'Gespeichert.';
        });
    }

    /** @return array<string,mixed>|null */
    private function ausstattungsZeile(TeamProfilService $svc, mixed $ziel, int $equipmentId): ?array
    {
        return $svc->ausstattung($ziel)->firstWhere('equipment_id', $equipmentId);
    }
}
