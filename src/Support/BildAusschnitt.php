<?php

namespace Platform\FoodAlchemist\Support;

/** Fokuspunkt eines Snapshot-Bilds als CSS (nur Ganzzahlen, der Renderer ist öffentlich). Leer = Mitte wie bisher. */
final class BildAusschnitt
{
    public static function css(?array $bild): string
    {
        $f = $bild['fokus'] ?? null;
        if (! is_array($f) || ! isset($f['x'], $f['y'])) {
            return '';
        }

        return 'object-position: ' . max(0, min(100, (int) $f['x'])) . '% ' . max(0, min(100, (int) $f['y'])) . '%;';
    }
}
