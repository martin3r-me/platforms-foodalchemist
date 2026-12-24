<?php

namespace Platform\FoodAlchemist\Support;

/**
 * Finder-Block der Präsentation: Gäste, Bereich und Budget → passende Konzepte des Dokuments (2026-12-24).
 *
 * Arbeitet nur mit dem, was der Snapshot ohnehin zeigt (Kundenpreis pro Person). Ohne Preisanzeige gibt es keine Treffer, der
 * Block bleibt dann leer. Einzelgerichte, Pauschalen und Konzepte mit Einzelpreisen haben keinen Preis pro Person und fehlen.
 */
final class PraesentationsFinder
{
    public const GAESTE = 80;

    /** Budget-Stufen in € pro Person; angeboten werden nur die, die etwas eingrenzen. */
    private const STUFEN = [10, 15, 20, 25, 30, 35, 40, 50, 60, 80, 100, 150, 200];

    /** Zeigt das Layout einen Finder? Nur dann bekommen die Konzepte Sprungziele. */
    public static function imLayout(array $layout): bool
    {
        return in_array('finder', array_column($layout, 'block_type'), true);
    }

    /** Sprungziel `fund` an jedes Konzept mit Preis pro Person. */
    public static function ankern(array $sections): array
    {
        foreach ($sections as $si => $s) {
            foreach ($s['blocks'] ?? [] as $bi => $b) {
                if (self::passt($b)) {
                    $sections[$si]['blocks'][$bi]['fund'] = 'pt-fund-' . (int) $si . '-' . (int) $bi;
                }
            }
        }

        return $sections;
    }

    /**
     * @param  array  $sections  bereits geankert
     * @return list<array{ziel:string, name:string, bereich:string, pp:float, vorlaeufig:bool}>
     */
    public static function eintraege(array $sections): array
    {
        $out = [];
        $bereich = '';
        foreach ($sections as $s) {
            if ((int) ($s['depth'] ?? 0) === 0) {
                $bereich = (string) ($s['title'] ?? '');
            }
            foreach ($s['blocks'] ?? [] as $b) {
                if (empty($b['fund'])) {
                    continue;
                }
                $out[] = ['ziel' => $b['fund'], 'name' => (string) $b['label'], 'bereich' => $bereich,
                    'pp' => round((float) $b['price']['pp'], 2), 'vorlaeufig' => ! empty($b['price']['vorlaeufig'])];
            }
        }

        return $out;
    }

    /** @return list<int> Stufen, die mindestens ein Konzept treffen und mindestens eines ausschließen */
    public static function stufen(array $eintraege): array
    {
        $preise = array_column($eintraege, 'pp');

        return $preise === [] ? [] : array_values(array_filter(self::STUFEN, fn ($s) => $s >= min($preise) && $s < max($preise)));
    }

    private static function passt(array $b): bool
    {
        return ($b['kind'] ?? '') === 'concept_ref' && trim((string) ($b['label'] ?? '')) !== ''
            && ($b['price']['unit'] ?? null) === 'gast' && (float) ($b['price']['pp'] ?? 0) > 0;
    }
}
