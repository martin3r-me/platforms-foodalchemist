---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Heimat-Tabelle – welche Ware in welche Warengruppe
zweck: Legt für Streitfälle fest, in welcher Warengruppe (WG) und Untergruppe eine Ware liegt.
---
# Regelwerk GP §3a — Heimat-Tabelle: welche Ware in welche Warengruppe

> **Regelt:** Die feste Warengruppe (WG) und Untergruppe für Ware, die bisher an mehreren Orten lag. Teil 2 nennt die geänderten Untergruppen. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
Zucker lag an drei Orten, Sirup an vier, gegarte Kartoffeln doppelt. Liegt gleiche Ware in zwei Gruppen, findet die Dublettenprüfung sie nicht.

## Regel
1. Die Ware bestimmt die Warengruppe, nicht der Garzustand.
2. Eine gegarte Einzelzutat bleibt in der Warengruppe ihrer Rohware (Gemüse, Fleisch, Fisch).
3. WG 13 (Convenience) enthält nur Rezepturware: `regelwerk-gp-51-rezepturware-gattungsliste`.
4. Wurst, Schinken, Räucherware, gekochte Garnelen und Fischkonserven bleiben bei Fleisch bzw. Fisch.
5. Für Streitfälle gilt die Tabelle unten.
6. Die Dublettenprüfung läuft immer über die ganze Warengruppe, nie nur über eine Untergruppe.
7. Süßwaren sind nur verzehrfertige Naschware. Zutaten wie Honig, Konfitüre und Zucker gehören nach WG 10 oder WG 12.

## Startliste (13.11.2026, noch nicht einzeln bestätigt)
Was nicht auf der Liste steht, geht auf die Prüfliste.

| Ware | Heimat |
|---|---|
| Gegarte Einzelzutat (Kartoffel, Hähnchenbrust) | WG der Rohware |
| Panierte Ware, auch Fleisch und Fisch | WG 13 |
| Tischfertig gewürzte Gemüsekonserve, Gemüse mit Sauce | WG 13 |
| Gemüse nur in Lake, Essig oder Salz | WG 01 |
| Obazda, Dips | WG 13 |
| Warme Saucen, Fonds, Suppen, auch Pulver und Konzentrat | 13.3 und 13.4 |
| Kalte Würz- und Feinkostsaucen (Mayonnaise, Ketchup, Senf, Dressing, Teriyaki), Crema di Balsamico | WG 10 |
| Kochgetränke (generisch, ohne Marke und Gebinde) | 10.2 |
| Getrocknete Kräuter | 10.1 |
| Zucker, Süßungsmittel, Honig | 10.6 |
| Alle Aroma- und Barsirupe | 10.7 |
| Mehl | 12.1 |
| Texturgeber (Xanthan, Pektin) | 12.2 |
| Cerealien, Müsli | 07.2 |
| Eis und Sorbet | 09.5 |
| Gesalzene oder gewürzte Nüsse | 09.6 |
| Margarine | 06.6 |
| Pflanzendrinks; echter Ersatz für Fleisch, Fisch, Milch, Käse, Ei | WG 14 |
| Vegane Fertigware (Falafel, Pizza, Eis) | ihre Fach-WG, mit `(Vegan)` |
| Kressen, Microgreens | 03.1 |
| Sprossen, Keimlinge | 01.8 |
| Frische Trüffel | 01.6 |
| TK-Fruchtmix | WG 02 (Obst) |
| Portionspackungen | 06.9 bzw. 10.8 |

## Beispiele (richtig)
- `Kartoffel: gegart, geschält, frisch` → WG 01
- `Hähnchenbrustfilet: gegart, TK, 100 g pro Stück` → WG 04
- `Hähnchenschnitzel: paniert, gegart, TK / (Vossko)` → WG 13
- `Rosmarin: gerebelt, trocken` → 10.1
- `Rum: 40 vol-%` → 10.2
- `Puderzucker: trocken` → 10.6
- `Mandelsirup / (Monin)` → 10.7
- `Xanthan: trocken` → 12.2
- `Mayonnaise: konserviert / (Heinz)` → WG 10

## Gegenbeispiele (falsch → richtig)
- `Kartoffel: gegart, geschält, frisch` in 13.1 und in 01.2 → ein GP in 01.2
- `Zucker Raffinade` in 12.4, `Puderzucker` in 09.2 → beide 10.6
- `Xanthan` in 10.1 → 12.2
- `Grenadine-Sirup: 1 l / (Monin)` in 15.9 → `Grenadinesirup / (Monin)` in 10.7
- `Rosmarin: gerebelt, trocken` in WG 03 → 10.1
- `Mini Pizza Margherita: TK / (Heisters) / (Vegan)` in WG 14 → WG 13
- `Sauerkraut: gegart, konserviert / (Kühne)` in WG 01 → WG 13

## Verwandte Regeln
- `regelwerk-gp-316-heimat-tabelle-teil-2` — geänderte Untergruppen
- `regelwerk-gp-51-rezepturware-gattungsliste` — was Rezepturware ist
- `regelwerk-gp-75-stueckgewicht-portionspackung` — Portionsware
- `regelwerk-gp-832-wuerzsaucen-mischungen` — Würzsaucen, gewürzte Konserven
- `regelwerk-gp-827-ersatzprodukte` — WG 14
