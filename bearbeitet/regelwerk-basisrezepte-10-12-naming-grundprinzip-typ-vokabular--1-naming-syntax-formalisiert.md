---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: Naming-Syntax §1.0–§1.1 — Grundprinzip `Typ: Bezeichnung` und Slot-Reihenfolge
zweck: Legt fest, wie ein Basisrezept-Name aufgebaut ist — Kopf-Nomen Typ, Doppelpunkt, Bezeichnung und die zulässigen Zusatz-Slots mit ihren Trennzeichen.
tags: [regelwerk, basisrezepte, naming, syntax, rezeptname, typ_praefix]
---
# Regelwerk Basisrezepte — §1.0–§1.1 Naming-Syntax & Slot-Aufbau

> **Stand:** 13.11.2026 (Entscheid Dominique). Marker nur noch `(Zukauf)`; Eigenname aus dem Typ-Vokabular ist der Typ; Beispiele angeglichen.

> **Regelt:** Den verbindlichen Aufbau eines Basisrezept-Namens — Grundprinzip `Typ: Bezeichnung` und die vollständige Slot-Syntax inklusive Trennzeichen. Einzelheiten und bei Widerspruch maßgeblich: `regelwerk-basisrezepte-16-typ-und-name` (§16).

## §1 Naming-Syntax (formalisiert)

> **Status:** Verbindliche Benennungs-Syntax für **neue** Basisrezepte (v1.2, 2026-05-27). Analog zu `Regelwerk_Grundprodukte` §6, aber für Zubereitungen statt Rohstoffe. Die Namens-KI (`ai_normalize_recipe_name`) zieht diese Syntax über die Feld-Hülle `recipes.name`.
>
> **Legacy:** Importierte Altnamen stehen noch in ALL-CAPS ohne Typ-Präfix (`HANDKÄS AUFSTRICH`, `BIRNENSORBET`). Umbenennen durch einen automatischen Lauf: §1.8a.

### §1.0 Grundprinzip — `Typ: Bezeichnung`

Ein **universelles** Schema, kein Entscheidungsbaum. Der **Typ** (Zubereitungsform) ist das Kopf-Nomen — wie der Produktname beim GP. Die **Bezeichnung** (Leitkomponente ODER kulinarischer Eigenname) folgt nach dem Doppelpunkt.

```text
Birnensorbet → Sorbet: Birne
Selleriepüree → Püree: Sellerie
Beurre Blanc → Beurre Blanc: Klassisch
Frikadellen nach Omas Art → Fleisch: Frikadelle (Herkunft → Feld)
```

**Vorteile:** sortiert alle Pürees / Sorbets / Fonds zusammen, maschinell parsebar über `:`, eindeutig erweiterbar.

**Eigenname als Typ:** Steht ein Eigenname im Typ-Vokabular (`Hollandaise`, `Beurre Blanc`, `Risotto`), ist er der Typ; die Bezeichnung ist das Leitaroma, sonst `Klassisch` (`Risotto: Steinpilz`). Falsch: `Schaumsauce: Beurre Blanc`, `Sauce: Hollandaise`.

### §1.1 Vollständige Syntax

```text
Typ: Bezeichnung[, Modifikator] [(Variante)] [(Zukauf)]
```

| Slot | Pflicht? | Beschreibung | Beispiel |
|---|---|---|---|
| **Typ** | Pflicht | Zubereitungsform aus §1.2-Vokabular (Singular) | `Püree`, `Sorbet`, `Fond`, `Hollandaise` |
| **Bezeichnung** | Pflicht | 1–2 Leitkomponenten **ODER** Eigenname der Eigennamen-Liste; Singular | `Sellerie`, `Mango-Curry`, `Frankfurter Grüne Soße` |
| **Modifikator** | Optional (selten) | Nicht-Aroma-Präzisierung wenn nötig; Zustand und Farbe → Klammer | — |
| **Variante** | Bedingt | Klammer-Klassen in fester Reihenfolge (§1.5) | `(Grund)`, `(Fein)`, `(Grund, hell)` |
| **Zukauf-Marker** | Bedingt | Nur fertig Gekauftes; eigene, letzte Klammer (§1.5a) | `(Zukauf)` |

**Trennzeichen:**
- Doppelpunkt `:` — trennt Typ von Bezeichnung (Leerzeichen NACH, nicht davor: `Püree: Sellerie`)
- Bindestrich `-` — koppelt zwei Leitaromen, größerer Mengenanteil zuerst, Gewürz an zweiter Stelle (max 2): `Aufstrich: Mango-Curry`
- Komma `,` — leitet einen Modifikator ein (selten) und trennt Klassen in einer Klammer: `(Grund, hell)`
- Runde Klammern `()` — umschließen die Variante (§1.5); `(Zukauf)` ist eine eigene, letzte Klammer

## Verwandte Regeln
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-2-typ-vokabular-kontrolliert` — §1.2
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-3-bezeichnung-slot` — §1.3–§1.4
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5
- `regelwerk-basisrezepte-15a-convenience-kennzeichnung-ffhf` — §1.5a `(Zukauf)`
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — §1.6–§1.9
- `regelwerk-basisrezepte-110-111-anti-patterns-verbindliche-beispiele` — §1.10–§1.11
