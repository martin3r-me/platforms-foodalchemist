---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Convenience-Subtypen 13.1 bis 13.7
zweck: Definiert die sieben Convenience-Subtypen der Warengruppe 13 (nur Rezepturware) und grenzt sie gegen Knabbereien (WG 09) ab.
---
# Regelwerk GP §3.13 — Convenience-Klasse (Detail WG 13)

> **Stand:** v3.10.1, 14.11.2026 (Bestandslauf). Entscheid Dominique 14.11.2026: Regel 2 (Fisch: nachts), Sets; Regelklärung 14.11.2026: Fingerfood.

### Was in WG 13 gehört (ab v3.10.0)

1. WG 13 enthält nur Rezepturware. Ob eine Ware Rezepturware ist, entscheidet die Gattungsliste: `regelwerk-gp-51-rezepturware-gattungsliste`. Rezepturware trägt die Marke in der Klammer.
2. Gegartes Fleisch, Geflügel und Fisch gehört nach WG 13, auch natur oder nur mit Salz (`regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht-teil-4`), auch gegarter Aufschnitt ohne Pökelung (Roastbeef, 13.2). Heißgeräucherter Fisch, gegarte Meeresfrüchte: WG 05 (`regelwerk-gp-824-fisch-detail-teil-5`). Gegarte pflanzliche Einzelzutat (Kartoffel) bleibt in der WG der Rohware; geschnitten, püriert, vorfrittiert ist keine Rezepturware.
3. Panierte Ware, auch Fleisch und Fisch, ist Rezepturware und gehört in WG 13.
4. Kalte Würz- und Feinkostsaucen (Mayonnaise, Ketchup, Senf, Dressing) und kalte Würzzubereitungen (Pesto, Chutney, Dip, Marinade) gehören in WG 10, Eis und Sorbet in 09.5. Streitfälle: `regelwerk-gp-316-heimat-tabelle`.
5. Fertig gegarte geformte Ware (Frikadelle, Hackbällchen, Köttbullar) ist Rezepturware in WG 13 mit Marke. Rohe geformte oder gefüllte Fleischware bleibt in WG 04 ohne Marke. Terrine und Pastete im Teig: WG 13 mit Marke; kochwurstartige Pastete: 04.7.
6. Die Untergruppe folgt der Verwendung, nicht dem Stückgewicht. Namen, Gewicht und Untergruppe der Fertiggerichte: `regelwerk-gp-838-fertiggerichte-feinkost`.

Beispiele (richtig):
- `Hähnchenschnitzel: paniert, gegart, TK / (Vossko)` → WG 13
- `Kartoffelkrokette: TK / (Aviko)` → WG 13
- `Köttbullar: gegart, TK, 15 g pro Stück / (Dafgårds)` → WG 13 (13.1)

Gegenbeispiele (falsch → richtig):
- `Kartoffel: gegart, geschält, frisch` in 13.1 → WG 01 (01.2)
- `Hähnchenbrust: gegart, TK, 100 g pro Stück` in WG 04 → WG 13 mit Marke
- `Mayonnaise: konserviert / (Heinz)` in 13.3 und `Marinade: Paprika, konserviert / (Knorr)` in 13.2 → WG 10
- rohe `Frikadelle` in 13.1 → WG 04, ohne Marke

### §3.13 Convenience-Klasse (Detail)

| Subtyp | Definition | Beispiele |
|--------|------------|-----------|
| 13.1 Komponenten warm | Modul, das warm in ein Gericht eingebaut wird | Vorgegarte Kartoffelgratins, Polenta-Schnitten, Risotto-Basis |
| 13.2 Komponenten kalt | Modul, das kalt eingebaut wird | Feinkostsalate, Aufstriche, Hummus |
| 13.3 Saucen & Fonds (fertig) | Warme Sauce oder Fond, auch als Pulver, Paste oder Konzentrat | Demi-Glace fertig, Hollandaise-Konserve |
| 13.4 Suppen & Brühen (fertig) | Suppe oder Brühe, auch als Pulver, Paste oder Konzentrat | Rinderbrühe Konserve, Fertig-Veloute |
| 13.5 Dessertkomponenten | Patisserie-Modul | Vorgebackene Böden, Mousse-Pulver, Dessertsaucen, Coulis |
| 13.6 Dekokomponenten | Garnitur-Modul | Essbare Blüten, Croutons, Dekor-Pulver |
| 13.7 Komplettgerichte & Fingerfood | Heat-and-eat; Fingerfood bis ~50 g aus der Hand | Lasagne, Wraps, Börek-Taschen, Yakitori, Chicken Sticks, Lunchpakete |

**Definition „fertig“:** ohne weitere Zubereitung nach Erwärmung verzehrfertig. In 13.3 und 13.4 liegen zusätzlich Pulver, Paste und Konzentrat.

**Knabbereien (09) vs. Snacks (13):**
- `09 Knabbereien` = klassischer Snack-Riegel oder Knabber-Artikel (Chips, Cracker, Nüsse als Snack-Mix, Salzstangen).
- `13.7 Fingerfood` = vorgefertigte Mini-Speisen bis ~50 g (Mini-Quiches, Tartelettes, Börek-Taschen): `regelwerk-gp-838-fertiggerichte-feinkost-teil-3` Regel 9.

## Verwandte Regeln
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-2-v380`
- `regelwerk-gp-838-fertiggerichte-feinkost` (Teile 4, 5)
- `regelwerk-gp-832-wuerzsaucen-mischungen-teil-2`
