<?php

namespace Platform\FoodAlchemist\Support;

/**
 * Stabile Kennung je Preiszeile einer Präsentation (Coding-Auftrag 24.12.2026, Fehler 1). Beim erneuten Veröffentlichen mit
 * `preserve` wurden alte Preise über die POSITION zugeordnet: kam davor eine Zeile dazu und hießen mehrere Zeilen gleich,
 * landete der Preis auf der falschen Zeile. Zugeordnet wird jetzt über Block-, Slot- und Gericht-/Konzept-ID.
 *
 * Die Aufbau-Methoden hängen die Kennung als `_ref` an Baustein, Zeile und Rasterzelle; {@see trenne} nimmt sie heraus und legt
 * sie NEBEN den Inhalt (`preis_kennungen` im gespeicherten Snapshot). In die Kundenseite gelangt sie nie.
 * Steht auf demselben Platz ein anderes Gericht oder Konzept, ist die Kennung eine andere: dann gilt der aktuelle Preis.
 */
final class PreisKennungen
{
    /** @return array{0: array, 1: array<string,string>} Inhalt ohne `_ref`, Pfad ⇒ Kennung */
    public static function trenne(array $body): array
    {
        $k = [];
        foreach ($body['sections'] ?? [] as $si => $sec) {
            if (($sec['anker'] ?? '') !== '') {
                $k["s{$si}"] = (string) $sec['anker'];
            }
            foreach ($sec['blocks'] ?? [] as $bi => $blk) {
                $block = (string) ($blk['_ref'] ?? '');
                if (str_starts_with($block, 'f')) {
                    $block = ($sec['anker'] ?? '') . $block;   // Format-Edition: dasselbe Format kann in mehreren Kapiteln stehen
                }
                if ($block !== '') {
                    $k["s{$si}.b{$bi}"] = $block;
                }
                unset($body['sections'][$si]['blocks'][$bi]['_ref']);
                foreach ($blk['items'] ?? [] as $ii => $it) {
                    if (($it['_ref'] ?? '') !== '') {
                        $k["s{$si}.b{$bi}.i{$ii}"] = $block . '|' . $it['_ref'];
                    }
                    unset($body['sections'][$si]['blocks'][$bi]['items'][$ii]['_ref']);
                }
            }
        }
        foreach ($body['grid']['lines'] ?? [] as $li => $line) {
            foreach ($line['cells'] ?? [] as $ymd => $cells) {
                foreach ((array) $cells as $ci => $cell) {
                    if (($cell['_ref'] ?? '') !== '') {
                        $k["g{$li}.{$ymd}.{$ci}"] = (string) $cell['_ref'];
                    }
                    unset($body['grid']['lines'][$li]['cells'][$ymd][$ci]['_ref']);
                }
            }
        }

        return [$body, $k];
    }

    /**
     * Welcher Preis-Pfad des neuen Snapshots gehört zu welchem alten? Nur eindeutige Paare, alles andere bleibt ohne Partner
     * (→ aktueller Preis). Alte Snapshots ohne Kennungen: über den Namen, nur wenn er im Baustein eindeutig ist.
     *
     * @param  list<string>  $pfadeAlt  {@see \Platform\FoodAlchemist\Services\Ausgabe\PresentationService::preisPfade}
     * @param  list<string>  $pfadeNeu
     * @return array<string,string>  neuer Pfad ⇒ alter Pfad
     */
    public static function zuordnung(array $alt, array $neu, array $pfadeAlt, array $pfadeNeu): array
    {
        $mitId = isset($alt['preis_kennungen'], $neu['preis_kennungen']);
        [$a, $n] = $mitId ? [$alt['preis_kennungen'], $neu['preis_kennungen']] : [self::namen($alt), self::namen($neu)];
        $altNach = self::eindeutig($a);
        $neuEindeutig = array_flip(self::eindeutig($n));   // Knoten ⇒ Kennung
        $altPfade = array_flip($pfadeAlt);

        $paare = [];
        foreach ($pfadeNeu as $pfad) {
            [$knoten, $feld] = self::teile($pfad);
            $altPfad = str_starts_with($pfad, 'total.') ? $pfad
                : (isset($neuEindeutig[$knoten], $altNach[$neuEindeutig[$knoten]]) ? $altNach[$neuEindeutig[$knoten]] . $feld : null);
            if ($altPfad !== null && isset($altPfade[$altPfad])) {
                $paare[$pfad] = $altPfad;
            }
        }

        return $paare;
    }

    /** `s0.b1.pp` → [`s0.b1`, `.pp`]; Zeilen und Rasterzellen tragen den Preis selbst. */
    private static function teile(string $pfad): array
    {
        return preg_match('/^(s\d+(?:\.b\d+)?)(\.(?:pp|pauschal))$/', $pfad, $m) ? [$m[1], $m[2]] : [$pfad, ''];
    }

    /** @return array<string,string> Kennung ⇒ Knoten, nur Kennungen, die genau einmal vorkommen */
    private static function eindeutig(array $kennungen): array
    {
        $anzahl = array_count_values($kennungen);

        return array_flip(array_filter($kennungen, fn ($k) => $anzahl[$k] === 1));
    }

    /** Ersatz-Kennung aus Namen für Snapshots von vor dem 24.12.2026; zählt auch Zeilen ohne Preis mit. */
    private static function namen(array $snapshot): array
    {
        $c = $snapshot['content'] ?? [];
        $k = [];
        foreach ($c['sections'] ?? [] as $si => $sec) {
            $s = 's:' . (($sec['anker'] ?? '') !== '' ? $sec['anker'] : ($sec['title'] ?? ''));
            $k["s{$si}"] = $s;
            foreach ($sec['blocks'] ?? [] as $bi => $blk) {
                $b = $s . '|b:' . ($blk['kind'] ?? '') . ':' . ($blk['label'] ?? '');
                $k["s{$si}.b{$bi}"] = $b;
                foreach ($blk['items'] ?? [] as $ii => $it) {
                    $k["s{$si}.b{$bi}.i{$ii}"] = $b . '|i:' . ($it['label'] ?? '');
                }
            }
        }
        foreach ($c['grid']['lines'] ?? [] as $li => $line) {
            foreach ($line['cells'] ?? [] as $ymd => $cells) {
                foreach ((array) $cells as $ci => $cell) {
                    $k["g{$li}.{$ymd}.{$ci}"] = 'g:' . ($line['name'] ?? '') . "|{$ymd}|" . ($cell['label'] ?? '');
                }
            }
        }

        return $k;
    }
}
