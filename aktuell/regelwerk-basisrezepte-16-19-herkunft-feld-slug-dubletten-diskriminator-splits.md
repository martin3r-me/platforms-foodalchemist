---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.6–§1.9 — Herkunft ins Feld, `recipe_key`-Bildung, Dubletten-Diskriminator und Rezept-Splits
zweck: Regelt, wohin Herkunft und Urheber gehören, wie der Slug gebildet wird, wie Gleichnamen unterschieden werden und wie Oder-Rezepte gesplittet werden.
tags: [regelwerk, basisrezepte, naming, herkunft, recipe_key, slug, dubletten, split]
---
# Regelwerk Basisrezepte — §1.6–§1.9 Herkunft, recipe_key, Dubletten & Splits

> **Stand:** 13.11.2026 (Entscheid Dominique). Neu: Dubletten-Regel ohne Zähler `(2)`, Umbenennen durch den Lauf (§1.8a), `recipe_key` bleibt stabil.

> **Regelt:** Dass Herkunft und Urheber nicht in den Rezeptnamen gehören, wie aus dem Namen der `recipe_key` entsteht, wie echte Gleichnamen unterschieden und wie Oder-Rezepte aufgeteilt werden.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

### §1.6 Herkunft / Quelle / Hausvariante → NICHT im Namen

**GESETZT (User 2026-05-27):** Person, Haus, Quelle und Urheber gehören **nicht in den Rezeptnamen**, sondern ins Herkunftsfeld (ab Code-Freigabe). Der Originalname der Quelle wird immer als Suchname gesichert.

| Legacy-Name | Neuer Name | Herkunft-Feld |
|---|---|---|
| `CURRYWURST SAUCE BROICH` | `Sauce: Currywurst` | `Broich` |
| `BBQ RUB NACH ERWIN` | `Rub: BBQ` | `nach Erwin` |
| `FRIKADELLEN NACH OMAS ART` | `Fleisch: Frikadelle` | `nach Omas Art` |

> **Abgrenzung:** `(Klassisch)`/`(Grund)`/`(Fein)` = Versions-Variante (bleibt im Namen, §1.5). `Broich`/`nach Erwin` = wer/woher (→ Feld). Ein **regionaler Stil** ist Teil des Eigennamens, weder Klammer noch Feld: `Sauce: Grüne Soße (Frankfurter Art)` → `Sauce: Frankfurter Grüne Soße`.

### §1.7 `recipe_key` (Slug)

Bei der Anlage: `recipe_key` = `slug(name)` (lowercase, Umlaut→ae/oe/ue, ß→ss, Doppelpunkt + Leerzeichen + Sonderzeichen → `_`, Mehrfach-`_` kollabiert). Beispiel: `Sorbet: Birne` → `sorbet_birne`. Bei jeder Umbenennung bleibt der `recipe_key` gleich.

### §1.8 Dubletten

Maßgeblich: `regelwerk-basisrezepte-17-zukauf-dubletten-lauf` (§17).
- **Gleiche Kochbuch-Zeile oder gleicher Name mit gleichen Zutaten:** dasselbe Rezept. Der Lauf führt nicht selbst zusammen, er macht einen Vorschlag.
- **Gleicher Name, andere Zutaten:** zwei Rezepte. Eines bekommt eine Variante in Klammer (§1.5): `Fond: Gurke` und `Fond: Gurke (gebunden)`. Das freigegebene Rezept bleibt ohne Klammer, sonst das ältere.
- **Kein Zähler im Namen:** `Fond: Gurke (2)` → `Fond: Gurke (gebunden)`.
- **Nur für den `recipe_key` (User 2026-05-22, F1.2):** Bei gleichem `slug(name)` über verschiedene Kategorien: `recipe_key` = `slug(name)` + `_` + `slug(kategorie)`; identische Duplikate zusätzlich mit `_2`-Suffix.

### §1.8a Umbenennen durch einen automatischen Lauf

- Entwürfe (Status `draft`) und importierte, noch nicht freigegebene Rezepte benennt der Lauf automatisch nach §1 um.
- Freigegebene Rezepte (Status `approved`) nie automatisch: alter und vorgeschlagener Name kommen auf eine Vorschlagsliste für die Küchenleitung (`Relish: Pflaumen` → Vorschlag `Relish: Pflaume`).
- Passt kein Typ: nicht umbenennen, Prüfliste (§17).

### §1.9 Splits

**GESETZT (User 2026-05-22 Runde 7):**
- **F1.1 → Splits via Recipe_Corrections.md, zwei separate Rezepte erzeugen.** Beispiel `HELLER GEFLÜGEL- ODER KALBSFOND` wird gesplittet in `Fond: Geflügel (hell)` + `Fond: Kalb (hell)`. **Default-Match-Hierarchie:** referenziert ein Rezept nur „Fond“/„Brühe“ (generisch), ist **`Fond: Geflügel (hell)` der Main-Fond / Default**. Excel-Original wird nicht angetastet.

## Verwandte Regeln
- `regelwerk-basisrezepte-16-typ-und-name-teil-2` — §16 Teil 2: Eigennamen, Herkunft
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5 Klammer-Klassen
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 Split-Operation Geflügel-/Kalbsfond, Default-Sub-Rezept-Regeln
