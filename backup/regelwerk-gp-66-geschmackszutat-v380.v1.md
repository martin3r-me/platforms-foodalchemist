---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Geschmackszutat als erste Eigenschaft, Grundware bleibt Hauptzutat
zweck: Legt fest, wie gewuerzte oder aromatisierte Varianten einer Grundware benannt werden und wann eine Zutat Geschmack statt Hauptzutat ist.
---
# Regelwerk GP §6.6 — Geschmackszutat: Grundware bleibt Hauptzutat (v3.8.0)

> **Regelt:** Wo eine Geschmackszutat (Chili, Kräuter, Knoblauch …) im GP-Namen steht und wann sie stattdessen selbst die Hauptzutat ist.

### §6.6 Geschmackszutat: Grundware bleibt Hauptzutat (ab v3.7.0, Entscheid Dominique 24.10.2026)

Ist ein Produkt eine **gewürzte oder aromatisierte Variante einer Grundware**, bleibt die **Grundware die Hauptzutat**. Die **Geschmackszutat steht als ERSTE Eigenschaft nach dem Doppelpunkt**, danach Zustand, Zuschnitt und messbare Merkmale (§8.19):

```text
Käse: Chili, Scheiben, frisch, 45 % Fett i. Tr.
Butter: Kräuter, frisch, 82 %
Baguette: Knoblauch, frisch, 250 g pro Stück
Olivenöl: Knoblauch, extra vergine
```

- **Gilt IMMER**, auch für feste Handelsnamen wie Kräuterbutter oder Knoblauchbaguette: der Name führt die Grundware (`Butter: Kräuter`), nicht den Handelsnamen.
- **Nur übernehmen, wenn die Geschmackszutat in Bezeichnung oder Zutatenliste des Artikels steht** (§8.19 Regel 1: nichts schätzen). Steht sie nirgends, bleibt der Name bei der Grundware (`Käse: Scheiben, frisch, 45 % Fett i. Tr.`).
- **Geschmack oder Grundware? (Abgrenzung, Dominique 24.10.2026):** Ist die zugesetzte Zutat nur eine **kleine, würzende Beigabe** zu einer anderen Ware, ist sie Geschmack (`Käse: Chili, …`, `Butter: Kräuter, …`). Macht sie **selbst die Ware aus**, bleibt sie **Hauptzutat** und die Verarbeitung steht im Namen (`Passionsfruchtpüree: TK, 90 % Frucht, gezuckert` nach §8.17, `Erdbeerkonfitüre`, `Tomatenmark`), **nie** `Püree: Passionsfrucht`.
- **Fertig angemachte Salate und Komposit-Convenience mit Fantasienamen (Entscheid Dominique 25.10.2026, z. B. Darta Cuisin'easy):** Die **Grundware ist der Basis-Salat nach der tragenden Komponente** (`Reissalat`, `Quinoasalat`, `Nudelsalat`, `Perlcouscoussalat` …). Die **Hauptbestandteile** (**höchstens 3, aus den Zutaten belegt**) stehen als **erste Eigenschaft** (Feld `flavor`), danach der Zustand. Der **Fantasiename steht als Zusatz in Klammern hinten:** `Reissalat: schwarzer Reis, Avocado, Azukibohnen, TK / (Mambonito)`. Die **Marke** (Darta) steht **nur am Artikel**, nicht im GP-Namen. Einordnung: WG 13, Unterkategorie 13.2 Komponenten kalt. **Der Fantasiename kommt nur aus dem Lieferantenartikel:** Der Klammer-Zusatz übernimmt ihn **exakt** aus Bezeichnung oder Vermarktungsname des Artikels. Steht dort keiner, gibt es **keinen** Klammer-Zusatz. **Nie selbst einen Namen bilden, übersetzen oder ausschmücken.**
- Die Geschmackszutat ist eine **Eigenschaft**, kein zweites Produkt: kein Doppelname (§6.2), keine Marke (§5). Öle (WG 11) tragen weiter kein Zustandswort (§9-Zusatz).
- **Begründung:** Ohne Platzvorgabe geht die Zutat verloren (Elbländer Chili Scheiben 45 % → `Käse: Scheiben, frisch, 45 % Fett i. Tr.`, Test auf io 24.10.2026) und der Käse mit Chili würde mit dem ohne Chili zusammenfallen.

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Benennungsschema, §6.2 Doppelnamen
- `regelwerk-gp-819-messbare-qualitaetsmerkmale` — §8.19 Messbare Qualitätsmerkmale
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5 Markenregel (Marke nur als Ausnahme)
- `regelwerk-gp-817-zugekauftes-pueree-mus-mark-v380` — §8.17 Püree/Mus/Mark als eigene Hauptzutat
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380` — §4+§9 Zustand (Öle ohne Zustandswort)
- `regelwerk-gp-19-23-beispiele-warengruppen-06-11-v380` — Beispiele WG 06–11
