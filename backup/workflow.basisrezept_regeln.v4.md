---
typ: Skill_Workflow
code: fa.basisrezept_anlegen
gilt_fuer_vorgang: basisrezept_anlegen
thema: Basisrezept anlegen
sub_thema: Grundregeln, die bei jedem Basisrezept gelten
zweck: "Die Regeln, die beim Anlegen eines Basisrezepts immer gelten."
quellen:
  - "Skill-Dossier Food Alchemist, letzte_sync 2026-09-07"
recherche_datum: 2026-09
zielgruppe: agent
letzte_sync: 2026-09-07
teil_von: basisrezept_anlegen
weiter:
  - workflow.basisrezept_erzeugen
  - workflow.basisrezept_komponenten
  - workflow.basisrezept_abschluss
required_tools:
  - foodalchemist.ablauf.GET
  - foodalchemist.recipes.SEARCH
  - foodalchemist.recipes.DUPLICATE
  - foodalchemist.reife.GET
trigger_phrases:
  - Rezept anlegen
  - Basisrezept erstellen
  - Basisrezept über MCP bauen
  - Komponente anlegen
tags: [skill, workflow, rezept, basisrezept, regeln]
---

# Basisrezept — Regeln beim Anlegen

> **Führt durch:** Die Regeln, die beim Anlegen jedes Basisrezepts gelten — vor dem ersten Tool-Call.

Nur für **Basisrezepte**. Verkaufsgerichte laufen über den Vorgang `gericht_anlegen`.

Die verbindliche Aspekt-Liste steht im Code, nicht hier: `ablauf.GET(vorgang="basisrezept_anlegen")`
nennt sie als `soll_aspekte`, `reife.GET kind=recipe` sagt an jedem Rezept, welche offen sind.

## Regel 1 — Alles ist Entwurf
`status=draft`. `approved` setzt ausschliesslich ein Mensch; der Agent geht höchstens auf `review`.

## Regel 2 — Bestehendes NIE umwidmen (Shared-Entity-Schutz)
Ein bestehendes Basisrezept **niemals** durch Umbenennen, Umwidmen oder Zutaten-Tausch „passend
machen", um es in ein neues Gericht oder Konzept zu zwingen. Dieselbe `recipe_id` hängt als
`referenced_recipe_id` in vielen Gerichten, Konzepten, Foodbooks und Paketen — jede Änderung
schlägt dort überall durch, es gibt **kein** Copy-on-Write. Ein Fond, der in Rezept A stimmt,
wird in Rezept B zerstört.

1. `recipes.SEARCH` — passt ein bestehendes fachlich **unverändert**? → per
   `referenced_recipe_id` wiederverwenden, nichts umschreiben.
2. Passt es nur *fast*? → Original **nicht** ändern, sondern **fragen**: ein anderes
   Bestandsrezept (Datenbank), ein neues anlegen (kreativ) oder `recipes.DUPLICATE` und an der
   **Kopie** arbeiten (hybrid).
3. Ein Original nur direkt bearbeiten, wenn ein Mensch das **ausdrücklich für genau dieses
   Basisrezept** angewiesen hat — im Wissen, dass es alle Referenzen betrifft.

## Regel 3 — Erst Kontext, dann Zutaten
Wissen, Bestand und geeignete Templates gehören **vor** die Zutatenentscheidung. Templates sind
Leitplanken, kein Endzustand: Struktur, typische Teilkomponenten und Mengenlogik darf man
ableiten, die konkrete Zutatenliste wird mit Wissen und Bestand geerdet.

## Regel 4 — Bestand vor Neuanlage, GP nie erfinden
Ein bestehendes GP oder Basisrezept immer wiederverwenden, wenn es fachlich passt. Ein Basisrezept
darf andere Basisrezepte enthalten (eine Suppe den Geflügelfond). Ein fehlendes GP wird **nie**
frei erfunden — es entsteht ausschliesslich aus einem realen Lieferantenartikel.
**Nährwerte, Allergene und Zusatzstoffe kommen vom Lieferantenartikel, nie aus einer Schätzung.**

## Regel 5 — Getrennte Schritte
Generierung, Auflösung offener Zutaten, Anreicherung und Freigabe sind getrennt. Lange Ketten
laufen im Hintergrund und persistent; der Mensch bekommt am Ende eine Fertigmeldung und eine
Review-Aufgabe.

## Verwandte Abläufe
- `workflow.basisrezept_erzeugen` — Rahmen laden und den Draft erzeugen
- `workflow.basisrezept_komponenten` — offene Zutaten und fehlende GPs auflösen
- `workflow.basisrezept_abschluss` — Coverage anwenden und in den Review geben
- `workflow.basisrezept_erstellungs_dossier` — Anforderungen je Komponententyp
- `workflow.verkaufsgericht_anlegen_mcp` — der Vorgang `gericht_anlegen` für Verkaufsgerichte
