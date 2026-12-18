<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Ai\KiAuftragService;

/**
 * #1002: offene KI-Aufträge des externen Wegs — voller Prompt (Messages inkl. Wissens-Kanon, Kontext, Antwort-Umschlag),
 * den der MCP-Client mit seinem Modell beantwortet. Antwort per foodalchemist.ki_auftraege.ANTWORT.
 */
class KiAuftraegeGetTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    /** Obergrenze Prompt-Text je Antwort: unter der Ergebnisgröße üblicher MCP-Clients (≈ 25.000 Tokens), mit Luft für Umschlag und Kopf. */
    public const MAX_ZEICHEN_STANDARD = 40000;

    public const MAX_ZEICHEN_MIN = 5000;

    public const MAX_ZEICHEN_MAX = 400000;

    public function getName(): string
    {
        return 'foodalchemist.ki_auftraege.GET';
    }

    public function getDescription(): string
    {
        return 'Listet OFFENE KI-Aufträge (externer Anbieter-Weg) mit vollem Prompt und Antwort-Vorgabe; Ablauf und Antwortschemata: foodalchemist.ablauf.GET(vorgang="ki_auftraege_beantworten"). '
            . 'Beantworte jeden Auftrag exakt nach dem Umschlag in den messages (JSON) und sende ihn per foodalchemist.ki_auftraege.ANTWORT zurück. '
            . 'Aufträge entstehen, wenn ein KI-Lauf im externen Modus (per MCP gestartete Kaskade, Backfill --anbieter=extern) keinen Plattform-Provider ruft. '
            . 'Das Paket ist auf max_zeichen Prompt-Text begrenzt (Standard ' . self::MAX_ZEICHEN_STANDARD . '): es kommen so viele Aufträge, wie hineinpassen, '
            . '`weitere` nennt den Rest (einfach erneut aufrufen, nachdem das Paket beantwortet ist). Ein einzelner Auftrag, der größer ist '
            . '(z. B. recipe.generator mit Regelwerk und Bestand), kommt in Teilen: `teil`/`teile` stehen am Auftrag, die übrigen Teile mit '
            . 'auftrag_id + teil holen und je Nachricht (nr) in Reihenfolge aneinanderhängen — erst mit ALLEN Teilen antworten. '
            . 'run_id = nur die Aufträge eines Planungs-Kaskaden-Laufs (planung_kaskade.GET nennt sie unter ki_auftraege_offen). '
            . 'nur_kopf = Übersicht ohne Prompt (ID, Feature, Größe, Lauf). '
            . 'Filter (serverseitig, kombinierbar): feature/features, auftrag_id/auftrag_ids, run_id, lauf (Präfix), ziel {tabelle, ids} bzw. ziel_recipe_ids. '
            . 'Unbekannte Parameter werden abgelehnt. compact=true: gleiche Prompt-Teile nur einmal unter `vorlagen` (spart bei Massenläufen den Großteil).';
    }

    /** Ziel-Tabellen, deren target_id die Rezept-ID ist (ziel_recipe_ids). */
    public const REZEPT_ZIELE = ['foodalchemist_recipes', 'foodalchemist_recipe_steps', 'foodalchemist_recipe_equipment',
        'foodalchemist_recipe_sector_suitability', 'foodalchemist_recipe_level_suitability', 'foodalchemist_recipe_taste_vectors'];

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'limit' => ['type' => 'integer', 'description' => 'Paketgröße, 1–50 (Standard 50); zusätzlich begrenzt max_zeichen das Paket'],
                'feature' => ['type' => 'string', 'description' => 'optional: nur dieses Feature (Prompt-Key, z. B. gp.sensorik)'],
                'run_id' => ['type' => 'integer', 'description' => 'optional: nur die offenen Aufträge dieses Planungs-Kaskaden-Laufs'],
                'auftrag_id' => ['type' => 'string', 'description' => 'optional: genau dieser Auftrag (für Einzelabruf und weitere Teile)'],
                'teil' => ['type' => 'integer', 'description' => 'optional: Teil eines übergroßen Auftrags, ab 1 (Standard 1)'],
                'max_zeichen' => ['type' => 'integer', 'description' => 'optional: Obergrenze Prompt-Text je Antwort, ' . self::MAX_ZEICHEN_MIN . '–' . self::MAX_ZEICHEN_MAX . ' (Standard ' . self::MAX_ZEICHEN_STANDARD . ')'],
                'nur_kopf' => ['type' => 'boolean', 'description' => 'optional: nur die Übersicht (ohne messages)'],
                'features' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'optional: nur diese Features'],
                'auftrag_ids' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'optional: nur diese Aufträge'],
                'lauf' => ['type' => 'string', 'description' => 'optional: nur Aufträge, deren Lauf-Schlüssel so beginnt (Feld `lauf` am Auftrag, z. B. „recipe-enrich:1:“)'],
                'ziel' => ['type' => 'object', 'description' => 'optional: nur Aufträge zu diesem Ziel: {tabelle, ids} (Feld `ziel` am Auftrag)',
                    'properties' => ['tabelle' => ['type' => 'string'], 'ids' => ['type' => 'array', 'items' => ['type' => 'integer']]]],
                'ziel_recipe_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'optional: alle Aufträge zu diesen Rezepten (Rezept, Schritte, Equipment, Eignung, Geschmack)'],
                'compact' => ['type' => 'boolean', 'description' => 'optional: gleiche Prompt-Teile (Wissens-Kanon, Regelwerk, Antwort-Umschlag) nur EINMAL unter `vorlagen`; '
                    .'am Auftrag steht dann {nr, role, vorlage: <schlüssel>} statt des Texts. Verlustfrei, spart bei vielen Aufträgen desselben Features den Großteil.'],
            ],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        // Übergabe B4 (18.12.2026): unbekannte Filter wurden still ignoriert — der Lauf bekam fremde Aufträge. Jetzt: Fehler mit Liste.
        $erlaubt = array_keys($this->getSchema()['properties']);
        $unbekannt = array_values(array_filter(array_keys($arguments), fn ($k) => ! in_array($k, $erlaubt, true) && ! str_starts_with((string) $k, '_')));
        if ($unbekannt !== []) {
            return ToolResult::error('Unbekannte Parameter: '.implode(', ', $unbekannt).'. Erlaubt: '.implode(', ', $erlaubt).'.', 'VALIDATION_ERROR');
        }
        $filter = [];
        if (! empty($arguments['features'])) {
            $filter['features'] = array_values(array_map('strval', (array) $arguments['features']));
        }
        if (($arguments['lauf'] ?? '') !== '') {
            $filter['lauf'] = (string) $arguments['lauf'];
        }
        if (! empty($arguments['ziel_recipe_ids'])) {
            // Nachtest #1041: Schritte, Equipment, Eignung und Geschmack führen die Rezept-ID unter eigener Tabelle — alle mitnehmen
            $filter['ziel_tabellen'] = self::REZEPT_ZIELE;
            $filter['ziel_ids'] = array_values(array_map('intval', (array) $arguments['ziel_recipe_ids']));
        }
        if (is_array($arguments['ziel'] ?? null)) {
            if (($arguments['ziel']['tabelle'] ?? '') === '') {
                return ToolResult::error('ziel braucht tabelle (und optional ids).', 'VALIDATION_ERROR');
            }
            $filter['ziel_tabelle'] = (string) $arguments['ziel']['tabelle'];
            if (isset($arguments['ziel']['ids'])) {
                $filter['ziel_ids'] = array_values(array_map('intval', (array) $arguments['ziel']['ids']));
            }
        }
        $kompakt = (bool) ($arguments['compact'] ?? false);

        $service = app(KiAuftragService::class);
        $feature = isset($arguments['feature']) && $arguments['feature'] !== '' ? (string) $arguments['feature'] : null;
        $nurKopf = (bool) ($arguments['nur_kopf'] ?? false);
        $teil = max(1, (int) ($arguments['teil'] ?? 1));
        $max = max(self::MAX_ZEICHEN_MIN, min(self::MAX_ZEICHEN_MAX,
            (int) ($arguments['max_zeichen'] ?? config('foodalchemist.ai.extern_get_max_zeichen', self::MAX_ZEICHEN_STANDARD))));

        // Filter auf einen Lauf bzw. einen einzelnen Auftrag: beides wird zu einer ID-Liste
        $uuids = null;
        if (! empty($arguments['run_id'])) {
            $uuids = app(\Platform\FoodAlchemist\Services\Kaskade\PlanningCascadeService::class)->kiAuftragIdsFuerLauf($team, (int) $arguments['run_id']);
            if ($uuids === null) {
                return ToolResult::error('Kaskaden-Lauf nicht gefunden oder nicht team-sichtbar.', 'NOT_FOUND');
            }
        }
        $auftragId = trim((string) ($arguments['auftrag_id'] ?? ''));
        if ($auftragId !== '') {
            $uuids = $uuids === null ? [$auftragId] : array_values(array_intersect($uuids, [$auftragId]));
        }
        if (! empty($arguments['auftrag_ids'])) {
            $liste = array_values(array_map('strval', (array) $arguments['auftrag_ids']));
            $uuids = $uuids === null ? $liste : array_values(array_intersect($uuids, $liste));
        }

        $zeilen = $service->offene((int) $team->id, (int) ($arguments['limit'] ?? 50), $feature, $uuids, $filter);
        $gesamt = $service->offenAnzahl((int) $team->id, $feature, $uuids, $filter);
        if ($auftragId !== '' && $zeilen === []) {
            return ToolResult::error("KI-Auftrag {$auftragId} ist nicht (mehr) offen oder gehört nicht zu diesem Filter.", 'NOT_FOUND');
        }

        $aus = [];
        $vorlagen = [];
        $verbraucht = 0;
        foreach ($zeilen as $z) {
            $messages = (array) json_decode((string) $z->messages, true);
            $zeichen = self::zeichen($messages);
            $kopf = [
                'auftrag_id' => $z->uuid,
                'feature' => $z->feature,
                'ziel' => $z->target_table ? ['tabelle' => $z->target_table, 'id' => $z->target_id] : null,
                'laeuft_ab_at' => $z->laeuft_ab_at,
                'zeichen' => $zeichen,
            ];
            if (! empty($z->lauf_key)) {
                $kopf['lauf'] = (string) $z->lauf_key;   // Job-Lauf, der auf diese Antwort wartet und mit ihr neu startet
            }
            // 2d-2: Websuche-Auftrag — selbst im Web suchen und die gefundenen Seiten als quellen mitsenden (sonst abgelehnt)
            $webSuche = (json_decode((string) ($z->optionen ?? ''), true)['include_web_search'] ?? false) === true;
            if ($nurKopf) {
                $aus[] = $kopf + ['teile' => max(1, (int) ceil($zeichen / $max)), 'web_suche' => $webSuche];

                continue;
            }
            if ($zeichen > $max) {
                // Übergroß (Lauf 62, io 13.11.2026: recipe.generator mit ~120.000 Zeichen sprengte die Ergebnisgröße des MCP-Clients — der
                // Auftrag war nicht lesbar, der Lauf hing): nie zusammen mit anderen, sondern allein und in Teilen.
                if ($aus !== []) {
                    break;                                           // kommt als erster Auftrag des nächsten Pakets
                }
                $teile = self::inTeilen($messages, $max);
                if ($teil > count($teile)) {
                    return ToolResult::error("Auftrag {$z->uuid} hat nur " . count($teile) . ' Teile.', 'VALIDATION_ERROR');
                }
                $aus[] = $kopf + [
                    'teil' => $teil, 'teile' => count($teile),
                    'messages' => $teile[$teil - 1],
                    'web_suche' => $webSuche,
                    'hinweis' => 'Prompt in ' . count($teile) . ' Teilen. Die übrigen mit ki_auftraege.GET(auftrag_id="' . $z->uuid . '", teil=N) holen; '
                        . 'Stücke mit gleicher nr gehören zu einer Nachricht (in Reihenfolge aneinanderhängen). Erst mit allen Teilen antworten.',
                ];

                break;
            }
            if ($kompakt) {
                // B3: lange Prompt-Teile nur einmal je Paket; gezählt wird nur, was neu hinzukommt
                [$verweise, $neu] = self::alsVerweise($messages, $vorlagen);
                $kosten = array_sum(array_map(fn ($t) => mb_strlen($t['content']), $neu)) + self::kompaktZeichen($verweise);
                if ($aus !== [] && $verbraucht + $kosten > $max) {
                    break;
                }
                $verbraucht += $kosten;
                $vorlagen += $neu;
                $aus[] = $kopf + ['messages' => $verweise, 'web_suche' => $webSuche];

                continue;
            }
            if ($aus !== [] && $verbraucht + $zeichen > $max) {
                break;
            }
            $verbraucht += $zeichen;
            $aus[] = $kopf + ['messages' => $messages, 'web_suche' => $webSuche];
        }

        $weitere = max(0, $gesamt - count($aus));

        return ToolResult::success([
            'anzahl' => count($aus),
            'offen_gesamt' => $gesamt,
            'weitere' => $weitere,
            'auftraege' => $aus,
        ] + ($kompakt ? ['vorlagen' => $vorlagen, 'vorlagen_hinweis' => self::VORLAGEN_HINWEIS] : []) + [
            'note' => 'Je Auftrag: Antwort als JSON-Umschlag laut messages an foodalchemist.ki_auftraege.ANTWORT (auftrag_id, werte, anbieter, modell).'
                . ($weitere > 0 && ! $nurKopf ? " Noch {$weitere} weitere offen: nach dem Beantworten erneut aufrufen." : ''),
        ]);
    }

    /** Ab dieser Länge wandert ein Prompt-Teil im kompakten Modus in die Vorlagen. */
    public const KOMPAKT_AB_ZEICHEN = 200;

    /** Ab dieser Länge wandert ein einzelner Kontext-Wert (Auswahlliste: Kategorien, Behälter, Vehikel …) in die Vorlagen. */
    public const KOMPAKT_LISTE_AB_ZEICHEN = 1000;

    public const KONTEXT_TRENNER = "\n\nKontext:\n";

    public const VORLAGEN_HINWEIS = 'Nachricht mit `vorlage` = Text aus vorlagen[schlüssel]. Nachricht mit `kontext`: Text = (vorlage bzw. content) + "\n\nKontext:\n" + kontext als JSON; '
        .'ein Kontext-Wert "@vorlage:<schlüssel>" steht für die Liste vorlagen[schlüssel].content (JSON). Rolle jeweils wie angegeben.';

    /**
     * B3: ersetzt lange, wiederkehrende Prompt-Teile durch Verweise auf Vorlagen (Schlüssel = gekürzter Hash).
     * Nachrichten mit Kontext-Block (Gateway: Anweisung + „Kontext:" + JSON) werden geteilt: die Anweisung wird Vorlage, der Kontext bleibt
     * am Auftrag — nur große Einzelwerte darin (Auswahllisten, für jedes Rezept gleich) wandern in die Vorlagen.
     *
     * @param  array<int, mixed>  $messages
     * @param  array<string, array<string, mixed>>  $bekannt  schon im Paket enthaltene Vorlagen
     * @return array{0: list<array<string, mixed>>, 1: array<string, array<string, mixed>>} [Nachrichten, neue Vorlagen]
     */
    private static function alsVerweise(array $messages, array $bekannt): array
    {
        $aus = [];
        $neu = [];
        $merke = function (string $art, string $text, array $extra = []) use (&$neu, $bekannt): string {
            $schluessel = 'v'.substr(hash('sha256', $art."\n".$text), 0, 12);
            if (! isset($bekannt[$schluessel]) && ! isset($neu[$schluessel])) {
                $neu[$schluessel] = $extra + ['content' => $text];
            }

            return $schluessel;
        };
        foreach (array_values($messages) as $i => $m) {
            $text = self::text($m['content'] ?? '');
            $rolle = (string) ($m['role'] ?? 'user');
            $basis = ['nr' => $i + 1, 'role' => $rolle];
            $pos = mb_strrpos($text, self::KONTEXT_TRENNER);
            $kontext = $pos === false ? null : json_decode(mb_substr($text, $pos + mb_strlen(self::KONTEXT_TRENNER)), true);
            if (is_array($kontext) && ! array_is_list($kontext)) {
                $kopf = mb_substr($text, 0, $pos);
                foreach ($kontext as $k => $wert) {
                    if (! is_array($wert)) {
                        continue;
                    }
                    $json = (string) json_encode($wert, JSON_UNESCAPED_UNICODE);
                    if (mb_strlen($json) >= self::KOMPAKT_LISTE_AB_ZEICHEN) {
                        $kontext[$k] = '@vorlage:'.$merke('liste', $json, ['role' => 'kontext', 'schluessel' => (string) $k]);
                    }
                }
                $aus[] = $basis + (mb_strlen($kopf) >= self::KOMPAKT_AB_ZEICHEN
                    ? ['vorlage' => $merke($rolle, $kopf, ['role' => $rolle])]
                    : ['content' => $kopf]) + ['kontext' => $kontext];

                continue;
            }
            if (mb_strlen($text) < self::KOMPAKT_AB_ZEICHEN) {
                $aus[] = $basis + ['content' => $text];

                continue;
            }
            $aus[] = $basis + ['vorlage' => $merke($rolle, $text, ['role' => $rolle])];
        }

        return [$aus, $neu];
    }

    /** Zeichen eines kompakten Auftrags ohne die (gesondert gezählten) Vorlagen. @param list<array<string, mixed>> $verweise */
    private static function kompaktZeichen(array $verweise): int
    {
        $n = 0;
        foreach ($verweise as $m) {
            $n += mb_strlen((string) ($m['content'] ?? '')) + (isset($m['kontext']) ? mb_strlen((string) json_encode($m['kontext'], JSON_UNESCAPED_UNICODE)) : 0);
        }

        return $n;
    }

    /** @param array<int, mixed> $messages */
    private static function zeichen(array $messages): int
    {
        $n = 0;
        foreach ($messages as $m) {
            $n += mb_strlen(self::text($m['content'] ?? ''));
        }

        return $n;
    }

    private static function text(mixed $content): string
    {
        return is_string($content) ? $content : (string) json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Zerlegt den Prompt in Teile zu höchstens $max Zeichen. Jede Nachricht behält ihre Nummer (nr, ab 1) und Rolle; eine lange Nachricht
     * läuft über mehrere Stücke (fortsetzung = schließt an das vorige Stück derselben nr an). Der Text bleibt zeichengenau erhalten.
     *
     * @param  array<int, mixed>  $messages
     * @return list<list<array{nr: int, role: string, content: string, fortsetzung: bool}>>
     */
    private static function inTeilen(array $messages, int $max): array
    {
        $teile = [];
        $aktuell = [];
        $frei = $max;
        foreach (array_values($messages) as $i => $m) {
            $text = self::text($m['content'] ?? '');
            $laenge = mb_strlen($text);
            $pos = 0;
            do {
                if ($frei <= 0) {
                    $teile[] = $aktuell;
                    $aktuell = [];
                    $frei = $max;
                }
                $stueck = mb_substr($text, $pos, $frei);
                $aktuell[] = ['nr' => $i + 1, 'role' => (string) ($m['role'] ?? 'user'), 'content' => $stueck, 'fortsetzung' => $pos > 0];
                $pos += mb_strlen($stueck);
                $frei -= mb_strlen($stueck);
            } while ($pos < $laenge);
        }
        if ($aktuell !== []) {
            $teile[] = $aktuell;
        }

        return $teile;
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'read',
            'tags' => ['foodalchemist', 'ki', 'auftrag', 'extern', 'mcp'],
            'read_only' => true,
            'idempotent' => true,
            'risk_level' => 'safe',
            'requires_auth' => true,
            'requires_team' => true,
            'side_effects' => [],
            'cost_class' => 'local_db',
            'related_tools' => ['foodalchemist.ki_auftraege.ANTWORT', 'foodalchemist.planung_kaskade.GET'],
            'examples' => ['Hole die offenen KI-Aufträge und beantworte sie', 'Hole die offenen KI-Aufträge von Kaskaden-Lauf 62', 'Hole Teil 2 von Auftrag 01a1…'],
        ];
    }
}
