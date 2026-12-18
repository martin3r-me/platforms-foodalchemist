---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel — Marke nur als Ausnahme
zweck: Entscheidet, wann ein GP eine Marke trägt und wann es generisch bleibt.
---
# Regelwerk GP §5+§10 — Markenregel (Marke nur als Ausnahme) (v3.10.0) — Teil 2

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Geltungsbereich nach Gattungsliste §5.1, Quelle der Marke nach §5.2. Entscheid Dominique 14.11.2026: gegartes Fleisch/Fisch; Regelklärung 14.11.2026: Fantasiename ohne Marke.

> **Regelt:** Welche Ware die Marke trägt, welche nie, und woher die Marke kommt. Teil 2 von 4.

### Grundregel (Fortsetzung 2)

  - **Geltungsbereich (Rezepturware):** Maßgeblich ist allein die Gattungsliste `regelwerk-gp-51-rezepturware-gattungsliste`; bei Widerspruch gilt sie. Ware ohne Listenzeile geht auf die Prüfliste. Die Marke tragen zum Beispiel: Paniertes, Geformtes, Gefülltes, Ware in Sauce; Saucen, Fonds, Suppen; Desserts, Fertiggerichte, Salate; alle Mischungen; Backwaren mit Rezeptur; gefüllte Pasta; Fleischersatz; Feinkost- und Würzsaucen; Würzmischungen; gewürzte Snacks und Nüsse; Cerealien; Konfitüre; Molkerei-Zubereitungen; Süßwaren und Eis; Kuvertüre (nur die Marke, nie die Linie). Beispiel: `Sour Cream: frisch / (Apostels)` und `Sour Cream: frisch / (Base Culinar)` sind zwei GPs.
  - **Ohne Marke bleiben** (`regelwerk-gp-51-rezepturware-gattungsliste-teil-2`): Rohware und Einzelzutaten (auch Einzelgewürze, Öl, Essig); natur gegarte Pflanzenware, geschnittene, pürierte oder vorfrittierte Ware (Pommes frites, Fruchtpüree, TK-Gemüse; gegartes Fleisch/Fisch trägt die Marke, WG 13); marinierte oder gewürzte Rohware und rohe Patties; nur geröstete Nüsse; Pflanzendrinks, Tofu; die Würzmittel der geschlossenen Liste (Sojasauce, Fischsauce, Tomatenmark und weitere); Kochgetränke. **Wurst bleibt immer ohne Marke, unabhängig von der Warengruppe** (auch Grill-, Brat- und Bockwurst in WG 13); Unterschiede über die Merkmale nach `regelwerk-gp-813-814-fleisch-wurst-herkunft-dry-aged-v380`. Frikadellen als Convenience-Rezeptur tragen die Marke.
    - Falsch: `Sojasauce: dunkel, konserviert / (Kikkoman)` → richtig: `Sojasauce: dunkel, konserviert`
  - **Quelle der Marke, Reihenfolge** (Einzelheiten: `regelwerk-gp-52-marke-klammer-eigenmarken`): (1) Die Marke steht **wörtlich** im Lieferantenartikel (Bezeichnung, `marketing_name`, Feld Marke): Herstellermarke oder eine Eigenmarke mit eigenem Markennamen (Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie). (2) Der Lieferant ist für diese Warenart **selbst Hersteller**: sein **Kurzname** (`/ (Heisters)`, `/ (Freshcompany)`, `/ (Weyers)`). Die Rolle gilt je Lieferant und Warenart. (3) Ein **eindeutiges Kürzel** im Artikel; der Lauf darf es selbst auflösen („TVB“ = The Vegetarian Butcher). (4) Sonst **ohne Klammer anlegen und als `marke_offen` führen** (nicht parken; die Marke wird nachgetragen); ein belegter Fantasiename steht dann allein in der Klammer (`regelwerk-gp-52-marke-klammer-eigenmarken-teil-2`). Nicht zuordenbare Kürzel („Teek.“, „Pom.“) werden nie geraten: `marke_offen`, das Kürzel kommt auf die Prüfliste.
  - **Der reine Händlername steht nie in der Klammer:** Chefs Culinar, Hanos, Handelshof, Delta Fleisch, Gilde, Edna. Falsch: `Croissant: TK, 60 g pro Stück / (Edna)` → richtig: `Croissant: TK, 60 g pro Stück`, Kennzeichen `marke_offen`.
  - **Lohnfertigung:** Fertigt ein Hersteller für eine Kundenmarke, kommt der **Hersteller** in die Klammer (Weyers backt für Broich → `/ (Weyers)`). Die KI erfindet nie einen Namen.
  - **Marke fehlt, mehrere Lieferanten:** zusammenlassen, wenn Bezeichnung und Stückgewicht übereinstimmen (die Marke eines belegten Artikels gilt dann für das GP), sonst teilen. Nie nur wegen des Gebindes teilen.

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — Teil 1
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-3` — Teil 3
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-4` — Teil 4
