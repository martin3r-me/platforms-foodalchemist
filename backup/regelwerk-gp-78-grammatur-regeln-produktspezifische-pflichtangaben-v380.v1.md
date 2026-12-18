---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Grammatur-Regeln & produktspezifische Pflichtangaben
zweck: Legt fest, wann ein GP-Name eine Grammatur traegt und welche Zusatzangabe je Produktgruppe Pflicht ist.
---
# Regelwerk GP §7+§8 — Grammatur-Regeln & Produktspezifische Pflichtangaben (v3.8.0)

> **Regelt:** Wann eine Grammatur in den GP-Namen gehört, wann ein Gewichtsunterschied ein eigenes GP erzwingt und welche Pflichtangabe je Produktgruppe gilt.

## §7 Grammatur-Regeln

**Grundregel:** Grammatur **nur bei Portionen** (Stückgewicht). Eine Portion **muss immer** eine Grammatur haben.

```text
Rinderfilet: frisch, roh, ganz                           ← keine Grammatur (gewichtsoffen)
Rinderfilet: frisch, roh, Portion, 200 g pro Stück      ← Grammatur Pflicht
Karotten: tiefgekühlt, blanchiert, Würfel 10 x 10 mm   ← Mass-Angabe statt Grammatur
```

### Grundregel

> Grammatur **nur bei Portionen** (Stückgewicht).

### Pflicht

> Portion **muss immer** Grammatur haben.

### Beispiele

```text
Rinderfilet: roh, ganz, frisch                           ← keine Grammatur (gewichtsoffen)
Rinderfilet: roh, frisch, Portion, 200 g pro Stück      ← Grammatur Pflicht
Karotten: tiefgekühlt, blanchiert, Würfel 10 x 10 mm   ← Mass-Angabe statt Grammatur
```

### §7.1 Stückgewicht vs. Verpackungsgewicht

> **WICHTIG:** Verpackungsgewicht (z. B. "Glas 250 g", "Dose 500 ml", "Beutel 1 kg") gehört NICHT ins Grundprodukt — das ist ein Attribut des Lieferantenartikels.

> **§7.1-Ausnahme „Bund“ und „Stange“ (ab v3.6.2, entschieden 23.10.2026):** `Bund` und `Stange` sind **Form der Ware**, kein Verpackungswort, und dürfen im GP-Namen stehen (`Möhren: Bund, frisch`, `Zimt: Stange, trocken`). Sie beschreiben, wie die Ware in der Küche gezählt und verarbeitet wird, nicht das Gebinde. Alle übrigen Verpackungswörter (Kiste, Karton, Beutel, Dose, Glas, Tasse, Gebinde …) bleiben verboten. Wurst-Format und Kaliber (Ring/Stange/Kunstdarm, §8.13) bleiben Artikelattribut. Umsetzung: Regel `gp.7.1.gebinde` führt beide Wörter nicht mehr.

Nur Stückgewicht (z. B. TK-Schnitzel 120 g, Filet 180 g) ist GP-relevant, weil es die Zubereitung/Portionierung beeinflusst.

GP-relevant:
- TK-Schnitzel 120 g vs. 180 g → zwei GPs
- Lachsfilet 150 g vs. 200 g → zwei GPs
- Burger-Patty 100 g vs. 150 g → zwei GPs

NICHT GP-relevant (= Lieferantenartikel-Attribut):
- Olivenöl 500 ml vs. 5 l → gleiches GP
- Mehl 1 kg vs. 25 kg → gleiches GP

### §7.2 Stückgewicht-Schwelle

Stückgewicht-Unterschied **>10 %** → eigenes GP, ±10 % = gleiches GP. Spannen, Zuschnittmaß und „kein GP-Merkmal“ → Dossier §7.2–§7.4.

---
