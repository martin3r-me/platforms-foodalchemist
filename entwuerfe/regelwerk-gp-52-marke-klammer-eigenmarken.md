---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Marken-Klammer – Hersteller, Eigenmarken, Kürzel, fehlende Marke
zweck: Legt fest, welcher Name in der Marken-Klammer steht, woher er kommt und was gilt, wenn die Marke fehlt.
---
# Regelwerk GP §5.2 — Marken-Klammer: Hersteller, Eigenmarken, Kürzel, fehlende Marke

> **Regelt:** Inhalt und Quelle der Klammer `/ (Marke)` bei Rezepturware. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
In der Klammer standen Marken, Produktlinien, Fantasienamen und Händler durcheinander. Dann erkennt niemand, ob zwei GPs dieselbe Ware sind.

## Regel
1. Eine Marken-Klammer trägt nur Rezepturware: `regelwerk-gp-51-rezepturware-gattungsliste`.
2. In der Klammer steht der Hersteller bzw. die Dachmarke, nie die Produktlinie.
3. Ein Fantasie- oder Linienname kommt nur dazu, wenn zwei GPs derselben Marke sonst gleich hießen: `/ (D'Arta, Mambonito)`.
4. Quelle der Marke, in dieser Reihenfolge:
   - a) wörtlich im Artikel (Bezeichnung, Marketingname, Feld Marke);
   - b) Kurzname des Lieferanten, wenn er für diese Warenart selbst Hersteller ist. Die Rolle gilt je Lieferant und Warenart;
   - c) ein eindeutiges Kürzel im Artikel. Der Lauf darf es selbst auflösen („TVB“ = The Vegetarian Butcher).
   - Sonst: keine Klammer, Kennzeichen `marke_offen`. Mehrdeutige Kürzel und Codes ergeben `marke_offen`.
5. Ein reiner Händlername steht nie in der Klammer: Chefs Culinar, Hanos, Handelshof, Delta Fleisch, Gilde, Edna.
6. Als Marke zählen diese Eigenmarken der Händler: Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie.
7. Lohnfertigung: In der Klammer steht der Hersteller, nicht die Marke des Kunden.
8. Verschiedene Hersteller = verschiedene GPs.
9. Fehlt die Marke und hängen Artikel mehrerer Lieferanten am GP: zusammenlassen, wenn Bezeichnung und Stückgewicht übereinstimmen. Die Marke eines belegten Artikels gilt dann für das GP. Sonst teilen. Nie nur wegen des Gebindes teilen.
10. Jede Klammer steht einzeln: `/ (Wanted) / (Bio)`, nie `(Wanted, Bio)`. Reihenfolge: `regelwerk-gp-94-zusatz-klammern`.

## Beispiele (richtig)
- `Kartoffelkrokette: TK / (Aviko)`
- `Sour Cream: frisch / (Base Culinar)`
- `Salatmischung: Eisbergsalat, Möhre, Radieschen, frisch / (Kluth)` (Kluth stellt eigene Salatmischungen selbst her)
- `Mini Pizza Margherita: TK / (Heisters) / (Vegan)`
- `Nudel Stick Teriyaki: TK, 20 g pro Stück` mit zwei gleichen Artikeln zweier Lieferanten: ein GP.

## Gegenbeispiele (falsch → richtig)
- `/ (Mambonito)` → `/ (D'Arta)`
- `/ (Euro Mix)` → `/ (Ardo)`
- `/ (Heisters, vegan)` → `/ (Heisters) / (Vegan)`
- `Croissant: TK, 60 g pro Stück / (Edna)` → `Croissant: TK, 60 g pro Stück`, Kennzeichen `marke_offen`. Edna ist Händler; auch die Linie `(Fix und fertig)` zählt nicht.
- `Gulaschsuppe: TK` mit zwei verschiedenen Suppen zweier Lieferanten → zwei GPs, je mit Marke oder `marke_offen`.
- `Bohnensalat: frisch / (Kluth)`, wortgleich auch bei einem anderen Lieferanten → Fremdware; ohne Klammer, `marke_offen`.

## Nicht belegt / Sonderfälle
- `marke_offen` ist ein internes Kennzeichen. Es steht nie im Namen.
- Kuvertüre und Schokolade: nur die Marke, nie die Linie; Regel 3 gilt dort nicht.
- Wurst und die übrige Nein-Liste tragen nie eine Marke: `regelwerk-gp-51-rezepturware-gattungsliste-teil-2`.
- Getränke: Brauerei bzw. Weingut nach `regelwerk-gp-828-getraenke-namen`.

## Verwandte Regeln
- `regelwerk-gp-51-rezepturware-gattungsliste` — wer die Marke trägt
- `regelwerk-gp-94-zusatz-klammern` — Reihenfolge aller Klammern
- `regelwerk-gp-827-ersatzprodukte` — Kürzel bei Ersatzprodukten
- `regelwerk-gp-832-wuerzsaucen-mischungen` — Lieferant als Hersteller oder Händler
