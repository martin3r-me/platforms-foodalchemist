---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel — Marke nur als Ausnahme
zweck: Entscheidet, wann ein GP eine Marke trägt und wann es generisch bleibt.
---
# Regelwerk GP §5+§10 — Markenregel (Marke nur als Ausnahme) (v3.10.0) — Teil 4

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Beispiele in fester Syntax, Marke in der Klammer (Kuvertüre, Milch, Spirituose); Datenmodell und §10 folgen der Gattungsliste §5.1.

> **Regelt:** Datenmodell, Beispiele und Entscheidungsregel §10. Teil 4 von 4.

### Grundregel (Fortsetzung 4)

  - **`marke_offen` und `rezepturware` (Datenmodell):** `rezepturware` ist dreiwertig: `true` = Rezepturware, `false` = Rohware/Einzelzutat, `NULL` = noch nicht bewertet. Maßgeblich ist die Gattungsliste (`regelwerk-gp-51-rezepturware-gattungsliste`), nicht die Warengruppe. Die Vorbelegung nach Warengruppe (`false` für WG 01–06, 11, 15, 16 und Wurst; `NULL` für WG 07–10, 12–14) ist nur ein Startwert: Molkerei-Zubereitungen in WG 06 sind Rezepturware. `marke_offen` leitet sich ab: Rezepturware ohne Marke in der Klammer. Der reine Händlername steht nie in der Klammer; Eigenmarken mit eigenem Markennamen (Base Culinar) zählen als Marke (`regelwerk-gp-52-marke-klammer-eigenmarken`). Bio/Vegan/Glutenfrei/Laktosefrei stehen als eigene Klammern **hinter** der Marke (`/ (Wanted) / (Bio)`), nie als Sammelklammer (`regelwerk-gp-94-zusatz-klammern`).
  - **Gebinde-Gewicht nie im Namen:** Beutelgewichte und Packungsgrößen (`450 g` Beutel Chips, `1000 g` Brot als Gebinde, `150 Stück`) stehen nie im GP-Namen (§7.1). `… pro Stück` gilt nur für echte Stückware mit Stückgewicht (Brot Oberländer `1000 g pro Stück` als `portion`, Portionsbeutel `40 g pro Stück`).
  - **Teilen unter Guard:** Beim Teilen und Verknüpfen gilt der Allergen-/Zusatzstoff-Guard; lehnt er einen Artikel ab, bleibt der Artikel stehen (Stammdatenfehler beim Lieferanten korrigieren lassen, dann zusammenführen), er wird nie umgangen.

### Ehemaliger 4-Punkt-Tiebreaker (bis v3.6.1)

Sensorik, Preis (>20 %), Kundenpräferenz und Lebensmittelchemie machten die Marke zur Pflicht. **Ersetzt:** Sensorik/Chemie werden über das messbare Merkmal im Namen (§8.19) geführt, Preis und Kundenpräferenz über Lieferantenpräferenz bzw. Leitartikel. Eine Marke trägt nur Ware der Gattungsliste (§5.1), und nur in der Klammer.

**Beispiele:**
```text
Passionsfruchtpüree: TK, 90 % Frucht, gezuckert ← Boiron, Ponthier und gleichwertige im selben GP
Milch: frisch, 3,5 % Fett ← austauschbar, keine Marke
Kuvertüre: trocken, blond, 32 % Kakao / (Valrhona) ← nur die Marke, nie die Linie („Dulcey“ nur im Synonymfeld)
Cointreau: 40 vol-%, Glasflasche 0,7 l ← Getränke-Markenprodukt: die Marke ist der Name
```

**Gegenbeispiele (falsch → richtig):**
- `Schokolade Dulcey: trocken, 32 % Kakao` → `Kuvertüre: trocken, blond, 32 % Kakao / (Valrhona)`
- `Milch 3,5 %: flüssig, frisch` → `Milch: frisch, 3,5 % Fett` (immer `N % Fett` hinter dem Zustand)

## §10 Entscheidungsregel (Marke vs. generisch)

```text
Steht die Ware auf der Gattungsliste (§5.1)?
→ Liste „trägt Marke“ → Marke in die Klammer / (Marke), nie in den Produktnamen
→ Liste „ohne Marke“  → generisch; Unterschiede über messbare Merkmale (§8.19)
→ keine Listenzeile   → Prüfliste, nicht selbst entscheiden
```

Getränke folgen `regelwerk-gp-828-getraenke-namen`.

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — Teil 1; `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-2` — Teil 2; `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-3` — Teil 3
- `regelwerk-gp-819-messbare-qualitaetsmerkmale` — §8.19
- `regelwerk-gp-66-geschmackszutat-v380` — §6.6
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Schema
- `regelwerk-gp-13-entscheidungsbaum-grundprodukt-ja-oder-nein-v380` — §13
- `regelwerk-gp-16-allergen-vererbung` — §16
- `regelwerk-gp-12-anti-patterns-v380` — §12
