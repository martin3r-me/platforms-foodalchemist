---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel: weitere Handelshof- und Chefs-Kürzel, Kürzel nur beim eigenen Lieferanten, ausgeschriebene Marke
zweck: Ergänzt die Kürzel-Tabelle um weitere Handelshof-Kürzel und legt fest, dass Kürzel nur beim Lieferanten der Tabelle gelten, eine ausgeschriebene Marke aber bei jedem Lieferanten.
---
# Regelwerk GP §5+§10 — Markenregel, Teil 6: weitere Kürzel, Geltung je Lieferant

> **Regelt:** Fortsetzung von `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-5` (Kürzel-Tabelle). Stand v3.10.1, 20.11.2026; Kürzel, Regel 1a/1b: Entscheid Dominique 15.11.2026, DC/OST korrigiert 20.11.2026; Regel 3–4: Regelklärung 15.11.2026.

## Warum
Handelshof-Kürzel standen offen. Chefs-Kürzel wie „SC“ tauchten in Artikeln anderer Lieferanten auf und wurden übertragen.

## Regel
1. **Handelshof, weitere Kürzel** (am Ende der Bezeichnung, letztes Wort): HZ = Heinz · LEI = Leimer · KO = Kotányi · MAI = Maille · BRUE = Brüggen · EF = Efko · KR = Krüger · MIY = Miyako. Sie gehören zur Tabelle in Teil 5 Regel 3.
1a. **Weitere Kürzel (15.11.2026):** Chefs Culinar: Bürg. = Bürger · BonP. = Bon Pastaio · Feldmü. = Amberger Feldmühle. Handelshof: RUF = Ruf. Auch sie gelten nur beim eigenen Lieferanten (Regel 3).
1b. **Weitere Kürzel (Kurator-Fund 15.11.2026):** Chefs Culinar: Hilc. = Hilcona · Caterl. = Caterline · Tressini = Tressini. Handelshof: KOT = Kotányi · BAR = Barilla · DIA = Diamant · OST (am Ende) = Ostmann · DC = Duni. Chefs Culinar: DC (vorn) = Dinner Champion. Debic, Osterland: kein Kürzel, stehen ausgeschrieben. Alle gelten nur beim eigenen Lieferanten (Regel 3). Das Kürzel löst nur die Marke auf; ob die Ware eine Marke trägt, regeln die Warenregeln.
2. **Offen** bleiben bei Handelshof: HAM, DH, CUL, MERL, EFS. Nie raten: `marke_offen`, Kürzel-Liste.
3. **Kürzel gelten nur beim Lieferanten der Tabelle.** Steht ein Chefs-Kürzel (SC, BC) oder ein Handelshof-Kürzel in einem Artikel eines anderen Lieferanten: nicht auflösen, `marke_offen`, eigenes GP (nicht an das GP der aufgelösten Marke hängen).
4. **Ausgeschriebene Marke** („Knorr“, „Heinz“, „Star Culinar“) gilt bei jedem Lieferanten.
5. Handelshof ist inaktiv; seine Artikel bleiben Beleg für die Marke (Teil 5 Regel 7).

## Beispiele (richtig)
- Handelshof „Tomatenketchup HZ“ → `Ketchup: konserviert / (Heinz)`
- Handelshof „Dijon Senf MAI“ → `… / (Maille)`
- Handelshof „Paprika edelsüß KO“ → `… / (Kotányi)`
- Chefs „… Bürg.“ → `… / (Bürger)` · Chefs „… BonP.“ → `… / (Bon Pastaio)` · Chefs „… Feldmü.“ → `… / (Amberger Feldmühle)`
- Handelshof „BASILIKUM GEREBELT OST“ → `… / (Ostmann)`
- Chefs „… Hilc.“ → `… / (Hilcona)` · Chefs „… Caterl.“ → `… / (Caterline)`
- Handelshof „117G ROSMARIN GEMAHLEN KOT“ → `… / (Kotányi)`
- Anderer Lieferant „Star Culinar Cheesecake“ → `… / (Star Culinar)` (ausgeschrieben)

## Gegenbeispiele (falsch → richtig)
- Handelshof „… MAI“ → `marke_offen` (Stand 14.11.) → `/ (Maille)`
- Anderer Lieferant „SC Cheesecake“ → `/ (Star Culinar)` und an das Chefs-GP gehängt → ohne Klammer, `marke_offen`, eigenes GP
- Handelshof „… HAM“ → `/ (Hamker)` (geraten) → `marke_offen`, Kürzel-Liste
- Chefs „… Feldmü.“ → `/ (Feldmühle)` → `/ (Amberger Feldmühle)` (voller Markenname)
- Anderer Lieferant „… BonP.“ → `/ (Bon Pastaio)` → `marke_offen` (Regel 3)
- Handelshof „… OST“ → `/ (Osterland)` → `/ (Ostmann)`
- Handelshof „500G SPAGHETTI NR.5 BAR“ → `Spaghetti: trocken / (Barilla)` → `Spaghetti: trocken` (ungefüllte Pasta ohne Marke, `regelwerk-gp-835-reis-mehl-teigwaren-teil-3` Regel 10)

## Nicht belegt / Sonderfälle
- Zwei Kürzel in einer Bezeichnung: Prüfliste (Teil 5).

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-5` — Kürzel-Tabelle Chefs Culinar und Handelshof
- `regelwerk-gp-91-angabe-nicht-belegt-teil-3` — unauflösbare Kürzel
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Quelle der Marke
