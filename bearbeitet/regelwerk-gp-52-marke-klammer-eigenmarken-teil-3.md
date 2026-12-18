---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Gleichnamige GPs mit marke_offen – ein GP je Name, Marken-GPs bei belegter Marke
zweck: Legt fest, dass Artikel ohne belegte Marke mit gleichem GP-Namen an ein gemeinsames GP mit marke_offen hängen und dass eine belegte Marke ein eigenes Marken-GP ergibt.
---
# Regelwerk GP §5.2 Teil 3 — Gleichnamige GPs mit marke_offen

> **Regelt:** Fortsetzung von `regelwerk-gp-52-marke-klammer-eigenmarken` (Regel 4, `marke_offen`) und `regelwerk-gp-52-marke-klammer-eigenmarken-teil-2`. Stand v3.10.1, 15.11.2026 (Entscheid Georg 15.11.2026; Ausnahme gefüllte Pasta: Entscheid 15.11.2026).

## Warum
In den Tranchen neuer GPs entstand für jeden Artikel ohne belegte Marke ein eigenes GP. So lagen mehrere GPs mit demselben Namen und `marke_offen` nebeneinander.

## Regel
1. **Ein GP je Name.** GPs mit gleichem Namen und `marke_offen` werden ein GP. Alle Lieferantenartikel ohne belegte Marke hängen an diesem einen GP, auch über Lieferanten hinweg.
2. **Gleicher Name** heißt: gleicher Name vor dem Doppelpunkt, gleiche Angaben dahinter und gleiche Zusatz-Klammern. Weicht eine Angabe ab (Zustand, Sorte, Stückgewicht, wo es trennt), sind es zwei GPs.
3. **Belegte Marke.** Nennt ein Artikel die Marke (Marken-Feld, ausgeschriebene Marke, aufgelöstes Kürzel), bekommt er ein eigenes Marken-GP `… / (Marke)`. Er bleibt nicht am GP mit `marke_offen` hängen.
4. **Marke später belegt.** Wird die Marke eines Artikels am gemeinsamen GP später belegt, wechselt er an das Marken-GP (neu anlegen, falls es fehlt). Die übrigen Artikel bleiben am GP mit `marke_offen`.
5. **Fantasiename** in der Klammer (Teil 2 Regel 1) gehört zum Namen: Ein anderer Fantasiename ergibt ein anderes GP.
6. Welche Marke hinter den Artikeln am gemeinsamen GP steht, klärt die Prüfliste.
7. **Ausnahme gefüllte Pasta:** `regelwerk-gp-835-reis-mehl-teigwaren-teil-3` Regel 10 geht vor (getrennte GPs). Gefüllte Pasta verschiedener Lieferanten bleibt in getrennten GPs mit `marke_offen`, weil Füllung und Allergene je Hersteller abweichen.

## Beispiele (richtig)
- Drei Händlerartikel „Gemüsebratling TK“ ohne Marke → ein GP `Gemüsebratling: TK`, `marke_offen`, drei Artikel
- Chefs „… Hilc.“ dazu → eigenes GP `Gemüsebratling: TK / (Hilcona)`
- `Ravioli Ricotta-Spinat: frisch` von zwei Lieferanten, ohne Marke → zwei GPs, je `marke_offen` (Regel 7)
- `Mousse: Schokolade, frisch`, `marke_offen` (Hanos und ein zweiter Händler) neben `Mousse: Schokolade, frisch / (Debic)`

## Gegenbeispiele (falsch → richtig)
- `Gemüsebratling: TK` dreimal mit `marke_offen` (je Lieferant ein GP) → ein GP, alle Artikel daran
- Gefüllte Pasta zweier Lieferanten mit `marke_offen` zu einem GP zusammengeführt → getrennte GPs (Regel 7)
- Artikel mit belegter Marke Hilcona am GP mit `marke_offen` → eigenes GP `… / (Hilcona)`
- Artikel ohne Marke an ein Marken-GP gehängt (gleiche Zutaten) → GP mit `marke_offen` (Teil 2 Regel 8)
- `Gemüsebratling: TK` und `Gemüsebratling: frisch`, beide `marke_offen`, zusammengeführt → zwei GPs (Zustand trennt)

## Verwandte Regeln
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Hauptregel, `marke_offen`
- `regelwerk-gp-52-marke-klammer-eigenmarken-teil-2` — Fantasiename, Händler-Produktname
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-6` — Kürzel, Geltung je Lieferant
- `regelwerk-gp-95-zusammenfuehren-gestoppt` — Zusammenführen
- `regelwerk-gp-835-reis-mehl-teigwaren-teil-3` — gefüllte Pasta, Regel 10
