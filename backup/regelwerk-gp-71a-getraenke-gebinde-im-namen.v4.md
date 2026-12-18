---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Ausnahme Getränke: Gebinde und Liter im GP-Namen
zweck: Legt fest, dass Getränke (WG 15) Einzelgebinde und Füllmenge im Namen tragen und kein Zustandswort.
---
# Regelwerk GP §7.1a — Getränke: Gebinde + Liter im Namen

> **Regelt:** Warum und wie Getränke der Warengruppe 15 ihr Einzelgebinde im GP-Namen tragen — die einzige Ausnahme von §7.1 (Verpackung nie im Namen).

## §7.1a Ausnahme Warengruppe 15 (ab v3.5, Dominique 19.10.2026)

Bei Getränken ändert das Gebinde die Ware im Betrieb (Flasche am Tisch, Fass am Zapfhahn, Dose im Verkauf); Bestand, Ausschank und Kalkulation laufen je Gebinde — anders als bei Mehl oder Öl.

**Was als Gebinde zählt:** das **Einzelgebinde mit Material** (ab v3.8.2) — `Glasflasche`, `PET-Flasche`, `Tetra Pak`, `Dose`, `Fass`, `Bag-in-Box`. Glas und PET desselben Getränks sind **zwei GPs**. `Flasche` ohne Material ist ein Befund (Material am Artikel klären). Quelle ist die Artikelbezeichnung (PET; Glas/MW/EW; Pk/Tetra; Dose/DS; KEG; BIB), nie geraten. **Sammelgebinde** (Kasten, Karton, Tray, Palette, „6 x 0,33 l“) bleiben Attribut des Lieferantenartikels und stehen NIE im Namen.

**Kein Zustandswort:** Flüssige Getränke (Bier, Wein, Spirituosen, Säfte, Softdrinks, Wasser) tragen **kein** `flüssig` und kein anderes Zustandswort aus §9; die Zustands-Pflicht ist für sie aufgehoben, das Feld `condition` bleibt leer. Trockene Getränkegrundstoffe (Kaffee, Tee) behalten `trocken`.

**Position und Schreibweise:** letztes Eigenschafts-Element vor einem `/`-Klammerblock, Gebinde-Wort groß, Menge mit Dezimalkomma und `l` bzw. `ml`:

```text
Pils: 4,9 vol-%, Glasflasche 0,33 l / (Jever)
Pils: 4,9 vol-%, Fass 30 l / (Jever)
Gerolsteiner Medium: PET-Flasche 0,5 l
Ananassaft: Tetra Pak 1 l / (Happy Day)
Riesling Mosel: trocken, 12,5 vol-%, Jahrgang 2023, Glasflasche 0,75 l
Coca-Cola: Dose 0,33 l
```

**Konsequenzen:**
- Gleiches Getränk in anderem Gebinde oder anderer Füllmenge = **eigenes GP**.
- Gilt **nur für WG 15**. Flüssigware anderer Warengruppen (Olivenöl, Essig, Sojasauce, Sahne) bleibt gebindefrei.
- Andere Verpackungsangaben im Getränke-Namen bleiben verboten (`Glas`, `Packung`, `vakuumiert`, Sammelgebinde, Stückzahl je Karton).
- Mechanisch: Regel `gp.7.1.gebinde` lässt für WG 15 die Einzelgebinde-Wörter mit Material zu, `Flasche` allein nur als Warnung (Pflegeseite *Regeln*).

## Verwandte Regeln
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben` — §7.1 Verpackungsgewicht, §8.6 Getränke
- `regelwerk-gp-19-43-beispiele-warengruppen-14-15` — §19 Beispiele WG 15