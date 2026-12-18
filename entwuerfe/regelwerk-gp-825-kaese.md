---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Käse: Name, Form, Reifung, geschützte Sorten, Milchart
zweck: Legt fest, wie Käse heißt, welche Form Pflicht ist und wann Reifung, Rohmilch und Milchart im Namen stehen.
---
# Regelwerk GP §8.25 — Käse: Name, Form, Reifung, geschützte Sorten, Milchart

> **Regelt:** Sortenname, Form, Reifestufe, Milchart, Stückgewicht und gestrichene Angaben bei Käse. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
Die Artikel belegen Festigkeit und Pasteurisierung fast nie; im Namen standen geratene Werte. Die Form fehlte meist.

## Regel
1. **Name** ist nur der Sortenname: `Gouda`, nicht „Goudakäse“.
2. **Geschützte Sorten** (Startliste unten): Der Sortenname im Artikel genügt als Beleg, auch ohne Siegel. Ware ohne Sortennamen heißt `Hartkäse`. „Parmesan“ ist Synonym von `Parmigiano Reggiano`.
3. Pecorino und Gorgonzola heißen je Untersorte (`Pecorino Romano`, `Pecorino Sardo`); gemischte GPs werden geteilt.
4. **Milchart** steht nur, wenn sie vom Üblichen der Sorte abweicht, dann im Namen: `Büffelmozzarella`, `Ziegenfrischkäse`. „Kuhmilch“ entfällt.
5. **Gestrichen:** Festigkeit (Schnittkäse, Weichkäse), „pasteurisiert“ und bloßes „gereift“. `Rohmilch` steht nur, wenn der Artikel es nennt.
6. **Reifung** steht nur als benannte Stufe der Sorte und nur mit Beleg, als erste Angabe. Startliste: Parmigiano Reggiano `12 Monate`, `24 Monate`, `36 Monate`; Gouda `jung`, `mittelalt`, `alt`.
7. **Form ist Pflicht**, aus dieser Liste: `am Stück` (auch Laib, Torte, Block), `Scheiben`, `gerieben` (auch geraspelt, gestiftelt), `gehobelt`, `Würfel`, `Rolle`, `Kugel`, `Mini`, `Perle`.
8. Nennt der Artikel keine Form, wird keine angenommen: Prüfliste, Grund `kaeseform_pflicht`.
9. **Mozzarella** trägt die Größenform `Kugel`, `Mini` oder `Perle`, kein Gramm. Gramm steht nur bei Burrata. Scheibenkäse trägt nie Gramm.
10. **Zustand:** `frisch` oder `TK`; geräucherter Käse `geräuchert`.
11. **Fett** steht hinter dem Zustand als `N % Fett i. Tr.`, exakt wie im Artikel.

## Startliste (13.11.2026, noch nicht einzeln bestätigt)
Geschützte Sorten: Parmigiano Reggiano, Grana Padano, Comté, Gruyère, Feta, Roquefort, Gorgonzola, Taleggio, Manchego, Brie de Meaux.

Was nicht auf der Liste steht, geht auf die Prüfliste. Das gilt auch für Reifestufen.

## Beispiele (richtig)
- `Gouda: mittelalt, Scheiben, frisch, 48 % Fett i. Tr.`
- `Emmentaler: am Stück, frisch`
- `Parmigiano Reggiano: 24 Monate, am Stück, frisch`
- `Grana Padano: gerieben, frisch`
- `Hartkäse: gehobelt, frisch`
- `Mozzarella: Kugel, frisch`
- `Büffelmozzarella: Mini, frisch`
- `Burrata: frisch, 125 g pro Stück`
- `Scamorza: am Stück, geräuchert`

## Gegenbeispiele (falsch → richtig)
- `Raclette: frisch, Schnittkäse, pasteurisiert` (Artikel: Scheiben) → `Raclette: Scheiben, frisch`
- `Emmentaler: gereift, frisch` (Artikel: „EMMENTAL BLOCK“) → `Emmentaler: am Stück, frisch`
- `Brie de Meaux: Torte` und `Brie de Meaux: Stück` → ein GP `Brie de Meaux: am Stück, frisch`
- `Grana Padano / Parmesan` mit „Grana Padano DOP“ und „Formaggio Riserva“ → teilen in `Grana Padano` und `Hartkäse`
- `Grana Padano: gereift, 16 Monate` → Prüfliste (Stufe nicht auf der Liste)
- `Feta: frisch, aus Schaf- und Ziegenmilch` (Artikel: Block) → `Feta: am Stück, frisch`
- `Edamer: Scheiben, frisch, 40 %` → `Edamer: Scheiben, frisch, 40 % Fett i. Tr.`
- `Burrata: TK, 125 g` → `Burrata: TK, 125 g pro Stück`

## Nicht belegt / Sonderfälle
- Reifung oder Rohmilch nicht belegt: ohne Angabe.
- Fett nicht belegt: siehe `regelwerk-gp-91-angabe-nicht-belegt`.

## Verwandte Regeln
- `regelwerk-gp-826-milch-sahne-butter-eier` — Fettwert exakt, Schreibweise
- `regelwerk-gp-62-ein-name-je-ware` — Synonymfeld
- `regelwerk-gp-827-ersatzprodukte` — vegane Käse-Alternativen
