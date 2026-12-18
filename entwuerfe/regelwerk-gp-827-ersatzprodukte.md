---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Vegane Ersatzprodukte (Warengruppe 14)
zweck: Legt fest, was in die Warengruppe der Ersatzprodukte gehört, wie Ersatzprodukte heißen und wer die Marke trägt.
---
# Regelwerk GP §8.27 — Vegane Ersatzprodukte (WG 14)

> **Regelt:** Abgrenzung der Warengruppe 14, Namensmuster `X-Alternative`, Marken-Klammer, Marken-Kürzel, Pflanzendrinks. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
Viele Ersatzprodukte unterschieden sich vom Original nur durch die Klammer `(Vegan)`. Verschiedene Hersteller lagen an einem GP. Als Marke standen Kürzel und Codes im Namen.

## Regel
1. **Warengruppe 14** enthält nur echten Ersatz für Fleisch, Fisch, Milch, Käse oder Ei. Vegane Fertigware (Falafel, Pizza, Eis) gehört in ihre Fach-Warengruppe und trägt dort `/ (Vegan)`.
2. **Name:** `X-Alternative`, X ist die ersetzte Ware: `Camembert-Alternative`. Nie „-Ersatz“, nie „vegan“ oder „Veganer …“ im Namen, nie der Originalname allein.
3. Die Basis (Cashew, Soja, Erbse) steht als erste Angabe hinter dem Doppelpunkt, wenn der Artikel sie nennt.
4. **Marke:** Alle Ersatzprodukte tragen die Marken-Klammer. Verschiedene Marken sind verschiedene GPs.
5. **Ohne Marke** bleiben die Einzelzutaten Tofu, Tempeh, Seitan und Sojaschnetzel sowie reine Pflanzendrinks.
6. **Pflanzendrinks** heißen nach der Basis `Haferdrink`, `Sojadrink`, `Mandeldrink`, nie „-milch“. Es trennen nur: Basis, `gesüßt` / `ungesüßt` und `Barista`.
7. **Kürzel:** In der Klammer steht der volle Markenname, nie ein Kürzel oder Code. Eindeutige Kürzel darf der Lauf selbst auflösen (GG = Garden Gourmet, TVB = The Vegetarian Butcher). Ist ein Kürzel mehrdeutig oder unbekannt, bleibt die Klammer weg und das GP bekommt das Kennzeichen `marke_offen`.
8. **`/ (Vegan)`** steht nur mit Beleg im Artikel. Bei Tofu, Tempeh, Seitan, Sojaschnetzeln und Pflanzendrinks entfällt sie.
9. Vegetarisch und Halal stehen nie im Namen und nie in einer Klammer.
10. **Zustand:** gekühlt `frisch`, ungekühlt haltbar `konserviert`, geräucherter Tofu `geräuchert`.

## Beispiele (richtig)
- `Camembert-Alternative: Cashew, frisch / (bedda) / (Vegan)`
- `Feta-Alternative: frisch / (Violife) / (Vegan)`
- `Bratwurst-Alternative: TK / (The Vegetarian Butcher) / (Vegan)`
- `Haferdrink: Barista, konserviert`
- `Sojadrink: ungesüßt, konserviert`
- `Tofu: frisch`
- `Tofu: geräuchert`
- `Sojaschnetzel: trocken`

## Gegenbeispiele (falsch → richtig)
- `Camembert: frisch / (Vegan)` → `Camembert-Alternative: Cashew, frisch / (bedda) / (Vegan)`
- `Feta-Ersatz: frisch / (Vegan)` mit Artikeln von Vanozza und Violife → teilen: `Feta-Alternative: frisch / (Vanozza) / (Vegan)` und `Feta-Alternative: frisch / (Violife) / (Vegan)`
- `Bratwurst vegan: TK` (Artikel: „TVB“) → `Bratwurst-Alternative: TK / (The Vegetarian Butcher) / (Vegan)`
- `Sonnenblumen-Hack: trocken / (SFF)` → `Hackfleisch-Alternative: Sonnenblume, trocken`; nie `(SFF)`: Kürzel auflösen, wenn eindeutig, sonst `marke_offen`
- `Haferdrink: Barista, konserviert / (Oatly)` → `Haferdrink: Barista, konserviert`
- `Hafermilch: konserviert` → `Haferdrink: konserviert`
- `Räuchertofu: frisch / (Vegan)` → `Tofu: geräuchert`
- `Mini Pizza Margherita: TK / (Heisters) / (Vegan)` in Warengruppe 14 → gleicher Name in Warengruppe 13 (Convenience)

## Nicht belegt / Sonderfälle
- Marke nicht belegt: `marke_offen`, siehe `regelwerk-gp-52-marke-klammer-eigenmarken`.
- Basis nicht belegt: ohne Angabe.

## Verwandte Regeln
- `regelwerk-gp-51-rezepturware-gattungsliste` — wer die Marke trägt
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Marken-Klammer, Kürzel, fehlende Marke
- `regelwerk-gp-94-zusatz-klammern` — `(Vegan)` und Reihenfolge der Klammern
- `regelwerk-gp-316-heimat-tabelle` — Warengruppe je Ware
