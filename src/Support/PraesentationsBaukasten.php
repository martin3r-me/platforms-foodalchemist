<?php

namespace Platform\FoodAlchemist\Support;

use Platform\FoodAlchemist\Models\FoodAlchemistConceptSlot;
use Platform\FoodAlchemist\Models\FoodAlchemistFormatSlot;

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
 *  - Format mit Tauschregel (Format.module_rule): zusätzlich „Eigenes …“ aus den Paketen aller Editionen des Kapitels, frei ab einer
 *    Mindestzahl oder je Gang eines. Die fertigen Editionen bleiben wählbar.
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
        $snapshot = self::mitModulen($snapshot, $k);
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

    /**
     * Tauschregel des Formats an das Kapitel hängen, das seine Editionen zeigt: `module` = Regel, Mindestzahl und je Paket-Zeile
     * [Block, Zeile, Gang]. Preise bleiben in den Zeilen, damit Überschreibungen beim Veröffentlichen gelten.
     */
    private static function mitModulen(array $snapshot, array $k): array
    {
        $formatSlots = $paketSlots = [];
        foreach ($k as $pfad => $kennung) {
            if (preg_match('/^(?:k\d+)?f(\d+):c\d+$/', (string) $kennung, $m)) {
                $formatSlots[(string) $pfad] = (int) $m[1];
            } elseif (preg_match('/\|s(\d+):c\d+$/', (string) $kennung, $m)) {
                $paketSlots[(string) $pfad] = (int) $m[1];
            }
        }
        $regeln = $formatSlots === [] ? collect() : FoodAlchemistFormatSlot::query()->withTrashed()->whereIn('id', array_unique($formatSlots))->with('format')->get()
            ->filter(fn ($s) => $s->format?->module_rule !== null)->keyBy('id');
        if ($regeln->isEmpty()) {
            return $snapshot;
        }
        $rollen = FoodAlchemistConceptSlot::query()->whereIn('id', array_unique($paketSlots))->get(['id', 'role', 'is_pflicht'])->keyBy('id');
        foreach ($snapshot['content']['sections'] ?? [] as $si => $s) {
            $format = null;
            $module = [];
            foreach ($s['blocks'] ?? [] as $bi => $b) {
                $slot = $regeln->get($formatSlots["s{$si}.b{$bi}"] ?? 0);
                if ($slot === null) {
                    continue;
                }
                $format = $slot->format;
                foreach ($b['items'] ?? [] as $ii => $it) {
                    $position = $rollen->get($paketSlots["s{$si}.b{$bi}.i{$ii}"] ?? 0);
                    if (($it['kind'] ?? '') === 'paket' && $position !== null) {
                        $module[] = [(int) $bi, (int) $ii, (string) $position->role, $position->is_pflicht === false];
                    }
                }
            }
            if ($format !== null && count($module) > 1) {
                $snapshot['content']['sections'][$si]['module'] = ['regel' => $format->module_rule, 'min' => max(1, (int) $format->module_min), 'pakete' => $module];
            }
        }

        return $snapshot;
    }

    /** Eintrag „Eigenes …“ eines Kapitels mit Tauschregel, sonst null. Nummer einer Wahl = Block × 1000 + Zeile. */
    private static function modulEintrag(int $si, array $s): ?array
    {
        $titel = trim((string) ($s['title'] ?? ''));
        $wahl = $tags = [];
        foreach ($s['module']['pakete'] ?? [] as [$bi, $ii, $rolle, $zusatz]) {
            $b = $s['blocks'][$bi] ?? [];
            $it = $b['items'][$ii] ?? [];
            $preis = round((float) ($it['price'] ?? 0), 2);
            if ($preis <= 0) {
                continue;
            }
            // „TASTE & FLY Flughafen · Asien“ steht schon unter seiner Edition, hier reicht „Asien“
            $name = trim((string) $it['label']);
            $name = stripos($name, $titel) === 0 && str_contains($name, ' · ') ? trim((string) preg_replace('/^.*? · /u', '', $name)) : $name;
            $wahl[] = ['s' => self::speisen($b['items'], $ii + 1), 'nr' => $bi * 1000 + $ii, 'n' => $name, 'p' => $preis, 'o' => trim((string) preg_replace('/\s*„[^“]*“/u', '', self::kurz((string) ($b['label'] ?? ''), $titel))), 'rolle' => $rolle, 'zusatz' => $zusatz, 'b' => $bi];
            foreach ($b['tags'] ?? [] as $g => $werte) {
                $tags[$g] = array_values(array_unique([...($tags[$g] ?? []), ...$werte]));
            }
        }
        if (count($wahl) < 2) {
            return null;
        }
        $wie = array_count_values(array_map(fn ($w) => mb_strtolower($w['n']), $wahl));
        $zeile = fn ($w) => [$w['nr'], $w['n'] . (($wie[mb_strtolower($w['n'])] ?? 0) > 1 && $w['o'] !== '' ? ' (' . $w['o'] . ')' : ''), $w['p'], $w['o'], $w['s']];
        $regel = $s['module']['regel'];
        $min = (int) $s['module']['min'];
        if ($regel === 'je_gang') {
            $gruppen = [];
            foreach (array_filter(array_unique(array_column($wahl, 'rolle')), 'strlen') as $rolle) {
                $da = array_values(array_filter($wahl, fn ($w) => $w['rolle'] === $rolle));
                // Hat eine Edition zwei Pakete im selben Gang, bleiben es zwei
                $gruppen[] = ['t' => mb_convert_case(str_replace('_', ' ', $rolle), MB_CASE_TITLE), 'n' => max(array_count_values(array_column($da, 'b'))),
                    'z' => ! in_array(false, array_column($da, 'zusatz'), true), 'w' => array_map($zeile, $da)];
            }
            $ab = array_sum(array_map(fn ($g) => $g['z'] ? 0 : self::guenstigste(array_column($g['w'], 2), $g['n']), $gruppen));
        } else {
            $gruppen = [['t' => 'Paket', 'n' => $min, 'z' => false, 'w' => array_map($zeile, $wahl)]];
            $ab = self::guenstigste(array_column($wahl, 'p'), $min);
        }

        return $gruppen === [] ? null : ['id' => $si . '-m', 'n' => 'Eigenes ' . $titel, 'p' => round($ab, 2), 'art' => 'module', 'regel' => $regel, 'min' => $min,
            'tags' => $tags, 's' => implode(' ', [...array_column($wahl, 'n'), ...array_merge(...array_column($wahl, 's'))]), 'g' => $gruppen];
    }

    /** Speisen eines Pakets: alles ab `$ab` bis zur nächsten Paket-Zeile. @return list<string> */
    private static function speisen(array $items, int $ab): array
    {
        $out = [];
        for ($i = $ab; isset($items[$i]) && ($items[$i]['kind'] ?? '') !== 'paket'; $i++) {
            if (($items[$i]['kind'] ?? '') === 'gericht') {
                $out[] = trim((string) $items[$i]['label']);
            }
        }

        return $out;
    }

    /** „Was ist drin?“ eines Konzepts: je Paket Name und Speisen, Speisen ohne Paket stehen ohne Namen voran. @return list<array{0:string, 1:list<string>}> */
    private static function inhalt(array $items): array
    {
        $out = [['', self::speisen($items, 0)]];
        foreach ($items as $i => $it) {
            if (($it['kind'] ?? '') === 'paket') {
                $out[] = [trim((string) $it['label']), self::speisen($items, $i + 1)];
            }
        }

        return array_values(array_filter($out, fn ($t) => $t[1] !== []));
    }

    private static function guenstigste(array $preise, int $n): float
    {
        sort($preise);

        return (float) array_sum(array_slice($preise, 0, $n));
    }

    /** Konzeptname ohne den Kapitelnamen davor („TASTE & FLY 01 – Favourites“ ⇒ „01 – Favourites“), solange der Rest noch etwas sagt. */
    public static function kurz(string $name, string $titel): string
    {
        $name = trim($name);
        if ($titel === '' || mb_stripos($name, $titel) !== 0) {
            return $name;
        }
        $rest = trim((string) preg_replace('/^[\s\-–—·.:]+/u', '', mb_substr($name, mb_strlen($titel))));

        return preg_match('/\p{L}{3,}/u', $rest) === 1 ? $rest : $name;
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
            $eigenes = isset($s['module']) ? self::modulEintrag((int) $si, $s) : null;
            if ($eigenes !== null) {
                $out[] = $eigenes + ['b' => $bereich, 'k' => $kapitel];
            }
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
                        'tags' => $b['tags'] ?? [], 's' => implode(' ', array_column($speisen, 'label')), 'd' => $gruppen === [] ? self::inhalt(array_values($b['items'] ?? [])) : []] + $ort
                        + ($gruppen === [] ? [] : ['g' => array_map(fn ($g) => ['t' => $g['titel'], 'n' => $g['anzahl'], 'z' => $g['zusatz'],
                            'w' => array_map(fn ($w) => [$w['i'], (string) ($b['items'][$w['i']]['label'] ?? ''), $w['plus']], $g['wahl'])], $gruppen)]);

                    continue;
                }
                foreach ($b['items'] ?? [] as $ii => $it) {
                    $p = (float) ($it['price'] ?? 0);
                    // Verlangt die Regel des Formats mehr als ein Paket, gibt es sie nur in „Eigenes …“
                    if (($it['kind'] ?? '') === 'paket' && $eigenes !== null && ($eigenes['regel'] === 'je_gang' || $eigenes['min'] > 1)) {
                        continue;
                    }
                    if ($p > 0 && in_array($it['kind'] ?? '', ['paket', 'gericht'], true)) {
                        $speise = $it['kind'] === 'gericht';
                        $out[] = ['id' => "{$si}-{$bi}-{$ii}", 'n' => (string) $it['label'], 'p' => round($p, 2), 'art' => $speise ? 'speise' : 'paket',
                            'tags' => ($speise ? self::kost((string) $it['label']) : []) + ($b['tags'] ?? []), 's' => $label, 'd' => $speise ? [] : array_filter([['', self::speisen($b['items'], $ii + 1)]], fn ($t) => $t[1] !== [])] + $ort;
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
            if (! preg_match('/^(\d+-(?:m|\d+(?:-\d+)?))(?:\*(\d+(?:\.5)?))?(?::([\d.]+))?$/', $teil, $m) || ! isset($angebot[$m[1]])) {
                continue;
            }
            $e = $angebot[$m[1]];
            if ($e['art'] === 'module') {
                foreach (self::gewaehlteModule($e, array_map('intval', array_filter(explode('.', $m[3] ?? ''), 'strlen'))) as $nr) {
                    $kennung = (string) ($k['s' . (int) $e['id'] . '.b' . intdiv($nr, 1000) . '.i' . ($nr % 1000)] ?? '');
                    if (preg_match('/:c(\d+)$/', $kennung, $c)) {
                        $ziele[] = ['concept_id' => (int) $c[1], 'persons' => $pax, 'ohne_optionale' => true];
                    }
                }

                continue;
            }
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

    /** Nur eine vollständige Auswahl zählt: genug Pakete bzw. jeder Gang besetzt. @return list<int> */
    private static function gewaehlteModule(array $e, array $wahl): array
    {
        $out = [];
        foreach ($e['g'] as $g) {
            $da = array_values(array_intersect(array_unique($wahl), array_column($g['w'], 0)));
            if (! $g['z'] && count($da) < $g['n']) {
                return [];
            }
            array_push($out, ...($e['regel'] === 'frei' ? $da : array_slice($da, 0, $g['n'])));
        }

        return $out;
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
