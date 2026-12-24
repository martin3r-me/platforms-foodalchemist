<?php

namespace Platform\FoodAlchemist\Support;

use Platform\FoodAlchemist\Models\FoodAlchemistConcept;

/**
 * Finder-Block der Präsentation: Gäste, Bereich und Budget → passende Konzepte des Dokuments (2026-12-24).
 *
 * Arbeitet nur mit dem, was der Snapshot ohnehin zeigt (Kundenpreis pro Person). Ohne Preisanzeige gibt es keine Treffer, der
 * Block bleibt dann leer. Einzelgerichte, Pauschalen und Konzepte mit Einzelpreisen haben keinen Preis pro Person und fehlen.
 *
 * Tags (Anlass, Tageszeit, Servierform, Saison, Stil) stammen aus den Feldern des Konzepts. Sie frieren beim Veröffentlichen
 * als reine Namen mit ein, und nur, wenn das Design einen Finder hat.
 */
final class PraesentationsFinder
{
    public const GAESTE = 80;

    /** Budget-Stufen in € pro Person; angeboten werden nur die, die etwas eingrenzen. */
    private const STUFEN = [10, 15, 20, 25, 30, 35, 40, 45, 50, 60, 70, 80, 100, 120, 150, 200];

    /** Tag-Gruppen: Schlüssel → Überschrift beim Gast. Je Gruppe abschaltbar im Block (style.tag_<schlüssel>, fehlt = an). */
    public const GRUPPEN = ['anlass' => 'Anlass', 'moment' => 'Tageszeit', 'form' => 'Serviert als', 'saison' => 'Saison', 'stil' => 'Stil', 'kost' => 'Ernährung'];

    /** Reihenfolge der Tags, wo sie eine natürliche hat; alles andere folgt nach Häufigkeit. */
    private const REIHENFOLGE = [
        'moment' => ['Frühstück', 'Vormittagspause', 'Lunch', 'Nachmittagspause', 'Apéro/Empfang', 'Dinner'],
        'saison' => ['Frühling', 'Sommer', 'Herbst', 'Winter'],
        'stil' => ['Klassisch', 'Gehoben'],
    ];

    /** Trägt die Vorlage den Schalter „Selbstkosten im Link“ (nur zusammen mit der Kalkulation)? */
    public static function selbstkosten(array $layout, array $bloecke = ['finder', 'baukasten']): bool
    {
        foreach ($layout as $b) {
            $typ = $b['block_type'] ?? '';
            if (in_array($typ, $bloecke, true) && ($typ === 'baukasten' || ! empty($b['style']['kalkulation'])) && ! empty($b['style']['selbstkosten'])) {
                return true;
            }
        }

        return false;
    }

    /** Alle Konzepte, die der Finder in diesem Snapshot anbietet. @return list<int> */
    public static function konzeptIds(array $snapshot): array
    {
        $ids = [];
        foreach ($snapshot['content']['sections'] ?? [] as $si => $s) {
            foreach (array_keys($s['blocks'] ?? []) as $bi) {
                $ids[] = self::konzeptId($snapshot, "pt-fund-{$si}-{$bi}");
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /** Konzept hinter einem Sprungziel, nur wenn der Finder es in diesem Snapshot wirklich anbietet. */
    public static function konzeptId(array $snapshot, string $ziel): ?int
    {
        if (! preg_match('/^pt-fund-(\d+)-(\d+)$/', $ziel, $p) || ! self::passt($snapshot['content']['sections'][(int) $p[1]]['blocks'][(int) $p[2]] ?? [])) {
            return null;
        }

        return preg_match('/:c(\d+)$/', (string) ($snapshot['preis_kennungen']['s' . (int) $p[1] . '.b' . (int) $p[2]] ?? ''), $c) ? (int) $c[1] : null;
    }

    /** Snapshot mit Finder: Tags der Konzepte an ihre Blöcke hängen (Konzept-Id aus den Preis-Kennungen, sie bleibt intern). */
    public static function mitTags(array $snapshot): array
    {
        $layout = $snapshot['resolved_design']['layout'] ?? [];
        if (! self::imLayout($layout) && ! PraesentationsBaukasten::imLayout($layout)) {
            return $snapshot;
        }
        $ids = [];
        foreach ($snapshot['preis_kennungen'] ?? [] as $pfad => $kennung) {
            if (preg_match('/^s(\d+)\.b(\d+)$/', (string) $pfad, $p) && preg_match('/:c(\d+)$/', (string) $kennung, $c)) {
                $ids[(int) $c[1]][] = [(int) $p[1], (int) $p[2]];
            }
        }
        $konzepte = $ids === [] ? [] : FoodAlchemistConcept::query()->whereIn('id', array_keys($ids))
            ->with(['eventType', 'serviceMoments', 'servingForm', 'seasons'])->get();
        foreach ($konzepte as $k) {
            $tags = array_filter([
                'anlass' => self::namen([$k->eventType?->name]),
                'moment' => self::namen($k->serviceMoments->pluck('name')->all()),
                'form' => self::namen([$k->servingForm?->label]),
                'saison' => array_values(array_diff(self::namen($k->seasons->pluck('name')->all()), ['Ganzjährig'])),   // ganzjährig grenzt nichts ein
                'stil' => self::namen([$k->level]),
            ]);
            foreach ($tags === [] ? [] : $ids[(int) $k->id] as [$si, $bi]) {
                if (isset($snapshot['content']['sections'][$si]['blocks'][$bi])) {
                    $snapshot['content']['sections'][$si]['blocks'][$bi]['tags'] = $tags;
                }
            }
        }

        return $snapshot;
    }

    /**
     * Tag-Gruppen zum Anzeigen: nur eingeschaltete, und nur wenn sie etwas unterscheiden (mindestens zwei Tags).
     *
     * @return array<string, list<string>>
     */
    public static function gruppen(array $eintraege, array $style): array
    {
        $out = [];
        foreach (array_keys(self::GRUPPEN) as $g) {
            if (! ($style['tag_' . $g] ?? true)) {
                continue;
            }
            $zahl = array_count_values(array_merge(...array_map(fn ($e) => $e['tags'][$g] ?? [], $eintraege)));
            arsort($zahl);
            $vorn = array_values(array_intersect(self::REIHENFOLGE[$g] ?? [], array_map('strval', array_keys($zahl))));
            $alle = array_merge($vorn, array_values(array_diff(array_map('strval', array_keys($zahl)), $vorn)));
            if (count($alle) > 1) {
                $out[$g] = $alle;
            }
        }

        return $out;
    }

    /** @return list<string> */
    private static function namen(array $werte): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($w) => mb_strtoupper(mb_substr(trim((string) $w), 0, 1)) . mb_substr(trim((string) $w), 1), $werte))));
    }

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
     * @return list<array{ziel:string, name:string, bereich:string, pp:float, vorlaeufig:bool, tags:array<string, list<string>>, teile?:list<array{0:string, 1:?float}>}>
     */
    public static function eintraege(array $sections, bool $mitTeilen = false): array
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
                    'pp' => round((float) $b['price']['pp'], 2), 'vorlaeufig' => ! empty($b['price']['vorlaeufig']), 'tags' => $b['tags'] ?? []]
                    // Pakete des Konzepts mit Kundenpreis, für die Kalkulation
                    + ($mitTeilen ? ['teile' => array_values(array_map(fn ($i) => [(string) ($i['label'] ?? ''), isset($i['price']) ? (float) $i['price'] : null],
                        array_filter($b['items'] ?? [], fn ($i) => ($i['kind'] ?? '') === 'paket')))] : []);
            }
        }

        return $out;
    }

    /**
     * Budget von … bis: nur Stufen, die mindestens ein Konzept treffen und mindestens eines ausschließen.
     *
     * @return array{von: list<int>, bis: list<int>}
     */
    public static function stufen(array $eintraege): array
    {
        $preise = array_column($eintraege, 'pp') ?: [0];

        return [
            'von' => array_values(array_filter(self::STUFEN, fn ($s) => $s > min($preise) && $s <= max($preise))),
            'bis' => array_values(array_filter(self::STUFEN, fn ($s) => $s >= min($preise) && $s < max($preise))),
        ];
    }

    private static function passt(array $b): bool
    {
        return ($b['kind'] ?? '') === 'concept_ref' && trim((string) ($b['label'] ?? '')) !== ''
            && ($b['price']['unit'] ?? null) === 'gast' && (float) ($b['price']['pp'] ?? 0) > 0;
    }
}
