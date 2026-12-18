---
typ: Skill_Workflow
code: fa.basisrezept_abschluss
gilt_fuer_vorgang: basisrezept_anlegen
thema: Basisrezept anlegen
sub_thema: Complete-Coverage anwenden und in den Review geben
zweck: "Complete-Coverage anwenden und das Basisrezept in den Review geben."
quellen:
  - "Skill-Dossier Food Alchemist, letzte_sync 2026-09-07"
recherche_datum: 2026-09
zielgruppe: agent
letzte_sync: 2026-09-07
teil_von: basisrezept_anlegen
voraussetzung: workflow.basisrezept_regeln
required_tools:
  - foodalchemist.recipes.ENRICH
  - foodalchemist.recipe_steps.PUT
  - foodalchemist.process_anchors.GROUND
  - foodalchemist.reife.GET
  - foodalchemist.recipes.PUT
trigger_phrases:
  - Basisrezept anreichern
  - Basisrezept fertigstellen
  - Ist das Rezept fertig
tags: [skill, workflow, rezept, basisrezept, coverage, review]
---

# Basisrezept — Coverage und Review

> **Führt durch:** Das geerdete Basisrezept anreichern, die abhängigen Bausteine synchronisieren und es in den Review geben.

Voraussetzung: die Regeln aus `workflow.basisrezept_regeln`.

## Schritt 1 — Erst erden, dann anreichern
**Erst wenn alle Pflichtzutaten auf `gp_id` oder `referenced_recipe_id` auflösen, ist die
Anreicherung fachlich belastbar.** Vorher angereichert heisst: Texte über einem Rezept, das noch
gar nicht steht.

## Schritt 2 — Was die Anreicherung tut
`voll_anreichern=true` füllt Text- und Klassifikations-Lücken. Bereits gefüllte Text- und
Stammdatenfelder bleiben **geschützt**.

`complete_coverage=true` synchronisiert zusätzlich die abhängigen Bausteine neu:

- Fertigungstiefe · Arbeitszeit, Temperatur, Funktion · Equipment
- Default-Posten — nur wenn aus aktiven Team-Posten belastbar ableitbar
- Prozessanker aus der aktuellen Zubereitung
- **Step-by-step: bestehende Schritte werden bewusst ersetzt**
- **Sensorik: wird neu bewertet und überschreibt vorhandene**

Produktionsauftrags-Zeilen bleiben Snapshots und werden **nicht** rückwirkend verändert.

## Schritt 3 — Review
Mengen, Yield, EK, Preisabdeckung, Step-by-step, Prozessanker, Sensorik und offene Zeilen
kontrollieren. `reife.GET kind=recipe` nennt die verbleibenden Lücken mit dem Werkzeug dazu;
steht dort `wie: null`, gibt es kein MCP-Werkzeug — dann ist es ein Fall für die Oberfläche,
nicht zum Raten.

Mit `recipes.PUT` höchstens auf `status=review`. **Nie selbst `approved`.**

## Anti-Patterns
- Anreichern, solange Zutaten ungeerdet sind.
- Bestehende Text- oder Stammdaten überschreiben, wenn nur abhängige Coverage synchronisiert
  werden soll.
- `approved` selbst setzen.

## Verwandte Abläufe
- `workflow.basisrezept_regeln` — die Regeln, die vorher gelten
- `workflow.basisrezept_komponenten` — der Schritt davor: offene Zeilen auflösen
- `workflow.basisrezept_erzeugen` — Rahmen und Draft erzeugen
- `workflow.basisrezept_erstellungs_dossier` — Anforderungen je Komponententyp
