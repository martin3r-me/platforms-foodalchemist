---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel — Marke nur als Ausnahme
zweck: Entscheidet, wann ein GP eine Marke trägt und wann es generisch bleibt.
---
# Regelwerk GP §5+§10 — Markenregel (Marke nur als Ausnahme) (v3.10.0) — Teil 3

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Fantasiename immer mit in der Marken-Klammer; Händlername nie; fünf Eigenmarken zählen; einzelne Klammern.

> **Regelt:** Händler, Eigenmarken, Kürzel, Form der Klammer. Teil 3 von 5. Maßgeblich: `regelwerk-gp-52-marke-klammer-eigenmarken`.

### Grundregel (Fortsetzung 3)

  - **Hersteller-Liste:** Welche Lieferanten als Hersteller gelten, führt Dominique als bestätigte Liste (Rolle im Lieferanten-Stamm), je Lieferant und Warenart.
  - **Verschiedene Hersteller = verschiedene GPs:** Der GP wird je Hersteller geteilt.
  - **Form der Klammer:** In der Marken-Klammer steht zuerst der Hersteller bzw. die Dachmarke. Jede Klammer steht einzeln, die Marke zuerst, danach die Zusätze in fester Reihenfolge (`regelwerk-gp-94-zusatz-klammern`). Falsch: `/ (Heisters, vegan)` → richtig: `/ (Heisters) / (Vegan)`. Der Fantasie- bzw. Produktname aus dem Artikel steht immer mit in der Marken-Klammer, exakt, nie selbst gebildet, zusätzlich im Synonymfeld: `/ (D'Arta, Mambonito)`, `Schaumzucker: trocken / (Haribo, Weiße Mäuse)`. Falsch: `/ (Mambonito)` → richtig: `/ (D'Arta, Mambonito)`. Kuvertüre: nur die Marke. Verwendungszweck und Variantenname („Beef Brisket BBQ“) nie.
  - **Marke nur, wenn im Artikel belegt:** Die Marke steht im Artikel (Bezeichnung, `marketing_name`, Feld `brand`), ist der Kurzname eines Hersteller-Lieferanten oder ergibt sich aus einem eindeutigen Kürzel. Eine Marke aus einem alten Skript, einer Annahme oder dem bisherigen GP-Namen ist **kein Beleg** (`Erdnüsse: scharf, trocken`: „Hanos Selektie“ stand nur im alten Namen, kein Artikel nennt sie → ohne Klammer, `marke_offen`).
  - **Händlerschutz und gleicher Wortlaut:** Der reine Name eines **Händlers** steht nie in der Klammer: Chefs Culinar, Hanos, Handelshof, Delta Fleisch, Gilde, Edna. Dasselbe Wort kann aber eine **Herstellermarke** sein: „Kluth“ bei Nüssen/Trockenfrüchten ist die Marke Kluth (Hamburg), nicht der Obst-/Gemüsehändler *Frischeteam Geschwister Kluth KG*. Der Händlerschutz gilt nicht für Artikel **anderer** Lieferanten. Frischeteam Kluth ist **Hersteller nur für eigene Schnitt- und Salatmischungen** (Kurzname `Kluth`), sonst Händler: Marke offen. Schnittware aus einer Zutat bekommt keine Marke.
  - **Eigenmarken:** Als Marke zählen nur diese Eigenmarken der Händler, wenn der Artikel sie nennt: Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie. Richtig: `Sour Cream: frisch / (Base Culinar)`. Falsch: `/ (Chefs Culinar)`. Ihre Kürzel (`BC`, `Opti.`, `HANOS`): Kürzel-Tabelle in Teil 5.
  - **Kürzel und eine Hersteller-Identität:** Ein eindeutiges Kürzel darf der Lauf selbst auflösen. Kürzel der bestätigten Liste gelten nur für den Lieferanten, für den sie eingetragen sind (`LEE` nur Handelshof Mönchengladbach, `Block` nur Chefs Culinar). Ein Kürzel außerhalb der Tabelle (Teil 5) wird nie geraten: `marke_offen`, das Kürzel kommt auf die Prüfliste. **Lieferant-Kurzname, Kürzel und Teilname derselben Firma sind EINE Marke und EIN GP:** `Block` und `Block Menü` → `(Block Menü)`, `LEE` und `Lee Kum Kee` → `(Lee Kum Kee)`. Vor jeder Teilung die Namen auf dieselbe Firma prüfen.
  - **Konzeptmischungen:** In der Klammer steht der Hersteller, nie ein Kunden- oder Konzeptname: `Salatmischung: Eisbergsalat, Möhre, Weißkohl, Mais, frisch / (Kluth)`, nicht `/ (Broich Kinder 1)`. Zutatenliste unbekannt: Artikel parken, kein GP anlegen.

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — Teil 1
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-2` — Teil 2
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-4` — Teil 4
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-5` — Teil 5: Kürzel
