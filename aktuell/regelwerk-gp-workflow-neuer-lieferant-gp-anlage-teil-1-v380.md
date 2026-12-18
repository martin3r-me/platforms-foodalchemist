---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Workflow Neuer Lieferant und GP-Anlage
zweck: Beschreibt Schritt für Schritt, wie ein neuer Lieferant eingestuft und seine Artikel und GPs nach Regelwerk v3.10.0 angelegt werden.
---
# Workflow: Neuer Lieferant und GP-Anlage — Teil 1 (Lieferant, Abgleich) (v1.0, Regelwerk GP v3.10.0)

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Händlername nie in der Klammer, Eigenmarken mit eigenem Markennamen zählen als Marke; Rolle je Lieferant und Warenart; Verweise auf §5.1 und §5.2.

Ziel: Jeder Lieferantenartikel landet am richtigen Grundprodukt (GP). Neue GPs entstehen sauber nach Regelwerk v3.10.0. Nichts wird geraten.

## 1. Neuer Lieferant kommt dazu

1. Necta legt den Lieferanten an. Seine Rolle steht auf **offen**. Er wird wie ein Händler behandelt: Sein Name kommt nie in eine GP-Klammer.
2. **Lieferanten → Filter „Lieferant einstufen“** zeigt ihn, sobald er Rezepturware liefert. Die Leitstelle meldet das als Signal.
3. Einstufen (nur Admin, Block „Marke & Rolle“):
   - **Hersteller** (Bäckerei, Manufaktur, Produzent): Kurzname für die Klammer setzen, z. B. „Heisters“. Die Rolle gilt je Lieferant und Warenart: Wer nur einen Teil seiner Ware selbst herstellt, ist nur dafür Hersteller.
   - **Händler** (Chefs Culinar, Hanos, Handelshof, Delta Fleisch, Gilde, Edna): kein Kurzname. Der reine Händlername steht nie in der Klammer. Als Marke zählen nur Eigenmarken mit eigenem Markennamen: Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie. Ihre Kürzel eintragen, z. B. BC → Base Culinar, HT → Hi Taste.
   - Richtig: `Sour Cream: frisch / (Base Culinar)`. Falsch: `Sour Cream: frisch / (Chefs Culinar)`.
4. Lohnfertigung: In die Klammer kommt der Hersteller, nie der Kunde („Weyers“, nicht „Broich“).

Einzelheiten zur Klammer: `regelwerk-gp-52-marke-klammer-eigenmarken`.

## 2. Neue Artikel zuordnen (Abgleich)

1. Der GP-Abgleich sucht Kandidaten. Er verknüpft automatisch nur bei exaktem Treffer oder hoher Sicherheit mit passenden Merkmalen.
2. Die **Allergen-Sperre** blockiert jede Verknüpfung, bei der ein „enthalten“-Allergen oder ein Zusatzstoff abweicht. Dann gilt: anderes Produkt (eigenes GP) oder Datenfehler beim Lieferanten (klären, nicht umgehen).
3. **Rezepturware von einem anderen Hersteller** kommt nie an ein bestehendes Marken-GP, sondern bekommt ein eigenes GP. Was Rezepturware ist, entscheidet die Gattungsliste: `regelwerk-gp-51-rezepturware-gattungsliste`.
4. Fehlt die Marke bei Artikeln mehrerer Lieferanten: zusammenlassen, wenn Bezeichnung und Stückgewicht übereinstimmen; sonst teilen. Nie nur wegen des Gebindes teilen.

## Verwandte Regeln
- `regelwerk-gp-workflow-neuer-lieferant-gp-anlage-teil-2-v380` — Teil 2: GP anlegen, Marke offen, Checkliste
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5 Markenregel
