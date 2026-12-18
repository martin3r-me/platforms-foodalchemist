---
typ: Skill_Workflow
code: fa.gericht_weg_b
gilt_fuer_vorgang: gericht_anlegen
thema: Gericht anlegen
sub_thema: Weg B — der Agent baut das Gericht von Hand
zweck: "Weg B: der Agent übernimmt die Rolle der SaaS-KI und baut das Gericht von Hand — mit derselben Schrittfolge."
quellen:
  - "Skill-Dossier Food Alchemist, letzte_sync 2026-09-06"
recherche_datum: 2026-09
zielgruppe: agent
letzte_sync: 2026-09-06
teil_von: gericht_anlegen
voraussetzung: workflow.verkaufsgericht_anlegen_mcp
required_tools:
  - foodalchemist.recipes.SEARCH
  - foodalchemist.recipes.POST
  - foodalchemist.gps.MATCH
  - foodalchemist.recipe_ingredients.PUT
  - foodalchemist.recipes.ENRICH
  - foodalchemist.verkaufsrezepte.PUT
  - foodalchemist.recipe_steps.PUT
  - foodalchemist.ablauf.GET
trigger_phrases:
  - Gericht von Hand anlegen
  - Gericht ohne Generator
  - Gericht selbst bauen
tags: [skill, workflow, gericht, vk, manuell, eigenregie]
---

# Gericht anlegen — Weg B in Eigenregie

> **Führt durch:** Ein Gericht ohne Generator von Hand bauen — mit derselben Schrittfolge wie Weg A.

Voraussetzung: die Regeln aus `workflow.verkaufsgericht_anlegen_mcp` gelten unverändert.

**Derselbe Prozess, nur von Hand.** Die Schritte sind nicht verhandelbar — nur der Ausführende ist ein anderer. Was in Weg A der Generator automatisch füllt, füllst du hier selbst. Nichts davon ist optional, weil es „manuell" ist.

## Schritt 1 — Zerlegen
Nach Regel 3 (§4): pro Komponente **inklusive Protein**

1. `recipes.SEARCH` — gibt es das Basisrezept schon? Dann wiederverwenden (unverändert — Regel 2).
2. Sonst `recipes.POST` mit `is_sales_recipe: false`, `status=draft`, `preparation` (Zubereitungsschritte) und den Roh-Zutaten der Komponente. **Jede Zutat vorher über `gps.MATCH` erden** — ungematchte Zutaten nur als begründete Ausnahme.
3. Die zurückgegebene `recipe_id` merken.

## Schritt 2 — Gericht anlegen
`recipes.POST` mit **`is_sales_recipe: true`**. Zutaten = **ausschließlich** die Komponenten aus Schritt 1 als `referenced_recipe_id`, plus höchstens tellerfertige Finish- oder Garnitur-GPs.

Das System legt automatisch eine **Standard-Darreichung** (Form „unbestimmt") als Preis-Wahrheit an — die Servierform danach kuratieren, nicht auf „unbestimmt" stehen lassen.

## Schritt 3 — Die Anreicherungs-Schritte nachholen
Das ist der Schritt, der in Eigenregie am häufigsten fehlt. **Welche Felder dazugehören, sagt dir das System, nicht dieser Text:**

`foodalchemist.ablauf.GET(vorgang="gericht_anlegen")` → `soll_aspekte` listet sie mit Schwere und zuständigem Werkzeug. Heute sind das auf der Gericht-Ebene Beschreibung, Wording, Plating, Speisen-Klasse, Geschmack, Servier-Vehikel und Rollen — dazu Arbeitszeit, Zubereitungsschritte, Sensorik und Aroma-Anker.

- `recipes.ENRICH` erledigt den Block gebündelt. Per MCP legt der Lauf KI-Aufträge an: Ablauf `workflow.ki_auftrag_beantworten_mcp`, das System startet ihn nach den Antworten selbst neu.
- Einzelne Felder gehen über `verkaufsrezepte.PUT`.
- **Arbeitszeit nicht vergessen:** ohne sie rechnet die Kalkulation FEK und FGK als 0 — das Gericht sieht dann künstlich profitabel aus.

## Schritt 4 — Prozessanker und Step-by-step
`recipe_steps.PUT` — ohne Schritte hat die Produktion keine Anleitung, und die Prozessanker fehlen der Auswertung.

Weiter mit `workflow.gericht_abschluss`.

## Anti-Patterns
- **Schritte auslassen, die der Generator in Weg A füllt** — das Ergebnis ist unfertig, nicht schlank.
- Den Teller flach als GP-Liste anlegen statt zu zerlegen (Regel 3).
- Das Protein roh als GP ans Gericht hängen.
- Zutaten ohne `gps.MATCH` einhängen.
- Die Darreichung „unbestimmt" ungeprüft lassen.
