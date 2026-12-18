---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Fantasiename ohne belegte Marke, Linie gegen Werbewort, Schreibweise
zweck: Legt fest, was mit einem Fantasienamen geschieht, wenn die Marke nicht belegt ist, woran ein Fantasiename von einem Werbewort zu unterscheiden ist und wie er geschrieben wird.
---
# Regelwerk GP §5.2 Teil 2 — Fantasiename ohne Marke, Linie gegen Werbewort

> **Regelt:** Sonderfälle zu Regel 3 in `regelwerk-gp-52-marke-klammer-eigenmarken`. Stand v3.10.1, 14.11.2026; Entscheid Dominique 14.11.2026 (Regel 6, Nümbrechter Original); Regelklärung 14.11.2026 (Regeln 1–5, 7, 8).

## Warum
Bei `marke_offen` fiel der Fantasiename aus dem Namen; zwei Produkte hießen gleich.

## Regel
**Fantasiename ohne belegte Marke**
1. Nennt der Artikel einen Fantasie- bzw. Produktnamen, aber keine Marke: Die Klammer trägt nur den Fantasienamen, `/ (Crema Piccante)`. Das Kennzeichen `marke_offen` bleibt gesetzt; ist die Marke später belegt, steht sie davor: `/ (Marke, Crema Piccante)`.
2. Schreibweise wie auf Etikett oder Artikel, auch bei Tippfehlern. Eine Abkürzung („No Cr.Chicken Burg.“) wird nur aufgelöst, wenn der Produktpass den vollen Namen nennt; sonst bleibt sie wie im Artikel und das GP geht auf die Prüfliste. Ein Anwendungswort im Fantasienamen bleibt exakt mit in der Klammer: `/ (Marke, Pro Crema 100 kalt)`.

**Fantasiename, Linie, Werbewort**
3. Fantasiename ist ein Name, der ein bestimmtes Produkt bezeichnet: Weiße Mäuse, Smacks, Klassik (Dr. Oetker Puddingpulver), Mambonito. Er steht in der Klammer, nur bei Ware mit Marke: Ungefüllte Pasta hat keine, „Gran Duro“ steht nur im Synonymfeld.
4. Werbewörter, die viele Produkte quer schmücken, sind kein Fantasiename und entfallen: Signature, Delikatess, Deluxe, Premium, Extra, „Original“ allein. Zweifel: Prüfliste. Bohnen „Delikatess“ = Sortierung `fein` (`regelwerk-gp-833-gemuese-kartoffel-zuschnitt-teil-2`).
5. Eine Kundenlinie (Name eines Kunden oder Vereins wie Broich, Borussia; Regel 7 im Hauptdossier) ist kein Fantasiename: Synonymfeld, nie Klammer.
6. „Nümbrechter Original“ ist als Ganzes ein Fantasiename: `/ (Hersteller, Nümbrechter Original)`; ohne belegten Hersteller `/ (Nümbrechter Original)` mit `marke_offen` (Regel 1).
7. Ein Wort, das die Ware beschreibt (Sorte, Geschmack, Stil), ist kein Fantasiename; es steht hinter dem Doppelpunkt (`regelwerk-gp-838-fertiggerichte-feinkost-teil-3`).

**Händler-Produktname ohne Marke**
8. Gleiche Zutaten wie ein Markenartikel sind kein Markenbeleg (Hauptdossier Regel 7). Händlerware ohne Marke im Artikel (Hanos „Schokoladenmousse“ mit den Zutaten von Debic) bekommt ein eigenes GP mit `marke_offen`. Eine Marke nur aus dem Necta-Namen ist nicht belegt (`regelwerk-gp-91-angabe-nicht-belegt-teil-3`).

## Beispiele (richtig)
- `… / (Crema Piccante)`, `marke_offen` (Händlerartikel ohne Hersteller)
- `Cerealien: trocken / (Kellogg's, Smacks)`
- `Puddingpulver: Vanille, trocken / (Dr. Oetker, Klassik)`

## Gegenbeispiele (falsch → richtig)
- Fantasiename „Crema Piccante“ nur im Synonymfeld, Name ohne Klammer → `… / (Crema Piccante)`
- `/ (Chef, Signature)` → `/ (Chef)`, „Signature“ ist Werbewort
- `/ (Knorr, Delikatess)` → `/ (Knorr)`
- `/ (Kluth, Borussia)` → `/ (Kluth)`, „Borussia“ ins Synonymfeld
- `/ (Nümbrechter)` mit „Original“ als Werbewort gestrichen → `/ (Nümbrechter Original)`
- `/ (The Vegetarian Butcher, No Chicken Burger)` ohne Produktpass-Beleg → `/ (The Vegetarian Butcher, No Cr.Chicken Burg.)` wie im Artikel, Prüfliste
- `Spaghetti: trocken / (Gran Duro)` → `Spaghetti: trocken`, „Gran Duro“ ins Synonymfeld
- Hanos „Schokoladenmousse“ an `Mousse: Schokolade, frisch / (Debic)` → eigenes GP `Mousse: Schokolade, frisch`, `marke_offen`

## Verwandte Regeln
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Hauptregel Marken-Klammer
- `regelwerk-gp-838-fertiggerichte-feinkost-teil-2` — Lieferantenrollen
- `regelwerk-gp-95-zusammenfuehren-gestoppt` — gleiche Marke, andere Rezeptur
