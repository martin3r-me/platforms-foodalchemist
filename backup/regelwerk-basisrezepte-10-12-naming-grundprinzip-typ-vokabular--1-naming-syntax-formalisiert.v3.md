---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: Naming-Syntax §1.0–§1.1 — Grundprinzip `Typ: Bezeichnung` und Slot-Reihenfolge
zweck: Legt fest, wie ein Basisrezept-Name aufgebaut ist — Kopf-Nomen Typ, Doppelpunkt, Bezeichnung und die zulässigen Zusatz-Slots mit ihren Trennzeichen.
tags: [regelwerk, basisrezepte, naming, syntax, rezeptname, typ_praefix]
---
# Regelwerk Basisrezepte — §1.0–§1.1 Naming-Syntax & Slot-Aufbau

> **Regelt:** Den verbindlichen Aufbau eines Basisrezept-Namens — Grundprinzip `Typ: Bezeichnung` und die vollständige Slot-Syntax inklusive Trennzeichen.

---

## §1 Naming-Syntax (formalisiert)

> **Status:** Verbindliche Benennungs-Syntax für **neue** Basisrezepte (v1.2, 2026-05-27). Analog zu `Regelwerk_Grundprodukte` §6, aber für Zubereitungen statt Rohstoffe. Die Namens-KI (`ai_normalize_recipe_name`) zieht diese Syntax über die Feld-Hülle `recipes.name`.
>
> **Legacy:** Die 1369 importierten Namen stehen noch in ALL-CAPS ohne Typ-Präfix (`HANDKÄS AUFSTRICH`, `BIRNENSORBET`). Neue Rezepte folgen ab sofort §1.

### §1.0 Grundprinzip — `Typ: Bezeichnung`

Ein **universelles** Schema, kein Entscheidungsbaum. Der **Typ** (Zubereitungsform) ist das Kopf-Nomen — wie der Produktname beim GP. Die **Bezeichnung** (Leitkomponente ODER kulinarischer Eigenname) folgt nach dem Doppelpunkt.

```text
Birnensorbet            →  Sorbet: Birne
Selleriepüree           →  Püree: Sellerie
Beurre Blanc            →  Schaumsauce: Beurre Blanc
Panna Cotta Classic     →  Crème: Panna Cotta
Butter Chicken nach Paul→  Sous-Vide: Butter Chicken   (Herkunft → YAML)
```

**Vorteile:** sortiert alle Pürees / Sorbets / Fonds zusammen (= Hauptgruppen-Bündelung schon im Namen), maschinell parsebar über `:`, eindeutig erweiterbar. Auch Eigennamen-Gerichte bekommen einen Typ-Präfix, der sie funktional verortet (`Schaumsauce: Beurre Blanc`).

### §1.1 Vollständige Syntax

```text
Typ: Bezeichnung[, Modifikator] [(Variante)] [(FF|HF[, Basis])]
```

| Slot | Pflicht? | Beschreibung | Beispiel |
|------|----------|-------------|----------|
| **Typ** | Pflicht | Zubereitungsform aus §1.2-Vokabular (Singular) | `Püree`, `Sorbet`, `Schaumsauce`, `Fond` |
| **Bezeichnung** | Pflicht | 1–2 Leitkomponenten **ODER** etablierter kulinarischer Eigenname | `Sellerie`, `Birne`, `Beurre Blanc`, `Panna Cotta` |
| **Modifikator** | Optional (selten) | Nicht-Aroma-Präzisierung wenn nötig | `geeist`, `warm` |
| **Variante** | Bedingt | Diskriminator in Klammern (§4) | `(Grund)`, `(Fein)`, `(Klassisch)` |
| **Fertigungs-Marker** | Bedingt | Convenience-Kennzeichnung, immer zuletzt (§1.5a) | `(FF)`, `(HF, Pulver)` |

**Trennzeichen:**
- Doppelpunkt `:` — trennt Typ von Bezeichnung (Leerzeichen NACH, nicht davor: `Püree: Sellerie`)
- Bindestrich `-` — koppelt zwei Leitaromen, dominantes zuerst (max 2): `Granité: Minze-Shiso`
- Komma `,` — leitet einen Modifikator ein (selten gebraucht)
- Runde Klammern `()` — umschließen die Variante / den Diskriminator (§4)

## Verwandte Regeln
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-2-typ-vokabular-kontrolliert` — §1.2 erlaubtes Typ-Vokabular je Hauptgruppe
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-3-bezeichnung-slot` — §1.3–§1.4 Bezeichnung-Slot & Title Case
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5 Variante/Diskriminator in Klammern
- `regelwerk-basisrezepte-15a-convenience-kennzeichnung-ffhf` — §1.5a Fertigungs-Marker (FF/HF)
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — §1.6–§1.9 Herkunft & `recipe_key`
- `regelwerk-basisrezepte-110-111-anti-patterns-verbindliche-beispiele` — §1.10–§1.11 Anti-Patterns
