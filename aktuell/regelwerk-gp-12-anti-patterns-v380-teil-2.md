---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Verbotene GP-Namensmuster, Teil 2
zweck: Listet die verbotenen Muster bei Marke, Klammern, Gewicht, Pflichtangaben und Non-Food mit Problem und korrekter Lösung.
---
# Regelwerk GP §12 — Anti-Patterns (v3.10.0) — Teil 2

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Fantasiename in der Marken-Klammer. Fortsetzung von `regelwerk-gp-12-anti-patterns-v380`.

> **Regelt:** Welche Muster bei Marke, Klammern, Gewicht, Pflichtangaben und Non-Food verboten sind und was stattdessen gilt.

**Warum:** Ein GP ist genau eine Ware. Diese Muster spalten dieselbe Ware in mehrere GPs oder führen verschiedene Ware zusammen.

## §12 Anti-Patterns (so NICHT) — Teil 2

| Falsch | Problem | Richtig |
|--------|---------|---------|
| `A1_Steak_Sauce` | Markenname als Produktname. Die Marke steht nie im Namen, nur in der Klammer; einzige Ausnahme: Getränke-Markenprodukt ohne Gattungsnamen (`Coca-Cola`) | `Steaksauce: konserviert / (A1)` |
| `Weiße Mäuse: trocken / (Haribo)` | Fantasiename als Name; er gehört in die Marken-Klammer (`regelwerk-gp-52-marke-klammer-eigenmarken`) | `Schaumzucker: trocken / (Haribo, Weiße Mäuse)` |
| `Happy Day Ananassaft: 1 l` | Hersteller vor der Gattung, Gebinde fehlt | `Ananassaft: Tetra Pak 1 l / (Happy Day)` |
| `Brötchen: Gouda, belegt, frisch` | Rezepturware ohne Marke/Hersteller (`regelwerk-gp-51-rezepturware-gattungsliste`) | `Brötchen: Gouda, belegt, frisch / (Freshcompany)` |
| `Croissant: TK, 60 g pro Stück / (Edna)` | Händlername in der Klammer (`regelwerk-gp-52-marke-klammer-eigenmarken`) | `Croissant: TK, 60 g pro Stück`, Kennzeichen `marke_offen` |
| `Mini Pizza Margherita: TK / (Heisters, vegan)` | Sammelklammer (`regelwerk-gp-94-zusatz-klammern`) | `Mini-Pizza: Margherita, TK / (Heisters) / (Vegan)` |
| `Roggenbrot: frisch, 750 g` | Gewicht ohne „pro Stück“ | `Roggenbrot: frisch, 750 g pro Stück` (Laibgewicht, `regelwerk-gp-836-backwaren-gewuerze-nuesse`) |
| `Ananas: Scheiben, konserviert, 3100 ml` | Füll-, Abtropf- oder Gebindegewicht im Namen (`regelwerk-gp-75-stueckgewicht-portionspackung`) | `Ananas: Scheiben, konserviert` |
| `Rostbratwurst: frisch, 25 g pro Stück` für Artikel zu 22 g, 25 g und 30 g | Stückgewichte zusammengefasst (`regelwerk-gp-75-stueckgewicht-portionspackung`) | drei GPs, je mit dem exakten Gewicht aus dem Artikel |
| `Raclette: frisch, Schnittkäse, pasteurisiert` | Käse-Trio (Festigkeit, „pasteurisiert“, bloßes „gereift“) im Namen; Form fehlt (`regelwerk-gp-825-kaese`) | `Raclette: Scheiben, frisch` |
| `Sardellenfilet: konserviert, in Öl`, Artikel nennt weder Öl noch Salz | geratene Pflichtangabe ohne Beleg (`regelwerk-gp-91-angabe-nicht-belegt`) | üblicher Wert + „angenommen“; sonst am einzigen belegten GP „angenommen“; bei GPs in Öl und in Salz: `Sardellenfilet: konserviert`, „offen“ |
| `Serviette: frisch` | Non-Food als Lebensmittel-GP angelegt; Non-Food hat keinen Lebensmittel-Zustand | WG 16: `Serviette: Papier, 2-lagig, 33 x 33 cm` (`regelwerk-gp-65-non-food-benennung-pflichtangaben`) |
| `Rinderknochen TK à 5 kg/Karton` | Gebinde im Namen; wegen des Gebinde-Worts ins Non-Food gezogen | bleibt Lebensmittel-GP `Rinderknochen: TK`; der Karton steht nur am Lieferantenartikel |
| Non-Food-GP als Zutat in der Zutatenliste | Non-Food ist als Zutat gesperrt | Zubehör & Verpackung an der Darreichung (`regelwerk-basisrezepte-15-zubehoer-verpackung`) |
| `doppelter_Espresso` | Zubereitungsanweisung | gehört ins Rezept, nicht GP |
| `karamellisierte_Mandeln` | Verarbeitung = Basisrezept | `Mandeln: trocken` als GP |
| `pH-neutrales_Pulver` | Keine Produktbezeichnung | spezifischen Produktnamen verwenden |

## Verwandte Regeln
- `regelwerk-gp-12-anti-patterns-v380` — §12 Teil 1: Name und Syntax, mechanische Prüfung
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5+§10 Markenregel
- `regelwerk-gp-1820-governance-merksaetze-v380-teil-2` — §20 Merksätze
