---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Benennungsschema, Doppelnamen & Fremdwoerter
zweck: Legt die vollstaendige Syntax eines GP-Namens fest, inklusive Doppelnamen und Fremdwort-Behandlung.
---
# Regelwerk GP §6 — Benennungsschema, Doppelnamen & Fremdwörter (v3.8.0) — Teil 2

> **Regelt:** Aus welchen Slots ein GP-Name besteht, welche Trennzeichen gelten und wie Doppelnamen und Fremdwörter geschrieben werden.

### Vollständige Syntax (ab v3.8.0 „Form vor Zustand“) (Fortsetzung 2)

- **Verarbeitung vor Zuschnitt:** `Möhre: gegart, Würfel 10 mm, frisch`. **Formwörter** (`Bund`, `Stange`, `halbiert`, `Würfel 10 mm`, `ganz`) sind Feld `form` und stehen im Zuschnitt-Block, nie in `pflichtangabe` (`Möhre: ganz, Bund, frisch`).
- **TK + Behandlung:** Ist die Ware tiefgekühlt UND behandelt, steht die Behandlung im Verarbeitungs-Block (Feld `processing`), `TK` bleibt der Zustand am Ende: `Räucherlachs: geschnitten, geräuchert, TK`. Felder unverändert; nur der Renderer stellt um.
- **Portion und Pflichtangabe** stehen wie bisher hinter dem Zustand: `Blutwurst: im Ring, frisch, 800 g pro Stück`. `pro Stück` nur bei Stückware; Gebinde-Gewichte (Beutel, Packung, Dose) nie im Namen (§7.1).
- **Zustand ist Pflicht** (§9) — Ausnahme: **Getränke (WG 15), Öle/Essige (WG 11), Sirupe/Dicksäfte/Melasse** (Sirup = Sub-Kategorie WG 10.7/15.9 bzw. Hauptzutat endet auf sirup/dicksaft/melasse OHNE „in/mit/und/auf/an“; `Walnüsse in Sirup: konserviert, schwarz` behält den Zustand). **Kaffee, Tee und Kakaopulver** (trockene Grundstoffe, WG 15) behalten `trocken`; `trocken` bei Wein/Gin ist Geschmack (Pflichtangabe), nicht Zustand.
- **Parser-Regel:** Trenner ist das erste `: ` (Doppelpunkt + Leerzeichen); Verhältnisse wie `2:1` (Gelierzucker: Hauptzutat `Gelierzucker`, Pflichtangabe `2:1`) bleiben Teil des Namens bzw. der Pflichtangabe.

### §6.2 Doppelnamen

Wenn ein Produkt zwei gleichwertige gängige Namen hat → beide durch `/` getrennt, gängigerer zuerst:
```text
Garnelen / Shrimps: geschält, TK, 16/20
Auberginen / Melanzani: ganz, frisch / (vegan)
Sahne / Rahm: frisch, 30 % / (vegetarisch)
```

Maximal 2 Namen — weitere Synonyme ins YAML-Feld `synonyme` (siehe §14).

### §6.3 Fremdwörter

Fachbegriff bleibt, deutsche Übersetzung in Klammern:
```text
Brunoise (Feinwürfel) 2 mm
Julienne (Streifen) 3 mm
Concassée (Tomatenwürfel)
Mirepoix (Suppengemüse)
```

### §6.4 Schreibweise: echte Umlaute und ß

Im GP-Namen stehen echte Umlaute und ß (`Stück`, `Gemüse`, `Würfel`, `flüssig`, `Brötchen`, `weiß`), nicht `ae/oe/ue/ss`. Das gilt für alle Felder, die in den Namen wandern (Hauptzutat, Zustand, Verarbeitung, Form, Pflichtangabe wie `660 g pro Stück`, Zusatz) und für `sub_category`.

**Ausnahme:** Eigenname, Marke oder Fremdwort, wo `ae/oe/ue/ss` stehen (`Hoegaarden`, `Feuer`, `Quelle`, `Mousse`, `Baguette`). Im Zweifel entscheidet der Owner (§18).

„Umlaute auflösen“ (`ae/oe/ue/ss`) gilt **nur für Dateinamen und Slugs** (§15), nie für den GP-Namen.

**Lesen ist tolerant:** Matcher, Dublettenprüfung und Parser erkennen beide Schreibweisen als gleich; Bestandsnamen bleiben gültig.

## Verwandte Regeln
- `regelwerk-gp-61-singular-pflicht-produktnamen-v380` — §6.1 Singular-Pflicht
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5+§10 Markenregel (Marke nur als Ausnahme)
- `regelwerk-gp-66-geschmackszutat-v380` — §6.6 Geschmackszutat als erste Eigenschaft
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380` — §4+§9 Attribute & Pflicht-Vokabular
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380` — §7+§8 Grammatur & Pflichtangaben
- `regelwerk-gp-14-synonyme-logik` — §14 Synonyme-Logik
- `regelwerk-gp-65-non-food-benennung-pflichtangaben` — §6.5 Non-Food-Syntax (WG 16)
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-v380` — §3 Strukturbaum
