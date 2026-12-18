---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.5 — was in die Klammer hinter dem Rezeptnamen darf und was nicht
zweck: Legt das kontrollierte Klammer-Vokabular fest und die Bedingung, dass ein Qualifier nur in den Namen kommt, wenn er zwei Rezepte unterscheidet.
tags: [regelwerk, basisrezepte, naming, klammer, variante, diskriminator, vegan, qualifier]
---
# Regelwerk Basisrezepte — §1.5 Variante & Diskriminator in Klammern

> **Regelt:** Welche Zusätze in die Klammer des Rezeptnamens gehören — nur was zwei Rezepte voneinander unterscheidet und nicht schon aus Typ + Bezeichnung evident ist.

### §1.5 Variante / Diskriminator (Klammer)

Querverweis §4. In Klammern. **Kernprinzip (User 2026-05-27, erweitert 2026-06-02):** Die Klammer trägt **nur, was zwei Rezepte voneinander unterscheidet** — sie ist kein Steckbrief. **Erweiterte Regel (alle beschreibenden Qualifier):** ein Qualifier kommt nur dann in den Namen, wenn er etwas hinzufügt, das **NICHT schon aus Typ + Bezeichnung evident** ist. `Sorbet: Himbeere` ist evident süß → **kein** `(süß)`. `Aioli` ist evident eihaltig → `(vegan)` nur an der pflanzlichen Schwester. Was die App ohnehin berechnet oder als Feld führt (Diät-Tags, Einheit aus Yield), gehört nicht redundant in den Namen.

**Schreibweise:** beschreibende Adjektiv-Qualifier **klein** (`(süß)`, `(würzig)`, `(vegan)`, `(warm)`, `(geeist)`); Versions-/Eigenname-Marker groß (`(Grund)`, `(Klassisch)`, `(Selleriebasis)`).

**Kontrolliertes Klammer-Vokabular:**

| Klammer-Typ | Inhalt | Beispiel | Wann |
|---|---|---|---|
| **Version** | `(Grund)` / `(Fein)` / `(Klassisch)` / `(Modern)` | `Püree: Erbse (Grund)` vs `(Fein)` | Mehrere Ausbaustufen desselben Rezepts |
| **Technik-/Basis** | `(Selleriebasis)` / `(Agar)` / `(Pektin)` / `(Gelatine)` | `Püree: Parmesan (Selleriebasis)` | Gleiche Bezeichnung, andere Technik/Basis |
| **Geschmacksrichtung** | `(süß)` / `(würzig)` | `Espuma: Karotte (würzig)` | **NUR** wenn eine Schwester der anderen Richtung existiert UND die Richtung nicht schon aus Typ/Bezeichnung hervorgeht (NICHT bei `Sorbet`/`Coulis` = evident süß) |
| **Diätform** | `(vegan)` / `(vegetarisch)` | `Mayonnaise: Aioli (vegan)` | **NUR** wenn vegan (Quelle: berechnetes `recipes.spec_is_vegan`, KEIN KI-Raten) UND der Typ normalerweise **tierisch** ist (Mayonnaise, Crème, Mousse, Bavarois, Buttersauce, Hollandaise, Eis auf Sahnebasis, Custard, Ganache, Panna Cotta, Pudding, Wurst, Terrine, Pastete, Rillette). NICHT bei inhärent pflanzlichen Typen (Sorbet, Coulis, Püree, Vinaigrette, Chutney, Kompott, Pesto) |
| **Zustand** | `(warm)` / `(kalt)` / `(geeist)` | `Soufflé: Erdbeere (geeist)` | Gleiches Rezept, anderer Service-Zustand |
| **Dubletten-Zähler** | `(2)`, `(3)` … | `Sorbet: Himbeere (2)` | Letzter Ausweg bei echten Gleichnamen (§1.8) |

> **Abgrenzung:** `(Klassisch)`/`(vegan)` als **Variante/Diskriminator** = bleibt im Namen. Die **berechnete** Diätform ohne Diskriminator-Mehrwert → Pills, nicht Name. **Einheit kg/Stk** → immer Datenfeld. **Herkunft** (`Broich`, `nach Paul`) → Feld (§1.6).
>
> **Divergenz-Schutz:** `(vegan)`/`(süß)` sind **Behauptungen**, die gegen die berechnete Aggregation passen müssen — Name darf nicht „vegan“ sagen, während die Zutaten-Aggregation Ei/Milch findet. Quelle für vegan ist deshalb `spec_is_vegan`, nicht die KI.

## Verwandte Regeln
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.1 Slot-Reihenfolge
- `regelwerk-basisrezepte-15a-convenience-kennzeichnung-ffhf` — §1.5a Fertigungs-Marker (steht dahinter)
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — §1.6 Herkunft, §1.8 Dubletten-Zähler
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 F4.2 Versionierung
