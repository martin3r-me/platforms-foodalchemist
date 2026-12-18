---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Essig und Öl, Teil 2 – Verschnitt, mehrere Gütewörter, aromatisierter Essig, Würzessig, Bratfett, Schmalz
zweck: Regelt Öl-Verschnitte, aromatisierten Essig, Würzessig, Bratfett und Schmalz.
---
# Regelwerk GP §8.30 — Essig und Öl, Teil 2: Sonderfälle

> **Regelt:** Die Fälle, die Teil 1 (`regelwerk-gp-830-essig-oel`) offen ließ. Stand v3.10.1, 14.11.2026 (Entscheid Dominique, Probelauf Warengruppe 11).

## Warum
Der erste Bestandslauf fand Ware, für die Teil 1 keinen Namen vorgab.

## Regel
1. **Feld der Güte.** `nativ extra`, `nativ`, `kaltgepresst`, `raffiniert` stehen im Feld Pflichtangabe. `geröstet` ist Verarbeitung.
2. **Mehrere Gütewörter an einem Öl.** Nennt der Artikel für dasselbe Öl zwei Wörter, führt das strengere: `nativ extra` vor `nativ` vor `kaltgepresst` vor `raffiniert`. Im Namen steht nur dieses eine.
3. **Verschnitt aus zwei Güten.** Nennt der Artikel eine Mischung aus raffiniertem und nativem Öl, heißt die Güte `raffiniert und nativ`. Anteile bleiben am Artikel. Eigenes GP.
4. **Aromatisierter Essig** wie aromatisiertes Öl: Nennt der Artikel den Basisessig, auch nur in der Zutatenliste, gilt `Basisessig: Aroma` (Teil 3 Regel 4). Nennt er ihn nicht, bleibt der Einwort-Name.
5. **Essig oder Würzsauce.** Essig ist nur reiner Essig mit mindestens 5 % Säure. Gewürzte Zubereitungen (Soja, Zucker, Fischauszug) und Ware unter 5 % Säure sind Würzsaucen: Warengruppe 10, Gattung `Würzessig`, mit Zustand und Marke. Fremde Namen (Sanbaizu) ins Synonymfeld.
6. **Verjus** ist kein Essig, bleibt aber bei Essig: Name `Verjus`, ohne Zustandswort, ohne Marke.
7. **Bratfett.** Flüssige Brat- und Backfette mit Rezeptur heißen `Bratfett`: Aroma vorn, `flüssig` dahinter, Marke in der Klammer. Warengruppe 11, bei Frittieröl und Frittierfett.
8. **Schmalz und feste Fette:** Warengruppe 11, Untergruppe „Schmalz & feste Fette“ (ab Anlage in der Datenbank), auch Griebenschmalz, Butterschmalz und Ghee. Kein Zustandswort, keine Marke. Tierart vorn, zusammengeschrieben.
9. **Frittierfett ohne Konsistenz:** ersetzt am 15.11.2026 durch `regelwerk-gp-830-essig-oel-teil-3` Regel 5 (`Frittierfett: fest`, „angenommen“).
10. **Schreibweise.** Fremdwort plus „essig“ oder „öl“ wird zusammengeschrieben. Der Bindestrich steht nur, wenn das Fremdwort hinten steht.

## Beispiele (richtig)
- `Rapsöl: nativ` (Artikel: „nativ, kaltgepresst“)
- `Olivenöl: raffiniert und nativ`
- `Rotweinessig: Johannisbeere schwarz`
- `Himbeeressig` · `Estragonessig`
- `Sherryessig` · `Cidreessig`
- `Würzessig: Bonito, konserviert` mit Marken-Klammer (Warengruppe 10)
- `Verjus`
- `Bratfett: Butteraroma, flüssig / (Phase)`
- `Schweineschmalz` · `Gänseschmalz` · `Butterschmalz` · `Ghee`

## Gegenbeispiele (falsch → richtig)
- `Rapsöl: nativ, kaltgepresst` → `Rapsöl: nativ`
- `Olivenöl: mild` (Artikel: 80 % raffiniert, 20 % nativ) → `Olivenöl: raffiniert und nativ`
- `Rotweinessig mit schwarzer Johannisbeere` → `Rotweinessig: Johannisbeere schwarz`
- `Sanbaizu: flüssig` in Warengruppe 11 → `Würzessig: Soja, konserviert` mit Marken-Klammer in Warengruppe 10
- `Phase Butterflavour` → `Bratfett: Butteraroma, flüssig / (Phase)`
- `Schweineschmalz / Griebenschmalz: trocken` → zwei GPs: `Schweineschmalz` und `Griebenschmalz`
- `Cidre-Essig` → `Cidreessig`
- `Frittierfett`, „offen“ (ohne Konsistenz) → `Frittierfett: fest`, „angenommen“

## Nicht belegt / Sonderfälle
- Güte nicht belegt: ohne Angabe, „offen“, außer Teil 3 Regel 6 (`regelwerk-gp-91-angabe-nicht-belegt`). Ein Verschnitt wird nie vermutet.
- Griebenschmalz mit weiteren Zutaten (Apfel, Zwiebel) und Butterschmalz mit Aroma: Prüfliste.
- Ghee und Butterschmalz sind zwei GPs.
- Marke beim Würzessig nicht belegt: `marke_offen`.

## Verwandte Regeln
- `regelwerk-gp-830-essig-oel` — Teil 1: Zustand, Güte, Balsamico, Säure
- `regelwerk-gp-832-wuerzsaucen-mischungen` — Würzsaucen in Warengruppe 10
- `regelwerk-gp-62-ein-name-je-ware` — Schreibweise, Synonymfeld
