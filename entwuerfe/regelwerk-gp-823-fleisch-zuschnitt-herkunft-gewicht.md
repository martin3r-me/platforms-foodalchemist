---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Fleisch: Trimm, Zuschnitt, Form, Gewicht (Teil 1)
zweck: Legt fest, welche Wörter für Knochen, Haut und Parieren gelten, wann ein Zuschnittmaß Pflicht ist und wie Form und Gewicht bei Fleisch im Namen stehen.
---
# Regelwerk GP §8.23 — Fleisch: Trimm, Zuschnitt, Form, Gewicht (Teil 1 von 2)

> **Regelt:** `ganz`, Trimm-Wörter, Zuschnittmaß, `Scheiben`, `im Ring`, Kaliber und Gewichtssortierung bei Fleisch, Geflügel und Wurst. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
„ganz“ stand an Teilstücken, die nie zerteilt waren. Parierwörter standen im Artikel, aber nicht im Namen. Verschiedene Gewichte hingen am selben GP. So ist die Kalkulation falsch.

## Regel
1. **`ganz`** steht nur beim ganzen Tier (`Hähnchen: ganz, frisch`). Ein Teilstück trägt nie `ganz`.
2. **Trimm-Wörter** kommen nur aus dieser festen Liste: `mit Knochen`, `ohne Knochen`, `mit Schwarte`, `mit Haut`, `ohne Haut`, `pariert`. Sie stehen vor dem Zustand.
3. Ein Trimm-Wort steht nur im Namen, wenn der Artikel es belegt. Nicht belegt heißt: ohne Angabe. Belegte Unterschiede trennen: mit und ohne Knochen sind zwei GPs.
4. **Zuschnittmaß ist Pflicht** bei geschnittenem Fleisch wie Gulasch, Geschnetzeltem, Würfeln und Streifen. Schreibweise: `20x20 mm`, vor dem Zustand.
5. Fehlt das Maß im Artikel, wird kein Wert angenommen. Das GP geht auf die Prüfliste, Grund `zuschnittmass_pflicht`.
6. **Scheiben** heißen immer `Scheiben`. Nicht „geschnitten“, „in Scheiben“ oder „Aufschnitt“.
7. **`im Ring`** ist als Form erlaubt. Das Kaliber (Durchmesser der Wurst) steht nie im Namen, es bleibt am Artikel.
8. **Gewicht.** Jede im Artikel belegte Gewichtssortierung ist GP-Merkmal. Sie steht exakt wie im Artikel als `x g pro Stück`, eine Spanne bleibt Spanne (`180-220 g pro Stück`).
9. Zwei verschiedene Sortierungen sind zwei GPs. Es wird nicht gerundet. Eine Toleranz von 10 % gibt es nicht.

## Beispiele (richtig)
- `Hähnchen: ganz, frisch, 1200 g pro Stück`
- `Roastbeef: ohne Knochen, frisch`
- `Schweinebauch: mit Schwarte, frisch`
- `Rinderfilet: pariert, frisch`
- `Hähnchenbrustfilet: ohne Haut, frisch, 180-220 g pro Stück`
- `Rindergulasch: 20x20 mm, TK`
- `Kochschinken: Scheiben, gepökelt`
- `Blutwurst: im Ring, frisch, 800 g pro Stück`
- `Rostbratwurst: gebrüht, frisch, 25 g pro Stück`

## Gegenbeispiele (falsch → richtig)
- `Roastbeef: ganz, frisch` → `Roastbeef: frisch`
- `Roastbeef: frisch` mit Artikeln „mit Knochen“ und „ohne Knochen“ → teilen: `Roastbeef: mit Knochen, frisch` und `Roastbeef: ohne Knochen, frisch`
- `Rindergulasch: geschnitten, frisch` (Artikel ohne Maß) → Prüfliste, Grund `zuschnittmass_pflicht`
- `Kassler: Aufschnitt, geräuchert` → `Kassler: Scheiben, geräuchert`
- `Salami: Scheiben, luftgetrocknet, Kaliber 60` → `Salami: Scheiben, luftgetrocknet`
- `Rostbratwurst: gebrüht, frisch` mit Artikeln zu 22 g, 25 g und 30 g → drei GPs, je mit `x g pro Stück`
- `Hähnchenbrustfilet: frisch, 200 g pro Stück` (Artikel: „180-220 g“) → `Hähnchenbrustfilet: frisch, 180-220 g pro Stück`

## Nicht belegt / Sonderfälle
- Gewicht nicht belegt: ohne Gewicht. Das GP wird nicht mit einem GP zusammengeführt, das ein Gewicht trägt.
- Trimm nicht belegt: ohne Angabe, keine Prüfliste.

## Verwandte Regeln
- `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht-teil-2` — Herkunft, Dry Aged, Marinade, panierte Ware
- `regelwerk-gp-75-stueckgewicht-portionspackung` — Stückgewicht exakt, für alle Warengruppen
- `regelwerk-gp-93-wortliste-zuschnitt-verarbeitung` — erlaubte Wörter für Zuschnitt
- `regelwerk-gp-91-angabe-nicht-belegt` — Prüfliste und übliche Werte
- `regelwerk-gp-821-wurst-schinken-zustand` — Zustand, gebrüht/roh
