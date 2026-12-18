---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Governance, Status-Werte & Merksaetze
zweck: Legt Owner, Review-Zyklus und Status-Werte der GP-Pflege fest und fasst die Kernregeln zusammen.
---
# Regelwerk GP §18+§20 — Governance & Merksätze (v3.8.0) — Teil 2

> **Regelt:** Wer das GP-Regelwerk pflegt, welche Status-Werte ein GP annehmen kann und welche Kernsätze über allem stehen.

## §20 Merksätze

- **Reihenfolge (v3.8.0):** Geschmack → Verarbeitung → Zuschnitt/Form → Zustand → Portion → Pflichtangabe / (Marke) / (Bio…). `TK` steht am Ende der Behandlung (`geschnitten, geräuchert, TK`); Getränke, Öle, Sirupe ohne Zustand, Kaffee/Tee/Kakaopulver mit `trocken`; Samen, Microgreens, Noodles Plural.

- **Warengruppe = WAS**, Produkttyp = ART, Attribute = WIE.
- **Singular** (Lemma-Form) verwenden — ausser (a) Pluralia tantum / Lehnwörter (Spaghetti, Gnocchi, Penne) und (b) **Sammelware** in vier Gruppen: Eier, Hülsenfrüchte (Linsen, Kichererbsen), Nüsse/Kerne (Mandeln, Walnüsse), Beeren (Erdbeeren, Himbeeren). Echte Stückware (Apfel, Garnele, Dattel) bleibt Singular. → §6.1.
- **Grammatur** nur bei Portion.
- **Marke** nur nach §5: keine vergleichbare Spezifikation, Süßwaren/Eis-Markenartikel; sonst Qualität über §8.19. **Getränke:** Gattung + Hersteller → `/ (Marke)` (`Ananassaft: Tetra Pak 1 l / (Happy Day)`), Markenprodukt → Marke bleibt Name (`Coca-Cola: Dose 0,33 l`).
- **Rezepturware** (Produkt aus mehreren Zutaten, „ein anderer Hersteller schmeckt anders, weil er anders kocht“: WG 13, Salate, belegte Brötchen/Sandwiches/Wraps, Brot & Backwaren, Fleischersatz, Feinkost/Saucen, Würzmischungen/Brühen) trägt Marke bzw. Hersteller als Klammer-Zusatz `/ (…)` (§5 Ausnahme 3): wörtlich aus dem Artikel, sonst Kurzname des Hersteller-Lieferanten, sonst ohne Klammer + `marke_offen` — nie den Händlernamen, nie erfunden; bei Lohnfertigung der Hersteller. Einzelzutat nur verarbeitet (Püree, TK-Gemüse, Pommes), Einzelgewürze, Rohware und Wurst (unabhängig von der WG): ohne Marke, Merkmale nach §8.19/§8.13. Gewürzte Snacks (Chips, gewürzte Nüsse, Popcorn, Cracker) zählen als Rezepturware; Händlername nie, Hersteller-Identität (Block = Block Menü, Lee = Lee Kum Kee) ein GP, Gebinde-Gewicht nie im Namen.
- **Derivate** sind eigene GPs (§11): Konservierungs-Derivate wie Sauerkraut/Kimchi/Pickles (§11.1, `is_derivat=0`) ODER Nebenprodukt-Derivate wie Schalen/Karkassen/Parüren/Säfte (§11.2, `is_derivat=1` + `derivat_von_gp_id`).
- **Sorte** ist Bestandteil des Produktnamens, wo relevant (Apfel Boskoop, Reis Basmati, Mango Kent).
- **Verpackungsgewicht** ≠ GP-Stückgewicht. **Ausnahme Getränke (WG 15):** Einzelgebinde mit Material (Glasflasche, PET-Flasche, Tetra Pak, Dose, Fass, Bag-in-Box) + Liter stehen im Namen (§7.1a, §8.6); Sammelgebinde nie.
- **Fisch-Grammatur** nur bei Portion (§8.4); lose Filets ohne Gramm.
- **Allergene** vererben von LA → GP → Basisrezept (§16, CLAUDE.md).
- **Beispiele in §19 sind verbindlich.**
- **Struktur bleibt stabil – Attribute machen die Differenz.**

---

## Verwandte Regeln
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380` — §7+§8
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380` — §4+§9
- `regelwerk-gp-12-anti-patterns-v380` — §12
- `regelwerk-gp-16-18-non-food-allergen-audit-ausnahme` — Non-Food-Ausnahme im Audit