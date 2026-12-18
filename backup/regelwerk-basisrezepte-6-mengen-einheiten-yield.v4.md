---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §6 — Produktionsmenge, Stk-Defaults, Ausbeute
zweck: Wie `yield_kg` berechnet wird und wie Putz-, Gar- und Einkochverlust je Zeile einfließen.
tags: [regelwerk, basisrezepte, yield, mengen, einheiten, garverlust]
---
# Regelwerk Basisrezepte — §6 Mengen, Einheiten & Yield

> **Regelt:** Wie die Ausbeute entsteht — Produktionsmenge statt Portionen, Verlust je Zutatenzeile statt geschätzter Gesamtausbeute.

## §6 Mengen, Einheiten, Yield

**GESETZT:**
- Basisrezepte = Produktionsmengen, **`yield_kg` statt Portionen**.
- Vokabular-Tabelle `vocab_einheit` mit Konversionsfaktoren in g/ml (siehe DB-Schema).
- Mengen-Bereiche: `menge` = Untergrenze, `menge_max` = Obergrenze. Optional-Marker: `is_optional`.

**GESETZT (User 2026-05-22 Runde 2+3):**
- **F6.1 → Auto-Berechnung `yield_kg` = Sum(Zutaten in g, inkl. Stk. × vocab_stk_default).** Kein Putz-/Garverlust einrechnen. Schnell und ausreichend für Kalkulationen. Manueller Override bei kritischen Rezepten möglich (Feld `yield_kg_manual` mit Vorrang vor `yield_kg_computed`).
- **F6.3 → `vocab_stk_default`-Lookup-Tabelle.** Zutat (lowercase) → Default-Gewicht in g. Vorbefüllung Top-30 aus Excel-Scan (siehe unten). Wird für `yield_kg`-Berechnung genutzt.

**Vorbefüllung `vocab_stk_default` (Top-30 aus Kochbuch):**

| Zutat | Default g/Stk. | Vorkommen |
|---|---|---|
| knoblauchzehe | 5 | 104 |
| schalotte | 30 | 77 |
| eigelb | 20 | 43 |
| ei | 58 | 42 |
| lorbeerblatt | 0.2 | 40 |
| sternanis | 0.5 | 23 |
| champignon | 15 | 22 |
| vanilleschote | 3 | 20 |
| eiweiss | 35 | 19 |
| nelke | 0.1 | 19 |
| zitronengras (stiel) | 15 | 16 |
| pimentkorn | 0.1 | 14 |
| lauch (stange) | 200 | 13 |
| staudensellerie (stange) | 80 | 12 |
| zimtstange | 2 | 11 |
| wacholderbeere | 0.1 | 10 |
| sardellenfilet | 5 | 9 |
| kirschtomate | 15 | 9 |
| apfel | 180 | 8 |
| zitrone | 80 | 8 |
| pfefferkorn | 0.05 | 8 |
| zwiebel (mittel) | 150 | 22 |

**GESETZT (User 2026-05-22 Runde 6):**
- **F6.2 → Putz-/Garverlust aus GP-Tabelle übernehmen.** Yield-Berechnung: `Sum(zutat_menge_g × (1 - gp.putz_verlust_pct - gp.gar_verlust_pct))`. Konsistent zur Stammdaten-Pflege in `wawi_gp_v2`. Optional `recipe_ingredients.verlust_override_pct` für Edge-Cases.

**GESETZT (User 2026-05-22 Runde 7):**
- **F6.4 → Mittelwert für Yield-Berechnung.** Bei „1–2 EL“ gilt 1.5 EL als Yield-Beitrag. Felder `menge` (Untergrenze) + `menge_max` (Obergrenze) bleiben für Doku-Zwecke erhalten. Pragmatisch, mittelt sich raus über alle Rezepte.

**GESETZT (2026-09-06, Ausbeute-Lücke Reduktion/Fond/Jus):**
- **F6.5 → Einkochverlust ist Garverlust je Zutat.** Die Ausbeute wird NIE als Summe geraten, sondern über `recipe_ingredients.cooking_loss_pct` (0–100) je Zeile modelliert; der Yield folgt aus F6.2. Kaskade: Zeile → GP-Default → Team-WG-Default → 0 — für Flüssigkeiten sind alle Defaults 0, darum MUSS bei Reduktion/Fond/Jus/Sirup/Konfitüre der Verlust an der Zeile stehen, sonst gilt der Einsatz als Ausbeute und der EK/kg ist um den Einkochfaktor zu niedrig.
- Richtwerte: Reduzieren auf die Hälfte = 50, auf ein Drittel = 67, auf ein Viertel = 75; Fond-Flüssigkeit 20–40 (Auskochen); abgeseihte/entfernte Feststoffe (Knochen, Karkassen, Röstgemüse, Kräuter, Gewürze im Fond) = 100; Brat-/Garverlust Fleisch/Fisch 20–30, Gemüse 10–25; kalte Rohmischungen, Dressings, Marinaden = 0.
- **Provenienz:** KI-geschätzte Verluste tragen `cooking_loss_source = ki` (Generator, Editor-Vorschlag) — im Editor violett; ein manueller Eintrag überschreibt und kippt die Quelle auf manuell. `yield_kg_manual` bleibt der Ausnahme-Override für kritische Rezepte, NICHT der Weg, einen fehlenden Einkochverlust zu kaschieren.

## Verwandte Regeln
- `regelwerk-basisrezepte-12-zutaten-komponenten-reihenfolge` — §12 Reihenfolge
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 Rekursion
