---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.10–§1.11 — falsche Rezeptnamen und die verbindlichen Vorher-Nachher-Beispiele
zweck: Zeigt die verbotenen Namensmuster mit Begründung und die verbindliche Umsetzungstabelle von Legacy-Namen auf die Syntax v1.2.
tags: [regelwerk, basisrezepte, naming, anti_pattern, beispiele, legacy, umbenennung]
---
# Regelwerk Basisrezepte — §1.10–§1.11 Naming-Anti-Patterns & Vorher-Nachher-Beispiele

> **Regelt:** Welche Rezeptnamen-Muster verboten sind und wie Legacy-Namen verbindlich in die Syntax v1.2 übersetzt werden.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

### §1.10 Anti-Patterns (so NICHT)

| Falsch | Richtig | Grund |
|---|---|---|
| `Birne` (nur Komponente) | `Sorbet: Birne` | Typ-Präfix Pflicht (§1.0) |
| `Birnensorbet` (Compound, neu) | `Sorbet: Birne` | Neue Rezepte: `Typ: Bezeichnung` |
| `BIRNENSORBET` (ALL-CAPS, neu) | `Sorbet: Birne` | Title Case (§1.4) |
| `Sauce: Currywurst Broich` | `Sauce: Currywurst` + Herkunft-Feld | Herkunft nicht im Namen (§1.6) |
| `Eis: Weißwein-Ashanti-Vanille-Zimt` | `Eis: Weißwein-Ashanti` | Max 2 Leitaromen (§1.3) |
| `Sorbet: Birne, fruchtig & spritzig` | `Sorbet: Birne` | Keine Marketing-Floskeln |

### §1.11 Beispiele (verbindlich) — Vorher → Nachher

| Hauptgruppe | Legacy | Syntax v1.2 |
|---|---|---|
| Sorbets, Eis & Granité | `BIRNENSORBET` | `Sorbet: Birne` |
| Sorbets, Eis & Granité | `MINZ-SHISO GRANITEE` | `Granité: Minze-Shiso` |
| Sorbets, Eis & Granité | `WEISSWEIN-ASHANTI EIS` | `Eis: Weißwein-Ashanti` |
| Cremes & Cremaux | `LIMETTEN CREMAUX` | `Cremaux: Limette` |
| Cremes & Cremaux | `PANNA COTTA CLASSIC` | `Crème: Panna Cotta` (+ Variante `(Classic)` falls Versions-Marker) |
| Pürees & Marken | `ERBSENPÜREE (GRUND)` | `Püree: Erbse (Grund)` |
| Pürees & Marken | `PARMESANPÜREE (SELLERIEBASIS)` | `Püree: Parmesan (Selleriebasis)` |
| Saucen | `CURRYWURST SAUCE BROICH` | `Sauce: Currywurst` (Herkunft `Broich`) |
| Saucen | `KAROTTENSCHAUM` | `Schaum: Karotte` |
| Fonds & Reduktionen | `SPARGELFOND` | `Fond: Spargel` |
| Fonds & Reduktionen | `BRAUNE DEMIGLACE` | `Demi-Glace: braun` |
| Sous-Vide & Garmethoden | `BUTTER CHICKEN NACH PAUL` | `Sous-Vide: Butter Chicken` (Herkunft `nach Paul`) |
| Sous-Vide & Garmethoden | `KALBSHAXE SOUS-VIDE` | `Sous-Vide: Kalbshaxe` |
| Aufstriche & Pestos | `HANDKÄS AUFSTRICH` | `Aufstrich: Handkäs` |
| Dressings | `CAPRESE CLASSIC MARINADE` | `Marinade: Caprese (Classic)` |

## Verwandte Regeln
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.0–§1.1 Grundprinzip & Slot-Syntax
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-2-typ-vokabular-kontrolliert` — §1.2 Typ-Vokabular
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-3-bezeichnung-slot` — §1.3–§1.4 Bezeichnung-Slot & Title Case
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — §1.6 Herkunft gehört ins Feld
- `regelwerk-basisrezepte-10-anti-patterns` — §10 Anti-Patterns beim Zutaten-Parsing (anderer Gegenstand)
