---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel — Marke nur als Ausnahme
zweck: Entscheidet, wann eine Marke Bestandteil des GP-Namens wird und wann das GP generisch bleibt.
---
# Regelwerk GP §5+§10 — Markenregel (Marke nur als Ausnahme) (v3.8.0) — Teil 4

> **Regelt:** Wann eine Marke in den GP-Namen gehört und wann sie nur am Lieferantenartikel hängt.

### Grundregel (Fortsetzung 4)

  - **`marke_offen` und `rezepturware` (Datenmodell):** `rezepturware` ist dreiwertig: `true` = Rezeptur im Geltungsbereich, `false` = Rohware/Einzelzutat/außerhalb (WG 01–06, 11, 15, 16 und Wurst), `NULL` = noch nicht bewertet (WG 07, 08, 09, 10, 12, 13, 14 bis zur Bewertung). `marke_offen` leitet sich ab: Rezepturware ohne Marke in der Klammer. Rezepturware hat nie eine Händler-Klammer; Bio/Vegan/Glutenfrei/Laktosefrei stehen als eigene Klammern **hinter** der Marke (`/ (Wanted) / (Bio)`).
  - **Gebinde-Gewicht nie im Namen:** Beutelgewichte und Packungsgrößen (`450 g` Beutel Chips, `1000 g` Brot als Gebinde, `150 Stück`) stehen nie im GP-Namen (§7.1). `… pro Stück` gilt nur für echte Stückware mit Stückgewicht (Brot Oberländer `1000 g pro Stück` als `portion`, Portionsbeutel `40 g pro Stück`).
  - **Teilen unter Guard:** Beim Teilen und Verknüpfen gilt der Allergen-/Zusatzstoff-Guard; lehnt er einen Artikel ab, bleibt der Artikel stehen (Stammdatenfehler beim Lieferanten korrigieren lassen, dann zusammenführen), er wird nie umgangen.

### Ehemaliger 4-Punkt-Tiebreaker (bis v3.6.1)

Sensorik, Preis (>20 %), Kundenpräferenz und Lebensmittelchemie machten die Marke zur Pflicht. **Ersetzt:** Sensorik/Chemie werden über das messbare Merkmal im Namen (§8.19) geführt, Preis und Kundenpräferenz über Lieferantenpräferenz bzw. Leitartikel. Nur wo kein messbares Merkmal die Differenz beschreibt, greift die Marken-Ausnahme.

**Beispiele:**
```text
Passionsfruchtpüree: TK, 90 % Frucht, gezuckert  ← Boiron, Ponthier und gleichwertige Hersteller im selben GP
Milch 3,5 %: flüssig, frisch                       ← austauschbar, keine Marke
Schokolade Dulcey: trocken, 32 % Kakao             ← Marken-Ausnahme: keine vergleichbare Spezifikation (Valrhona)
Cointreau: flüssig, 40 vol-%                        ← Spirituose mit eigenem Aromaprofil, Vol.-% allein trennt nicht → Ausnahme
```

---

## §10 Entscheidungsregel (Marke vs. generisch)

```text
Austauschbar?
→ JA  → generisch (kein Marken-Eintrag im Namen)
→ NEIN → Marke wird Bestandteil des Namens (siehe §5: nur als Ausnahme, sonst messbares Merkmal §8.19)
```

## Verwandte Regeln
- `regelwerk-gp-819-messbare-qualitaetsmerkmale` — §8.19 Messbare Qualitätsmerkmale
- `regelwerk-gp-66-geschmackszutat-v380` — §6.6 Geschmackszutat (Eigenschaft, keine Marke)
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Benennungsschema (Marken-Slot)
- `regelwerk-gp-13-entscheidungsbaum-grundprodukt-ja-oder-nein-v380` — §13 Entscheidungsbaum
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergene bei Markendifferenzen
- `regelwerk-gp-12-anti-patterns-v380` — §12 Markenname als Produktname
