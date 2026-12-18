---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Grammatur-Regeln & produktspezifische Pflichtangaben
zweck: Legt fest, wann ein GP-Name eine Grammatur trägt und welche Zusatzangabe je Produktgruppe Pflicht ist.
---
# Regelwerk GP §7+§8 — Grammatur-Regeln & Produktspezifische Pflichtangaben (v3.10.0) — Teil 2

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Tabelle an die Detail-Dossiers §8.21–§8.36 angeglichen.

> **Regelt:** Welche Pflichtangabe je Produktgruppe gilt (§8). §7 Grammatur steht in Teil 1.

## §8 Produktspezifische Pflichtangaben

**Warum:** Diese Angaben ändern das Ergebnis in der Küche (Fett bindet anders, Kochtyp hält oder zerfällt, Kakao verschiebt die Süße). Fehlen sie im Namen, wählen Koch oder KI das falsche Produkt.

**Mechanisch geprüft:** Wo eine Regel steht, prüft sie den GP-Namen. Gültige Werte und betroffene Hauptzutaten stehen **nur in der Regel** (Pflegeseite *Regeln*). „Detail“: Paragraf der Einzelregel (Slugs unten).

| § | Kategorie | Pflichtangabe | Detail | Regel |
|---|---|---|---|---|
| 8.1 | Milch & Milchprodukte | Fettwert exakt: `Sahne: frisch, 33 % Fett`. Butter: Buttersorte statt Fett | §8.26 | `gp.8.1.fett` |
| 8.2 | Eier | Größe: `Eier: frisch, Größe M` | §8.26 | `gp.8.2.eier` |
| 8.3 | Fleisch | Zuschnittmaß bei Schnittware (`Rindergulasch: 20x20 mm, TK`); Gewicht, wenn belegt | §8.23 | — |
| 8.4 | Fisch | Gewicht, wenn belegt. Garnelen: `roh`/`gekocht` + Kaliber ohne Bezugsgröße (`16/20`) | §8.24 | `gp.8.4.garnelen` |
| 8.5 | Backwaren | Stückgewicht (`Kaiserbrötchen: Teigling, TK, 60 g pro Stück`); Brot: Laibgewicht | §8.36 | — |
| 8.6 | Getränke | Einzelgebinde mit Material + Füllmenge, kein Zustandswort (§7.1a). `vol-%` Pflicht nur bei Spirituosen und Kochgetränken. Jahrgang kein Merkmal. Kaffee: Darreichung | §8.28, §8.29 | — |
| 8.7 | Allgemein | Produktspezifische Pflichtangaben überschreiben generische Regeln | — | — |
| 8.8 | Käse | Form (`am Stück`, `Scheiben`, `gerieben` …). Die Pflicht Reifegrad + Festigkeit + Pasteurisierung ist gestrichen | §8.25 | — |
| 8.9 | Reis | Sorte oder Typ am Namen: `Reis Basmati: trocken` | §8.35 | `gp.8.9.reis` |
| 8.10 | Schokolade, Kuvertüre | Kakaoanteil in % + Couverture-Status (Couverture / Tafel / Kakaomasse / Kakaobutter); Marke in der Klammer, nie die Linie | §5.2 | `gp.8.10.schokolade` (Kakaoanteil) |
| 8.11 | Mehl | Getreideart im Namen; Type bzw. Vollkorn: `Weizenmehl: trocken, Type 405` | §8.35 | `gp.8.11.mehl` |
| 8.12 | Kartoffeln | Kochtyp: Pflicht nur bei roher ganzer Kartoffel, sonst nur mit Beleg. Nicht bei Süßkartoffel/Topinambur | §8.33 | `gp.8.12.kartoffel` |

Ohne Regel bleibt die Angabe Pflicht — sie wird nur nicht automatisch geprüft. Im Artikel nicht belegt: nie schätzen, es gilt §9.1.

**Gegenbeispiele (falsch → richtig):** `Schlagsahne: 33 % Fett, frisch` → `Sahne: frisch, 33 % Fett` · `Raclette: frisch, Schnittkäse, pasteurisiert` → `Raclette: Scheiben, frisch`

## Verwandte Regeln (Slug = `regelwerk-gp-` + Angabe)
- §7 (Teil 1) `78-grammatur-regeln-produktspezifische-pflichtangaben-v380` · §7.1a `71a-getraenke-gebinde-im-namen` · §5.2 `52-marke-klammer-eigenmarken` · §9.1 `91-angabe-nicht-belegt`
- §8.13+14 `813-814-fleisch-wurst-herkunft-dry-aged-v380` · §8.15+16 `815-816-fisch-molkerei-v380` · §8.17 `817-zugekauftes-pueree-mus-mark-v380` · §8.18 `65-non-food-benennung-pflichtangaben` · §8.19 `819-messbare-qualitaetsmerkmale` · §8.20 `820-konservierungsart`
- §8.21–§8.36 (821 = §8.21 usw.): `821-wurst-schinken-zustand` · `822-fleisch-teilstueck-namen` · `823-fleisch-zuschnitt-herkunft-gewicht` · `824-fisch-detail` · `825-kaese` · `826-milch-sahne-butter-eier` · `827-ersatzprodukte` · `828-getraenke-namen` · `829-getraenke-merkmale` · `830-essig-oel` · `831-belegte-backwaren-eis-dessert` · `832-wuerzsaucen-mischungen` · `833-gemuese-kartoffel-zuschnitt` · `834-obst-kraeuter` · `835-reis-mehl-teigwaren` · `836-backwaren-gewuerze-nuesse`
