---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Benennungsschema, Doppelnamen & Fremdwörter
zweck: Legt die vollständige Syntax eines GP-Namens fest: Felder, Reihenfolge, Trennzeichen.
---
# Regelwerk GP §6 — Benennungsschema, Doppelnamen & Fremdwörter (v3.10.0)

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Alle Klammern in der Syntaxzeile; Marke nie im Namen; keine Doppelnamen.

> **Regelt:** Felder, Reihenfolge und Trennzeichen eines GP-Namens. Fortsetzung in Teil 2 und 3. Paragrafen (§): „Verwandte Regeln“ der drei Teile.

## §6 Benennungsschema

### Vollständige Syntax (ab v3.8.0 „Form vor Zustand“)

```text
Hauptzutat: [Geschmack], [Verarbeitung], [Zuschnitt/Form], Zustand, [x g|ml pro Stück], [Pflichtangabe] / (Marke) / (Land) / (Bio) / (MSC) / (Vegan) / (Glutenfrei) / (Laktosefrei)
```

> **Kein Untergruppen-Präfix.** Der Produkttyp aus §3 ist die Ordner-Zuordnung im Vault (`03.01_Grundprodukte/01_Gemuese_Blattsalat/`) und das `produkttyp`-Feld im YAML — er steht NICHT vor dem Produktnamen.

| Feld | Pflicht? | Beschreibung | Beispiel |
|------|----------|-------------|----------|
| Produktname | Pflicht | Grundbezeichnung im Singular (§6.1). Ein Name je Ware, kein Doppelname (§6.2); Sorte und Farbe im Namen (§6.7) | `Möhre`, `Rinderfilet`, `Paprika rot` |
| Marke / Hersteller | Bedingt | Nur als Klammer `/ (Marke)`, nie im Namen: bei Rezepturware (§5.1; auch Süßwaren, Eis, Kuvertüre) und bei Getränken mit Gattungsname. Ausnahme: Getränke-Markenprodukt ohne Gattungsnamen (`Coca-Cola`), dort ist die Marke der Name (§8.28). Inhalt der Klammer: §5.2 | `/ (Heisters)`, `/ (Valrhona)` |
| Geschmack | Optional | Geschmackszutat (§6.6); bei den Gattungen aus §6.7 auch Sorte, Füllung, Belag. ERSTE Angabe | `Chili`, `Vanille`, `Gouda` |
| Verarbeitung | Bedingt | Behandlung der Ware; Wortliste §9.3 | `gegart`, `blanchiert`, `geschält` |
| Zuschnitt/Form | Bedingt | Form der Ware mit Maß, auch Bund/Stange (§7.1-Ausnahme); Wortliste §9.3 | `ganz`, `Würfel 10 mm`, `halbiert`, `Bund` |
| Zustand | Pflicht (außer Getränke, Öle, Essig, Sirupe, Honig) | Zustand aus §9, steht NACH Verarbeitung und Zuschnitt | `frisch`, `TK`, `trocken`, `konserviert` |
| Grammatur | Bedingt | Pflicht bei Portion (§7) | `180 g pro Stück`, `35 ml pro Stück` |
| Dosierung | Optional | In Klammern, Einsatzmenge | `20 g pro 1 l`, `30 ml pro 1 l Wasser` |
| Zusatz-Klammern | Bedingt | Je Angabe eine Klammer, Reihenfolge der Syntaxzeile (§9.4) | `/ (Bio)`, `/ (MSC)`, `/ (Vegan)` |

**Trennzeichen:**
- Doppelpunkt `:` — trennt Name Untergruppe, Produktname und Eigenschaften
- Komma `,` — trennt Eigenschaften
- Schrägstrich `/` — leitet Klammer-Block ein; nie vor dem Doppelpunkt (kein Doppelname)
- Runde Klammern `()` — umschließen Dosierung, Marke, Zusätze

**Reihenfolge und Regeln (v3.8.0, Entscheid Dominique 25.10.2026, Festlegungen Kurator 26.10.2026):**
- **Der Zustand (frisch / TK / trocken / konserviert) steht NACH Verarbeitung und Zuschnitt**, nicht davor: `Kartoffel: roh, Würfel 10 mm, TK` (bisher `Kartoffel: TK, roh, Würfel 10 mm`).
- **Geschmack bleibt die erste Eigenschaft** (§6.6): `Pudding: Vanille, frisch / (Dr. Oetker)`, `Olivenöl: Knoblauch, nativ extra`.
- **Marke nie im Namen:** falsch `Valrhona Dulcey` → richtig Gattung `Kuvertüre` mit `/ (Valrhona)`; die Linie „Dulcey“ entfällt.

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-2` — Teil 2: §6.2–§6.4
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-3` — Teil 3
- `regelwerk-gp-62-ein-name-je-ware` — §6.2
- `regelwerk-gp-67-sorte-fuellung-fuellwoerter` — §6.7
- `regelwerk-gp-51-rezepturware-gattungsliste` — §5.1
- `regelwerk-gp-52-marke-klammer-eigenmarken` — §5.2
- `regelwerk-gp-828-getraenke-namen` — §8.28
- `regelwerk-gp-93-wortliste-zuschnitt-verarbeitung` — §9.3
- `regelwerk-gp-94-zusatz-klammern` — §9.4