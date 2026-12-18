---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Grammatur-Regeln & produktspezifische Pflichtangaben
zweck: Legt fest, wann ein GP-Name eine Grammatur trägt und welche Zusatzangabe je Produktgruppe Pflicht ist.
---
# Regelwerk GP §7+§8 — Grammatur-Regeln & Produktspezifische Pflichtangaben (v3.10.0)

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Die ±10-%-Regel für Stückgewichte entfällt, Portionspackungen sind eigene GPs, Beispiele in fester Namenssyntax.

> **Regelt:** Wann eine Grammatur in den GP-Namen gehört und wann ein Gewichtsunterschied ein eigenes GP erzwingt (§7, dieses Dossier). Die Pflichtangaben je Produktgruppe (§8) stehen in Teil 2 (Slug unten).

## §7 Grammatur-Regeln

**Grundregel:** Im GP-Namen steht als Grammatur **nur das Stückgewicht**, nie ein Verpackungsgewicht. Es steht hinter dem Zustand als `x g pro Stück` (Flüssiges und Eis: `x ml pro Stück`). Eine Portion **muss immer** eine Grammatur haben. Nennt der Artikel kein Stückgewicht, bleibt das GP ohne Grammatur (gewichtsoffen).

### Beispiele (richtig)

```text
Rinderfilet: frisch  ← keine Grammatur (gewichtsoffen)
Rinder-Hamburger-Patty: gewürzt, frisch, 140 g pro Stück  ← Stückgewicht hinter dem Zustand
Hähnchenbrustfilet: ohne Haut, frisch, 180-220 g pro Stück  ← Spanne aus dem Artikel bleibt Spanne
Ketchup: Portion, konserviert, 17 ml pro Stück / (Heinz)  ← Portionspackung, eigenes GP
Möhre: blanchiert, Würfel 10 mm, TK  ← Maß-Angabe statt Grammatur
```

### Gegenbeispiele (falsch → richtig)

- `Karotten: tiefgekühlt, blanchiert, Würfel 10 x 10 mm` → `Möhre: blanchiert, Würfel 10 mm, TK`
- `Rinder-Hamburger-Patty: gewürzt, frisch, 140 g` → `Rinder-Hamburger-Patty: gewürzt, frisch, 140 g pro Stück`
- `Ananas: Scheiben, konserviert, 3100 ml` → `Ananas: Scheiben, konserviert` (die Dose ist Gebinde)

### §7.1 Stückgewicht vs. Verpackungsgewicht

> **WICHTIG:** Verpackungsgewicht (z. B. „Glas 250 g“, „Dose 500 ml“, „Beutel 1 kg“) gehört NICHT ins Grundprodukt — es ist ein Attribut des Lieferantenartikels. Ebenso Füll- und Abtropfgewicht.

> **§7.1-Ausnahme „Bund“ und „Stange“ (entschieden 23.10.2026):** `Bund` und `Stange` sind **Form der Ware**, kein Verpackungswort, und dürfen im Namen stehen (`Möhre: Bund, frisch`, `Zimt: Stange, trocken`). Alle übrigen Verpackungswörter (Kiste, Karton, Beutel, Dose, Glas, Tasse, Gebinde …) bleiben verboten. Ausnahmen: Getränke (§7.1a), Dessert `im Weckglas` (`regelwerk-gp-831-belegte-backwaren-eis-dessert`). Wurst: `im Ring` ist Form; Stange, Kunstdarm, Kaliber bleiben am Artikel (`regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht`). Umsetzung: Regel `gp.7.1.gebinde` führt `Bund` und `Stange` nicht mehr.

- GP-relevant (bestimmt Zubereitung und Portionierung): TK-Schnitzel 120 g vs. 180 g, Lachsfilet 150 g vs. 200 g, Burger-Patty 140 g vs. 150 g → je zwei GPs
- NICHT GP-relevant (= Lieferantenartikel-Attribut): Olivenöl 500 ml vs. 5 l, Mehl 1 kg vs. 25 kg → gleiches GP (Ausnahme Getränke → §7.1a)

### §7.2 Stückgewicht exakt

Die frühere ±10-%-Schwelle **gilt nicht mehr**.

- Das Stückgewicht steht exakt wie im Artikel: nicht runden, keine Toleranz. Jede abweichende Angabe ist ein eigenes GP.
- Eine Spanne aus dem Artikel bleibt eine Spanne (`80-120 g pro Stück`).
- Eine Portionspackung ist immer ein eigenes GP mit der Form `Sticks` oder `Portion` und dem Stückgewicht, nie am GP des Großgebindes.
- Eis: Kleineis trägt `x ml pro Stück`, Großgebinde keine Gebindeangabe.

Einzelheiten: `regelwerk-gp-75-stueckgewicht-portionspackung`.

## Verwandte Regeln
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380-teil-2` — §8 Pflichtangaben je Produktgruppe
- `regelwerk-gp-72-74-toleranzen-keine-gp-merkmale-v380` — §7.2–§7.4 Zuschnittmaß, kein GP-Merkmal
- `regelwerk-gp-71a-getraenke-gebinde-im-namen` — §7.1a Getränke
- `regelwerk-gp-91-angabe-nicht-belegt` — Angabe fehlt im Artikel
