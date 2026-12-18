---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Marken-Klammer – Hersteller, Eigenmarken, Kürzel, fehlende Marke
zweck: Legt fest, welcher Name in der Marken-Klammer steht und woher er kommt.
---
# Regelwerk GP §5.2 — Marken-Klammer: Hersteller, Eigenmarken, Kürzel, fehlende Marke

> **Regelt:** Inhalt und Quelle der Klammer `/ (Marke)` bei Rezepturware. Stand v3.10.1, 14.11.2026 (Entscheid Dominique: Fantasiename immer in der Marken-Klammer; Regelklärung 14.11.2026: Fantasiename ohne Marke, Werbewort → Teil 2).

## Regel
1. Die Marken-Klammer trägt nur Rezepturware: `regelwerk-gp-51-rezepturware-gattungsliste`.
2. In der Klammer steht zuerst der Hersteller bzw. die Dachmarke. Markenwechsel: die aktuelle Marke führt, die alte ins Synonymfeld (Oscar → Chef).
3. Fantasie- bzw. Produktname: Nennt der Artikel einen, steht er immer mit in der Marken-Klammer, nach Komma hinter der Marke: `/ (D'Arta, Mambonito)`, `Schaumzucker: trocken / (Haribo, Weiße Mäuse)`. Exakt aus dem Artikel, nie selbst gebildet; zusätzlich im Synonymfeld. Was die Ware beschreibt (Erdbeere, Vanille), steht hinter dem Doppelpunkt. Ohne belegte Marke, Werbewörter (Signature, Delikatess), Abkürzungen: `regelwerk-gp-52-marke-klammer-eigenmarken-teil-2`.
4. Quelle der Marke, in dieser Reihenfolge: a) wörtlich im Artikel (Bezeichnung, Marketingname, Feld Marke); b) Kurzname des Lieferanten, wenn er für diese Warenart selbst Hersteller ist (Rolle je Lieferant und Warenart); c) ein eindeutiges Kürzel, das der Lauf selbst auflöst („TVB“ = The Vegetarian Butcher). Sonst: keine Marke in der Klammer (Fantasiename: Teil 2), Kennzeichen `marke_offen`; ebenso bei mehrdeutigen Kürzeln.
5. Ein reiner Händlername steht nie in der Klammer: Chefs Culinar, Hanos, Handelshof, Delta Fleisch, Gilde, Edna.
6. Als Marke zählen diese Eigenmarken der Händler: Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie.
7. Lohnfertigung: In der Klammer steht der Hersteller, die Kundenlinie (Broich, Borussia) geht ins Synonymfeld; sie ist kein Fantasiename. Eine gleiche Zutatenliste ist kein Beleg für gleiche Ware.
8. Verschiedene Hersteller = verschiedene GPs.
9. Fehlt die Marke und hängen Artikel mehrerer Lieferanten am GP: zusammenlassen bei gleicher Bezeichnung und gleichem Stückgewicht (die Marke eines belegten Artikels gilt dann), sonst teilen; nie nur wegen des Gebindes.
10. Jede Klammer steht einzeln: `/ (Wanted) / (Bio)`, nie `(Wanted, Bio)`. Nur der Fantasiename teilt die Marken-Klammer (Regel 3). Reihenfolge: `regelwerk-gp-94-zusatz-klammern`.

## Beispiele (richtig)
- `Kartoffelkrokette: TK / (Aviko)`
- `Sour Cream: frisch / (Base Culinar)`
- `Salatmischung: Eisbergsalat, Möhre, frisch / (Kluth)`, Kluth ist Hersteller

## Gegenbeispiele (falsch → richtig)
- `/ (Mambonito)` oder `/ (D'Arta)` bei Artikel „D'Arta Mambonito“ → `/ (D'Arta, Mambonito)`
- `Weiße Mäuse: trocken / (Haribo)` → `Schaumzucker: trocken / (Haribo, Weiße Mäuse)`
- `/ (Heisters, vegan)` → `/ (Heisters) / (Vegan)`
- `Croissant: TK, 60 g pro Stück / (Edna)` → `Croissant: TK, 60 g pro Stück`, Kennzeichen `marke_offen`. Edna ist Händler, ihre Linie „Fix und fertig“ auch nicht.

## Nicht belegt / Sonderfälle
- `marke_offen` ist ein internes Kennzeichen, nie im Namen. Gleichnamige GPs mit `marke_offen` bleiben getrennt (Prüfliste).
- Ausnahmen von Regel 3: Kuvertüre/Schokolade nur Marke, nie Linie (Dulcey ins Synonymfeld); Getränke-Markenprodukt ohne Gattung bleibt Name (`Coca-Cola: Dose 0,33 l`); Kleineis `Eis: Cola, TK, 105 ml pro Stück / (Calippo)`.
- Wurst und die übrige Nein-Liste tragen nie eine Marke: `regelwerk-gp-51-rezepturware-gattungsliste-teil-2`.
- Getränke: Brauerei bzw. Weingut nach `regelwerk-gp-828-getraenke-namen`.

## Verwandte Regeln
- `regelwerk-gp-52-marke-klammer-eigenmarken-teil-2` — Fantasiename ohne Marke, Werbewort
- `regelwerk-gp-51-rezepturware-gattungsliste` — wer die Marke trägt
- `regelwerk-gp-832-wuerzsaucen-mischungen` — Lieferantenrolle
