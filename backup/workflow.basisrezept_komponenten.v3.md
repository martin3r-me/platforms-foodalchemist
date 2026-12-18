---
typ: Skill_Workflow
code: fa.basisrezept_komponenten
gilt_fuer_vorgang: basisrezept_anlegen
thema: Basisrezept anlegen
sub_thema: Offene Zeilen auflösen — verschachtelte Basisrezepte und fehlende GPs
zweck: "Offene Zeilen auflösen: verschachtelte Basisrezepte und fehlende GPs streng LA-First."
quellen:
  - "Skill-Dossier Food Alchemist, letzte_sync 2026-09-07"
recherche_datum: 2026-09
zielgruppe: agent
letzte_sync: 2026-09-07
teil_von: basisrezept_anlegen
voraussetzung: workflow.basisrezept_regeln
required_tools:
  - foodalchemist.recipes.SEARCH
  - foodalchemist.recipes.GENERATE
  - foodalchemist.gps.MATCH
  - foodalchemist.gps.SEARCH
  - foodalchemist.artikel.SEARCH
  - foodalchemist.gps.MINT_FROM_LA
  - foodalchemist.recipe_ingredients.PUT
trigger_phrases:
  - offene Zutaten auflösen
  - Komponente als Basisrezept anlegen
  - GP aus Lieferantenartikel minten
tags: [skill, workflow, rezept, basisrezept, komponenten, la-first]
---

# Basisrezept — Komponenten und GPs auflösen

> **Führt durch:** Die offenen Zeilen aus `recipes.GENERATE` auflösen — verschachtelte Basisrezepte und fehlende GPs.

Voraussetzung: die Regeln aus `workflow.basisrezept_regeln`. Die `offene`-Zeilen aus
`recipes.GENERATE` sind typisiert — behandle sie getrennt.

## `primaer=basisrezept_anlegen` — verschachtelte Basisrezepte
1. `recipes.SEARCH` mit der Komponentenbezeichnung.
2. Passenden Treffer als `referenced_recipe_id` wiederverwenden — **unverändert**; sonst
   duplizieren, neu anlegen oder fragen (Regel 2).
3. Kein Treffer? Die Komponente als eigenes Basisrezept mit `recipes.GENERATE` erzeugen.
4. Deren offene Zutaten nach demselben Ablauf auflösen.
5. Das fertige Draft über `recipe_ingredients.PUT` ins Elternrezept einbinden.

Identische Komponenten innerhalb eines Auftrags **nur einmal** erzeugen und in allen Eltern
wiederverwenden. Rekursion begrenzen: **maximal drei Ebenen**; bei tieferen oder zyklischen
Abhängigkeiten stoppen und eine menschliche Entscheidung anfordern.

## `primaer=lieferantenartikel_waehlen` — fehlende GPs, streng LA-First
1. `gps.MATCH`, bei Bedarf `gps.SEARCH` — ein vorhandenes GP hat Vorrang.
2. Ohne GP: `artikel.SEARCH` — passende **reale** Lieferantenartikel ermitteln.
3. Kandidaten anhand der Team- und Warengruppenstrategie beurteilen.
4. Dem Menschen Lieferant, Artikelbezeichnung und vorhandenes GP-Mapping zeigen und die Auswahl
   **bestätigen lassen**.
5. Erst nach Bestätigung `gps.MINT_FROM_LA`.
6. Die erhaltene `gp_id` mit `recipe_ingredients.PUT` in die Rezeptzeile eintragen.

**Gibt es keinen passenden LA, entsteht kein GP.** Die Zeile bleibt offen und wird als
Beschaffungs- oder Stammdatenlücke gemeldet — das ist das richtige Ergebnis, kein Fehlschlag.

## Anti-Patterns
- Fehlende GPs frei erfinden, statt LA-First aus einem realen Lieferantenartikel.
- Verschachtelung ohne Dedupe oder ohne Rekursionsgrenze.
- Ein bestehendes Basisrezept umwidmen, damit es „passt" (Regel 2).

## Verwandte Abläufe
- `workflow.basisrezept_regeln` — die Regeln, die vorher gelten
- `workflow.basisrezept_erzeugen` — der Schritt davor: Draft erzeugen
- `workflow.basisrezept_abschluss` — der Schritt danach: Coverage und Review
- `workflow.gp_aus_la_anlegen_mcp` — GP aus Lieferantenartikel im Detail (LA-First)
