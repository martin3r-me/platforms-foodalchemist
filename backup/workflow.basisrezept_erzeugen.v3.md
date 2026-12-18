---
typ: Skill_Workflow
code: fa.basisrezept_erzeugen
gilt_fuer_vorgang: basisrezept_anlegen
thema: Basisrezept anlegen
sub_thema: Rahmen und Wissen laden, Aufbaufragen klären, Draft erzeugen
zweck: "Rahmen und Wissen laden, die Aufbaufragen klären, den Basisrezept-Draft erzeugen."
quellen:
  - "Skill-Dossier Food Alchemist, letzte_sync 2026-09-07"
recherche_datum: 2026-09
zielgruppe: agent
letzte_sync: 2026-09-07
teil_von: basisrezept_anlegen
voraussetzung: workflow.basisrezept_regeln
required_tools:
  - foodalchemist.settings.GET
  - foodalchemist.canvas.GET
  - foodalchemist.knowledge.SEARCH
  - foodalchemist.recipes.SEARCH
  - foodalchemist.recipes.GENERATE
trigger_phrases:
  - Basisrezept generieren
  - Rezept-Draft erzeugen
tags: [skill, workflow, rezept, basisrezept, generator]
---

# Basisrezept — Rahmen und Draft erzeugen

> **Führt durch:** Rahmen und Wissen laden, die Aufbaufragen klären und den Basisrezept-Draft erzeugen.

Voraussetzung: die Regeln aus `workflow.basisrezept_regeln` gelten unverändert.

## Schritt 1 — Rahmen und Wissen laden
1. `settings.GET` — Team-, Warengruppen- und Lieferantenstrategie.
2. `canvas.GET type=food_dna` — Leitbild, Aromatik und No-Gos des Teams.
3. `knowledge.SEARCH` — Technik, Mengen, Prozesswissen, Garverluste, Haltbarkeit, Substitutionen
   und Regelwerke zur Hauptzutat.
4. `recipes.SEARCH` — vorhandene Basisrezepte und geeignete Templates. Treffer wiederverwenden
   statt duplizieren — aber nie umwidmen (Regel 2).

## Schritt 2 — Aufbaufragen klären
Vor `recipes.GENERATE` die richtungsgebenden Parameter erfassen:

- `description` — was soll entstehen? Hauptzutat, Zweck, Stil, Menge/Yield und Grenzen konkret.
- `convenience` — `from_scratch`, `teil_convenience`, `voll_convenience` oder leer.
- `level` — `haute_cuisine`, `gehoben`, `klassisch` oder leer.
- `bestand` — `hybrid` (Default), `nur_bestand`, `komplett_neu`.
- `frische` — `frisch`, `tk`, `konserve`.
- `bio` — nur bevorzugen, wenn ausdrücklich gewünscht.
- `diaet_hart` — harte Constraints: vegan, vegetarisch, glutenfrei, laktosefrei, halal, low_carb.
- `aroma` — freie Aromarichtung. · `sektor` — betriebsgastronomie, catering, restaurant, care,
  schule_kita.
- `use_favorites_list` / `favorites_convenience_only` — nur bei kuratierten Favoriten-GPs.

Für ein vollständig erzeugtes Basisrezept `voll_anreichern=true` **und** `complete_coverage=true`
setzen. `complete_coverage` ist ohne `voll_anreichern=true` ungültig.

## Schritt 3 — Draft erzeugen
`recipes.GENERATE` mit `vk=false`, der präzisen `description` und den geklärten Parametern.

Die Antwortfelder `recipe.id`, `statistik`, `offene` und `anreicherung.coverage` immer auswerten.
**Die Generierung legt weder fehlende Basisrezepte noch GPs automatisch an.** Vorhandene GPs und
Basisrezepte werden gebunden; Lücken bleiben ausdrücklich offen — sie aufzulösen ist der nächste
Schritt (`workflow.basisrezept_komponenten`).

## Verwandte Abläufe
- `workflow.basisrezept_regeln` — die Regeln, die vorher gelten
- `workflow.basisrezept_komponenten` — der nächste Schritt: offene Zeilen auflösen
- `workflow.basisrezept_abschluss` — Coverage und Review
- `workflow.basisrezept_erstellungs_dossier` — Anforderungen je Komponententyp
