---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Feinkost: Salate, gefüllte Ware, Dekor; Lieferantenrollen, Lohnfertigung, Markenwechsel
zweck: Legt Namen von Feinkostsalaten, gefüllter Ware und Dekor und die Marke bei Händlern, Lohnfertigung und abweichender Rezeptur fest.
---
# Regelwerk GP §8.38 Teil 2 — Feinkost, Lieferantenrollen, Lohnfertigung, Markenwechsel

> **Stand:** v3.10.1, 14.11.2026; Entscheid Dominique 14.11.2026: R2, R5; Regelklärung 14.11.2026: R1; R8: Entscheid Dominique 15.11.2026. Fortsetzung von `regelwerk-gp-838-fertiggerichte-feinkost`, weiter in `regelwerk-gp-838-fertiggerichte-feinkost-teil-3`.

## Regel
**Feinkost**
1. **Feinkostsalat.** Der Name ist der Salat nach der tragenden Zutat (`Kartoffelsalat`, `Nudelsalat`). Hauptbestandteile, höchstens 3, stehen als erste Angabe. Dazu zählt das Dressing, wenn Artikel oder Zutatenliste es nennen (`Essig-Öl`, `Mayonnaise`, `Joghurt`, `Salatcreme`, `Sahne`).
2. **Fantasiezusatz** („Toscana“, „Rhodos“) steht immer mit in der Marken-Klammer, exakt aus dem Artikel, zusätzlich im Synonymfeld. **Stilwörter** („Wiener Art“) trennen, hinter dem Doppelpunkt (Teil 3 Regel 1). „klar“ und „cremig“ stehen bei Feinkostsalaten nie im Namen.
3. **Gefüllte Ware** (außer Pasta): Die Füllung steht als erste Angabe, danach `gefüllt`. Gefülltes ist Rezepturware mit Marke.
4. **Dekor.** Name = deutsche Gattung; Fantasiename in Marken-Klammer und Synonymfeld. Ohne erkennbare Gattung: Prüfliste. Ein Set mit mehreren Sorten ist ein eigenes GP mit `sortiert`.

**Marke**
5. **Lieferantenrollen** (je Lieferant und Warenart): Kluth ist Hersteller nur für eigene Schnitt- und Salatmischungen; Feinkost von Kluth trägt keine Klammer: `marke_offen`, Prüfliste. NENI ist Hersteller. Bergischländer ist Händler; der Hersteller seiner Ware steht nur in der Klammer, wenn ein Artikel ihn belegt. Deutsche See: `marke_offen`, Prüfliste. „Nümbrechter Original“ ist Fantasiename: `/ (Hersteller, Nümbrechter Original)`, ohne Hersteller `/ (Nümbrechter Original)` (`regelwerk-gp-52-marke-klammer-eigenmarken-teil-2`).
6. **Lohnfertigung.** In der Klammer steht der Hersteller, nie die Marke des Kunden; die Kundenlinie steht im Synonymfeld. Gleiche Zutatenliste belegt nicht gleiche Ware oder Marke.
7. **Markenwechsel.** Die aktuelle Marke führt, die alte steht im Synonymfeld; ein GP.
8. **Gleiche Marke, verschiedene Rezeptur.** Andere Zutaten oder Allergene: zwei GPs, getrennt durch belegte Zusatz-Klammer (`(Vegan)`), sonst Fantasiename in der Marken-Klammer, beide ohne Allergen. Sonst kein zweites GP: Artikel unverknüpft, Prüfliste; bestehende GPs bleiben. Nie eine Allergen-Zutat als Sorte, außer dem Dressing (Regel 1, `regelwerk-gp-16-allergen-vererbung-teil-3`). `(Vegan)` ohne Beleg: Produktpass-Abgleich (Teil 3).

## Beispiele (richtig)
- `Kartoffelsalat: Essig-Öl, frisch / (Homann)` und `Kartoffelsalat: Mayonnaise, frisch / (Homann)`
- `Oliven grün: Mandel, gefüllt, konserviert / (Feinkost Dittmann)`
- `Kimchi: frisch / (Jongga)` und `Kimchi: frisch / (Jongga) / (Vegan)`

## Gegenbeispiele (falsch → richtig)
- `Nudelsalat Toscana: cremig, frisch / (Homann)` → `Nudelsalat: frisch / (Homann, Toscana)`, „Toscana“ auch im Synonymfeld
- `Ragout: Rind, TK / (Bergischländer)` → ohne Klammer, `marke_offen`
- `Gemüsefond: Konzentrat, konserviert / (Oscar)` neben `… / (Chef)` → ein GP mit `(Chef)`
- Zwei Krautsalate zweier Lieferanten mit gleicher Zutatenliste als ein GP `/ (Pomberg)` → getrennt, bis ein Artikel den Hersteller belegt
- ein `Coleslaw: frisch / (Base Culinar)` für Sahne- und Essig-Öl-Dressing → `Coleslaw: Sahne, …` und `Coleslaw: Essig-Öl, …`

## Nicht belegt / Sonderfälle
- Terrine und Pastete im Teig: Warengruppe 13, mit Marke. Kochwurstartige Pasteten, Sülzen, Rillettes: 04.7 (`regelwerk-gp-821-wurst-schinken-zustand-teil-2` Regel 6).

## Verwandte Regeln
- `regelwerk-gp-52-marke-klammer-eigenmarken` · `regelwerk-gp-66-geschmackszutat-v380` · `regelwerk-gp-832-wuerzsaucen-mischungen`
