---
typ: Skill_Workflow
code: fa.gericht_anlegen
gilt_fuer_vorgang: gericht_anlegen
thema: Gericht anlegen
sub_thema: Die Regeln, die bei beiden Wegen gelten
zweck: "Die Regeln, die beim Anlegen eines VK-Gerichts immer gelten — egal wer sie ausführt."
quellen:
  - "Skill-Dossier Food Alchemist, letzte_sync 2026-09-06"
recherche_datum: 2026-09
teil_von: gericht_anlegen
required_tools:
  - foodalchemist.ablauf.GET
  - foodalchemist.settings.GET
  - foodalchemist.canvas.GET
  - foodalchemist.knowledge.SEARCH
  - foodalchemist.pairings.GET
  - foodalchemist.verkaufsrezepte.SEARCH
  - foodalchemist.recipes.SEARCH
  - foodalchemist.recipes.DUPLICATE
  - foodalchemist.reife.GET
tags: [skill, workflow, gericht, vk, regeln]
---

# Gericht anlegen — Regeln für beide Wege

> **Führt durch:** Die Regeln, die beim Anlegen eines VK-Gerichts auf beiden Wegen gelten.

**EIN Prozess, zwei Ausführende.** Entweder arbeitet die SaaS-KI ihn über die Planungs-Leitstelle ab (→ `workflow.gericht_weg_a_leitstelle`), oder du übernimmst ihre Rolle (→ `workflow.gericht_weg_b_eigenregie`) — dann durchläufst du **dieselbe Schrittfolge**, nur von Hand. Ein Gericht aus Weg B, dem Schritte fehlen, ist kein „schlankeres" Gericht, sondern ein unfertiges. Abschluss für beide: → `workflow.gericht_abschluss`.

Die verbindliche Schrittliste steht im Code, nicht hier: `ablauf.GET(vorgang="gericht_anlegen")` nennt sie als `soll_aspekte`, `reife.GET kind=gericht` sagt an jedem Gericht, welche offen sind. So veraltet diese Anleitung nicht, während der Generator weiterentwickelt wird.

## Regel 1 — Alles ist Entwurf
`status=draft`. `approved` setzt ausschließlich ein Mensch; der Agent geht höchstens auf `review`.

## Regel 2 — Bestehendes NIE umwidmen (Shared-Entity-Schutz)
Ein bestehendes Gericht oder Basisrezept niemals durch Umbenennen, Wording-Änderung oder Komponenten-Tausch „passend machen", um es in ein neues Konzept zu zwingen. Dieselbe `recipe_id` hängt in mehreren Konzepten, Foodbooks, Paketen und Angeboten — jede Änderung schlägt dort überall durch, es gibt **kein** Copy-on-Write.

1. `SEARCH` — passt der Bestand **unverändert**? → per Referenz wiederverwenden.
2. Passt er nur *fast*? → Original **nicht** ändern, sondern **fragen**: Datenbank (anderes Bestandsrezept), kreativ/neu (neu anlegen) oder hybrid (`recipes.DUPLICATE` → an der Kopie arbeiten).
3. Das Original nur bearbeiten, wenn ein Mensch das ausdrücklich für dieses Rezept anweist.

## Regel 3 — Den Teller zerlegen (Regelwerk_Basisrezepte §4)
Alles, was eine Zubereitung braucht, ist ein eigenes Basisrezept — **auch das Protein**. Rohe GPs erscheinen nur INNERHALB der Basisrezepte, nicht flach am Gericht. Das Gericht ist reine Komposition der Zubereitungen.

*Ausnahme — tellerfertige Elemente ohne Zubereitung* dürfen direkt als `gp_id` ans Gericht: Garnitur (Kresse, Blüten), gekaufte Convenience-Bauteile (Crumble, Cracker), Finish (Salz, Öl). Faustregel: kein Handgriff → GP direkt; sonst → Basisrezept.

*„Rehrücken, Rotwein-Wacholder-Jus, Selleriepüree, Buchweizen-Crunch" = **vier** Basisrezepte. Die Roh-GPs (Rehrücken, Rotwein, Sellerie, Buchweizen, Schalotte, Butter) liegen jeweils IN diesen. Eine Kresse-Garnitur dagegen darf direkt ans Gericht.*

## Regel 4 — Bestand vor Neuanlage, LA vor GP
Passende Basisrezepte und GPs wiederverwenden. Fehlende GPs entstehen nur aus realen Lieferantenartikeln (LA-First). **Nährwerte, Allergene und Zusatzstoffe kommen vom Lieferantenartikel — sie werden nie geschätzt.**

## Schritt 1 — Rahmen laden (vor beiden Wegen)
`settings.GET` (Strategie) · `canvas.GET type=food_dna` (Küchenstil, No-Gos, Aromatik) · `knowledge.SEARCH` (Technik, Textur, Gargrad, Plating, Transport, Regeneration) · `pairings.GET` (Paarungen, Kontraste, No-Gos — beim Gericht zentral, nicht Beiwerk) · `verkaufsrezepte.SEARCH` + `recipes.SEARCH` (gibt es das schon? Regel 2!).

Dann den Weg wählen. Meldet ein Tool `ki_auftrag_offen`: `workflow.ki_auftrag_beantworten_mcp`.
