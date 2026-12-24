<?php

namespace Platform\FoodAlchemist\Support;

/**
 * Konzepte im Kapitelbaum (Token nav_aufklappen, Dominique 24.12.2026): hat ein Kapitel mindestens zwei Konzepte, klappt sein
 * Menü-Eintrag sie auf und jedes ist ein Sprungziel. Menü (Layout) und Seite (show) rechnen das Ziel aus derselben Position.
 */
final class PraesentationsKonzeptMenue
{
    /** Sprungziel `konzept_anker` an die Konzepte; gleiches Ziel wie der Finder, damit ein Block nie zwei Ids braucht. */
    public static function ankern(array $sections): array
    {
        foreach ($sections as $si => $s) {
            foreach (self::konzepte($s) as $bi => $b) {
                $sections[$si]['blocks'][$bi]['konzept_anker'] = self::ziel($si, $bi);
            }
        }

        return $sections;
    }

    /** @return list<array{id:string, title:string}> */
    public static function unterpunkte(int $si, array $section): array
    {
        $titel = trim((string) ($section['title'] ?? ''));

        return array_map(fn ($bi, $b) => ['id' => self::ziel($si, $bi), 'title' => PraesentationsBaukasten::kurz((string) $b['label'], $titel)],
            array_keys($k = self::konzepte($section)), $k);
    }

    private static function konzepte(array $section): array
    {
        $k = array_filter($section['blocks'] ?? [], fn ($b) => ($b['kind'] ?? '') === 'concept_ref' && trim((string) ($b['label'] ?? '')) !== '');

        return count($k) > 1 ? $k : [];
    }

    private static function ziel(int|string $si, int|string $bi): string
    {
        return 'pt-fund-' . (int) $si . '-' . (int) $bi;
    }
}
