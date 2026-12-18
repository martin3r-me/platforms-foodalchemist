---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Ausnahme Getränke: Gebinde und Liter im GP-Namen
zweck: Legt fest, dass Getränke (WG 15) Einzelgebinde und Füllmenge im Namen tragen und kein Zustandswort.
---
# Regelwerk GP §7.1a — Getränke: Gebinde mit Material + Liter im Namen

> **Stand:** v3.10.1, 15.11.2026 (Entscheid Dominique nach dem Bestandslauf; Belege: Regelklärung 15.11.2026).

> **Regelt:** Warum und wie Getränke der Warengruppe 15 ihr Einzelgebinde im GP-Namen tragen — die einzige Ausnahme von §7.1 (Verpackung nie im Namen).

## §7.1a Ausnahme Warengruppe 15

Bei Getränken ändert das Gebinde die Ware im Betrieb (Flasche am Tisch, Fass am Zapfhahn, Dose im Verkauf); Bestand, Ausschank und Kalkulation laufen je Gebinde.

**Was als Gebinde zählt:** das **Einzelgebinde mit Material**. Erlaubte Wörter: `Glasflasche`, `PET-Flasche`, `Tetra Pak`, `Dose`, `Fass`, `Bag-in-Box`, `Beutel`, `Kanister`. Glas und PET desselben Getränks sind **zwei GPs**. Bier ab 5 l Füllmenge trägt `Fass`. Quelle ist die Artikelbezeichnung (PET; Glas; Tetra; Dose; KEG; BIB), nie geraten. „DS“ und „PK“ belegen kein Material. Weitere Belege (Kiste + Flasche, Gebindeeinheit „TETRAPACK“): `regelwerk-gp-91-angabe-nicht-belegt-teil-4`. Mehrweg und Einweg (MW, EW) sind kein Material: Aus „MW“ folgt nicht `Glasflasche`. **Sammelgebinde** (Kasten, Karton, Tray, Palette, „6 x 0,33 l“) bleiben Attribut des Lieferantenartikels und stehen NIE im Namen.

**Material nicht belegt:** `Flasche` ohne Material steht nie im Namen. Gibt es genau ein GP mit gleichem Namen und gleicher Füllmenge mit belegtem Material, hängt der Artikel dort („angenommen“): Coca-Cola 0,5 l zweier Lieferanten ist ein GP. Mehrere (Glas und PET): eigenes GP nur mit Füllmenge (`Coca-Cola: 0,5 l`), „offen“, Prüfliste.

**Kein Zustandswort:** Flüssige Getränke (Bier, Wein, Spirituosen, Säfte, Softdrinks, Wasser) tragen **kein** `flüssig` und kein anderes Zustandswort aus §9; das Feld `condition` bleibt leer. Nur belegtes `TK` oder `frisch` bleibt sichtbar (`Eiswürfel: TK`, frisch gepresster Saft). Kaffee und Tee als Trockenware tragen `trocken` und kein Gebinde.

**Position und Schreibweise:** letztes Eigenschafts-Element vor einem `/`-Klammerblock, Gebinde-Wort groß, Menge mit Dezimalkomma und `l`, unter 0,1 l in `ml`:

```text
Pils: 4,9 vol-%, Glasflasche 0,33 l / (Jever)
Pils: Fass 30 l / (Jever)
Coca-Cola Zero Lemon: PET-Flasche 1 l
Ananassaft: Tetra Pak 1 l / (Happy Day)
Pinot Grigio: trocken, Glasflasche 0,75 l / (Bolla)
Jägermeister: 35 vol-%, Glasflasche 20 ml
Capri Orange: Beutel 0,2 l
```

**Gegenbeispiele (falsch → richtig):**
- `Coca-Cola Zero Lemon: Glasflasche 1 l` (Artikel: „PET MW“) → `Coca-Cola Zero Lemon: PET-Flasche 1 l`
- `Pils: Flasche 0,33 l / (Jever)` → Material aus dem Artikel: `Pils: Glasflasche 0,33 l / (Jever)`; nicht belegt: `Pils: 0,33 l / (Jever)`
- `Pinot Grigio: trocken, Jahrgang 2023, Glasflasche 0,75 l / (Bolla)` (Artikel ohne Jahr) → `Pinot Grigio: trocken, Glasflasche 0,75 l / (Bolla)`

**Konsequenzen:**
- Gleiches Getränk in anderem Gebinde oder anderer Füllmenge = **eigenes GP**.
- Gilt **nur für WG 15**. Flüssigware anderer Warengruppen (Olivenöl, Essig, Sojasauce, Sahne) bleibt gebindefrei, ebenso Aroma- und Barsirupe (Untergruppe 10.7) und Kochgetränke (10.2).
- Andere Verpackungsangaben im Getränke-Namen bleiben verboten (`Glas`, `Packung`, `vakuumiert`, Sammelgebinde, Stückzahl je Karton).
- Mechanisch: Regel `gp.7.1.gebinde` lässt für WG 15 die Einzelgebinde-Wörter mit Material zu, `Flasche` allein nur als Warnung (Pflegeseite *Regeln*).

## Verwandte Regeln
- `regelwerk-gp-829-getraenke-merkmale` — §8.29 Gebinde-Wörter, vol-%, Jahrgang, Sirup, Kaffee, Tee
- `regelwerk-gp-828-getraenke-namen` — §8.28 Name, Marke, Teilen und Zusammenführen
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380` — §7.1 Verpackungsgewicht
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380-teil-2` — §8.6 Getränke
