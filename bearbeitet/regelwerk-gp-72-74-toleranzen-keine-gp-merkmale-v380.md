---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Toleranzen bei Gewicht und Zuschnitt, Merkmale ohne eigenes GP
zweck: Legt fest, ab welcher Abweichung ein eigenes GP entsteht und welche Merkmale nur am Lieferantenartikel stehen.
---
# Regelwerk GP §7.2–§7.4 — Toleranzen & was kein GP-Merkmal ist (v3.10.0)

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). ±10-%-Regel und Fett-Handelsklassen gestrichen; Sortierung, Größenwörter, Reifegrad und Flugware sind GP-Merkmale.

> **Regelt:** Wann zwei Artikel trotz Gewichts- oder Maßunterschied dasselbe GP sind und welche Angaben nie ein eigenes GP begründen. §7.4a (Sorte, Prozentwert, Reifung) steht in Teil 2.

## §7.2 Stückgewicht exakt

Die frühere Schwelle (±10 % = gleiches GP, Mittelwert bei Spannen) **gilt nicht mehr**. Das Stückgewicht steht exakt wie im Artikel; jede abweichende Angabe ist ein eigenes GP. Eine Spanne aus dem Artikel bleibt eine Spanne. Gewichtsoffene Ware (am Stück, Gulasch) hat kein GP-Gewicht und darf jede Packungsgröße haben. Einzelheiten und Portionspackungen: `regelwerk-gp-75-stueckgewicht-portionspackung`.

- Richtig: `Rostbratwurst: frisch, 22 g pro Stück` und `Rostbratwurst: frisch, 25 g pro Stück` sind zwei GPs.
- Falsch → richtig: `Zanderfilet: mit Haut, frisch` (Artikel nennt 120–170 g) → `Zanderfilet: mit Haut, frisch, 120-170 g pro Stück`

## §7.3 Zuschnittmaß-Toleranz (ab v3.6)

Bei Zuschnittmaßen in mm (Würfel, Scheiben, Streifen, Stifte, Ringe) gilt **±0,5 mm als gleiches GP**; darüber ist es eine andere Variante (eigenes GP). Gilt nur für Maße, nicht für Gewichte (§7.2). Schreibweise (`Würfel 10 mm`) und fehlendes Maß: Gemüse §8.33, Fleisch `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht`.

## §7.4 Was KEIN GP-Merkmal ist

- **Marke:** nur bei Rezepturware und Getränken, dann als Klammer `/ (Marke)` (`regelwerk-gp-51-rezepturware-gattungsliste`, `regelwerk-gp-828-getraenke-namen`). Der Händlername ist nie Marke.
- **Gebinde** (§7.1) — Ausnahme Getränke, mit Material (§7.1a). **`Bund` und `Stange` sind Form, kein Gebinde** (entschieden 23.10.2026): `Möhre: Bund, frisch`, `Zimt: Stange, trocken`.
- **Wurst:** Kaliber (Durchmesser), Stange und Kunstdarm stehen nur am Artikel. `im Ring` ist als Form erlaubt.
- **Jahrgang** bei Wein. Ausnahme: Jahrgangsware, deren Artikelbezeichnung das Jahr nennt (`regelwerk-gp-829-getraenke-merkmale`).

**Dagegen GP-Merkmale** (nur mit Beleg im Artikel, je eigenes GP):
- **Gewichtssortierung** bei gewachsener Ware (Filet, Keule, ganzer Fisch), exakt wie im Artikel (§7.2).
- **Größenwörter** (Mini, Baby, dick, mittel, groß, krumm) bleiben; GPs mit und ohne Größenwort werden nicht zusammengeführt: `Mini-Möhre: frisch`, `Gurke: frisch, krumm` (`regelwerk-gp-833-gemuese-kartoffel-zuschnitt`).
- **Eier-Größe** (`Eier: frisch, Größe M`) und **Garnelen-Kaliber** (`16/20`, ohne Bezugsgröße).
- **Fettwert:** Jeder exakte Wert ist ein eigenes GP. Handelsklassen und Gleichsetzungen gibt es nicht mehr: Milch 3,5 % und 3,8 % sind zwei GPs, Sahne 30 %, 33 % und 35 % drei. Schreibweise hinter dem Zustand: `Sahne: frisch, 33 % Fett`; Käse, Quark, Frischkäse `N % Fett i. Tr.`; Butter trägt die Buttersorte statt des Fettwerts (`regelwerk-gp-826-milch-sahne-butter-eier`).
- **Reifegrad und Flugware** bei Obst: `Banane: frisch, halbreif`, `Mango: frisch, Flugware` (`regelwerk-gp-834-obst-kraeuter`).
- **Zucker bei Püree:** `gezuckert` / `ungezuckert`.
- **Bio ist ein eigenes GP** (Zusatzblock `/ (Bio)`).

Gegenbeispiel (falsch → richtig): `Sahne: konserviert, 30 % Fett` und `Sahne: konserviert, 33 % Fett` zu „ab 30 %“ zusammenführen → falsch, es bleiben zwei GPs.

## Verwandte Regeln
- `regelwerk-gp-72-74-toleranzen-keine-gp-merkmale-v380-teil-2` — §7.4a Sorte, Prozentwert, Reifung
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380` — §7 Grammatur
- `regelwerk-gp-71a-getraenke-gebinde-im-namen` — §7.1a Getränke
