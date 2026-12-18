---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.5 — was in die Klammer hinter dem Rezeptnamen darf und was nicht
zweck: Legt das kontrollierte Klammer-Vokabular fest und die Bedingung, dass ein Qualifier nur in den Namen kommt, wenn er zwei Rezepte unterscheidet.
tags: [regelwerk, basisrezepte, naming, klammer, variante, diskriminator, vegan, qualifier]
---
# Regelwerk Basisrezepte — §1.5 Variante & Diskriminator in Klammern

> **Stand:** 13.11.2026 (Entscheid Dominique). Neu: Klassen Farbe und Bindung, feste Reihenfolge, Schwester-Regel, Standard-Richtung je Typ; Zähler `(2)` entfällt.

> **Regelt:** Welche Zusätze in die Klammer des Rezeptnamens gehören — nur was zwei Rezepte voneinander unterscheidet und nicht schon aus Typ + Bezeichnung evident ist. Bei Widerspruch maßgeblich: `regelwerk-basisrezepte-16-typ-und-name-teil-2` (§16 Teil 2).

### §1.5 Variante / Diskriminator (Klammer)

**Kernprinzip:** Die Klammer trägt **nur, was zwei Rezepte voneinander unterscheidet** — sie ist kein Steckbrief. Ein Qualifier kommt nur in den Namen, wenn er etwas hinzufügt, das **NICHT schon aus Typ + Bezeichnung evident** ist: `Sorbet: Himbeere` ist evident süß → **kein** `(süß)`. Was die App berechnet oder als Feld führt (Diät-Tags, Einheit), gehört nicht in den Namen.

**Schreibweise:** Adjektive **klein** (`(süß)`, `(hell)`); Versions-/Eigenname-Marker groß (`(Grund)`, `(Selleriebasis)`). Mehrere Klassen stehen mit Komma in **einer** Klammer, in der Reihenfolge der Tabelle: `Fond: Kalb (Grund, hell)`, nicht `(hell, Grund)`.

| Klasse (feste Reihenfolge) | Werte | Beispiel | Wann |
|---|---|---|---|
| **Version** | `Grund`, `Fein`, `Klassisch`, `Modern` | `Püree: Erbse (Grund)` vs `(Fein)` | Ausbaustufen. Ein Versions-Marker aus der Quelle bleibt **immer**, auch ohne Schwester: `Püree: Petersilienwurzel (Grund)` |
| **Technik/Basis** | `Selleriebasis`, `Agar`, `Pektin`, `Gelatine` | `Püree: Parmesan (Selleriebasis)` | Gleiche Bezeichnung, andere Technik/Basis |
| **Farbe** | `hell`, `dunkel`, `braun`, `klar` | `Fond: Kalb (braun)` | Fassungen nach Farbe |
| **Bindung** | `gebunden` | `Fond: Gurke (gebunden)` | Gebundene Fassung |
| **Geschmack** | `süß`, `würzig` | `Kompott: Dattel (würzig)` | Rezept weicht von der Standard-Richtung seines Typs ab (auch ohne Schwester); sonst nur mit Schwester |
| **Diät** | `vegan`, `vegetarisch` | `Mousse: Schokolade (vegan)` | Veganes Rezept eines Typs „tierisch“; sonst nur mit Schwester |
| **Zustand** | `warm`, `kalt`, `geeist` | `Soufflé: Erdbeere (geeist)` | Gleiches Rezept, anderer Service-Zustand |

- **Schwester-Rezept** = gleicher Typ und gleiche Bezeichnung. Das freigegebene Rezept bleibt ohne Klammer, sonst das ältere.
- **Standard-Richtung** (süß/herzhaft) und Einordnung tierisch/pflanzlich/gemischt je Typ: Startliste in `regelwerk-basisrezepte-16-typ-und-name`.
- **`(Zukauf)`** ist eine eigene Klammer und steht zuletzt (§1.5a).
- **Nicht in die Klammer:** Zutatenlisten und Kennwerte → Beschreibung: `Aufstrich: Forelle (Frischkäse, Kapern)` → `Aufstrich: Forelle`; `Sirup: Läuterzucker (30 °Bé)` → `Sirup: Läuterzucker`. Den Zähler `(2)` gibt es nicht mehr: `Fond: Gurke (2)` → `Fond: Gurke (gebunden)` (§1.8). **Einheit, Grammatur** → Datenfeld. **Herkunft** (`nach Paul`) → Feld (§1.6).

> **Divergenz-Schutz:** `(vegan)`/`(süß)` sind **Behauptungen**, die gegen die berechnete Aggregation passen müssen — Name darf nicht „vegan“ sagen, während die Zutaten-Aggregation Ei/Milch findet. Quelle für vegan ist deshalb das berechnete `recipes.spec_is_vegan`, KEIN KI-Raten.

## Verwandte Regeln
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.1
- `regelwerk-basisrezepte-15a-convenience-kennzeichnung-ffhf` — §1.5a `(Zukauf)`
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — §1.6, §1.8
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 F4.2 Versionierung
