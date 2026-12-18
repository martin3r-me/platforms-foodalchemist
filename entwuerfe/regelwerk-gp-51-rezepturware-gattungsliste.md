---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Rezepturware – Gattungsliste, Teil 1 (trägt Marke)
zweck: Legt je Gattung fest, ob ein GP Rezepturware ist und deshalb die Marke in der Klammer trägt.
---
# Regelwerk GP §5.1 — Rezepturware: Gattungsliste (wer trägt die Marke)

> **Regelt:** Welche Ware als Rezepturware gilt und die Klammer `/ (Marke)` trägt. Teil 1: Regel und Ja-Liste. Teil 2: Nein-Liste. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
„Rezeptur aus mehreren Zutaten“ entscheidet jeder anders. Dieselbe Krokette stand mit Marke im Bestand, das panierte Schnitzel ohne. Rezepturware zweier Hersteller schmeckt verschieden und ist nie dieselbe Ware.

## Regel
1. Ob ein GP Rezepturware ist, entscheidet allein die Gattungsliste (Teil 1 und Teil 2). Nicht die Zutatenliste, nicht die Warengruppe.
2. Rezepturware trägt die Marke als Klammer. Verschiedene Hersteller sind verschiedene GPs. Wie die Marke bestimmt wird: `regelwerk-gp-52-marke-klammer-eigenmarken`.
3. Ware der Nein-Liste trägt nie eine Marke, auch wenn der Artikel eine nennt.
4. Startregel für Ware ohne eigene Zeile: natur gegart, geschnitten, püriert oder vorfrittiert = nein. Paniert, geformt, gefüllt oder in Sauce = ja.
5. Eine Zeile der Liste geht der Startregel vor. Beispiel: Eine Gemüsemischung trägt die Marke, obwohl sie nur geschnitten ist.
6. Getränke folgen der Getränkeregel: `regelwerk-gp-828-getraenke-namen`.

## Startliste (13.11.2026, noch nicht einzeln bestätigt)
Was nicht auf der Liste steht, geht auf die Prüfliste.

| Gattung | Marke |
|---|---|
| Paniertes (auch Fleisch und Fisch), Geformtes (Krokette, Rösti, Kloß), Gefülltes, Ware in Sauce | ja |
| Fertige Saucen, Fonds, Suppen, Brühen (auch Pulver, Paste, Konzentrat) | ja |
| Würzmischungen | ja |
| Desserts, Fertiggerichte, Salate | ja |
| Alle Gemüse- und Salatmischungen | ja |
| Belegte Backwaren; Brot und Backwaren mit Rezeptur | ja |
| Gefüllte Pasta | ja |
| Fleischersatz und übrige Ersatzprodukte (außer Einzelzutaten, siehe Teil 2) | ja |
| Feinkost- und Würzsaucen (Ketchup, Senf, Mayonnaise, Dressing, Teriyaki), außer der Würzmittel-Liste in Teil 2 | ja |
| Gewürzte Snacks; gesalzene oder gewürzte Nüsse | ja |
| Cerealien, Müsli, Cornflakes | ja |
| Konfitüre, Fruchtaufstrich | ja |
| Alle Molkerei-Zubereitungen (Fruchtjoghurt, Kräuterquark, Obazda, Rührei, Sour Cream) | ja |
| Süßwaren- und Eis-Markenartikel | ja |
| Aroma- und Barsirupe | ja |
| Tischfertig gewürzte Gemüsekonserven (Rahmspinat, Rotkohl im Glas) | ja |
| Kuvertüre, Schokolade | ja, nur die Marke, nie die Linie |

## Beispiele (richtig)
- `Kartoffelkrokette: TK / (Aviko)`
- `Hähnchenschnitzel: paniert, gegart, TK / (Vossko)`
- `Gemüsefond: konserviert, Konzentrat / (Knorr)`
- `Salatmischung: Eisbergsalat, Möhre, Radieschen, frisch / (Kluth)`
- `Sauerkraut: gegart, konserviert / (Kühne)`
- `Ketchup: konserviert / (Heinz)`
- `Sour Cream: frisch / (Base Culinar)`

## Gegenbeispiele (falsch → richtig)
- `Hähnchenschnitzel: paniert, gegart, TK` ohne Klammer → mit Marke aus dem Artikel; ist keine belegt: Kennzeichen `marke_offen`.
- `Sour Cream: frisch` mit Artikeln dreier Hersteller → drei GPs, je eines pro Hersteller.
- `Erdnüsse: geröstet, gesalzen, trocken` → `Erdnüsse: geröstet, gesalzen, trocken / (Ültje)`
- `Sauerkraut: gegart, verzehrfertig, konserviert` → `Sauerkraut: gegart, konserviert / (Kühne)`

## Verwandte Regeln
- `regelwerk-gp-51-rezepturware-gattungsliste-teil-2` — Nein-Liste und Grenzfälle
- `regelwerk-gp-52-marke-klammer-eigenmarken` — was in der Klammer steht
- `regelwerk-gp-832-wuerzsaucen-mischungen` — Würzsaucen, Mischungen, gewürzte Konserven
- `regelwerk-gp-827-ersatzprodukte` — Ersatzprodukte
