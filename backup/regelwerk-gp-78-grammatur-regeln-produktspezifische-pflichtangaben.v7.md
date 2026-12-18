---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Grammatur-Regeln & produktspezifische Pflichtangaben
zweck: Legt fest, wann ein GP-Name eine Grammatur traegt und welche Zusatzangabe je Produktgruppe Pflicht ist.
---
# Regelwerk GP §7+§8 — Grammatur-Regeln & Produktspezifische Pflichtangaben

> **Regelt:** Wann eine Grammatur in den GP-Namen gehört, wann ein Gewichtsunterschied ein eigenes GP erzwingt und welche Pflichtangabe je Produktgruppe gilt.

## §7 Grammatur-Regeln

**Grundregel:** Grammatur **nur bei Portionen** (Stückgewicht). Eine Portion **muss immer** eine Grammatur haben.

```text
Rinderfilet: frisch, roh, ganz                           ← keine Grammatur (gewichtsoffen)
Rinderfilet: frisch, roh, Portion, 200 g pro Stück      ← Grammatur Pflicht
Karotten: tiefgekühlt, blanchiert, Würfel 10 x 10 mm   ← Mass-Angabe statt Grammatur
```

### §7.1 Stückgewicht vs. Verpackungsgewicht

Verpackungsgewicht ("Glas 250 g", "Dose 500 ml", "Beutel 1 kg") gehört NICHT ins Grundprodukt — das ist ein Attribut des Lieferantenartikels. Nur das Stückgewicht ist GP-relevant, weil es Zubereitung und Portionierung bestimmt.

- GP-relevant: TK-Schnitzel 120 g vs. 180 g, Lachsfilet 150 g vs. 200 g, Burger-Patty 100 g vs. 150 g → je zwei GPs
- NICHT GP-relevant: Olivenöl 500 ml vs. 5 l, Mehl 1 kg vs. 25 kg → gleiches GP (Ausnahme Getränke → §7.1a)

### §7.2 Stückgewicht-Schwelle

Stückgewicht-Unterschied **>10 %** → eigenes GP, ±10 % = gleiches GP. Spannen, Zuschnittmaß und „kein GP-Merkmal“ → Dossier §7.2–§7.4.

---

## §8 Produktspezifische Pflichtangaben

**Warum:** Diese Angaben ändern das Ergebnis in der Küche (Fettstufe bindet anders, Kochtyp hält oder zerfällt, Kakaoanteil verschiebt die Süße). Fehlt sie im Namen, wählen Koch oder KI das falsche Produkt.

**Mechanisch geprüft:** Wo eine Regel steht, prüft sie den GP-Namen. Gültige Werte und betroffene Hauptzutaten stehen **nur in der Regel** (Pflegeseite *Regeln*). Hier steht, was gemeint ist und wie es geschrieben wird.

| § | Kategorie | Pflichtangabe | Regel |
|---|-----------|---------------|-------|
| 8.1 | Milch & Milchprodukte | Fettstufe in %, z. B. `Sahne 30 %` | `gp.8.1.fett` |
| 8.2 | Eier | Größenklasse, z. B. `Größe M` | `gp.8.2.eier` |
| 8.3 | Fleisch | Grammatur bei Portion + Zuschnitt-Maß | — |
| 8.4 | Fisch | Grammatur **nur bei Portion**, lose Filets ohne; Garnelen-Kaliber mit Bezugsgröße (`16/20 pro lb`) | `gp.8.4.garnelen` |
| 8.5 | Backwaren | Stückgewicht (`Brötchen: 70 g pro Stück`) | — |
| 8.6 | Getränke | Einzelgebinde + Liter, kein Zustandswort (§7.1a); Vol-% bei Spirituosen; Rebsorte/Region/Jahrgang bei Wein; Röstgrad/Sorte (Arabica/Robusta) bei Kaffee | — |
| 8.7 | Allgemein | Produktspezifische Pflichtangaben überschreiben generische Regeln | — |
| 8.8 | Käse | Reifegrad (jung/gereift/lange gereift) + Festigkeit (Hart/Schnitt/Halbfest/Weich/Frisch) + Pasteurisierung (Rohmilch/pasteurisiert) | — |
| 8.9 | Reis | Sorte | `gp.8.9.reis` |
| 8.10 | Schokolade | Kakaoanteil in % + Couverture-Status (Couverture / Tafel / Kakaomasse / Kakaobutter) | `gp.8.10.schokolade` (Kakaoanteil) |
| 8.11 | Mehl | Type bzw. Vollkorn | `gp.8.11.mehl` |
| 8.12 | Kartoffeln | Kochtyp (mehlig / vorwiegend festkochend / festkochend); Sorte, wenn bekannt. Nicht bei Süßkartoffel/Topinambur — andere Pflanzenart. Kochtyp nicht ableitbar → `needs_review`, Grund `kochtyp_pflicht` | `gp.8.12.kartoffel` |

Ohne Regel (8.3, 8.5–8.8, Couverture-Status) bleibt die Angabe Pflicht — sie wird nur nicht automatisch geprüft.

**Eigene Dossiers:** §8.13+14 Fleisch/Herkunft · §8.15+16 Fisch/Molkerei · §8.17 Püree · §8.18 Non-Food.

## Verwandte Regeln
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular` — §4+§9 Form `Portion`
- `regelwerk-gp-71a-getraenke-gebinde-im-namen` — §7.1a Getränke

## Changelog
- v4 (2026-10-13): Wertelisten §8 durch Verweis auf die Regeln ersetzt (Spec 81 E); „Warum“ ergänzt; §7 unverändert.
- 2026-10-16: Umlaute in Beispielen/Vokabular (Dominique)
