---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Fleisch: Trimm, Zuschnitt, Form, Gewicht (Teil 1)
zweck: Legt fest, welche Wörter für Knochen, Haut und Parieren gelten, wann ein Zuschnittmaß Pflicht ist und wie Form und Gewicht bei Fleisch im Namen stehen.
---
# Regelwerk GP §8.23 — Fleisch: Trimm, Zuschnitt, Form, Gewicht (Teil 1 von 4)

> **Regelt:** `ganz`, Trimm-Wörter, Zuschnittmaß, `Scheiben`, `im Ring`, Kaliber und Gewicht bei Fleisch, Geflügel und Wurst. Stand v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf). Liste freigegeben. Entscheid Dominique 14.11.2026: Trimm (R3).

## Warum
„Jedes Gewicht trennt“ ließ Kilo-Teilstücke je Artikel zerfallen.

## Regel
1. **`ganz`** nur beim ganzen Tier, nie beim Teilstück. Das zerlegte ganze Tier heißt `zerteilt`.
2. **Trimm-Wörter** kommen nur aus der Liste unten und stehen vor dem Zustand.
3. Ein Trimm-Wort steht nur, wenn der Artikel es belegt. Jede belegte Angabe trennt, auch bei ungleich genauer Beschreibung; fehlt sie, wird sie nie übernommen (Teil 4).
4. **Zuschnittmaß ist Pflicht** bei geschnittenem Fleisch (Gulasch, Geschnetzeltes, Würfel, Streifen): `20x20 mm`, vor dem Zustand. Nicht bei Würfeln und Streifen aus Wurst, Schinken, Speck (`regelwerk-gp-821-wurst-schinken-zustand-teil-2`).
5. Fehlt das Maß: nichts annehmen, Prüfliste, Grund `zuschnittmass_pflicht`.
6. **Scheiben** heißen immer `Scheiben`. Weitere Zuschnittwörter, wenn belegt: `gesägt` (Knochen), `Butterfly`.
7. **`im Ring`** ist als Form erlaubt. Das Kaliber der Wurst steht nie im Namen (nicht `Salami: …, Kaliber 60`).
8. **Gewicht bei Fleisch und Geflügel:** GP-Merkmal nur unter 1 kg je Stück (untere Grenze der Spanne unter 1000 g), dann exakt als `x g pro Stück`, Spanne bleibt Spanne. Verschiedene Sortierungen sind zwei GPs; nichts runden.
9. Ab 1 kg je Stück und bei „ca.“-Kilogewichten („ca. 3–6 kg“, „3/4 lbs“) bleibt das Gewicht am Artikel und trennt nicht.
10. Offenes Mindestgewicht unter 1 kg: `ab 800 g pro Stück`.
11. **Wurst und geformte Ware** sind hergestellte Stückware: Jedes Stückgewicht trennt (`regelwerk-gp-75-stueckgewicht-portionspackung`).

## Trimm-Liste (Stand 14.11.2026)
`mit Knochen`, `ohne Knochen`, `mit Schwarte`, `ohne Schwarte`, `mit Haut`, `ohne Haut`, `pariert`, `mit Silberhaut`, `mit Deckel`, `ohne Deckel`, `mit Kette`, `ohne Kette`, `mit Kopf`, `ohne Kopf`, `mit Innenfilet`, `ohne Innenfilet`, `ohne Rücken`.

| Im Artikel | wird zu |
|---|---|
| schier, entsehnt, ohne Silberhaut | `pariert` |
| ausgelöst, entbeint, Knochen gezogen | `ohne Knochen` |
| enthäutet, Haut abgezogen | `ohne Haut` |
| Gastroschnitt, küchenfertig | bleibt am Artikel |
| „gezogen“ allein, gespritzt, Baby | Prüfliste |

## Beispiele (richtig)
- `Hähnchen: ganz, frisch` (Artikel: 1200 g)
- `Stubenküken: ganz, frisch, 400-500 g pro Stück`
- `Rinderhüfte: ohne Deckel, frisch` (Artikel: ca. 3–6 kg)
- `Rindergulasch: 20x20 mm, TK`
- `Markknochen: gesägt, TK`
- `Blutwurst: im Ring, frisch, 800 g pro Stück`

## Gegenbeispiele (falsch → richtig)
- `Hähnchen: ganz, frisch, 1200 g pro Stück` → `Hähnchen: ganz, frisch`
- `Rinderhüfte: frisch`, geteilt nach „3–4 kg“ und „4–6 kg“ → falsch, ein GP
- `Rinderfilet: schier, frisch` → `Rinderfilet: pariert, frisch`
- `Rindergulasch: geschnitten, frisch` (Artikel ohne Maß) → Prüfliste, Grund `zuschnittmass_pflicht`

## Nicht belegt / Sonderfälle
- Gewicht nicht belegt: genau ein GP derselben Ware mit Gewicht → Artikel hängt dort („angenommen“); mehrere: eigenes GP ohne Gewicht, „offen“, Prüfliste (`regelwerk-gp-91-angabe-nicht-belegt`).
- Trimm nicht belegt: ohne Angabe, keine Prüfliste, kein „angenommen“.
- Steaks: `regelwerk-gp-822-fleisch-teilstueck-namen`.

## Verwandte Regeln
- `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht-teil-2` — Herkunft, Dry Aged, Marinade
- `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht-teil-3` — Geformtes, Gegartes
- `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht-teil-4` — Gyros, Gegartes, Trimm
