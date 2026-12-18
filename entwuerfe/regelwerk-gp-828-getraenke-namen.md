---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Getränke: Name, Gattung, Marke, Teilen und Zusammenführen
zweck: Legt fest, wie ein Getränke-GP heißt und wann geteilt oder zusammengeführt wird.
---
# Regelwerk GP §8.28 — Getränke: Name, Gattung, Marke, Teilen und Zusammenführen

> **Regelt:** Name und Schlüssel von Getränke-GPs. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
Unter Sammelnamen wie `Bier` hängen verschiedene Marken und Füllmengen an einem GP. Preis und Bestellung stimmen dann nicht.

## Regel
1. **Schlüssel.** Ein Getränke-GP = Marke + Produkt + Gebinde + Füllmenge, über alle Lieferanten. Weicht ein Teil ab, wird geteilt; stimmen alle überein, wird zusammengeführt. Der Lauf macht beides automatisch. Artikel inaktiver Lieferanten zählen nicht.
2. **Marke.** Gattungsname + Hersteller: Marke in die Klammer. Markenprodukt ohne Gattungsnamen (`Coca-Cola`, `Aperol`): Die Marke ist der Name, keine Klammer.
3. **Bier.** Nennt der Artikel Brauerei + genau ein Gattungswort der Startliste: `Gattung: … / (Brauerei)`. Synonyme werden zum Listenwort. In der Klammer steht nur die Brauerei. Bier mit Fantasienamen (`La Trappe Isid'or`, `Delirium Red`) behält ihn als Namen. Bier ohne Gattungswort und ohne Fantasienamen: Regel 2.
4. **Wein.** `Rebsorte [Herkunft]: Geschmack, Gebinde / (Weingut)`. Eine Cuvée heißt nach ihrem Cuvée-Namen. Die Farbe ist keine Pflichtangabe.
5. **Alkoholfrei.** `alkoholfrei` ist die erste Angabe hinter dem Doppelpunkt, nie Teil des Namens, und trennt immer. „0,0“ nur, wenn der Artikel es nennt.
6. **Saft.** Der Name folgt der Verkehrsbezeichnung: Saft, Nektar, Schorle und Fruchtsaftgetränk sind verschiedene Waren. `Direktsaft`, `naturtrüb` und die Farbe (rot, weiß) trennen, wenn der Artikel sie nennt.
7. **Kochgetränk.** Wein, Bier und Spirituosen für die Küche sind ein generisches GP ohne Marke und ohne Gebinde in Untergruppe 10.2 (Würzmittel), mit Alkoholgehalt (`40 vol-%`). „zum Kochen“ steht nie im Namen. Vergällte Kochware (mit Salz oder Pfeffer versetzt) ist ein eigenes GP. Markenware für die Bar bleibt Marken-GP in Warengruppe 15 (Getränke).

## Startliste Bier-Gattungen (13.11.2026, noch nicht einzeln bestätigt)
Pils (Pilsener), Helles, Weißbier (Weizenbier, Wit, Witbier, Blanche), Alt, Kölsch, Export, Bock, Blond (Blonde), Tripel, Dubbel, IPA, Radler, Stout, Lager. In Klammern: Synonyme. Was nicht auf der Liste steht, geht auf die Prüfliste.

## Beispiele (richtig)
- `Pils: 4,9 vol-%, Glasflasche 0,33 l / (Jever)`
- `Weißbier: alkoholfrei, Glasflasche 0,5 l / (Erdinger)`
- `Pinot Grigio: trocken, Glasflasche 0,75 l / (Bolla)`
- `Apfelsaft: Direktsaft, naturtrüb, Glasflasche 0,2 l / (Vaihinger)`
- Kochgetränke: `Rum: 40 vol-%`, `Weißwein: trocken`

## Gegenbeispiele (falsch → richtig)
- `Bier: flüssig, 5 vol-%` (Leeuw Pils 20 l und Bud 30 cl) → teilen: `Pils: Fass 20 l / (Leeuw)` und `Bud: 0,3 l`
- `La Trappe Tripel: Glasflasche 0,33 l` → `Tripel: Glasflasche 0,33 l / (La Trappe)`
- `Warsteiner alkoholfrei: 0,33 l` → `Warsteiner: alkoholfrei, 0,33 l`
- `Rotwein: trocken, Glasflasche 0,75 l / (Quinta do Vesuvio)` → `Pombal do Vesuvio: trocken, Glasflasche 0,75 l / (Quinta do Vesuvio)`
- `Bananensaft: Tetra Pak 1 l / (Happy Day)` (Artikel: Bananennektar) → `Bananennektar: Tetra Pak 1 l / (Happy Day)`
- `Weißwein: zum Kochen` → `Weißwein: trocken`

## Nicht belegt / Sonderfälle
- Material des Gebindes nicht belegt: nur die Füllmenge (`Bud: 0,3 l`); nie mit einem GP mit Material zusammenführen.
- Bier mit zwei Gattungswörtern oder einer Gattung außerhalb der Liste: Prüfliste.

## Verwandte Regeln
- `regelwerk-gp-829-getraenke-merkmale` — Gebinde, vol-%, Jahrgang
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Marke
- `regelwerk-gp-91-angabe-nicht-belegt` — Kennzeichen
