---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Ernährungs-Merkmale am GP (vegan, vegetarisch, halal, Tierart)
zweck: Legt fest, wann die Ernährungs-Merkmale eines GP (vegan, vegetarisch, halal, Schwein, Rind) gesetzt werden und was als Beleg zählt.
---
# Regelwerk GP §16 Teil 2 — Ernährungs-Merkmale: vegan, vegetarisch, Tierart

> **Stand:** v3.10.1, 14.11.2026; Regelklärung 14.11.2026; Regel 4a, 4b, 5: 14.11. nachts. Fortsetzung von `regelwerk-gp-16-allergen-vererbung`.

## Warum
Pflanzliche Einzelzutaten ohne Zutatenliste blieben ohne Merkmal, Teigwaren mit Kalbsbäckchen oder Hummer im Namen ebenso. Vegane Rezepte fanden dadurch keine Linsen, und Fleisch-Füllungen galten nicht als Fleisch.

## Regel
1. **Merkmale sind Felder, nie Name.** Vegetarisch und Halal stehen nie im Namen; `(Vegan)` nur nach `regelwerk-gp-94-zusatz-klammern`.
2. **Belegt** ist ein Merkmal durch die Zutatenliste oder den Produktpass eines aktiven Artikels.
3. **Einfache pflanzliche Rohware ohne Zutatenliste** (Obst, Gemüse, Getreide, Reis, Hülsenfrüchte) gilt als vegan und vegetarisch: Merkmal `true`, Kennzeichen „angenommen“. Gilt nicht für verarbeitete oder gemischte Ware.
4. **Fleisch oder Fisch im Namen ist Beleg:** Nennt der Name Fleisch, Geflügel, Fisch oder Meeresfrüchte (Kalbsbäckchen, Ochsenschwanz, Hummer, Garnele), sind vegan und vegetarisch `false`, auch ohne Zutatenliste.
4a. **Käse im Namen** (Ravioli Grana Padano): vegan `false`. Vegetarisch `false` nur bei belegtem tierischem Lab; Grana Padano und Parmigiano Reggiano gelten als belegt.
4b. **Überzugsmittel an Zitrus:** Bienenwachs (E901) und Schellack (E904) machen vegan `false`; vegetarisch bleibt `true`.
5. **Tierart-Merkmale** (Schwein, Rind) nur mit Beleg aus Name oder Zutatenliste. Kalb im Namen oder in den Zutaten setzt Rind `true` (`regelwerk-gp-822-fleisch-teilstueck-namen`). Die Tierart wird nie angenommen, auch nicht vom einzigen belegten GP (Gelatine ohne Beleg: leer, `regelwerk-gp-836-backwaren-gewuerze-nuesse-teil-5`).
6. **Sonst leer:** Ohne Beleg und ohne Regel 3 oder 4 bleibt das Merkmal leer, nie `false` geraten.

## Beispiele (richtig)
- `Belugalinsen: trocken`, ohne Zutatenliste → vegan `true`, vegetarisch `true` („angenommen“)
- `Klebreis: trocken` → vegan `true`, vegetarisch `true` („angenommen“)
- Tortelloni mit Kalbsbäckchen im Namen, ohne Zutatenliste → vegetarisch `false`, vegan `false`, Rind `true`
- `Schweinegelatine: Blatt, trocken` → Schwein `true`, vegetarisch `false`
- Ossobuco vom Kalb, ohne Zutatenliste → Rind `true` · Zitrone mit Schellack (E904) laut Artikel → vegan `false`, vegetarisch `true`
- Ravioli Grana Padano → vegan `false`, vegetarisch `false`

## Gegenbeispiele (falsch → richtig)
- `Belugalinsen: trocken` mit leeren Merkmalen → vegan und vegetarisch `true`, „angenommen“
- Ravioli mit Hummer im Namen, Merkmale leer, weil die Zutatenliste fehlt → vegetarisch `false`, vegan `false`
- Gemüsekonserve mit Zutatenliste nach Regel 3 pauschal vegan → nach der Zutatenliste (Regel 2)
- `Gelatine: Blatt, trocken` ohne Tierart-Beleg mit Schwein `true` (vom einzigen belegten GP übernommen) → Schwein leer, „offen“
- Ravioli mit Ricotta im Namen → vegan `false`, vegetarisch nicht `false` ohne Lab-Beleg

## Nicht belegt / Sonderfälle
- Andere Ware ohne Zutatenliste (Nüsse, Kräuter, verarbeitete Ware): Merkmal leer.
- Halal nur mit Beleg (Regel 2).

## Verwandte Regeln
- `regelwerk-gp-16-allergen-vererbung` · `regelwerk-gp-94-zusatz-klammern` · `regelwerk-gp-822-fleisch-teilstueck-namen` · `regelwerk-gp-836-backwaren-gewuerze-nuesse-teil-5`
