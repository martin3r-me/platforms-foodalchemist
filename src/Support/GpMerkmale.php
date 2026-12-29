<?php

namespace Platform\FoodAlchemist\Support;

use Platform\FoodAlchemist\Models\FoodAlchemistGp;

/**
 * Merkmale (Eigenschafts-Tags) eines Grundprodukts: Eingaben lesen und gegen die Allergene prüfen.
 *
 * Fehler 29.12.2026: der Prompt `gp.tags` verlangt `werte = {is_vegan: bool, …}`, der Lauf las nur `werte.tags` und verwarf
 * damit jede Antwort in der verlangten Form. Beide Formen kommen vor, deshalb liest genau eine Stelle sie.
 */
final class GpMerkmale
{
    /**
     * KI-Antwort → bekannte Merkmale. Flach oder unter `tags`; Kurznamen aus dem Prompt („vegan", „gluten_free") gelten mit.
     * Unlesbare Werte fallen weg. null = kein bekanntes Merkmal in der Antwort; [] = ausdrücklich keine Änderung (`tags: []`).
     *
     * @param  array<string, mixed>  $werte
     * @return array<string, bool>|null
     */
    public static function ausAntwort(array $werte): ?array
    {
        $roh = is_array($werte['tags'] ?? null) ? $werte['tags'] : $werte;
        $out = [];
        foreach (FoodAlchemistGp::TAG_FIELDS as $tag) {
            $wert = self::wahrheitswert($roh[$tag] ?? $roh[preg_replace('/^is_/', '', $tag)] ?? null);
            if ($wert !== null) {
                $out[$tag] = $wert;
            }
        }

        return $out === [] && $roh !== [] ? null : $out;
    }

    /**
     * Direkte Eingabe (gps.PUT): streng, damit kein Tippfehler still verschwindet. null je Merkmal = wieder offen.
     *
     * @return array<string, bool|null>
     *
     * @throws \RuntimeException
     */
    public static function ausEingabe(mixed $eingabe): array
    {
        if (! is_array($eingabe) || $eingabe === []) {
            throw new \RuntimeException('merkmale muss ein Objekt mit mindestens einem Merkmal sein: '.implode(', ', FoodAlchemistGp::TAG_FIELDS).'.');
        }
        $out = [];
        foreach ($eingabe as $tag => $wert) {
            if (! in_array($tag, FoodAlchemistGp::TAG_FIELDS, true)) {
                throw new \RuntimeException("Unbekanntes Merkmal „{$tag}“. Erlaubt: ".implode(', ', FoodAlchemistGp::TAG_FIELDS).'.');
            }
            $out[$tag] = $wert === null ? null : (self::wahrheitswert($wert) ?? throw new \RuntimeException("Merkmal „{$tag}“ braucht true, false oder null."));
        }

        return $out;
    }

    /**
     * „Frei von"-Merkmale, denen das Allergen desselben GP widerspricht. Milch bei einem GP mit „(Laktosefrei)" im Namen ist kein
     * Widerspruch: laktosefreie Milch enthält weiter Milcheiweiß.
     *
     * @param  array<string, array{value: \BackedEnum, source: ?string}>  $allergene  aus GpAggregateService::allergene()
     * @return list<array{merkmal: string, allergen: string, text: string}>
     */
    public static function widersprueche(FoodAlchemistGp $gp, array $allergene): array
    {
        $enthalten = fn (string $feld) => ($allergene[$feld]['value'] ?? null)?->value === 'enthalten';
        $out = [];
        if ($gp->tag_is_gluten_free === true && $enthalten('gluten')) {
            $out[] = ['merkmal' => 'is_gluten_free', 'allergen' => 'gluten', 'text' => 'Als glutenfrei markiert, laut Allergenen ist aber Gluten enthalten.'];
        }
        if ($gp->tag_is_lactose_free === true && ! $gp->namens_laktosefrei && $enthalten('milk')) {
            $out[] = ['merkmal' => 'is_lactose_free', 'allergen' => 'milk', 'text' => 'Als laktosefrei markiert, laut Allergenen ist aber Milch enthalten.'];
        }

        return $out;
    }

    private static function wahrheitswert(mixed $wert): ?bool
    {
        return is_bool($wert) || is_string($wert) || is_int($wert)
            ? filter_var($wert === '' ? 'ungueltig' : $wert, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : null;
    }
}
