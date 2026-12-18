---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.10–§1.11 — falsche Rezeptnamen und die verbindlichen Vorher-Nachher-Beispiele
zweck: Zeigt die verbotenen Namensmuster mit Begründung und die verbindliche Umsetzungstabelle von Legacy-Namen auf die Syntax v1.2.
tags: [regelwerk, basisrezepte, naming, anti_pattern, beispiele, legacy, umbenennung]
---
# Regelwerk Basisrezepte — §1.10–§1.11 Naming-Anti-Patterns & Vorher-Nachher-Beispiele

> **Stand:** 13.11.2026 (Entscheid Dominique). Beispiele an die neuen Regeln angeglichen (Eigenname als Typ, `(Zukauf)`, Klammer-Klassen, Singular).

> **Regelt:** Welche Rezeptnamen-Muster verboten sind und wie Legacy-Namen verbindlich in die Syntax v1.2 übersetzt werden.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

### §1.10 Anti-Patterns (so NICHT)

| Falsch | Richtig | Grund |
|---|---|---|
| `Birne` (nur Komponente) | `Sorbet: Birne` | Typ-Präfix Pflicht (§1.0) |
| `Birnensorbet` (Compound, neu) | `Sorbet: Birne` | Neue Rezepte: `Typ: Bezeichnung` |
| `BIRNENSORBET` (ALL-CAPS, neu) | `Sorbet: Birne` | Title Case (§1.4) |
| `Sauce: Currywurst Broich` | `Sauce: Currywurst` + Herkunft-Feld | Herkunft nicht im Namen (§1.6) |
| `Eis: Weißwein-Ashanti-Vanille-Zimt` | `Eis: Weißwein-Ashanti` | Max 2 Leitaromen (§1.3) |
| `Sorbet: Birne, fruchtig & spritzig` | `Sorbet: Birne` | Keine Marketing-Floskeln |
| `Sauce: Hollandaise` | `Hollandaise: Klassisch` | Eigenname ist der Typ (§1.2) |
| `Sous-Vide: Frikadellen` | `Fleisch: Frikadelle` | Garmethode ist kein Typ; Singular |
| `Aufstrich: Bacon Jam` (Kategorie Chutney) | `Chutney: Bacon Jam` | Hauptgruppe führt (§1.2) |
| `Aufstrich: Curry-Mango` (500 g Mango) | `Aufstrich: Mango-Curry` | Größere Menge vorn (§1.3) |
| `Sauce: Grüne Soße (Frankfurter Art)` | `Sauce: Frankfurter Grüne Soße` | Stil gehört zum Eigennamen (§1.6) |
| `Aufstrich: Forelle (Frischkäse, Kapern)` | `Aufstrich: Forelle` | Zutaten nicht in die Klammer (§1.5) |
| `Fond: Gurke (2)` | `Fond: Gurke (gebunden)` | Kein Zähler (§1.8) |
| `Sauce: Hollandaise (FF)` | `Hollandaise: Klassisch (Zukauf)` | Nur `(Zukauf)`; halbfertig nur im Feld (§1.5a) |

Auch verboten und zu streichen: Katalog-Kürzel (`CC:`, `STF:`, `MS:`, `(SG)`, `(BOX)`, `ADD ON`, `[FC]`), Grammaturen (`180 g`) und „FF“ (wird `(Zukauf)`). `GRUNDREZEPT`, `BASIS`, `STANDARD` werden zu `(Grund)`.

### §1.11 Beispiele (verbindlich) — Vorher → Nachher

| Hauptgruppe | Legacy | Syntax v1.2 |
|---|---|---|
| Sorbets, Eis & Granité | `BIRNENSORBET` | `Sorbet: Birne` |
| Sorbets, Eis & Granité | `MINZ-SHISO GRANITEE` | `Granité: Minze-Shiso` |
| Sorbets, Eis & Granité | `WEISSWEIN-ASHANTI EIS` | `Eis: Weißwein-Ashanti` |
| Cremes & Cremaux | `LIMETTEN CREMAUX` | `Cremaux: Limette` |
| Pürees & Marken | `ERBSENPÜREE (GRUND)` | `Püree: Erbse (Grund)` |
| Pürees & Marken | `PARMESANPÜREE (SELLERIEBASIS)` | `Püree: Parmesan (Selleriebasis)` |
| Saucen | `CURRYWURST SAUCE BROICH` | `Sauce: Currywurst` (Herkunft `Broich`) |
| Saucen | `WEISSWEINSAUCE` | `Sauce: Weißwein` |
| Fonds & Reduktionen | `SPARGELFOND` | `Fond: Spargel` |
| Fonds & Reduktionen | `GRUNDREZEPT KALBSFOND` | `Fond: Kalb (Grund)` |
| Aufstriche & Pestos | `HANDKÄS AUFSTRICH` | `Aufstrich: Handkäs` |

## Verwandte Regeln
- `regelwerk-basisrezepte-16-typ-und-name`, `regelwerk-basisrezepte-17-zukauf-dubletten-lauf` — §16, §17 (bei Widerspruch maßgeblich)
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.0–§1.1
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-2-typ-vokabular-kontrolliert` — §1.2
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-3-bezeichnung-slot` — §1.3–§1.4
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — §1.6
- `regelwerk-basisrezepte-10-anti-patterns` — §10 Zutaten-Parsing (anderer Gegenstand)
