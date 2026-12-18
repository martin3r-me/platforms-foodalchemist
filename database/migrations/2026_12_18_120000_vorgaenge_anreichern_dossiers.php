<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Uid\UuidV7;

/**
 * Vorgangs-Register statt Skill-Baukasten (Auftrag Dominique 18.12.2026).
 *
 * Vier neue Ablauf-Dossiers (global, je ≤ 4.000 Zeichen) für die Vorgänge
 * basisrezept_anreichern, gericht_anreichern, ki_auftraege_beantworten und sammelimport
 * ({@see \Platform\FoodAlchemist\Services\Planung\VorgangsRegisterService::VORGAENGE}).
 * Der Abschnitt „## Stolperfallen" wird von VorgangsRegisterService::zeiger() in die Antworten der
 * Werkzeuge gelegt — Überschrift und Spiegelstrich-Form sind deshalb Vertrag.
 *
 * Dazu wird die Kette von basisrezept_anlegen ergänzt: im Kopf (required_tools) des Leit-Dossiers
 * `workflow.basisrezept_regeln` kommen recipes.POST und planung_kaskade.WEITER dazu. Chirurgisch —
 * das Dossier ist team-gepflegt (v4), sein übriger Inhalt bleibt unangetastet.
 */
return new class extends Migration
{
    private const T = 'foodalchemist_knowledge_documents';

    public function up(): void
    {
        if (! Schema::hasTable(self::T)) {
            return;
        }
        foreach ($this->teile() as $slug => [$titel, $inhalt]) {
            $this->upsert($slug, $titel, $inhalt);
        }
        $this->ketteErgaenzen();
    }

    public function down(): void
    {
        if (! Schema::hasTable(self::T)) {
            return;
        }
        DB::table(self::T)->whereIn('slug', array_keys($this->teile()))->whereNull('team_id')
            ->update(['active' => false, 'updated_at' => now()]);
    }

    private function ketteErgaenzen(): void
    {
        $row = DB::table(self::T)->where('slug', 'workflow.basisrezept_regeln')->whereNull('deleted_at')->first(['id', 'version', 'content_md']);
        if ($row === null) {
            return;
        }
        $md = (string) $row->content_md;
        if (! preg_match('/\A---\R(.*?)\R---/s', $md, $kopf) || str_contains($kopf[1], 'planung_kaskade.WEITER')) {
            return;
        }
        $neu = $kopf[1];
        $zusatz = '';
        foreach (['foodalchemist.recipes.POST', 'foodalchemist.planung_kaskade.WEITER'] as $tool) {
            if (! str_contains($neu, $tool)) {
                $zusatz .= "  - {$tool}\n";
            }
        }
        // vor reife.GET einfügen (Prüfung bleibt das letzte Glied), sonst ans Ende der Liste
        if (preg_match('/^(\s*-\s*foodalchemist\.reife\.GET)/m', $neu, $m, PREG_OFFSET_CAPTURE)) {
            $neu = substr($neu, 0, $m[0][1]) . $zusatz . substr($neu, $m[0][1]);
        } elseif (preg_match('/^required_tools:\s*\R((?:\s+-.*\R?)+)/m', $neu, $m, PREG_OFFSET_CAPTURE)) {
            $ende = $m[1][1] + strlen(rtrim($m[1][0], "\r\n"));
            $neu = substr($neu, 0, $ende) . "\n" . rtrim($zusatz, "\n") . substr($neu, $ende);
        } else {
            return;
        }
        $md = str_replace($kopf[1], $neu, $md);
        DB::table(self::T)->where('id', $row->id)->update([
            'content_md' => $md, 'content_hash' => hash('sha256', $md), 'char_count' => mb_strlen($md),
            'version' => ((int) $row->version) + 1, 'updated_at' => now(),
        ]);
    }

    private function upsert(string $slug, string $title, string $content): void
    {
        $now = now();
        $row = DB::table(self::T)->where('slug', $slug)->whereNull('deleted_at')->first(['id', 'version']);
        $payload = [
            'title' => $title, 'category' => 'workflow', 'content_md' => $content,
            'content_hash' => hash('sha256', $content), 'char_count' => mb_strlen($content),
            'active' => true, 'updated_at' => $now,
        ];
        if (Schema::hasColumn(self::T, 'created_via')) {
            $payload['created_via'] = 'migration';
        }
        if (Schema::hasColumn(self::T, 'imported_hash')) {
            $payload['imported_hash'] = null;
        }
        if ($row !== null) {
            DB::table(self::T)->where('id', $row->id)->update([...$payload, 'version' => ((int) $row->version) + 1]);

            return;
        }
        DB::table(self::T)->insert([
            'uuid' => (string) UuidV7::generate(), 'team_id' => null, 'slug' => $slug, ...$payload,
            'version' => 1, 'source_path' => null, 'created_at' => $now,
        ]);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public function teile(): array
    {
        return [
            'workflow.basisrezept_anreichern' => ['Basisrezept anreichern — vom Anlegen bis REIFE grün', $this->basisrezept()],
            'workflow.gericht_anreichern' => ['Gericht anreichern — VK-Schrittfolge per MCP', $this->gericht()],
            'workflow.ki_auftraege_beantworten_stufen' => ['KI-Fragen beantworten — Stufen, Filter, Stolperfallen', $this->stufen()],
            'workflow.sammelimport' => ['Sammelimport — viele Basisrezepte ohne Doppelanlage', $this->sammelimport()],
        ];
    }

    private function basisrezept(): string
    {
        return <<<'MD'
---
typ: Skill_Workflow
gilt_fuer_vorgang: basisrezept_anreichern
zweck: "Ein Basisrezept per MCP vollständig anreichern, bis recipes.REIFE grün ist."
zielgruppe: agent
required_tools:
  - foodalchemist.recipes.ENRICH
  - foodalchemist.planung_kaskade.WEITER
  - foodalchemist.planung_kaskade.FREIGABE
  - foodalchemist.recipes.REIFE
trigger_phrases:
  - Rezept anreichern
  - Basisrezept vervollständigen
  - offene Felder füllen
  - anreicherung gestartet
---

# Basisrezept anreichern

> **Führt durch:** Anreicherung starten, die Fragen der Plattform beantworten, bis zum Tor oder Ende führen, mit REIFE prüfen.

Du beantwortest Fragen, die Plattform schreibt. Prüfung, Matching und Speichern macht sie selbst.

## Schritt 1 — Start
- **Neu angelegt:** Seit #1041 startet `recipes.POST` (bzw. der erste `recipe_ingredients.PUT` mit Zutaten) die Anreicherung selbst. Die Antwort trägt `anreicherung.status`: `gestartet` mit `cascade_run_id`, `wartet_auf_zutaten`, `zurueckgestellt` (bei `anreichern:false`) oder `fehler`.
- **Bestehendes Rezept:** `recipes.ENRICH(recipe_id)` — liefert die `cascade_run_id`.

## Schritt 2 — Fragen beantworten
`planung_kaskade.WEITER(run_id, compact:true)` wiederholen und nach `zustand` handeln:
- `frage`: jede Frage genau nach dem Umschlag in ihren `messages` beantworten, mit demselben Werkzeug zurück (`antworten`, `anbieter`, `modell` wahrheitsgemäß). Die Antwortschemata je Feature nennt `ablauf.GET` unter `antwort_schemata`.
- `arbeitet`: nach `warte_sekunden` erneut.
- `tor`: Entwürfe prüfen, je `step_id` `planung_kaskade.FREIGABE`, dann wieder WEITER. Freigeben ist eine fachliche Entscheidung.
- `fertig` / `fehlgeschlagen`: weiter mit Schritt 3.

## Schritt 3 — Prüfen
`recipes.REIFE(recipe_id)`. Jede Lücke nennt ihr Werkzeug (`wie`). `wie: null` heißt: kein Werkzeug, nicht „egal". Erst wenn nichts Gemessenes mehr offen ist, ist das Rezept fertig.

## Stolperfallen
- Zutaten oder Kopf erst nach `tor` bzw. `fertig` ändern (PUT). Eine Änderung mitten im Lauf ändert den Kontext: offene Fragen veralten, nach dem Neustart kommen `recipe.steps` und `recipe.eigenschaften` noch einmal (Doppelfragen). `recipe_ingredients.PUT` meldet das als `lauf_hinweis`.
- `recipe.steps` trägt große Wissensblöcke, die `compact` nicht unter `vorlagen` bündelt (rund 40 % der Zeichen). Solche Fragen einzeln holen (`auftrag_id`, ggf. `teil`), nicht im großen Paket.
- Pulver im Originalgebinde: REIFE meldet die Dichteklasse als Lücke, obwohl nichts abgefüllt wird. Bekannte Lücke — keinen Behälter erfinden, im Ergebnis melden.
- Direkt nach dem Anlegen kann die erste WEITER-Antwort `arbeitet` sein; die Fragen entstehen erst nach einigen Sekunden.

## Verwandte Abläufe
- `ki_auftraege_beantworten` — Stufen und Filter der Fragen
- `basisrezept_anlegen` — Anlegen und Erden der Zutaten
- `sammelimport` — viele Rezepte auf einmal
MD;
    }

    private function gericht(): string
    {
        return <<<'MD'
---
typ: Skill_Workflow
gilt_fuer_vorgang: gericht_anreichern
zweck: "Ein Verkaufsgericht per MCP anreichern, bis recipes.REIFE grün ist."
zielgruppe: agent
required_tools:
  - foodalchemist.verkaufsrezepte.ENRICH
  - foodalchemist.planung_kaskade.WEITER
  - foodalchemist.planung_kaskade.FREIGABE
  - foodalchemist.recipes.REIFE
trigger_phrases:
  - Gericht anreichern
  - Verkaufsrezept vervollständigen
  - Wording und Plating füllen
---

# Gericht anreichern

> **Führt durch:** VK-Schrittfolge starten, Fragen beantworten, prüfen.

Die VK-Schrittfolge füllt Beschreibung, Wording, Plating, Speisen-Klasse, Geschmack, Servier-Vehikel und Zutaten-Rollen. Basisrezepte im Gericht laufen über `basisrezept_anreichern`.

## Schritt 1 — Start
- **Neu angelegt:** `verkaufsrezepte.POST` startet die Anreicherung selbst (Antwortfeld `anreicherung`, wie beim Basisrezept).
- **Bestehendes Gericht:** `verkaufsrezepte.ENRICH(recipe_id)` — liefert die `cascade_run_id`.

## Schritt 2 — Fragen beantworten
`planung_kaskade.WEITER(run_id, compact:true)` bis `tor` oder `fertig`, genau wie beim Basisrezept. Antwortschemata je Feature (`vk.*`) nennt `ablauf.GET(vorgang="gericht_anreichern")` unter `antwort_schemata`.

## Schritt 3 — Prüfen und was nur von Hand geht
`recipes.REIFE(recipe_id)` erkennt die Ebene selbst. Darreichung, Portion und Aufschlagsklasse füllt die KI nicht: `recipe_darreichung.POST/PUT`, `verkaufsrezepte.PUT`. Ein GP direkt im Gericht ist ein Fehler (`gp_im_gericht`): als Basisrezept einhängen (`recipe_gp_zu_basisrezept.POST`).

## Stolperfallen
- Zutaten oder Kopf erst nach `tor` bzw. `fertig` ändern — sonst veralten offene Fragen und kommen doppelt.
- Ein Gericht ist EINE Portion: Mengen je Portion, nicht je Ansatz.
- Handgepflegte Felder (Quelle manual) fasst die Anreicherung nie an — fehlt dort etwas, ist es ein PUT, keine Frage.

## Verwandte Abläufe
- `gericht_anlegen`, `basisrezept_anreichern`, `ki_auftraege_beantworten`
MD;
    }

    private function stufen(): string
    {
        return <<<'MD'
---
typ: Skill_Workflow
gilt_fuer_vorgang: ki_auftraege_beantworten
zweck: "Stufen, Filter und Stolperfallen beim Beantworten offener KI-Fragen."
zielgruppe: agent
required_tools:
  - foodalchemist.planung_kaskade.WEITER
  - foodalchemist.ki_auftraege.GET
  - foodalchemist.ki_auftraege.ANTWORT
trigger_phrases:
  - offene Fragen
  - ki_auftraege_offen
  - Fragen beantworten
---

# KI-Fragen beantworten — Stufen und Filter

> **Ergänzt** `workflow.ki_auftrag_beantworten_mcp` (Grundablauf: holen, beantworten, weiter).

## Zwei Wege
- **Lauf mit run_id** (Anreicherung, Kaskade): `planung_kaskade.WEITER` holt und beantwortet in einem Werkzeug. Bevorzugt.
- **Ohne Lauf** (Backfill, Altfragen): `ki_auftraege.GET` → `ki_auftraege.ANTWORT`, danach das ursprüngliche Werkzeug wiederholen.

## Stufen eines Basisrezepts
Die Fragen kommen nicht auf einmal. Grob: Beschreibung, Kategorie, Geschmack → Dichteklasse, Regeneration, Garverlust → Schritte, Eigenschaften (Zeiten), Lagerung, Equipment → Posten (wartet auf Equipment) → Sensorik, Eignung (Sektor, Niveau). Nach jeder Antwort startet der Job neu; die nächste Stufe fragt erst dann.

## Kompakt und Filter
- `compact:true`: gleiche Prompt-Teile (Kanon, Regelwerk, Umschlag) nur einmal unter `vorlagen`; jede Frage verweist darauf.
- Filter: `feature`/`features`, `auftrag_id`/`auftrag_ids`, `run_id`, `lauf` (Präfix), `ziel {tabelle, ids}`, `ziel_recipe_ids` (alles zu diesen Rezepten), `nur_kopf` (Übersicht), `limit`, `max_zeichen`.
- Übergroße Fragen kommen in Teilen (`teil`/`teile`): alle Teile holen, dann einmal antworten.

## Wann eine Frage neu gestellt wird
Eine Frage gehört zu genau einem Kontext (Hash aus Prompt und Daten). Ändert sich der Kontext — Zutaten, Name, Kopf — entsteht nach dem Neustart eine NEUE Frage, die alte bleibt bis zum Ablauf offen (24 h). `recipe_ingredients.PUT` meldet offene Fragen als `lauf_hinweis`.

## Antwortschemata
`ablauf.GET(vorgang="ki_auftraege_beantworten")` liefert je Feature das Schema der `werte`, abgeleitet aus der Prompt-Konfiguration. Beispiel `recipe.category`: `{"auftrag_id": "…", "werte": {"category_id": 12, "kategorie_name": "Saucen"}}`. Das Schema in den `messages` der Frage gilt vor dieser Liste.

## Stolperfallen
- Während offener Fragen nichts am Rezept ändern — sonst Doppelfragen (`recipe.steps`, `recipe.eigenschaften`).
- `recipe.steps` trägt Wissensblöcke außerhalb von `vorlagen` (rund 40 % der Zeichen): einzeln holen.
- Werte nur aus dem mitgegebenen Vokabular; fehlt die Grundlage, Wert weglassen und niedrige Konfidenz statt raten.
- `anbieter`/`modell` wahrheitsgemäß — sie stehen im Protokoll.
MD;
    }

    private function sammelimport(): string
    {
        return <<<'MD'
---
typ: Skill_Workflow
gilt_fuer_vorgang: sammelimport
zweck: "Viele Basisrezepte importieren, ohne Doppelanlage und ohne Fragenflut."
zielgruppe: agent
required_tools:
  - foodalchemist.ablauf.GET
  - foodalchemist.gps.MATCH
  - foodalchemist.recipes.POST
  - foodalchemist.recipes.ENRICH
  - foodalchemist.planung_kaskade.WEITER
  - foodalchemist.recipes.REIFE
trigger_phrases:
  - Rezepte importieren
  - Sammelimport
  - viele Rezepte anlegen
  - Massenanlage
---

# Sammelimport

> **Führt durch:** erst alles anlegen, dann paketweise anreichern.

## Schritt 1 — Anlegen ohne Anreicherung
Je Rezept `recipes.POST` mit `anreichern:false` und `external_ref` (Fremdschlüssel der Quelle, z. B. `necta:9183493` oder `foodbook2027:p12`). Gibt es den Schlüssel im Team schon, wird nichts angelegt: die Antwort liefert das bestehende Objekt mit `bereits_vorhanden:true`. Ein abgebrochener Import lässt sich so gefahrlos wiederholen.
Zutaten vorher mit `gps.MATCH` erden; Regeln wie bei `basisrezept_anlegen`.

## Schritt 2 — Anreichern in Paketen à 8
Erst wenn alle Rezepte stehen: je 8 Rezepte `recipes.ENRICH`, dann die Läufe mit `planung_kaskade.WEITER(compact:true)` bis `tor`/`fertig` führen (Ablauf `basisrezept_anreichern`), dann das nächste Paket. Mehr gleichzeitig vervielfacht die offenen Fragen und die Prompt-Größe.

## Schritt 3 — Prüfen
`recipes.REIFE` je Rezept; Lücken mit dem genannten Werkzeug schließen. Ergebnis mit Liste `external_ref → recipe_id` melden.

## Stolperfallen
- Ohne `anreichern:false` startet jedes POST einen eigenen Lauf — bei 100 Rezepten 100 Läufe mit Fragen.
- Ohne `external_ref` legt ein Wiederholungslauf Dubletten an.
- Zutaten erst nach dem Lauf eines Pakets ändern, sonst Doppelfragen.

## Verwandte Abläufe
- `basisrezept_anlegen`, `basisrezept_anreichern`, `ki_auftraege_beantworten`
MD;
    }
};
