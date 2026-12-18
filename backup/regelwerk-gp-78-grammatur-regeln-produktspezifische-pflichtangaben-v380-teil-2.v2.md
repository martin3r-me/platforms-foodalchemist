---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Grammatur-Regeln & produktspezifische Pflichtangaben
zweck: Legt fest, wann ein GP-Name eine Grammatur traegt und welche Zusatzangabe je Produktgruppe Pflicht ist.
---
# Regelwerk GP §7+§8 — Grammatur-Regeln & Produktspezifische Pflichtangaben (v3.8.0) — Teil 2

> **Regelt:** Wann eine Grammatur in den GP-Namen gehört, wann ein Gewichtsunterschied ein eigenes GP erzwingt und welche Pflichtangabe je Produktgruppe gilt.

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
| 8.6 | Getränke | Einzelgebinde mit Material + Liter, kein Zustandswort (§7.1a); Vol-% bei Spirituosen; Rebsorte/Region/Jahrgang bei Wein, Weingut in die Klammer; Röstgrad/Sorte (Arabica/Robusta) bei Kaffee; Marke nach §5 Ausnahme 1 | — |
| 8.7 | Allgemein | Produktspezifische Pflichtangaben überschreiben generische Regeln | — |
| 8.8 | Käse | Reifegrad (jung/gereift/lange gereift) + Festigkeit (Hart/Schnitt/Halbfest/Weich/Frisch) + Pasteurisierung (Rohmilch/pasteurisiert) | — |
| 8.9 | Reis | Sorte | `gp.8.9.reis` |
| 8.10 | Schokolade | Kakaoanteil in % + Couverture-Status (Couverture / Tafel / Kakaomasse / Kakaobutter) | `gp.8.10.schokolade` (Kakaoanteil) |
| 8.11 | Mehl | Type bzw. Vollkorn | `gp.8.11.mehl` |
| 8.12 | Kartoffeln | Kochtyp (mehlig / vorwiegend festkochend / festkochend); Sorte, wenn bekannt. Nicht bei Süßkartoffel/Topinambur — andere Pflanzenart. Kochtyp nicht ableitbar → `needs_review`, Grund `kochtyp_pflicht` | `gp.8.12.kartoffel` |

Ohne Regel (8.3, 8.5–8.8, Couverture-Status) bleibt die Angabe Pflicht — sie wird nur nicht automatisch geprüft.

**Eigene Dossiers:** §8.13+14 Fleisch/Herkunft · §8.15+16 Fisch/Molkerei · §8.17 Püree · §8.18 Non-Food.

## Verwandte Regeln
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380` — §4+§9 Form `Portion`
- `regelwerk-gp-71a-getraenke-gebinde-im-namen` — §7.1a Getränke