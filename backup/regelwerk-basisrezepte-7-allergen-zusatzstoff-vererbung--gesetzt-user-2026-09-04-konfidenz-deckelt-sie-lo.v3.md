---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §7 — niedrige Konfidenz senkt den Konfidenzwert, verwirft aber keine Allergen-Werte
zweck: Stellt klar, dass nur F7.1 und F7.3 ein Allergen-Profil löschen und dass die GP-Allergen-Konfidenz live aus dem LA-Profil kommt.
tags: [regelwerk, basisrezepte, allergene, konfidenz, zusatzstoffe, aggregation]
---
# Regelwerk Basisrezepte — §7 Allergen-Konfidenz deckelt, löscht nicht (F7.5–F7.6)

> **Regelt:** Dass eine niedrige Konfidenz die aggregierten Allergen- und Zusatzstoff-Werte stehen lässt und nur den Konfidenzwert senkt — und woher die GP-Allergen-Konfidenz stammt.

**GESETZT (User 2026-09-04 — Konfidenz deckelt, sie löscht nicht):**
- **F7.5 → Eine niedrige Konfidenz verwirft KEINE Allergen-Werte.** Die Löschgründe für das gesamte 14er-Profil sind **abschließend** F7.1 (ungemappte Pflicht-Zutat) und F7.3 (Stub/leer). Ein Sub-Rezept oder GP mit `LOW`/`UNKNOWN` senkt ausschließlich `allergens_confidence` des Eltern (schwächstes Glied, F7.4 (c)) — die per ALL-MAXIMAL aggregierten Werte bleiben stehen. Begründung: ein einziges unsicheres Sub versteckte sonst die **bekannten** Allergene aller übrigen Komponenten, und ein gesetzter `allergens_aggregated_at` täuschte „geprüft, nichts enthalten“ vor, wo „nicht gerechnet“ gemeint war. Konsistent zu F7.4 (b), das für den GP-Fall schon immer „die *Werte* kommen trotzdem aus dem GP“ festlegte. Gilt identisch für die 18 Zusatzstoffe. Spiegel: `RecipeRecomputeService::allergene()` / `::zusatzstoffe()`.
- **F7.6 → Die GP-Allergen-Konfidenz wird LIVE aus dem LA-Profil berechnet, nicht aus einer materialisierten Spalte.** Quelle ist `GpAggregateService::allergenKonfidenz()` (LA-Konflikt `enthalten ↔ nicht_enthalten` ohne `spuren`-Mittelweg ⇒ `LOW` + Review; abweichende konkrete Werte ⇒ `MEDIUM`; sonst `HIGH`; **`none` = kein LA-Allergenprofil ⇒ `LOW`**), **nicht** die Spalte `gps.allergens_confidence`. Begründung: diese Spalte füllt allein der Command `foodalchemist:gp-allergen-backfill`, der in keinem Scheduler steht — sie war dadurch flächendeckend `NULL` (7.924 von 7.956 GPs, Messung 2026-09-04) und deckelte über `NULL → LOW` praktisch jedes Rezept. Die **Werte**-Kaskade LA → GP ist aus genau demselben Grund bewusst on-read (GP §16: „LA fixen → GP heilt“); die Konfidenz folgt jetzt demselben Muster und heilt mit. Die Spalte bleibt als optionaler Backfill-Cache für Signale/Reports bestehen, ist aber für die Rezept-Konfidenz nicht mehr maßgeblich. Spiegel: `RecipeRecomputeService::gpKonfidenzRang()`.

## Verwandte Regeln
- `regelwerk-basisrezepte-7-allergen-zusatzstoff-vererbung--7-allergen-zusatzstoff-vererbung` — §7 F7.1–F7.4 ALL-MAXIMAL, Guards, Konfidenz-Quelle
- `regelwerk-gp-16-allergen-vererbung` — GP §16 „LA fixen → GP heilt“
