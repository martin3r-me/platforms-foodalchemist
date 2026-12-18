---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Verbindliche Namens-Beispiele Warengruppen 12 & 13
zweck: Zeigt die verbindlichen GP-Namen für Trockenprodukte und Convenience-Komponenten.
---
# Regelwerk GP §19 — Beispiele Warengruppen 12 & 13 (v3.10.1)

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf). Beispiele nach dem Bestandslauf angepasst: Zustand hinten, Nüsse im Plural, einzelne Klammern, `pro Stück`.

> **Regelt:** Wie GP-Namen in den Warengruppen 12 (Trockenprodukte) und 13 (Convenience & Komponenten) konkret zu schreiben sind.

## §19 Beispiele pro Warengruppe (Fortsetzung)

> Diese Beispiele sind laut §20 Merksätze **verbindlich** (kein Freitext-Ermessen). Dieses Dossier deckt WG 12 und 13 ab; WG 01–05, WG 06–11 und WG 14–16 stehen in eigenen Dossiers.

### 12 Trockenprodukte

```text
Weizenmehl: trocken, Type 405  ← 12.1 Mehl; Type hinten
Pektin NH: trocken  ← Sorte im Namen
Xanthan: trocken  ← 12.2 Texturgeber
Mandeln: geröstet, gehobelt, trocken  ← Nüsse und Kerne im Plural
Erdnüsse: geröstet, trocken  ← nur geröstet: ohne Marke
Sesamsamen: trocken
Kakaopulver: trocken  ← Backzutat 12.4, ohne Marke
```
- Falsch → richtig: `Weizenmehl Type 405: fein, trocken` → `Weizenmehl: trocken, Type 405` · `Vollkornmehl: trocken` mit Roggen und Dinkel → teilen in `Roggenvollkornmehl: trocken` und `Dinkelvollkornmehl: trocken` · `Walnuss: gehackt, trocken` → `Walnüsse: gehackt, trocken` · `Sesamsaat: ganz, trocken` → `Sesamsamen: trocken` · `Xanthan: pulverförmig, trocken / (2 g pro 1 l, glutenfrei)` → `Xanthan: trocken`
- Nicht WG 12: Zucker und Honig liegen in 10.6 (`Puderzucker: trocken`); gesalzene oder gewürzte Nüsse in 09.6, mit Marke.
- Detail: `regelwerk-gp-835-reis-mehl-teigwaren`, `regelwerk-gp-836-backwaren-gewuerze-nuesse` (+ `-teil-2`, `-teil-4`), `regelwerk-gp-316-heimat-tabelle`

### 13 Convenience & Komponenten

> Subtyp (13.1-13.7) wird im YAML-Feld `sub_kategorie` geführt, NICHT im Produktnamen. WG 13 enthält nur Rezepturware; sie trägt die Marke in der Klammer.

```text
Kartoffelkrokette: TK / (Aviko)
Hähnchenschnitzel: paniert, gegart, TK / (Vossko)  ← paniert: immer WG 13
Rahmspinat: TK / (Iglo)
Sauerkraut: gegart, konserviert / (Kühne)  ← tischfertig gewürzt
Gemüsefond: konserviert, Konzentrat / (Knorr)  ← 13.3
Rinderbrühe: Pulver, trocken / (Knorr)  ← 13.4
Erbsensuppe: konserviert / (Unox)
Quiche: Ricotta, Spinat, TK / (Wewalka)  ← Füllung hinter dem Doppelpunkt
Cheesecake: im Weckglas, TK / (Star Culinar)  ← Eigenmarke zählt als Marke
Brötchen: Gouda, belegt, halbiert, frisch, mit Garnitur / (Freshcompany)
Mini Pizza Margherita: TK / (Heisters) / (Vegan)  ← jede Klammer einzeln
```
- Falsch → richtig: `Reissalat: schwarzer Reis, Avocado, Azukibohnen, TK / (Mambonito)` → Klammer `/ (D'Arta)`: Hersteller, nicht der Fantasiename · `Sauerkraut: gegart, verzehrfertig, konserviert` → `Sauerkraut: gegart, konserviert / (Kühne)` · `Brötchen mit Gouda: frisch, ohne Garnitur / (Freshcompany)` → `Brötchen: Gouda, belegt, frisch, ohne Garnitur / (Freshcompany)` · `Kartoffelsalat: fertig, kg, frisch` → `Kartoffelsalat: frisch` mit Marken-Klammer · `Mayonnaise: konserviert / (Heinz)` in 13.3 → gleiches GP in WG 10
- Marke nicht belegt: keine Klammer, intern Kennzeichen `marke_offen`. Ein reiner Händlername steht nie in der Klammer.
- Detail: `regelwerk-gp-51-rezepturware-gattungsliste`, `regelwerk-gp-52-marke-klammer-eigenmarken`, `regelwerk-gp-831-belegte-backwaren-eis-dessert`, `regelwerk-gp-832-wuerzsaucen-mischungen`

## Verwandte Regeln
- `regelwerk-gp-19-43-beispiele-warengruppen-14-15-v380` — Beispiele WG 14, 15 & 16
- `regelwerk-gp-19-13-beispiele-warengruppen-01-05-v380` — Beispiele WG 01–05
- `regelwerk-gp-19-23-beispiele-warengruppen-06-11-v380` — Beispiele WG 06–11
- `regelwerk-gp-313-convenience-klasse-detail-wg-13` — §3.13 Convenience-Subtypen
