---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Getränke: Name, Gattung, Marke, Teilen und Zusammenführen
zweck: Legt fest, wie ein Getränke-GP heißt und wann geteilt oder zusammengeführt wird.
---
# Regelwerk GP §8.28 — Getränke: Name, Gattung, Marke, Teilen und Zusammenführen

> **Stand:** v3.10.1, 20.11.2026 (Entscheid Dominique 14.11.; R1 letzter Satz 20.11.). Bier-Gattungen, Wasser, Kochgetränk: Teil 2. Regelklärung: Teil 3.

## Regel
1. **Schlüssel.** Ein Getränke-GP = Marke + Produkt + Gebinde + Füllmenge, über alle Lieferanten. Weicht ein Teil ab, wird geteilt; stimmen alle überein, wird zusammengeführt. Automatisch. Artikel inaktiver Lieferanten zählen nicht. Eine fehlende Angabe ist keine Abweichung (siehe unten). Außerhalb WG 15 trennt die Pflichtangabe nicht (Ausnahme ab Deploy: `regelwerk-gp-gp-key-unvollstaendiger-schluessel`).
2. **Marke.** Gattungsname + Hersteller: Marke in die Klammer. Markenprodukt ohne Gattungsnamen (`Coca-Cola`, `Aperol`): Die Marke ist der Name, keine Klammer. Wasser: Teil 2.
3. **Bier.** „Bier“ ist keine Gattung und nie der Name. Nennt der Artikel Brauerei + genau ein Gattungswort der Startliste (Teil 2): `Gattung: … / (Brauerei)`. Synonyme werden zum Listenwort. In der Klammer steht die Brauerei, dazu ein Fantasiename aus dem Artikel (Teil 2, Regel 2). Bier mit Fantasienamen ohne Gattungswort (`La Trappe Isid'or`, `Delirium Red`) behält ihn als Namen. Bier ohne Gattungswort und ohne Fantasienamen: Teil 2, Regel 1, und Teil 3.
4. **Wein.** `Rebsorte [Herkunft]: Geschmack, Gebinde / (Weingut)`. Eine Cuvée heißt nach ihrem Cuvée-Namen. Die Farbe ist keine Pflichtangabe.
5. **Alkoholfrei.** `alkoholfrei` ist die erste Angabe hinter dem Doppelpunkt, nie Teil des Namens, und trennt immer. Beleg: Der Artikel nennt „alkoholfrei“ oder höchstens 0,5 vol-%. „0,0“ nur, wenn der Artikel es nennt.
6. **Saft.** Der Name folgt der Verkehrsbezeichnung: Saft, Nektar, Schorle und Fruchtsaftgetränk sind verschiedene Waren. `Direktsaft`, `naturtrüb` und die Farbe (rot, weiß) trennen, wenn der Artikel sie nennt.
7. **Kochgetränk.** Wein, Bier und Spirituosen für die Küche sind ein generisches GP ohne Marke und ohne Gebinde in Untergruppe 10.2 (Würzmittel), mit Alkoholgehalt (`40 vol-%`), wenn belegt. „zum Kochen“ steht nie im Namen. Erkennen: Teil 2. Vergällte Kochware (mit Salz oder Pfeffer versetzt) ist ein eigenes GP. Markenware für die Bar bleibt Marken-GP in Warengruppe 15 (Getränke).

## Beispiele (richtig)
- `Pils: 4,9 vol-%, Glasflasche 0,33 l / (Jever)`
- `Pinot Grigio: trocken, Glasflasche 0,75 l / (Bolla)`
- `Apfelsaft: Direktsaft, naturtrüb, Glasflasche 0,2 l / (Vaihinger)`
- Kochgetränke: `Rum: 40 vol-%`, `Weißwein: trocken`

## Gegenbeispiele (falsch → richtig)
- `Bier: flüssig, 5 vol-%` (Leeuw Pils 20 l und Bud 30 cl) → teilen: `Pils: Fass 20 l / (Leeuw)` und `Bud: 0,3 l`
- `Warsteiner alkoholfrei: 0,33 l` → `Warsteiner: alkoholfrei, 0,33 l`
- `Rotwein: trocken, Glasflasche 0,75 l / (Quinta do Vesuvio)` → `Pombal do Vesuvio: trocken, Glasflasche 0,75 l / (Quinta do Vesuvio)`
- `Coca-Cola: 0,5 l` (Artikel ohne Material) neben `Coca-Cola: PET-Flasche 0,5 l` als einzigem GP mit Material → ein GP `Coca-Cola: PET-Flasche 0,5 l`

## Nicht belegt / Sonderfälle
- Material nicht belegt: Gibt es genau ein GP mit gleichem Namen und gleicher Füllmenge, das ein Material nennt, hängt der Artikel dort („angenommen“). Bei mehreren (Glas und PET): eigenes GP nur mit Füllmenge (`Coca-Cola: 0,5 l`), „offen“, Prüfliste. Bei keinem: nur die Füllmenge (`Bud: 0,3 l`), „offen“.
- vol-% nicht belegt: gleiche Regel; ein unbelegter Wert wird nie geschrieben.
- Bier mit einer Gattung außerhalb der Liste: Prüfliste.

## Verwandte Regeln
- `regelwerk-gp-828-getraenke-namen-teil-2` — Bier-Gattungen, Wasser, Kochgetränk
- `regelwerk-gp-828-getraenke-namen-teil-3` — Bier anhängen, Kaffee, Wasser
- `regelwerk-gp-829-getraenke-merkmale` — Gebinde, vol-%, Jahrgang
- `regelwerk-gp-91-angabe-nicht-belegt` — Kennzeichen
