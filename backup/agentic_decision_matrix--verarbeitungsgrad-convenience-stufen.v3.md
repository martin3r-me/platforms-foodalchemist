---
typ: regelwerk.match_resolver
thema: Match-Resolver (REUSE vs. NEU)
sub_thema: Verarbeitungsgrad-Skala 0 bis 5
zweck: Objektive Stufen-Skala, mit der der Resolver „roher Grundstoff" von „fertigem Bauteil" unterscheidet.
quellen:
  - "Gemini Tool-Use-Loop in commands.rs::build_recipe_proposal, System-Prompt TASK_PROMPT_AGENTIC_RESOLVER"
recherche_datum: 2026-06-05
verwendbar_in_skills: [recipe_creator, food_dna_canvas, komposition_builder, recipe_documentation]
tags: [referenz, ki_engine, matching, resolver, regelwerk, convenience, verarbeitungsgrad]
---
# Regelwerk Match-Resolver — Verarbeitungsgrad & Convenience-Stufen

> **Regelt:** Ab welchem Verarbeitungsgrad ein Treffer als fertiges Bauteil gilt und wiederverwendet werden darf.
> **Verwendung:** Grounding fürs „Art"-Kriterium der Entscheidungs-Matrix.

Objektiver Maßstab, um „roher Grundstoff ≠ fertiges Bauteil" hart zu machen. Mapping aus `kandidat_detail.zustand` + `form` + `ist_convenience`:

| Stufe | Beschreibung | Beispiel (DB) | Als fertiges Bauteil nutzbar? |
|---|---|---|---|
| **0 — Rohware** | ungeputzt/ganz, frisch | Spargel grün frisch ganz; Rinderfilet frisch | nein — Zutat einer Zubereitung |
| **1 — küchenfertig** | geputzt/geschnitten/portioniert | Rinderfilet Mittelstück 210 g | nein — muss noch gegart werden |
| **2/3 — vorgegart / Halbfabrikat** | Fond, Sauce, blanchiert | Heller Kalbsfond (Sub-Rezept) | ja, als Komponente |
| **4 — regenerierfähig** | TK, muss erhitzt werden, **kann Trockenmix/Pulver sein** | Schokoladencreme trocken (Pulver-Mix) | nur wenn die Komponente genau dieses Format will |
| **5 — verzehrfertig** | fertige Komponente, enthält die Bestandteile | Gratin-Törtchen TK mit Käse und Sahne; Crumble Butter Kakao | ja — REUSE |

**Kernsatz:** Eine cremige/legierte Zubereitung (Stufe 2/3, frisch hergestellt) darf **nicht** auf einen **Pulver-Mix** (Stufe 4, `zustand=trocken`) gemappt werden — auch bei identischem Namen. Das ist die „Schokoladencreme≠Pulver"-Regel (P9 / Resolver).

## Verwandte Regeln
- `agentic_decision_matrix--2-die-entscheidungs-matrix` — die Kriterien, die diese Skala anwenden
- `agentic_decision_matrix--1-wann-triggert-der-resolver-ueberhaupt` — Auslöser „Zubereitung → GP"
- `convenience_und_recipe_engineering--8-anwendung-im-cooking-jarvis` — Convenience-Stufen im Generator
- `regelwerk-gp-313-convenience-klasse-detail-wg-13` — Convenience-Klasse im GP-Stammdatenschema

## Verwandte Dossiers
- `convenience_und_recipe_engineering--1-convenience-stufen-0-5-die-taxonomie` — die lebensmitteltechnologische Stufen-Taxonomie, auf der diese Matcher-Skala aufsetzt
- `zutaten_default_logik--form-je-eigenleistungs-grad` — dieselbe Achse aus Küchen-Sicht
