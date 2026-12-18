---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Angabe nicht belegt, Teil 3 – was als Beleg zählt, Lieferanten-Kürzel, Händlerware ohne Zustand, Mischung ohne Zutatenliste
zweck: Legt fest, dass nur der Lieferanten-Artikel eine Angabe belegt (nie der Necta-Name), wie unauflösbare Kürzel behandelt werden und was bei Händlerware ohne Zustand und Mischungen ohne Zutatenliste gilt.
---
# Regelwerk GP §9.1 Teil 3 — Beleg, Kürzel, Händlerware, Mischung ohne Zutaten

> **Regelt:** Fortsetzung von `regelwerk-gp-91-angabe-nicht-belegt` (Teil 1 und 2); die Reihenfolge dort gilt. Stand v3.10.1, 14.11.2026; Entscheid Dominique 14.11.2026 (Regel 1–2); Regelklärung 14.11.2026, Prüfliste Bestellartikel (Regel 3–7).

## Warum
Zustand, Füllung, Sorte und Marke stammten oft nur aus dem Necta-Produktnamen. Kürzel wie „KV“ oder „P/Ro“ wurden geraten.

## Regel
**Was belegt**
1. Beleg ist nur der Lieferanten-Artikel: Bezeichnung, Zutatenliste, Produktpass bzw. Datenblatt, Marken-Feld des Artikels (`necta_brand`). Der Necta-Produktname und die Necta-Einordnung zählen nicht, auch nicht als „angenommen“ (Entscheid Dominique: „Wir müssen nach den Lieferanten-Artikeln gehen, nicht nach GP.“).
2. Was nur Necta nennt, behandelt der Lauf als nicht belegt: üblicher Wert aus der Liste, sonst Regel 3 aus Teil 1 („offen“).

**Kürzel**
3. Lässt sich ein Lieferanten-Kürzel nicht sicher auflösen, wird nie geraten: GP ohne die Angabe, Kennzeichen „offen“, Kürzel in die Kürzel-Liste für den Einkauf (Kurator). Beispiele (Stand 14.11.2026): Chefs „Castell.“, „TK Pom.“, „KV“; CGC „P/Ro“; „PdC“, „W.B.“, „JG“.
4. Aufgelöste Kürzel kommen als Liste ins Regelwerk; bis dahin gelten die Kürzel in `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-3` und die Chefs-Culinar-Markenkürzel Kn., Oet., Ma., BC, Göt., Naarm. (14.11. nachts; Auflösung: Kürzel-Liste des Kurators). EPOS-Kürzel (DAV, CTZ, AZF): „offen“, bis eine Tabelle vorliegt.

**Händlerware ohne Zustand**
5. Händler-Frischware ohne Zustand im Artikel (Tapenade, Brühe, Saucen, Brot frisch oder TK): kein üblicher Wert, „offen“. Ausnahme: Der Artikel nennt Kühlung oder „frisch“ (`regelwerk-gp-92-zustand-nach-lagerung` Regel 8).

**Mischung ohne Zutatenliste**
6. Fehlt bei einer Mischung die Zutatenliste (Mixsalat, Gemüsemischung „Spieltag“): `Salatmischung` bzw. `Gemüsemischung` ohne Bestandteile, Fantasiename in der Klammer (`regelwerk-gp-52-marke-klammer-eigenmarken-teil-2` Regel 1), „offen“.
7. Bestandteile nie aus dem Necta-Namen oder aus einem Lieferanten-Text in fremder Sprache raten („Sla rood“ ist keine Salatsorte).
8. Die Tierart wird nie angenommen, auch nicht vom einzigen belegten GP (halal-, Schwein- und Rind-Merkmale; `regelwerk-gp-16-allergen-vererbung-teil-2`).

## Beispiele (richtig)
- Artikel „Mini Quiche Schinken 30 g“, Necta „… Lauch … TK“ → `Mini-Quiche: Schinken, 30 g pro Stück`, Zustand „offen“, `marke_offen` (Delta ist Händler)
- Artikel „Veg.Blum.k.Kä.Medail.KV“ → Name ohne die KV-Angabe, „offen“, „KV“ auf die Kürzel-Liste
- `Tapenade: Paprika, gegrillt` ohne Zustand, „offen“
- `Gemüsemischung / (Spieltag)`, Zustand „offen“, `marke_offen`

## Gegenbeispiele (falsch → richtig)
- `Mini-Quiche: Schinken, Lauch, TK, 30 g pro Stück` (Lauch und TK nur aus Necta) → `Mini-Quiche: Schinken, 30 g pro Stück`, „offen“
- `Rote Bete: gegart, Würfel 10 mm` (gegart nur aus Necta) → `Rote Bete: Würfel 10 mm`, „offen“
- „KV“ als `vorgebacken` gelesen → nicht schreiben, Kürzel-Liste
- `Tapenade: Paprika, frisch` (frisch nach Lagerung angenommen, Artikel ohne Kühlhinweis) → ohne Zustand, „offen“

## Nicht belegt / Sonderfälle
- Marke nur aus dem Necta-Produktnamen oder der Einordnung (Debic, Bibigo, Tulip), nicht im Marken-Feld des Artikels: nicht belegt, `marke_offen` (`regelwerk-gp-52-marke-klammer-eigenmarken-teil-2` Regel 8).

## Verwandte Regeln
- `regelwerk-gp-91-angabe-nicht-belegt` · `regelwerk-gp-92-zustand-nach-lagerung` · `regelwerk-gp-832-wuerzsaucen-mischungen`
