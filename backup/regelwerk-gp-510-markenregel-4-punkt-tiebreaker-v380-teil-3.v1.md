---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel — Marke nur als Ausnahme
zweck: Entscheidet, wann eine Marke Bestandteil des GP-Namens wird und wann das GP generisch bleibt.
---
# Regelwerk GP §5+§10 — Markenregel (Marke nur als Ausnahme) (v3.8.0) — Teil 3

> **Regelt:** Wann eine Marke in den GP-Namen gehört und wann sie nur am Lieferantenartikel hängt.

### Grundregel (Fortsetzung 3)

  - **Hersteller-Liste:** Welche Lieferanten als Hersteller gelten, führt Dominique als bestätigte Liste (Lieferanten-Stamm, Rolle Hersteller/Händler); Händler-Eigenmarken (Kürzel → ausgeschriebene Eigenmarke) stehen in einer bestätigten Liste je Händler.
  - **Verschiedene Hersteller = verschiedene GPs:** Hängen an einem GP Artikel verschiedener Marken/Hersteller, wird der GP je Hersteller geteilt (Rezeptur und Allergene weichen ab). Klammer-Position: Marke zuerst, danach weitere Zusätze (`/ (Heisters, vegan)`). Steht schon eine Produktname-Klammer, geht die Marke davor (`/ (HELA, …)`); Verwendungszwecke und reine Variantennamen („Beef Brisket BBQ“) gehören nicht in die Klammer, wenn Zutaten und Marke die Ware schon unterscheiden.
  - **Marke nur, wenn im Artikel belegt (final 26.10.2026):** Die Marke muss im Artikel stehen (Bezeichnung, `marketing_name`, Feld `brand`) oder über ein bestätigtes Kürzel/den Kurznamen eines Hersteller-Lieferanten auflösen. Eine Marke aus einem alten Skript, einer Annahme oder dem bisherigen GP-Namen ist **kein Beleg** (Beispiel: `Erdnüsse: scharf, trocken` — „Hanos Selektie“ stand nur als Skript-Tiebreaker, der Artikel nennt keine Marke → ohne Klammer, `marke_offen`).
  - **Händlerschutz und gleicher Wortlaut:** Der Name eines **Händlers** steht nie in der Klammer. Dasselbe Wort kann aber eine **Herstellermarke** sein: „Kluth“ bei Nüssen/Trockenfrüchten ist die Marke Kluth (Hamburg), nicht der Obst-/Gemüsehändler *Frischeteam Geschwister Kluth KG*. Der Händlerschutz eines Lieferanten unterdrückt die Marke bei Artikeln **anderer** Lieferanten nicht. Bei Mischungen und Rezepturware ist Frischeteam Kluth selbst **Hersteller** (Rolle `hersteller`, Kurzname `Kluth`); Schnittware ist Einzelzutat und bekommt keine Marke.
  - **Eigenmarken, Kürzel und eine Hersteller-Identität:** Händler-Eigenmarken stehen wörtlich im Artikel und zählen als Marke (`HANOS` → `Hanos Selektie`, Eigenmarke von Hanos). Kürzel lösen nur über die bestätigte Liste auf, und nur für den Lieferanten, für den sie gelten (`HENG.`/`OE`/`LEE` nur Handelshof Mönchengladbach, `Block` nur Chefs Culinar). **Lieferant-Kurzname, Kürzel und Teilname derselben Firma sind EINE Marke und EIN GP:** `Block` und `Block Menü` → `(Block Menü)`, `LEE` und `Lee Kum Kee` → `(Lee Kum Kee)`, `Kühlm.` und `Kühlmann` → `(Kühlmann)`. Geteilt wird erst, wenn die Hersteller wirklich verschieden sind; vor jeder Teilung die Namen auf dieselbe Firma prüfen.
  - **Lohnfertigung und Konzeptmischungen:** Maßgeblich ist der Hersteller, nie ein Kunden- oder Konzeptname. Bei Salatmischungen des Herstellers stehen die **messbaren Zutaten** im Namen, die Klammer ist die Hersteller-Marke (`Salatmischung: Eisbergsalat, Möhre, Weißkohl, Mais, frisch / (Kluth)` statt `(Broich Kinder 1)`). Ist die Zutatenliste nicht bekannt, wird der GP nicht angelegt, sondern der Artikel geparkt (Beispiel „Spieltag“).
