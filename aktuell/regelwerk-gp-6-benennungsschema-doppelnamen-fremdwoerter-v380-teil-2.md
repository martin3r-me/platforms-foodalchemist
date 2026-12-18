---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Benennungsschema, Doppelnamen & Fremdwörter
zweck: Legt fest, dass es keine Doppelnamen gibt, wie Fremdwörter behandelt werden und dass im GP-Namen echte Umlaute und ß stehen.
---
# Regelwerk GP §6 — Benennungsschema, Doppelnamen & Fremdwörter (v3.10.0) — Teil 2

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Fantasiename auch in der Marken-Klammer; Doppelnamen abgeschafft; Fremdwörter an Namens- und Wortliste angeglichen; die Reihenfolge-Regeln stehen jetzt in Teil 3.

> **Regelt:** §6.2 Doppelnamen (es gibt keine), §6.3 Fremdwörter, §6.4 Umlaute und ß. Syntaxzeile und Feldtabelle: Teil 1. Reihenfolge-Regeln (TK + Behandlung, Waren ohne Zustandswort): Teil 3.

### §6.2 Doppelnamen

**Regel:** Es gibt keine Doppelnamen. Jede Ware hat genau einen führenden Namen; vor dem Doppelpunkt steht kein `/` und kein zweiter Name. Der zweite Name geht ins Synonymfeld (§14) und bleibt suchbar. Welcher Name führt, steht in der Namensliste in `regelwerk-gp-62-ein-name-je-ware`. Dort steht auch die Schreibweise: zusammengeschrieben ohne Bindestrich, Tierart vorn, Käse nur mit Sortenname. Ausnahmen gibt es nur aus einer bestätigten Liste; sie ist derzeit leer. Sorte, Farbe und Füllung im Namen sowie gestrichene Füllwörter: `regelwerk-gp-67-sorte-fuellung-fuellwoerter`.

**Gegenbeispiele (falsch → richtig):**
- `Garnelen / Shrimps: geschält, TK, 16/20` → `Garnele: roh, geschält, TK, 16/20`, Synonym Shrimp (`roh` oder `gekocht` ist Pflicht)
- `Auberginen / Melanzani: ganz, frisch / (vegan)` → `Aubergine: frisch`, Synonym Melanzani
- `Sahne / Rahm: frisch, 30 % / (vegetarisch)` → `Sahne: frisch, 30 % Fett`, Synonym Rahm
- `Koriander / Cilantro: frisch` → `Koriander: frisch`, Synonym Cilantro

### §6.3 Fremdwörter

- **Warenname:** Bei fremdsprachigen Namen und Fantasienamen der Lieferanten führt die deutsche Gattung; das Original geht ins Synonymfeld (`regelwerk-gp-62-ein-name-je-ware`); ein Fantasiename bei Markenware steht zusätzlich mit in der Marken-Klammer (`/ (Haribo, Weiße Mäuse)`). Beispiel: `Erbsensuppe: konserviert / (Unox)`, Synonym „Erwtensoep“. Falsch → richtig: `Tabasco: konserviert` → `Chilisauce: konserviert / (Tabasco)`.
- **Fachwort für den Zuschnitt:** nur Wörter der Wortliste (`regelwerk-gp-93-wortliste-zuschnitt-verarbeitung`), zum Beispiel `Brunoise`, `Julienne`. Keine Übersetzung in Klammern: Klammern stehen nur hinter dem Namen (Marke, Zusätze). Falsch: `Brunoise (Feinwürfel)`. Ein Fachwort, das nicht auf der Wortliste steht (`Concassée`, `Mirepoix`), geht auf die Prüfliste.

### §6.4 Schreibweise: echte Umlaute und ß

Im GP-Namen stehen echte Umlaute und ß (`Stück`, `Gemüse`, `Würfel`, `flüssig`, `Brötchen`, `weiß`), nicht `ae/oe/ue/ss`. Das gilt für alle Felder, die in den Namen wandern (Hauptzutat, Zustand, Verarbeitung, Form, Pflichtangabe wie `660 g pro Stück`, Zusatz) und für `sub_category`.

**Ausnahme:** Eigenname, Marke oder Fremdwort, wo `ae/oe/ue/ss` stehen (`Hoegaarden`, `Feuer`, `Quelle`, `Mousse`, `Baguette`). Im Zweifel entscheidet der Owner (§18).

„Umlaute auflösen“ (`ae/oe/ue/ss`) gilt **nur für Dateinamen und Slugs** (§15), nie für den GP-Namen.

**Lesen ist tolerant:** Matcher, Dublettenprüfung und Parser erkennen beide Schreibweisen als gleich; Bestandsnamen bleiben gültig.

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — Teil 1: Syntaxzeile, Feldtabelle, Trennzeichen
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-3` — Teil 3: Reihenfolge-Regeln
- `regelwerk-gp-61-singular-pflicht-produktnamen-v380-teil-2` — §6.1 Singular
- `regelwerk-gp-62-ein-name-je-ware` — §6.2 Namensliste, Schreibweise
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5+§10 Markenregel
- `regelwerk-gp-14-synonyme-logik` — §14 Synonymfeld
- `regelwerk-gp-15-dateiname-konvention-ordner-mapping` — §15 Dateinamen und Slugs
- `regelwerk-gp-1820-governance-merksaetze-v380` — §18 Owner
