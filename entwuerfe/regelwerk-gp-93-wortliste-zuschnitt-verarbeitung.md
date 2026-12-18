---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Wortliste Zuschnitt und Verarbeitung
zweck: Legt die erlaubten Wörter für Verarbeitung und Zuschnitt/Form fest und bildet abweichende Schreibweisen darauf ab.
---
# Regelwerk GP §9.3 — Wortliste Zuschnitt und Verarbeitung

> **Regelt:** Welche Wörter in den Feldern Verarbeitung und Zuschnitt/Form stehen dürfen und wie Varianten abgebildet werden. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
Dasselbe stand als Würfel, gewürfelt und würfelig im Bestand, dazu in wechselnden Feldern. Dubletten sind nur erkennbar, wenn jedes Merkmal genau ein Wort und einen Platz hat.

## Regel
1. Die Wortliste ist geschlossen. In Verarbeitung und Zuschnitt/Form stehen nur Wörter der Liste.
2. Varianten werden nach der Tabelle „Abbildung“ ersetzt.
3. Jedes Wort hat ein festes Feld. Im Namen steht die Verarbeitung vor Zuschnitt/Form, beides vor dem Zustand.
4. Das Maß gehört zum Zuschnittwort, ohne Komma: `Würfel 10 mm`. Eine Spanne des Lieferanten wird übernommen.
5. Ein Wort, das einen Zustand meint, wird zum Zustand und steht nicht doppelt.

## Startliste (13.11.2026, noch nicht einzeln bestätigt)
Was nicht auf der Liste steht, geht auf die Prüfliste.

**Verarbeitung:** roh, gegart, gekocht (Garnelen, Eier), gebrüht, blanchiert, vorfrittiert, sous-vide, mariniert, gewürzt, paniert, fermentiert, eingelegt, pasteurisiert, heißgeräuchert, geröstet, gerebelt, gepufft, gefriergetrocknet, gemahlen, geschrotet, gerieben, gehobelt, geraspelt, gehackt, püriert, filetiert, geschält, entkernt, entsteint, belegt.

**Zuschnitt/Form:** ganz, halbiert, geviertelt, Würfel (mm), Stifte (mm), Scheiben (mm), Streifen (mm), Röschen (mm), geschnitten (Brot, Räucherfisch), Mittelstück, Ringe, Brunoise, Julienne, Filet, Bund, Stange, am Stück, Rolle, Kugel, Mini, Perle, Sticks, Portion, im Topf, im Ring, sortiert.

**Abbildung**

| Variante | wird zu |
|---|---|
| gewürfelt, würfelig | `Würfel` |
| in Scheiben, Aufschnitt, „geschnitten“ bei Wurst- und Käse-Aufschnitt | `Scheiben` |
| gestiftet | `Stifte` |
| vorgegart | `gegart` |
| Laib, Torte, Block bei Käse | `am Stück` |
| `10x10 mm` bei Gemüsewürfeln | `10 mm` |
| tiefgekühlt | Zustand `TK` |
| getrocknet | Zustand `trocken` |

## Beispiele (richtig)
- `Möhre: Würfel 10 mm, TK`
- `Blumenkohl: Röschen 15-35 mm, TK`
- `Kartoffel: gegart, geschält, frisch`
- `Salami: Scheiben, luftgetrocknet`
- `Blutwurst: im Ring, frisch, 800 g pro Stück`
- `Thymian: im Topf, frisch`

## Gegenbeispiele (falsch → richtig)
- `Paprika gelb: gewürfelt, TK` → `Paprika gelb: Würfel 10 mm, TK` (Maß angenommen)
- `Kartoffel: gegart, geschälte, frisch` → `Kartoffel: gegart, geschält, frisch`
- `Salami: geschnitten, luftgetrocknet` → `Salami: Scheiben, luftgetrocknet`
- `Hähnchenbrustfilet: vorgegart, TK` → `Hähnchenbrustfilet: gegart, TK`
- `Aprikose: getrocknet, trocken` → `Aprikose: trocken`
- `Brie de Meaux: Torte, frisch` → `Brie de Meaux: am Stück, frisch`

## Nicht belegt / Sonderfälle
- `ganz` und `roh`: nur unter den Bedingungen aus `regelwerk-gp-67-sorte-fuellung-fuellwoerter`.
- `Bund` trennt nicht bei Kräutern: Bund, lose und Schale sind dort ein GP. `im Topf` ist ein eigenes GP.
- Pulver, Granulat, Paste, Konzentrat bleiben, wie sie im GP stehen.
- Eigene feste Listen: Backgrad (`regelwerk-gp-836-backwaren-gewuerze-nuesse`), Trimm-Wörter bei Fleisch und Fisch (`regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht`), Käse-Form (`regelwerk-gp-825-kaese`).
- Fehlt das Maß: `regelwerk-gp-91-angabe-nicht-belegt`.

## Verwandte Regeln
- `regelwerk-gp-67-sorte-fuellung-fuellwoerter` — gestrichene Wörter
- `regelwerk-gp-833-gemuese-kartoffel-zuschnitt` — Zuschnittmaß Gemüse
