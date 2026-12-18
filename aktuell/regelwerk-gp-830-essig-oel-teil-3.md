---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Essig und Öl, Teil 3 – Branntwein- und Tafelessig, gereifter Balsamico, Apfel-Balsamessig, Kräuteressig, Frittieren ohne Konsistenz, Öl ohne Güte
zweck: Regelt die Essig- und Öl-Fälle aus den Tranchen neuer GPs vom 15.11.2026.
---
# Regelwerk GP §8.30 — Essig und Öl, Teil 3: Essigsorten, Balsamico-Alter, Frittieren, Öl ohne Güte

> **Regelt:** Fortsetzung von `regelwerk-gp-830-essig-oel` und `regelwerk-gp-830-essig-oel-teil-2`. Stand v3.10.1, 15.11.2026 (Entscheide Dominique und Georg, Tranchen neuer GPs). Regel 7: Entscheid Dominique 15.11.2026. Regel 5 ersetzt Teil 2 Regel 9; Regel 6 ersetzt den Satz „nie zusammenführen“ in Teil 1.

## Warum
Die neuen GPs brachten Essige und Öle, die Teil 1 und 2 nicht trennten oder offen ließen.

## Regel
1. **Branntweinessig und Tafelessig** sind zwei Waren. Nie zusammenführen, auch nicht bei gleichem Säurewert.
2. **Balsamico mit Alter.** Eine Altersangabe trennt. Name: `Aceto Balsamico di Modena: 8 Jahre / (Marke)`. `Riserva` trennt ebenso. Das ist die Ausnahme zu Teil 1 Regel 2 und 8: Gereifter Balsamico trägt die Marke; fehlt sie, `marke_offen`. Ohne Alter und ohne Riserva bleibt es `Balsamico`.
3. **Apfel-Balsamessig.** Balsam-Apfelessig ist eine eigene Ware: `Apfel-Balsamessig`. Er ist kein Aceto Balsamico und kein `Apfelessig`; nie mit einem davon zusammenführen.
4. **Kräuteressig.** Nennt die Zutatenliste den Basisessig, gilt er als genannt (wie das Basisöl, Teil 1 Regel 6): `Weißweinessig: Estragon`. Kein oder zwei Basisessige: Einwort-Name (`Estragonessig`).
5. **Frittieren ohne Konsistenz.** `Frittieröl` ohne Angabe gilt als flüssig. `Frittierfett` ohne Konsistenz gilt als fest: `Frittierfett: fest`. Beides „angenommen“ (`regelwerk-gp-91-angabe-nicht-belegt`).
6. **Öl ohne Güte.** Gibt es genau ein GP desselben Öls mit belegter Güte, hängt der Artikel dort („angenommen“, Regel 91 N-G2). Bedingung: Kein Artikel dieses GP nennt eine andere Güte, und die Allergene sind gleich. Mehrere Güten im Bestand oder abweichende Allergene: eigenes GP ohne Güte, „offen“.
7. **Großgebinde ist kein Gütebeleg.** Speiseöl im Kanister oder Großgebinde ohne Güte hat keinen üblichen Wert „raffiniert“. Greift Regel 6 nicht: GP ohne Güte, „offen“.

## Beispiele (richtig)
- `Branntweinessig` und `Tafelessig` (zwei GPs)
- `Aceto Balsamico di Modena: 8 Jahre / (Marke)`
- `Aceto Balsamico di Modena: Riserva / (Marke)`
- `Apfel-Balsamessig`
- `Weißweinessig: Estragon` (Zutaten: Weißweinessig, Estragon)
- `Frittierfett: fest` (Artikel ohne Konsistenz, „angenommen“)
- Artikel „Rapsöl 10 l“ an `Rapsöl: raffiniert` (einziges Rapsöl-GP, alle Artikel raffiniert; Regel 6)

## Gegenbeispiele (falsch → richtig)
- `Tafelessig` mit Branntweinessig-Artikeln → teilen: `Branntweinessig` und `Tafelessig`
- `Balsamico` mit 8-jähriger und junger Ware → teilen: `Aceto Balsamico di Modena: 8 Jahre / (Marke)` und `Balsamico`
- `Balsamico: Apfel` → `Apfel-Balsamessig`
- `Apfelessig` mit Balsam-Apfelessig-Artikel → `Apfel-Balsamessig`
- `Estragonessig` (Zutaten: Weißweinessig, Estragon) → `Weißweinessig: Estragon`
- `Frittierfett`, Kennzeichen „offen“ → `Frittierfett: fest`, „angenommen“
- `Walnussöl` neben `Walnussöl: raffiniert` und `Walnussöl: nativ` zusammengeführt → bleibt eigenes GP `Walnussöl`, „offen“
- Kanister `Sonnenblumenöl` ohne Güte → `Sonnenblumenöl: raffiniert` → bleibt `Sonnenblumenöl`, „offen“

## Nicht belegt / Sonderfälle
- `Balsamico Tradizionale` mit Altersangabe: nicht entschieden, Prüfliste.
- Riserva und Altersangabe am selben Artikel: Prüfliste.
- Güte belegt, aber anders als am Bestands-GP: nie zusammenführen (Teil 1 Regel 4).

## Verwandte Regeln
- `regelwerk-gp-830-essig-oel` — Teil 1: Güte, Balsamico, Frittieren
- `regelwerk-gp-830-essig-oel-teil-2` — Teil 2: aromatisierter Essig, Würzessig, Bratfett
- `regelwerk-gp-91-angabe-nicht-belegt` — „angenommen“, N-G2
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Marke nicht belegt
