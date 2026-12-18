---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Würzsaucen, Würzmittel, Gemüse- und Salatmischungen, gewürzte Konserven
zweck: Legt fest, wo Würzsaucen und gewürzte Konserven liegen, welche Würzmittel keine Marke tragen, wie Mischungen heißen.
---
# Regelwerk GP §8.32 — Würzsaucen, Würzmittel, Gemüse- und Salatmischungen, gewürzte Konserven

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Fantasiename, Lieferantenrollen; R5: 14.11. spät.

## Regel
1. **Kalte Saucen.** Kalte Würz- und Feinkostsaucen (Mayonnaise, Ketchup, Senf, Dressing, Remoulade, Teriyaki, Grillsaucen) liegen in Warengruppe 10 (Würzmittel). In den Untergruppen 13.3 und 13.4 bleiben warme Saucen, Fonds und Suppen, auch als Pulver und Konzentrat. Pesto, Chutney, Dip, Marinade: `regelwerk-gp-832-wuerzsaucen-mischungen-teil-2`.
2. **Würzmittel ohne Marke** (geschlossene Liste): Sojasauce, Fischsauce, Worcestersauce, Mirin, Tomatenmark, Tahini, Miso, Sambal Oelek. Artikel aller Hersteller hängen am selben GP.
3. **Alles andere** ist Rezepturware mit Marke. Ein Markenname ist nie die Gattung: Tabasco heißt `Chilisauce` mit `(Tabasco)`.
4. **Fremdsprachige und Fantasienamen.** Der Name ist die deutsche Gattung; der Originalname kommt ins Synonymfeld. Ein Fantasiename steht zusätzlich mit in der Marken-Klammer (`/ (Marke, Fantasiename)`, `regelwerk-gp-52-marke-klammer-eigenmarken`). Lässt sich keine Gattung zuordnen: Prüfliste.
5. **Mischungen.** Alle Gemüse- und Salatmischungen tragen die Marke. Name `Gemüsemischung` oder `Salatmischung`, dahinter bis zu 4 Zutaten (Singular, in der Reihenfolge der Zutatenliste), dann der Zustand. Ist die Zutatenliste unbekannt: ohne Bestandteile, Fantasiename in der Klammer (`Gemüsemischung / (Spieltag)`), „offen“ (`regelwerk-gp-91-angabe-nicht-belegt-teil-3`).
6. **Gewürzte Konserven.** Tischfertig gewürztes Gemüse oder Gemüse mit Sauce ist Rezepturware mit Marke in Warengruppe 13 (Convenience). Gemüse nur in Lake, Essig oder Salz bleibt bei Gemüse, ohne Marke.
7. **Hersteller oder Händler.** Die Rolle gilt je Lieferant und Warenart. Kluth ist Hersteller nur für eigene Schnitt- und Salatmischungen; bei aller anderen Ware (auch Feinkost) bleibt die Marke offen: `marke_offen`, Prüfliste. NENI ist Hersteller. Bergischländer und Edna sind Händler: keine Klammer.
8. **Eigenmarken.** Als Marke zählen Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie. Ein reiner Händlername steht nie in der Klammer.

## Beispiele (richtig)
- `Ketchup: konserviert / (Heinz)` in Warengruppe 10
- `Sojasauce: dunkel, konserviert`
- `Chilisauce: konserviert / (Tabasco)`
- `Erbsensuppe: konserviert / (Unox)`, Synonym „Erwtensoep“
- `Salatmischung: Eisbergsalat, Möhre, Radieschen, frisch / (Kluth)`
- `Rahmspinat: TK / (Iglo)` in Warengruppe 13
- `Sauerkraut: konserviert` bei Gemüse

## Gegenbeispiele (falsch → richtig)
- `Mayonnaise: konserviert / (Heinz)` in 13.3 → gleiches GP in Warengruppe 10
- `Sojasauce: konserviert, dunkel / (Kikkoman)` → `Sojasauce: dunkel, konserviert`
- `Tabasco: konserviert` → `Chilisauce: konserviert / (Tabasco)`
- `Salatmix: frisch, mit Eisberg, Möhren und Radieschen` → `Salatmischung: Eisbergsalat, Möhre, Radieschen, frisch / (Kluth)`
- `Sauerkraut: gegart, verzehrfertig, konserviert / (Kühne)` → `Sauerkraut: gegart, konserviert / (Kühne)` in Warengruppe 13
- `Bohnensalat: frisch / (Kluth)` (wortgleich bei anderem Lieferanten: Fremdware) → `Bohnensalat: frisch`, Marke offen
- `Waco Taco: trocken, Topping` → keine Gattung zuordenbar: Prüfliste

## Nicht belegt / Sonderfälle
- Rezepturware ohne belegte Marke: siehe `regelwerk-gp-52-marke-klammer-eigenmarken`.
- Feste Einwort-Namen wie `Kaisergemüse` oder `Suppengemüse` bleiben der Name und tragen ebenfalls die Marke.

## Verwandte Regeln
- `regelwerk-gp-51-rezepturware-gattungsliste` — Rezepturware
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Marke offen
- `regelwerk-gp-316-heimat-tabelle`
- `regelwerk-gp-830-essig-oel` — Balsamico-Creme
