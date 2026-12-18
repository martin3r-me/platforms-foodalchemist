---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel: Kürzel-Tabelle Chefs Culinar und Handelshof, Produktlinie bei offener Marke, inaktiver Lieferant als Markenbeleg
zweck: Legt die feste Liste der aufgelösten Marken-Kürzel fest und regelt Produktlinien ohne belegte Marke und Marken aus Artikeln inaktiver Lieferanten.
---
# Regelwerk GP §5+§10 — Markenregel, Teil 5: Kürzel-Tabelle, Linie, inaktiver Lieferant

> **Regelt:** Fortsetzung von `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-3` (Kürzel). Stand v3.10.1, 14.11.2026; Kürzel-Tabelle: Entscheid Dominique 14.11.2026 nachts; Regel 5–7: Regelklärung 14.11.2026 nachts.

## Warum
Marken-Kürzel wurden je Lauf anders gelesen oder geraten („HENG.“ als Henglein). Bei Handelshof steht das Kürzel am Ende der Bezeichnung, bei Chefs Culinar vorn.

## Regel
1. **Aufgelöst sind nur die Kürzel dieser Tabelle**, je für den genannten Händler, dazu die Hersteller-Identitäten aus Teil 3 (`LEE`, `Block`, `HANOS`). Jedes andere Kürzel: nie raten, `marke_offen`, Kürzel-Liste (`regelwerk-gp-91-angabe-nicht-belegt-teil-3` Regel 3).
2. **Chefs Culinar** (Kürzel vorn in der Bezeichnung): Kn. = Knorr · BC = Base Culinar · Oet. = Dr. Oetker · Wib. = Wiberg · Devel. = Develey · Hom. = Homann · SC = Star Culinar · TVB = The Vegetarian Butcher · Gran. = Granini · GG = Garden Gourmet · Ma. = Maggi · Göt. = Göttinger · Naarm. = Naarmann · Opti. = Optimahl · Luk. = Lukull. Sonderfall: „SC HT“ = Hi Taste (selbst die Marke, nicht Star Culinar).
3. **Handelshof** (Kürzel am Ende der Bezeichnung, letztes Wort): KN = Knorr · MA = Maggi · OE = Dr. Oetker · LUK = Lukull · DEV = Develey · HENG = Hengstenberg · ALP = Alpro · FRI = Frischli · KL = Kühne · KUE = Kühne · MIL = Milram · WIB = Wiberg · HOM = Homann.
4. **Offen** (Stand 14.11.2026): FG, v.Nah., GrnMtn, ML, CL, MAI, CUL, MERL, BRUE, EFS; EPOS-Kürzel DAV, CTZ, AZF.
5. **Konzernmarke:** In der Klammer steht die Marke des Artikels, nie der Konzern dahinter: Go-Tan → `/ (Go-Tan)`, nicht `/ (Kühne)`.
6. **Produktlinie bei offener Marke:** Nennt der Artikel eine Produktlinie, aber keine Marke, steht die Linie allein in der Klammer, `marke_offen` bleibt (wie Fantasiename, `regelwerk-gp-52-marke-klammer-eigenmarken-teil-2` Regel 1). „Klassik“, „Classic“, „Classico“ sind Werbewörter und entfallen; nur wenn das Wort der einzige Produktname ist, steht es hinter der belegten Marke (`/ (Dr. Oetker, Klassik)`).
7. **Inaktiver Lieferant:** Ein Artikel eines inaktiven Lieferanten bleibt Beleg für die Marke. Belegt ein aktiver Artikel eine andere Marke, geht der aktive vor. Für alle anderen Angaben gilt `regelwerk-gp-91-angabe-nicht-belegt` Regel 5.

## Beispiele (richtig)
- Chefs „Kn. Bratensauce dunkel“ → `… / (Knorr)`
- Chefs „Opti. Kartoffelpüree“ → `… / (Optimahl)` · Chefs „SC HT …“ → `… / (Hi Taste)`
- Handelshof „Tomatenketchup 875 ml HENG“ → `Ketchup: konserviert / (Hengstenberg)`
- Handelshof „Mayonnaise 80% KL“ → `Mayonnaise: konserviert, 80 % Fett / (Kühne)`
- Artikel nennt nur die Linie, keine Marke → `… / (Linienname)`, `marke_offen`

## Gegenbeispiele (falsch → richtig)
- Handelshof „… HENG“ → `/ (Henglein)` → `/ (Hengstenberg)` · „… FRI“ → `/ (Frosta)` → `/ (Frischli)`
- Go-Tan-Artikel → `/ (Kühne)` → `/ (Go-Tan)`
- „FG Rinderfond“ → `/ (Fond Gourmet)` (geraten) → ohne Klammer, `marke_offen`, Kürzel-Liste
- `Puddingpulver: Vanille, trocken / (Classic)` (Artikel ohne Marke) → `Puddingpulver: Vanille, trocken`, `marke_offen`
- Marke gestrichen, weil nur ein inaktiver Lieferant sie nennt → Marke bleibt

## Nicht belegt / Sonderfälle
- Kürzel aus der Tabelle bei einem anderen Händler: nicht übertragen, Prüfliste.
- Zwei Kürzel in einer Bezeichnung (außer „SC HT“): Prüfliste.

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-3` — Händler, Eigenmarken, Kürzel
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Quelle der Marke
- `regelwerk-gp-91-angabe-nicht-belegt-teil-3` — unauflösbare Kürzel
