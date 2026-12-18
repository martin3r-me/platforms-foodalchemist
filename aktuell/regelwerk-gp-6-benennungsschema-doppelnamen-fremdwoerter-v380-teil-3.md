---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Benennungsschema – Reihenfolge-Regeln, TK + Behandlung, Waren ohne Zustandswort
zweck: Legt die Reihenfolge von Verarbeitung, Zuschnitt, Zustand und Pflichtangabe im GP-Namen fest und nennt die Waren ohne Zustandswort.
---
# Regelwerk GP §6 — Benennungsschema, Doppelnamen & Fremdwörter (v3.10.0) — Teil 3

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf). Ausnahme getrocknete Tomate; TK + Behandlung wie §9; Essig und Honig ohne Zustandswort; Formwörter mit Maß im Feld Zuschnitt/Form.

> **Regelt:** Die Reihenfolge-Regeln zur Syntaxzeile aus Teil 1.

### Vollständige Syntax (ab v3.8.0 „Form vor Zustand“) (Fortsetzung 2)

- **Verarbeitung vor Zuschnitt:** `Möhre: gegart, Würfel 10 mm, frisch`. **Formwörter** (`Bund`, `Stange`, `halbiert`, `Würfel 10 mm`, `ganz`) gehören samt Maß ins Feld Zuschnitt/Form (`form`), nie in die Verarbeitung und nie in `pflichtangabe`: `Möhre: Bund, frisch`. Erlaubte Wörter und ihr Feld: `regelwerk-gp-93-wortliste-zuschnitt-verarbeitung`.
- **TK + Behandlung:** Ist die Ware tiefgekühlt UND behandelt (`geräuchert`, `gepökelt`, `luftgetrocknet`), steht die Behandlung im Feld Zustand, und `TK` steht im Namen direkt dahinter: `Forellenfilet: geräuchert, TK`, `Bacon: Scheiben, geräuchert, TK`. Das ist der einzige erlaubte Doppelzustand. Gleiche Regel in §9.
- **Zustandswörter:** immer `TK`, nie „tiefgekühlt“; immer `trocken`, nie „getrocknet“ (einzige Ausnahme: Tomate, `Tomate: getrocknet, konserviert, in Öl`). Nennt der Artikel keinen Zustand, folgt er der Lagerung: `regelwerk-gp-92-zustand-nach-lagerung`. Fehlt eine Pflichtangabe im Artikel: `regelwerk-gp-91-angabe-nicht-belegt`.
- **Portion und Pflichtangabe** stehen wie bisher hinter dem Zustand: `Blutwurst: im Ring, frisch, 800 g pro Stück`. `pro Stück` nur bei Stückware; Gebinde-Gewichte (Beutel, Packung, Dose) nie im Namen (§7.1).
- **Zustand ist Pflicht** (§9) — Ausnahme: **Getränke (WG 15), Öle und Essig (WG 11), Sirupe/Dicksäfte/Melasse, Honig**. Honig trägt statt des Zustands die Konsistenz `flüssig` oder `cremig`. Für Essig und Honig ist die Code-Anpassung beauftragt. Sirup = Sub-Kategorie WG 10.7 bzw. Hauptzutat endet auf sirup/dicksaft/melasse OHNE „in/mit/und/auf/an“; Obst in Sirup behält den Zustand (`Ananas: Scheiben, konserviert, in Sirup`). **Kaffee, Tee und Kakaopulver** (trockene Grundstoffe, WG 15) behalten `trocken`; `trocken` bei Wein/Gin ist Geschmack (Pflichtangabe), nicht Zustand.
- **Parser-Regel:** Trenner ist das erste `: ` (Doppelpunkt + Leerzeichen); Verhältnisse wie `2:1` (Gelierzucker: Hauptzutat `Gelierzucker`, Pflichtangabe `2:1`) bleiben Teil des Namens bzw. der Pflichtangabe.

## Beispiele (richtig)
- `Kartoffel: gegart, geschält, frisch`
- `Salami: Scheiben, luftgetrocknet`
- `Rotweinessig` · `Olivenöl: nativ extra` · `Ahornsirup` · `Akazienhonig: flüssig`

## Gegenbeispiele (falsch → richtig)
- `Forellenfilet: TK, geräuchert` → `Forellenfilet: geräuchert, TK`
- `Parmaschinken: luftgetrocknet, frisch` → `Parmaschinken: luftgetrocknet`
- `Möhre: tiefgekühlt, Würfel 10 mm` → `Möhre: Würfel 10 mm, TK`
- `Aprikose: getrocknet, trocken` → `Aprikose: trocken`
- `Rotweinessig: flüssig` → `Rotweinessig`

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — Teil 1: Syntaxzeile, Feldtabelle
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-2` — Teil 2: §6.2 Doppelnamen, §6.3 Fremdwörter, §6.4 Umlaute
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380-teil-2` — §9 Zustandswörter
- `regelwerk-gp-66-geschmackszutat-v380` — §6.6 Geschmackszutat
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380` — §7 Grammatur
- `regelwerk-gp-830-essig-oel` — Essig und Öl
- `regelwerk-gp-65-non-food-benennung-pflichtangaben` — §6.5 Non-Food (WG 16)
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-v380` — §3 Strukturbaum
