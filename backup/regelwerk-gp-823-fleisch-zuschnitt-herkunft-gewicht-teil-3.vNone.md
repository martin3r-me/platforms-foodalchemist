---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Fleisch: geformte, gefüllte und gegarte Ware (Teil 3)
zweck: Legt fest, wann geformte, gefüllte und gegarte Fleischware in der Fleisch-Warengruppe ohne Marke bleibt und wann sie als Rezepturware mit Marke in die Warengruppe 13 gehört.
---
# Regelwerk GP §8.23 — Fleisch: geformte, gefüllte und gegarte Ware (Teil 3 von 3)

> **Regelt:** Warengruppe und Marke bei Frikadelle, Hackbällchen, Cevapcici, Köfte, Rollbraten, gefüllter Ware, Gyros, Pulled Pork. Stand v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf).

## Warum
Dieselbe gegarte Frikadelle lag einmal in Warengruppe 04 und einmal in Warengruppe 13. Es entscheidet jetzt allein: roh oder fertig gegart, natur oder gewürzt.

## Regel
1. **Roh geformt** (Frikadelle, Hackbällchen, Cevapcici, Köfte, Hackbraten, Patty): Warengruppe 04, ohne Marke.
2. **Roh gefüllt oder gerollt** (gefüllte Keule, gefüllte Brust, Rollbraten, Roulade): Warengruppe 04, ohne Marke. `gefüllt` steht als Verarbeitung; ist die Füllung belegt, steht sie davor als erste Angabe (`Hähnchenkeule: Spinat, gefüllt, frisch`).
3. **Fertig gegart und geformt oder gefüllt:** Rezepturware, Warengruppe 13, mit Marken-Klammer. `gegart` steht als Verarbeitung.
4. **Gegart und gewürzt, mariniert oder in Sauce** (Gyros gegart, Pulled Pork, Sous-vide-Rippchen mit Marinade): Rezepturware, Warengruppe 13, mit Marke.
5. **Natur gegarte Einzelzutat** (Hähnchenbrustfilet gegart, sous-vide ohne Würzung): bleibt in Warengruppe 04, ohne Marke.
6. **Marinierte und gewürzte Rohware** bleibt in Warengruppe 04, ohne Marke (Teil 2, Regel 7).
7. **`roh`** steht, wenn der Artikel es belegt und es dieselbe Ware auch gegart als GP gibt, auch in Warengruppe 13 (Frikadelle, Hackbällchen, Cevapcici, Köfte, Gyros). Beim Patty steht es nicht.
8. **Gewicht:** Geformte Ware ist hergestellte Stückware. Jedes Stückgewicht trennt.
9. **Tierart und Mischungen:** `regelwerk-gp-821-wurst-schinken-zustand-teil-2`.
10. **Namen (Startliste 14.11.2026, noch nicht einzeln bestätigt):** `Frikadelle` (Synonyme Bulette, Fleischpflanzerl, Fleischküchle), `Hackbällchen` (Synonyme Fleischbällchen, Meatball). `Gyros` ist ein eingeführter Name. „Pulled“ wird `gezupft`, Name ist das Teilstück (`regelwerk-gp-838-fertiggerichte-feinkost`).

## Beispiele (richtig)
`(Marke)` steht hier für die Marke des Artikels.
- `Rinderfrikadelle: roh, TK, 100 g pro Stück` → Warengruppe 04
- `Schweinerollbraten: frisch` → Warengruppe 04
- `Hähnchenkeule: gefüllt, frisch` → Warengruppe 04
- `Gyros: roh, frisch` → Warengruppe 04
- `Hähnchenbrustfilet: gegart, TK, 100 g pro Stück` → Warengruppe 04
- `Rinderfrikadelle: gegart, TK, 100 g pro Stück / (Marke)` → Warengruppe 13
- `Gyros: gegart, TK / (Marke)` → Warengruppe 13
- `Schweineschulter: gezupft, gegart, TK / (Marke)` → Warengruppe 13

## Gegenbeispiele (falsch → richtig)
- `Rinderfrikadelle: gegart, TK, 100 g pro Stück` ohne Marke in Warengruppe 04 → Warengruppe 13, mit Marke; ist keine belegt: Kennzeichen `marke_offen`
- `Rinderfrikadelle: roh, TK, 100 g pro Stück / (Marke)` in Warengruppe 13 → Warengruppe 04, ohne Marke
- Rohe und gegarte Frikadelle an einem GP → teilen nach Artikeln
- `Bulette: roh, frisch` → `Frikadelle: roh, frisch`
- `Hähnchenbrustfilet: gegart, TK / (Marke)` in Warengruppe 13 (Artikel ohne Würzung) → Warengruppe 04, ohne Marke

## Nicht belegt / Sonderfälle
- Unklar, ob roh oder gegart, oder ob gewürzt: nicht umhängen, Prüfliste.
- Panierte Ware, auch im Backteig oder mehliert: immer Warengruppe 13 mit Marke (Teil 2, Regel 9).
- Pasteten, Terrinen, Sülzen, Rillettes: offen, siehe `regelwerk-gp-821-wurst-schinken-zustand-teil-2`.

## Verwandte Regeln
- `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht` — Teil 1
- `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht-teil-2` — Teil 2
- `regelwerk-gp-51-rezepturware-gattungsliste` — was Rezepturware ist
- `regelwerk-gp-838-fertiggerichte-feinkost` — gegarte Ware in Warengruppe 13
