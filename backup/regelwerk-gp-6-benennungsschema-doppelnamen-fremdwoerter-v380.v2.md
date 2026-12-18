---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Benennungsschema, Doppelnamen & Fremdwoerter
zweck: Legt die vollstaendige Syntax eines GP-Namens fest, inklusive Doppelnamen und Fremdwort-Behandlung.
---
# Regelwerk GP §6 — Benennungsschema, Doppelnamen & Fremdwörter (v3.8.0)

> **Regelt:** Aus welchen Slots ein GP-Name besteht, welche Trennzeichen gelten und wie Doppelnamen und Fremdwörter geschrieben werden.

## §6 Benennungsschema


### Vollständige Syntax (ab v3.8.0 „Form vor Zustand“)

```text
Hauptzutat: [Geschmack], [Verarbeitung], [Zuschnitt/Form], Zustand, [Portion], [Pflichtangabe] / (Zusatz) / (Bio) / (Vegan) / (Glutenfrei) / (Laktosefrei)
```

> **Kein Untergruppen-Präfix.** Der Produkttyp aus §3 ist die Ordner-Zuordnung im Vault (`03.01_Grundprodukte/01_Gemuese_Blattsalat/`) und das `produkttyp`-Feld im YAML — er steht NICHT vor dem Produktnamen.

| Feld | Pflicht? | Beschreibung | Beispiel |
|------|----------|-------------|----------|
| Produktname | Pflicht | Grundbezeichnung im Singular / Lemma-Form (siehe §6.1) | `Möhre`, `Rinderfilet` |
| Marke / Hersteller | Bedingt | Als Klammer-Zusatz bei Rezepturware (§5 Ausnahme 3: Produkt aus mehreren Zutaten — WG 13, Salate, belegte Brötchen/Sandwiches/Wraps, Brot & Backwaren, Fleischersatz, Feinkost/Saucen, Würzmischungen/Brühen) und bei **Getränken mit Gattungsname** (§5 Ausnahme 1); im Namen selbst bei Getränke-Markenprodukten (`Coca-Cola`) und Süßwaren/Eis-Markenartikeln (§5 Ausnahme 1/2) oder bei fehlender vergleichbarer Spezifikation | `/ (Block House)`, `/ (Heisters)`, `/ (Happy Day)`, `Valrhona Dulcey` |
| Eigenschaft (Geschmack/Herkunft) | Optional | Geschmackszutat (§6.6), Sorte, Herkunft; steht als ERSTE Eigenschaft | `Chili`, `regional`, `Argentinien` |
| Verarbeitung | Bedingt | Behandlung der Ware (§9 Verarbeitung) | `gegart`, `blanchiert`, `geschnitten` |
| Zuschnitt/Form | Bedingt | Form der Ware, auch Bund/Stange (§7.1-Ausnahme) | `ganz`, `Würfel 10 mm`, `halbiert`, `Bund` |
| Zustand | Pflicht (außer Getränke/Öle/Sirupe) | Zustand aus §9, steht NACH Verarbeitung und Zuschnitt | `frisch`, `TK`, `trocken`, `konserviert` |
| Grammatur | Bedingt | Pflicht bei Portion (§7) | `200 g`, `180 g pro Stück` |
| Dosierung | Optional | In Klammern, Einsatzmenge | `20 g pro 1 l`, `30 ml pro 1 l Wasser` |
| Zusatz | Optional | Diät/Religion + Nachhaltigkeit | `vegan`, `glutenfrei`, `Bio`, `MSC` |

**Trennzeichen:**
- Doppelpunkt `:` — trennt Name Untergruppe, Produktname und Eigenschaften
- Komma `,` — trennt Eigenschaften
- Schrägstrich `/` — leitet Klammer-Block ein
- Runde Klammern `()` — umschliessen Dosierung, Zusatz, Bio

**Reihenfolge und Regeln (v3.8.0, Entscheid Dominique 25.10.2026, Festlegungen Kurator 26.10.2026):**
- **Der Zustand (frisch / TK / trocken / konserviert) steht NACH Verarbeitung und Zuschnitt**, nicht davor: `Kartoffel: roh, Würfel 10 mm, TK` (bisher `Kartoffel: TK, roh, Würfel 10 mm`), `Ratatouille: Würfel 10 mm, frisch`, `Tomate: ganz, frisch`.
- **Geschmack bleibt die erste Eigenschaft** (§6.6): `Hummus: Curry, frisch`, `Tortilla- / Nacho-Chips: Chili, trocken / (Wanted)`.