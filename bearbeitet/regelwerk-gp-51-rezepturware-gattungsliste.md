---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Rezepturware – Gattungsliste, Teil 1 (trägt Marke)
zweck: Legt je Gattung fest, ob ein GP Rezepturware ist und deshalb die Marke in der Klammer trägt.
---
# Regelwerk GP §5.1 — Rezepturware: Gattungsliste (wer trägt die Marke)

> **Regelt:** Welche Ware als Rezepturware gilt und die Klammer `/ (Marke)` trägt. Teil 1: Regel und Ja-Liste. Teil 2: Nein-Liste. Teil 3: Ergänzungen und Grenzfälle. Stand v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf). Liste freigegeben.

## Warum
Rezepturware zweier Hersteller ist nie dieselbe Ware; „Rezeptur“ entscheidet sonst jeder anders.

## Regel
1. Ob ein GP Rezepturware ist, entscheidet allein die Gattungsliste (Teil 1 bis 3). Nicht die Zutatenliste, nicht die Warengruppe.
2. Rezepturware trägt die Marke als Klammer. Verschiedene Hersteller sind verschiedene GPs. Wie die Marke bestimmt wird: `regelwerk-gp-52-marke-klammer-eigenmarken`.
3. Ware der Nein-Liste trägt nie eine Marke, auch wenn der Artikel eine nennt.
4. Startregel für Ware ohne eigene Zeile: natur gegarte Pflanzenware, geschnitten, vorfrittiert oder reines Püree ohne Zusätze = nein. Paniert, fertig gegart geformt oder gefüllt, in Sauce, Paste mit Öl, Salz oder Säure laut Zutatenliste = ja. Roh geformte oder gefüllte Fleischware = nein (WG 04). Gegartes Fleisch, Geflügel, Fisch = ja (WG 13), auch nur mit Salz (Entscheid Dominique 14.11.2026).
5. Eine Zeile der Liste geht der Startregel vor: Eine Gemüsemischung trägt die Marke, obwohl sie nur geschnitten ist.
6. Getränke folgen der Getränkeregel: `regelwerk-gp-828-getraenke-namen`.

## Liste (Stand 14.11.2026)
Was nicht auf der Liste steht, geht auf die Prüfliste.

| Gattung | Marke |
|---|---|
| Paniertes, im Backteig, mehliert (auch Fleisch, Fisch); gegart Geformtes (Krokette, Rösti, Knödel); Gefülltes; Ware in Sauce | ja |
| Gnocchi, Spätzle, Knöpfle, Schupfnudeln | ja |
| Fertige Saucen, Fonds, Suppen, Brühen (auch Pulver, Paste, Konzentrat) | ja |
| Gewürzmischungen, Gewürzsalze, Curry; Würzpasten mit Zusätzen | ja |
| Desserts, Fertiggerichte, Salate | ja |
| Alle Mischungen (Gemüse, Salat, Pilze, Kräuter, Obst, Reis, Nüsse, Meeresfrüchte …) | ja |
| Belegte Backwaren; Brot und Backwaren mit Rezeptur | ja |
| Gefüllte Pasta | ja |
| Fleischersatz und übrige Ersatzprodukte (außer Einzelzutaten, siehe Teil 2) | ja |
| Feinkost- und Würzsaucen (Ketchup, Senf, Mayonnaise, Dressing, Teriyaki), außer der Würzmittel-Liste in Teil 2 | ja |
| Gewürzte Snacks; gesalzene oder gewürzte Nüsse | ja |
| Cerealien, Müsli, Cornflakes | ja |
| Konfitüre, Fruchtaufstrich | ja |
| Alle Molkerei-Zubereitungen (Fruchtjoghurt, Kräuterquark, Obazda, Rührei, Sour Cream) | ja |
| Süßwaren- und Eis-Markenartikel (Produktmarke, nicht Konzern) | ja |
| Margarine | ja |
| Aroma- und Barsirupe | ja |
| Tischfertig gewürzte Gemüsekonserven (Rahmspinat, Rotkohl im Glas) | ja |
| Kuvertüre, Schokolade | ja, nur die Marke, nie die Linie |

## Beispiele (richtig)
- `Kartoffelkrokette: TK / (Aviko)`
- `Gnocchi: frisch / (Rana)`
- `Margarine: frisch / (Rama)`
- `Hähnchenschnitzel: paniert, gegart, TK / (Vossko)`
- `Gemüsefond: konserviert, Konzentrat / (Knorr)`
- `Sauerkraut: gegart, konserviert / (Kühne)`

## Gegenbeispiele (falsch → richtig)
- `Hähnchenschnitzel: paniert, gegart, TK` ohne Klammer → mit Marke aus dem Artikel; ist keine belegt: Kennzeichen `marke_offen`.
- `Sour Cream: frisch` mit Artikeln dreier Hersteller → drei GPs, je eines pro Hersteller.
- `Erdnüsse: geröstet, gesalzen, trocken` → `Erdnüsse: geröstet, gesalzen, trocken / (Ültje)`

## Verwandte Regeln
- `regelwerk-gp-51-rezepturware-gattungsliste-teil-2` — Nein-Liste
- `regelwerk-gp-51-rezepturware-gattungsliste-teil-3` — Ergänzungen und Grenzfälle
- `regelwerk-gp-52-marke-klammer-eigenmarken` — was in der Klammer steht
- `regelwerk-gp-832-wuerzsaucen-mischungen` — Würzsaucen, Mischungen, gewürzte Konserven
