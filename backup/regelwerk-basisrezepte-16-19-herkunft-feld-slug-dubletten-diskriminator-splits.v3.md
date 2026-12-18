---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.6–§1.9 — Herkunft ins Feld, `recipe_key`-Bildung, Dubletten-Diskriminator und Rezept-Splits
zweck: Regelt, wohin Herkunft und Urheber gehören, wie der Slug gebildet wird, wie Gleichnamen unterschieden werden und wie Oder-Rezepte gesplittet werden.
tags: [regelwerk, basisrezepte, naming, herkunft, recipe_key, slug, dubletten, split]
---
# Regelwerk Basisrezepte — §1.6–§1.9 Herkunft, recipe_key, Dubletten & Splits

> **Regelt:** Dass Herkunft und Urheber nicht in den Rezeptnamen gehören, wie aus dem Namen der `recipe_key` entsteht, wie echte Gleichnamen unterschieden und wie Oder-Rezepte aufgeteilt werden.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

### §1.6 Herkunft / Quelle / Hausvariante → NICHT im Namen

**GESETZT (User 2026-05-27):** Herkunft, Quelle, Urheber und Hausvarianten gehören **nicht in den Rezeptnamen**, sondern in ein YAML-/DB-Feld:

| Legacy-Name | Neuer Name | Herkunft-Feld |
|---|---|---|
| `CURRYWURST SAUCE BROICH` | `Sauce: Currywurst` | `Broich` |
| `BUTTER CHICKEN NACH PAUL` | `Sous-Vide: Butter Chicken` | `nach Paul` |
| `BBQ RUB NACH ERWIN` | `Rub: BBQ` | `nach Erwin` |
| `FRIKADELLEN NACH OMAS ART` | `Sous-Vide: Frikadellen` | `nach Omas Art` |

> **Abgrenzung zu §1.5:** `(Klassisch)`/`(Grund)`/`(Fein)` = Versions-Variante (bleibt im Namen). `Broich`/`nach Paul` = Herkunft (→ Feld). Im Zweifel: bezeichnet es eine **andere Version desselben Gerichts** → Klammer; bezeichnet es **wer/woher** → Feld.

### §1.7 `recipe_key` (Slug)

`recipe_key` = `slug(name)` (lowercase, Umlaut→ae/oe/ue, ß→ss, Doppelpunkt + Leerzeichen + Sonderzeichen → `_`, Mehrfach-`_` kollabiert). Beispiel: `Sorbet: Birne` → `sorbet_birne`, `Schaumsauce: Beurre Blanc` → `schaumsauce_beurre_blanc`. Der Typ-Präfix bündelt den Key automatisch nach Zubereitungsart.

### §1.8 Dubletten-Diskriminator

**GESETZT (User 2026-05-22):**
- **F1.2 → Kategorie als Diskriminator.** Bei gleichem `slug(name)` über verschiedene Kategorien: `recipe_key` = `slug(name)` + `_` + `slug(kategorie)` (35 Legacy-Fälle). Identische Duplikate (z.B. `HIMBEERSORBET = HIMBEERSORBET`) zusätzlich mit `_2`-Suffix. Beispiele: PFLAUMENSAUCE (KALTE_SAUCE_WUERZIG vs SAUCE_MANUFAKTUR), MAISCREME (PUEREE vs SCHNITTFESTE_CREME).
- Durch den Typ-Präfix (§1.0) sinkt die Dubletten-Rate, weil der Typ schon im Namen steckt — der Kategorie-Diskriminator greift nur noch bei echten Gleichnamen innerhalb desselben Typs.

### §1.9 Splits

**GESETZT (User 2026-05-22 Runde 7):**
- **F1.1 → Splits via Recipe_Corrections.md, zwei separate Rezepte erzeugen.** Beispiel `HELLER GEFLÜGEL- ODER KALBSFOND` wird gesplittet in `Fond: Geflügel (hell)` + `Fond: Kalb (hell)`. **Default-Match-Hierarchie:** referenziert ein Rezept nur „Fond“/„Brühe“ (generisch), ist **`Fond: Geflügel (hell)` der Main-Fond / Default**. Excel-Original wird nicht angetastet.

## Verwandte Regeln
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5 Variante vs. Herkunft, Dubletten-Zähler
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.0 Typ-Präfix
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 Split-Operation Geflügel-/Kalbsfond, Default-Sub-Rezept-Regeln
