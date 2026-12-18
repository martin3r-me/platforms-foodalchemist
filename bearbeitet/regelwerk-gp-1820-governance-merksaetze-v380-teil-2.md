---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Governance, Status-Werte & Merksätze
zweck: Legt Owner, Review-Zyklus und Status-Werte der GP-Pflege fest und fasst die Kernregeln zusammen.
---
# Regelwerk GP §18+§20 — Governance & Merksätze (v3.10.0) — Teil 2

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Merksatz Marke: Fantasiename steht mit in der Klammer.

> **Regelt:** Welche Kernsätze über allem stehen (§20).

## §20 Merksätze

- **Ein GP = eine Ware.**
- **Reihenfolge:** Geschmack → Verarbeitung → Zuschnitt/Form → Zustand → `x g|ml pro Stück` → Pflichtangabe / (Marke) / (Land) / (Bio) / (MSC) / (Vegan) / (Glutenfrei) / (Laktosefrei); jede Klammer einzeln. `TK` steht am Ende der Behandlung (`geschnitten, geräuchert, TK`); Getränke, Öle, Essig, Sirupe, Honig ohne Zustand, Kaffee/Tee/Kakaopulver mit `trocken`; Samen, Microgreens, Noodles Plural.
- **Warengruppe = WAS**, Produkttyp = ART, Attribute = WIE.
- **Singular** verwenden — außer (a) Pluralia tantum / Lehnwörter (Spaghetti, Gnocchi, Penne) und (b) den vier Sammelware-Gruppen Eier, Hülsenfrüchte (Linsen), Nüsse & Kerne (Mandeln) und Beeren (Himbeeren). Echte Stückware (Apfel, Garnele, Dattel) steht im Singular. → §6.1.
- **Echte Umlaute im GP-Namen.** `ae/oe/ue/ss` nur für Dateinamen, Marken, Eigennamen und Fremdwörter.
- **Grammatur** nur als Stückgewicht, **exakt** wie im Artikel: nicht runden, keine Toleranz, Spanne bleibt Spanne. Hergestellte Stückware trennt immer; Fleisch, Geflügel und Fisch nur unter 1 kg je Stück; Obst- und Gemüse-Kaliber nie (`regelwerk-gp-75-stueckgewicht-portionspackung`).
- **Marke** steht nie im Namen, nur in der Klammer `/ (Marke)` (ein Fantasiename aus dem Artikel mit darin: `/ (Haribo, Weiße Mäuse)`), und nur bei **Rezepturware** laut Gattungsliste (`regelwerk-gp-51-rezepturware-gattungsliste`). Marke nicht belegt: ohne Klammer + `marke_offen`, nie erfunden (`regelwerk-gp-52-marke-klammer-eigenmarken`). Sonst ohne Marke, Qualität über §8.19. **Getränke:** Gattung + Hersteller → `/ (Marke)` (`Ananassaft: Tetra Pak 1 l / (Happy Day)`), Markenprodukt ohne Gattungsnamen → Marke ist der Name (`Coca-Cola: Dose 0,33 l`).
- **Händlername nie in der Klammer** (Chefs Culinar, Hanos, Handelshof, Edna); als Marke zählen nur die Eigenmarken Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie.
- **Zustand ohne Beleg folgt der Lagerung:** gekühlt `frisch`; ungekühlt haltbar, nicht trocken `konserviert`; `trocken` nur rieselfähig/hart; `TK` nur mit Beleg (`regelwerk-gp-92-zustand-nach-lagerung`).
- **Pflichtangabe nicht belegt:** üblicher Wert + „angenommen“; sonst hängt der Artikel am einzigen GP mit belegter Angabe („angenommen“), bei mehreren oder keinem „offen“ — nie raten (`regelwerk-gp-91-angabe-nicht-belegt`).
- **Derivate** sind eigene GPs (§11): Konservierungs-Derivate wie Sauerkraut/Kimchi/Pickles (§11.1, `is_derivat=0`) ODER Nebenprodukt-Derivate wie Schalen/Karkassen/Parüren/Säfte (§11.2, `is_derivat=1` + `derivat_von_gp_id`).
- **Sorte** ist Bestandteil des Produktnamens, wo relevant (Apfel Boskoop, Reis Basmati, Mango Kent).
- **Verpackungsgewicht** ≠ GP-Stückgewicht; Gebinde-, Füll- und Abtropfgewicht nie im Namen. **Ausnahme Getränke (WG 15):** Einzelgebinde mit Material + Liter stehen im Namen (§7.1a, §8.6); Sammelgebinde nie.
- **Allergene** vererben von LA → GP → Basisrezept (§16).
- **Non-Food = WG 16:** kein Zustand, keine Allergene, keine Nährwerte; Benennung `Produkt: Eigenschaft, Größe`.
- **Non-Food ist nie Zutat**, nur Zubehör & Verpackung an der Darreichung.
- **Fehlende Food-Daten sind kein Beweis für Non-Food.**
- **Beispiele in §19 sind verbindlich.**
- **Struktur bleibt stabil – Attribute machen die Differenz.**

## Verwandte Regeln
- `regelwerk-gp-1820-governance-merksaetze-v380` — Teil 1: §18 Governance
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380` — §7+§8
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380` — §4+§9
