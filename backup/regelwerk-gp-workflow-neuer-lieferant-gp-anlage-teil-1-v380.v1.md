---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Workflow Neuer Lieferant und GP-Anlage
zweck: Beschreibt Schritt fuer Schritt, wie ein neuer Lieferant eingestuft und seine Artikel und GPs nach Regelwerk v3.8.0 angelegt werden.
---
# Workflow: Neuer Lieferant und GP-Anlage (v1.0, basiert auf Regelwerk GP v3.8.0)

Ziel: Jeder Lieferantenartikel landet am richtigen Grundprodukt (GP). Neue GPs entstehen sauber nach Regelwerk v3.8.0. Nichts wird geraten.

## 1. Neuer Lieferant kommt dazu

1. Necta legt den Lieferanten an. Seine Rolle steht auf **offen**. Er wird wie ein Händler behandelt: Sein Name kommt nie in eine GP-Klammer.
2. **Lieferanten → Filter „Lieferant einstufen“** zeigt ihn, sobald er Rezepturware liefert. Die Leitstelle meldet das als Signal.
3. Einstufen (nur Admin, Block „Marke & Rolle“):
   - **Hersteller** (Bäckerei, Manufaktur, Produzent): Kurzname für die Klammer setzen, z. B. „Heisters“.
   - **Händler** (Chefs Culinar, Hanos, Handelshof …): kein Kurzname. Eigenmarken und Kürzel eintragen, z. B. BC → Base Culinar, HT → Hi Taste.
4. Lohnfertigung: In die Klammer kommt der Hersteller, nie der Kunde („Weyers“, nicht „Broich“).

## 2. Neue Artikel zuordnen (Abgleich)

1. Der GP-Abgleich sucht Kandidaten. Er verknüpft automatisch nur bei exaktem Treffer oder hoher Sicherheit mit passenden Merkmalen.
2. Die **Allergen-Sperre** blockiert jede Verknüpfung, bei der ein „enthalten“-Allergen oder ein Zusatzstoff abweicht. Dann gilt: anderes Produkt (eigenes GP) oder Datenfehler beim Lieferanten (klären, nicht umgehen).
3. **Rezepturware von einem anderen Hersteller** kommt nie an ein bestehendes Marken-GP, sondern bekommt ein eigenes GP.
