---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Zustand ohne Beleg – nach Lagerung
zweck: Legt fest, welches Zustandswort ein GP trägt, wenn der Lieferantenartikel den Zustand nicht nennt.
---
# Regelwerk GP §9.2 — Zustand ohne Beleg: nach Lagerung

> **Regelt:** Die Wahl des Zustandsworts (`frisch`, `TK`, `trocken`, `konserviert`, `gepökelt`, `geräuchert`, `luftgetrocknet`), wenn der Artikel nichts sagt. Stand v3.10.1, 15.11.2026 (Entscheide Dominique, Georg; R5/R8 14.11.; Dose, R9 15.11.2026).

## Warum
Außer bei Tiefkühlware nennt fast kein Artikel den Zustand.

## Regel
1. Nennt der Artikel den Zustand, gilt der Artikel.
2. Behandlungszustände gehen vor: `geräuchert`, `gepökelt`, `luftgetrocknet` ersetzen `frisch`, `trocken` und `konserviert`. Gebeizt gilt als `gepökelt`.
3. Es gibt keinen Doppelzustand. Einzige Ausnahme ist Behandlung plus Tiefkühlung: erst die Behandlung, dann `TK`.
4. `TK` steht nur mit Beleg im Artikel oder wenn der Lieferant ausschließlich Tiefkühlware liefert. Ein TK-Hinweis im Artikel erzwingt `TK`.
5. Sonst folgt der Zustand der Lagerung:
   - gekühlt gelagert → `frisch`;
   - ungekühlt haltbar und nicht trocken → `konserviert`;
   - `trocken` nur für rieselfähige, harte oder wasserarme Ware (Mehl, Reis, Nudeln, Zucker, Gewürze, Cornflakes, Puddingpulver).
6. Ohne Zustandswort bleiben: Getränke, Öle, Essig, Sirupe, Honig.
7. Ein Zustand nach Regel 5 gilt als „angenommen“: `regelwerk-gp-91-angabe-nicht-belegt`.
8. **Händler-Frischware ohne Zustand** (Tapenade, Brühe, Saucen, Brot, das der Händler frisch und TK führt): Regel 5 greift nicht, weil die Lagerung nicht belegt ist. Kein üblicher Wert, Kennzeichen „offen“ (`regelwerk-gp-91-angabe-nicht-belegt-teil-3`). Ausnahme: Der Artikel nennt Kühlung oder „frisch“, oder der Zustand folgt aus der Gattung (Regel 5, `trocken`): „angenommen“. Gebinde Dose: `konserviert` (`regelwerk-gp-91-angabe-nicht-belegt-teil-5`).
9. **Händler-Einheit und fehlendes „TK“ belegen nicht `frisch` oder `TK`** (Delta, Chefs Culinar). Der Artikel hängt nur an genau einem GP der Ware mit belegtem Zustand („angenommen“, Regel 91 N-G2), sonst bleibt er unverknüpft, Prüfliste. Ausnahmen: Delta-Fingerfood `TK` (`regelwerk-gp-91-angabe-nicht-belegt-teil-6`), Dose (Regel 8), `trocken` aus der Gattung (Regel 5).

## Beispiele (richtig)
- `Mayonnaise: konserviert, 80 % Fett / (Heinz)` (ungekühlt haltbar, nicht trocken)
- `Sour Cream: frisch / (Base Culinar)` (gekühlt)
- `Tofu: frisch` (gekühlt)
- `Aprikose: trocken`
- `Salami: Scheiben, luftgetrocknet`
- `Forellenfilet: geräuchert, TK`
- `Rotweinessig` · `Akazienhonig: flüssig`

## Gegenbeispiele (falsch → richtig)
- `Tafelsenf: trocken, verzehrfertig` → `Tafelsenf: konserviert / (Develey)`
- `Toastbrot: trocken` → `Toastbrot: frisch / (Harry)`
- `Tofu: trocken` → `Tofu: frisch`
- `Parmaschinken: luftgetrocknet, frisch` → `Parmaschinken: luftgetrocknet`
- `Dinkelvollkornbrot: frisch / (Puppe)` an einem Artikel mit TK-Hinweis → `Dinkelvollkornbrot: TK / (Puppe)`
- `Tapenade: Paprika, gegrillt, frisch` (Händlerartikel ohne Kühlhinweis) → ohne Zustand, „offen“ (Regel 8)
- Chefs-Artikel ohne „TK“ als `frisch` geführt → kein Zustand ableiten (Regel 9); Chefs „Spaghetti“ ohne Zustand, „offen“ → `Spaghetti: trocken` (Regel 5)

## Nicht belegt / Sonderfälle
- Wurst, Schinken, Speck: Welche Sorte welchen Zustand trägt, steht in `regelwerk-gp-821-wurst-schinken-zustand`. Bei Fleisch gibt es kein `trocken`.
- Fisch: Der Name ist der Fisch, `geräuchert` ist der Zustand: `regelwerk-gp-824-fisch-detail`.
- Getränke: `TK` und `frisch` bleiben sichtbar, wenn belegt (Eiswürfel, frisch gepresster Saft): `regelwerk-gp-829-getraenke-merkmale`.
- Gekochte Eier: ohne Lake `frisch`, in Lake `konserviert, in Lake`.

## Verwandte Regeln
- `regelwerk-gp-91-angabe-nicht-belegt` — Kennzeichen „angenommen“
- `regelwerk-gp-821-wurst-schinken-zustand` — Zustandstabelle Wurst und Schinken
- `regelwerk-gp-830-essig-oel` — Essig und Öl ohne Zustandswort
