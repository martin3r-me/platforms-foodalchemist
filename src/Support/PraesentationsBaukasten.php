<?php

namespace Platform\FoodAlchemist\Support;

use Platform\FoodAlchemist\Models\FoodAlchemistConceptSlot;

/**
 * Baukasten-Block „Angebot zusammenstellen“ (Dominique 24.12.2026): aus Paketen und einzelnen Speisen des Dokuments ein
 * Food-Angebot bauen und sofort sehen, was es für die Gästezahl kostet.
 *
 * Was wählbar ist, folgt den Preisen des Snapshots:
 *  - Konzept mit Preis = Paket, bleibt zusammen (keine halben Mengen).
 *  - Konzept ohne Preis: seine Pakete mit Preis bleiben zusammen, Speisen mit eigenem Preis sind einzeln wählbar (halbe Schritte).
 *  - Einzelgericht mit Preis = Speise.
 *  - Konzept mit Wahlgruppen („… (1 aus 5)“ im Titel der Konzept-Position) = Baukasten: je Gruppe wählen, „Alternative …“ gehört
 *    zur Gruppe davor (Preisunterschied), nicht verpflichtende Gruppen sind Zusätze. Heißt ein Konzept „Baukasten“, ohne
 *    Wahlgruppen zu haben, sind seine Pakete einzeln buchbar, sein Summenpreis ist dann kein Angebot.
 */
final class PraesentationsBaukasten
{
    public const MAX_POSITIONEN = 40;

    public static function imLayout(array $layout): bool
    {
        return in_array('baukasten', array_column($layout, 'block_type'), true);
    }

    /** Beim Veröffentlichen: Wahlgruppen an die Konzept-Blöcke hängen (nur Zeilen-Nummern, Namen und Preise, keine Ids). */
    public static function mitGruppen(array $snapshot): array
    {
        if (! self::imLayout($snapshot['resolved_design']['layout'] ?? [])) {
            return $snapshot;
        }
        $k = $snapshot['preis_kennungen'] ?? [];
        $slotIds = [];   // Konzept-Positionen der Pakete, die in den Blöcken stehen
        foreach ($k as $kennung) {
            if (preg_match('/\|s(\d+):c\d+$/', (string) $kennung, $m)) {
                $slotIds[] = (int) $m[1];
            }
        }
        $slots = FoodAlchemistConceptSlot::query()->whereIn('id', array_unique($slotIds))->where('title', 'like', '%(% aus %')
            ->get(['id', 'title', 'is_pflicht'])->keyBy('id')->all();
        foreach ($slots === [] ? [] : ($snapshot['content']['sections'] ?? []) as $si => $s) {
            foreach ($s['blocks'] ?? [] as $bi => $b) {
                $gruppen = self::gruppen($b, "s{$si}.b{$bi}.i", $k, $slots);
                if ($gruppen !== []) {
                    $snapshot['content']['sections'][$si]['blocks'][$bi]['gruppen'] = $gruppen;
                }
            }
        }

        return $snapshot;
    }

    /** @return list<array{titel:string, anzahl:int, zusatz:bool, wahl:list<array{i:int, plus:float}>}> */
    private static function gruppen(array $block, string $pfad, array $kennungen, array $slots): array
    {
        $out = [];
        $mengen = null;
        $basis = 0.0;
        foreach ($block['items'] ?? [] as $i => $it) {
            if (($it['kind'] ?? '') !== 'paket' || ! preg_match('/\|(s(\d+)):c\d+$/', (string) ($kennungen[$pfad . $i] ?? ''), $m)
                || ! isset($slots[(int) $m[2]]) || ! preg_match('/\((\d+)\s+aus\s+/u', (string) $slots[(int) $m[2]]->title, $n)) {
                continue;
            }
            $slot = $slots[(int) $m[2]];
            $mengen ??= self::mengen($block, $pfad, $kennungen);
            $optional = $slot->is_pflicht === false;
            $alternative = $optional && $out !== [] && preg_match('/^\s*alternativ/iu', (string) $slot->title) === 1;
            $preis = (float) ($it['price'] ?? 0);
            $wahl = [];
            foreach ($block['items'] as $j => $speise) {
                // Wahl-Speisen tragen einen Anteil (z. B. 0,2 bei 1 aus 5); ganze Portionen gehören fest dazu (Brotkorb)
                if (($speise['kind'] ?? '') === 'gericht' && str_contains((string) ($kennungen[$pfad . $j] ?? ''), '|' . $m[1] . '/') && ($mengen[$j] ?? 1.0) < 0.999) {
                    $wahl[] = ['i' => (int) $j, 'plus' => round($alternative ? $preis - $basis : ($optional ? $preis : 0.0), 2)];
                }
            }
            if ($wahl === []) {
                continue;
            }
            if ($alternative) {
                $out[count($out) - 1]['wahl'] = [...$out[count($out) - 1]['wahl'], ...$wahl];

                continue;
            }
            $basis = $preis;
            $titel = trim((string) preg_replace(['/\([^)]*\)/u', '/\s+optional\b/iu'], '', (string) $slot->title));
            $out[] = ['titel' => $titel, 'anzahl' => max(1, (int) $n[1]), 'zusatz' => $optional, 'wahl' => $wahl];
        }

        return $out;
    }

    /** Portionen je Gast der Speisen-Zeilen, aus der Konzept-Position. @return array<int, float> */
    private static function mengen(array $block, string $pfad, array $kennungen): array
    {
        $slotJe = [];
        foreach (array_keys($block['items'] ?? []) as $i) {
            if (preg_match('/s(\d+):r\d+$/', (string) ($kennungen[$pfad . $i] ?? ''), $m)) {
                $slotJe[$i] = (int) $m[1];
            }
        }
        $q = FoodAlchemistConceptSlot::query()->whereIn('id', array_values($slotJe))->pluck('quantity', 'id');

        return array_map(fn ($id) => $q->get($id) !== null ? (float) $q->get($id) : 1.0, $slotJe);
    }

    /**
     * Wählbare Positionen. `id` = Kapitel-Block bzw. Kapitel-Block-Zeile, daraus findet der Server das Konzept oder Gericht wieder.
     *
     * @return list<array<string, mixed>>
     */
    public static function eintraege(array $sections): array
    {
        $out = [];
        $bereich = '';
        $anlass = self::anlassJeBereich($sections);
        foreach ($sections as $si => $s) {
            $kapitel = (string) ($s['title'] ?? '');
            $bereich = (int) ($s['depth'] ?? 0) === 0 ? $kapitel : $bereich;
            foreach ($s['blocks'] ?? [] as $bi => $b) {
                $kind = $b['kind'] ?? '';
                $label = trim((string) ($b['label'] ?? ''));
                $preis = self::preis($b);
                $ort = ['b' => $bereich, 'k' => $kapitel];
                if ($kind === 'recipe_ref' && $preis > 0 && $label !== '') {
                    $out[] = ['id' => "{$si}-{$bi}", 'n' => $label, 'p' => $preis, 'art' => 'speise',
                        'tags' => self::kost($label) + (isset($anlass[$bereich]) ? ['anlass' => [$anlass[$bereich]]] : [])] + $ort;
                }
                if ($kind !== 'concept_ref') {
                    continue;
                }
                $gruppen = $b['gruppen'] ?? [];
                if ($preis > 0 && $label !== '' && ($gruppen !== [] || preg_match('/baukasten/iu', $label) !== 1)) {
                    $speisen = array_filter($b['items'] ?? [], fn ($i) => ($i['kind'] ?? '') === 'gericht');
                    $out[] = ['id' => "{$si}-{$bi}", 'n' => $label, 'p' => $preis, 'art' => $gruppen === [] ? 'paket' : 'baukasten',
                        'tags' => $b['tags'] ?? [], 's' => implode(' ', array_column($speisen, 'label'))] + $ort
                        + ($gruppen === [] ? [] : ['g' => array_map(fn ($g) => ['t' => $g['titel'], 'n' => $g['anzahl'], 'z' => $g['zusatz'],
                            'w' => array_map(fn ($w) => [$w['i'], (string) ($b['items'][$w['i']]['label'] ?? ''), $w['plus']], $g['wahl'])], $gruppen)]);

                    continue;
                }
                foreach ($b['items'] ?? [] as $ii => $it) {
                    $p = (float) ($it['price'] ?? 0);
                    if ($p > 0 && in_array($it['kind'] ?? '', ['paket', 'gericht'], true)) {
                        $speise = $it['kind'] === 'gericht';
                        $out[] = ['id' => "{$si}-{$bi}-{$ii}", 'n' => (string) $it['label'], 'p' => round($p, 2), 'art' => $speise ? 'speise' : 'paket',
                            'tags' => ($speise ? self::kost((string) $it['label']) : []) + ($b['tags'] ?? []), 's' => $label] + $ort;
                    }
                }
            }
        }

        return $out;
    }

    private static function preis(array $b): float
    {
        $p = (float) ($b['price']['pp'] ?? 0);

        return round($p > 0 ? $p : (float) ($b['price']['pauschal'] ?? 0), 2);
    }

    /** Kostform nur, wenn sie im Namen steht; ohne Angabe wird nichts behauptet. */
    private static function kost(string $label): array
    {
        return match (true) {
            preg_match('/\bvegan\b/iu', $label) === 1 => ['kost' => ['Vegan']],
            preg_match('/\bvegetarisch\b/iu', $label) === 1 => ['kost' => ['Vegetarisch']],
            default => [],
        };
    }

    /** Einzelgerichte tragen keinen Anlass: übernommen wird er nur, wenn alle Konzepte ihres Bereichs denselben haben. */
    private static function anlassJeBereich(array $sections): array
    {
        $je = [];
        $bereich = '';
        foreach ($sections as $s) {
            $bereich = (int) ($s['depth'] ?? 0) === 0 ? (string) ($s['title'] ?? '') : $bereich;
            foreach ($s['blocks'] ?? [] as $b) {
                foreach ($b['tags']['anlass'] ?? [] as $a) {
                    $je[$bereich][$a] = true;
                }
            }
        }

        return array_map(fn ($a) => (string) array_key_first($a), array_filter($je, fn ($a) => count($a) === 1));
    }

    /**
     * Auswahl aus der Adresse (`3-0,5-1-4*0.5,40-0:12.18.33`) in Rechen-Ziele übersetzen. Nur Positionen, die der Baukasten in
     * diesem Snapshot wirklich anbietet; alles andere fällt weg. Bei Baukästen stehen hinter dem Doppelpunkt die Zeilen der Wahl.
     *
     * @return list<array<string, mixed>>
     */
    public static function ziele(array $snapshot, string $auswahl, int $pax): array
    {
        $sections = $snapshot['content']['sections'] ?? [];
        $k = $snapshot['preis_kennungen'] ?? [];
        $angebot = array_column(self::eintraege($sections), null, 'id');
        $ziele = [];
        foreach (array_slice(explode(',', $auswahl), 0, self::MAX_POSITIONEN) as $teil) {
            if (! preg_match('/^(\d+-\d+(?:-\d+)?)(?:\*(\d+(?:\.5)?))?(?::([\d.]+))?$/', $teil, $m) || ! isset($angebot[$m[1]])) {
                continue;
            }
            $e = $angebot[$m[1]];
            [$si, $bi, $ii] = array_pad(explode('-', $e['id']), 3, null);
            $kennung = (string) ($k["s{$si}.b{$bi}" . ($ii !== null ? ".i{$ii}" : '')] ?? '');
            // Halbe und mehrfache Mengen nur bei einzelnen Speisen, Pakete bleiben ganz
            $je = $e['art'] === 'speise' && ($m[2] ?? '') !== '' ? max(0.5, min(20.0, (float) $m[2])) : 1.0;
            $personen = max(1, (int) ceil($pax * $je - 1e-9));
            if ($e['art'] === 'baukasten') {
                $wahl = array_map('intval', array_filter(explode('.', $m[3] ?? ''), 'strlen'));
                array_push($ziele, ...self::baukastenZiele($sections[$si]['blocks'][$bi], "s{$si}.b{$bi}.i", $k, $wahl, $pax));
            } elseif (preg_match('/:c(\d+)$/', $kennung, $c)) {
                $ziele[] = ['concept_id' => (int) $c[1], 'persons' => $personen, 'ohne_optionale' => true];
            } elseif ($ii !== null && preg_match('/s(\d+):r\d+$/', $kennung, $c)) {
                $ziele[] = ['slot_id' => (int) $c[1], 'persons' => $personen];
            } elseif (preg_match('/:r(\d+)$/', $kennung, $c)) {
                $ziele[] = ['recipe_id' => (int) $c[1], 'portions' => $pax * $je];
            }
        }

        return $ziele;
    }

    /** Gewählte Speisen mit voller Portion, dazu alles Feste aus den benutzten Paketen und aus Paketen ohne Wahl. */
    private static function baukastenZiele(array $block, string $pfad, array $k, array $wahl, int $pax): array
    {
        $mengen = self::mengen($block, $pfad, $k);
        $paketVon = fn (int $i): string => preg_match('/\|(s\d+)\//', (string) ($k[$pfad . $i] ?? ''), $m) ? $m[1] : '';
        $slotVon = fn (int $i): int => preg_match('/s(\d+):r\d+$/', (string) ($k[$pfad . $i] ?? ''), $m) ? (int) $m[1] : 0;
        $ziele = [];
        $wahlPakete = [];
        $benutzt = [];
        foreach ($block['gruppen'] as $g) {
            $erlaubt = array_column($g['wahl'], 'i');
            array_push($wahlPakete, ...array_map($paketVon, $erlaubt));
            foreach (array_slice(array_values(array_intersect(array_unique($wahl), $erlaubt)), 0, $g['anzahl']) as $i) {
                $benutzt[] = $paketVon($i);
                // Die Position trägt z. B. 0,2 Portionen je Gast (1 aus 5); gewählt bekommt jeder Gast eine ganze, geteilt durch die Zahl der Wahlen
                $ziele[] = ['slot_id' => $slotVon($i), 'persons' => max(1, (int) round($pax / max(0.01, $mengen[$i] ?? 1.0) / $g['anzahl']))];
            }
        }
        foreach ($block['items'] ?? [] as $i => $it) {
            $paket = $paketVon((int) $i);
            if (($it['kind'] ?? '') === 'gericht' && $slotVon((int) $i) > 0 && ($mengen[$i] ?? 1.0) >= 0.999
                && (! in_array($paket, $wahlPakete, true) || in_array($paket, $benutzt, true))) {
                $ziele[] = ['slot_id' => $slotVon((int) $i), 'persons' => $pax];
            }
        }

        return $ziele;
    }
}
