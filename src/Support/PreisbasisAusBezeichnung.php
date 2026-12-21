<?php

namespace Platform\FoodAlchemist\Support;

/**
 * Preisbasis „je Stück“ aus der Bezeichnung (Dominique 21.12.2026). Delta Fleisch benennt die Verkaufseinheit am Ende der
 * Bezeichnung („Kartoffelwaffel, ST (85 GR)“ = ein Stück zu 85 g) und liefert den Preis für genau dieses Stück. Necta führt die
 * Menge aber für den Karton (401984: 48 Stk). Ohne Kennzeichen hielt der Food Alchemist 1,17 € für den Kartonpreis (0,024 €/Stk).
 *
 * Regel: Bestelleinheit ist ST (Delta verkauft das Stück), die Bezeichnung endet auf „, ST (<Gewicht>)“ UND die Menge
 * beschreibt mehr als ein Stück (live 21.12.: Bestelleinheit KG = Preis je kg, z. B. „Markenbutter, ST (250 GR)“ 1 kg zu
 * 7,92 €; PK/KT = Preis je Packung — beide nie umrechnen):
 *  - Einheit Stk: Menge ≥ 2 → Stück je Bestelleinheit = Menge.
 *  - Einheit kg/l: Menge / Stückgewicht ≥ 2 und ganzzahlig (± 0,02 plus Necta-Rundung der Menge) → Stück je Bestelleinheit = gerundeter Quotient.
 * Sonst keine Aussage (Preis gilt je Bestelleinheit). „Törtchen, ST (90 GR)“ mit 0,09 kg ist genau ein Stück: passt schon.
 */
final class PreisbasisAusBezeichnung
{
    private const EINHEIT = ['G' => [0.001, 'kg'], 'GR' => [0.001, 'kg'], 'KG' => [1.0, 'kg'], 'ML' => [0.001, 'l'], 'L' => [1.0, 'l'], 'LTR' => [1.0, 'l']];

    /** Stückgewicht aus „…, ST (85 GR)“: [Menge in kg|l, 'kg'|'l'] oder null. */
    public static function stueckAngabe(?string $bezeichnung): ?array
    {
        if (! preg_match('/,\s*ST\s*\(\s*(\d+(?:[.,]\d+)?)\s*(GR|G|KG|ML|LTR|L)\s*\)\s*$/iu', trim((string) $bezeichnung), $m)) {
            return null;
        }
        [$f, $e] = self::EINHEIT[mb_strtoupper($m[2])];
        $menge = (float) str_replace(',', '.', $m[1]) * $f;

        return $menge > 0 ? [$menge, $e] : null;
    }

    /** Stück je Bestelleinheit, wenn der gelieferte Preis je Stück gilt; sonst null. */
    public static function stueckJeBestelleinheit(?string $bezeichnung, mixed $qty, ?string $einheit, ?string $bestelleinheit): ?float
    {
        if (mb_strtoupper(trim((string) $bestelleinheit)) !== 'ST') {
            return null;
        }
        $angabe = self::stueckAngabe($bezeichnung);
        if ($angabe === null || $qty === null || $qty === '' || (float) $qty <= 0) {
            return null;
        }
        $q = (float) $qty;
        if ($einheit === 'Stk') {
            return $q >= 2 ? round($q, 3) : null;
        }
        if ($einheit !== $angabe[1]) {
            return null;
        }
        $k = $q / $angabe[0];
        $n = round($k);

        return $n >= 2 && abs($k - $n) <= 0.02 + 0.0005 / $angabe[0] ? $n : null;   // Necta rundet die Menge auf 3 Stellen
    }
}
