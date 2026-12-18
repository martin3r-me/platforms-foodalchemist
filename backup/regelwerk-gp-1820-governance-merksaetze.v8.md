---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Governance, Status-Werte & Merksaetze
zweck: Legt Owner, Review-Zyklus und Status-Werte der GP-Pflege fest und fasst die Kernregeln zusammen.
---
# Regelwerk GP §18+§20 — Governance & Merksätze

> **Regelt:** Wer das GP-Regelwerk pflegt, welche Status-Werte ein GP annehmen kann und welche Kernsätze über allem stehen.

## §18 Governance

**Owner:** Dominique Beutin.

**Review-Cycle:** Quartalsweise via Skill `vault_audit_sync` — prüft:
- GPs ohne Pflicht-Pflichtangaben (§8) → Status `needs_review`
- GPs ohne `default_lieferantenartikel` → Status `needs_supplier_match`
- GPs mit `allergene_quelle: null` oder `unbekannt` → Status `needs_allergen_review`
- Doppelte GP-Namen
- Anti-Pattern-Verstoß (§12) durch Regex-Check

**Non-Food (WG 16):** Die Audit-Treffer „ohne Pflichtangaben (§8)“, „`allergene_quelle` null/unbekannt“ und „Zustand fehlt“ überspringen WG 16 → Dossier „§16+§18 Non-Food-Ausnahme“.

**Bei Verstoß:** Status auf `needs_review`, kein automatischer Block — die Datei bleibt nutzbar, taucht aber im Audit-Report auf.

**Status-Werte (vollständige Liste):**

| Status | Bedeutung | Quelle |
|--------|-----------|--------|
| `entwurf` | GP angelegt, weder LA noch alle Pflichtfelder | GP-Anlage initial |
| `needs_supplier_match` | LA-Match steht aus, Domain-Defaults aktiv | nach Anlage ohne LA |
| `needs_allergen_review` | Allergen-Quelle `unbekannt` oder Konfidenz `LOW` | LA-Regelwerk §10 |
| `needs_lead_la_review` | Kein Lead-LA bestimmbar (alle Kandidaten in Filtern rausgefallen) | LA-Regelwerk §8 |
| `needs_review` | Generischer Audit-Treffer, manuelle Prüfung nötig | vault_audit_sync |
| `aktiv` | Alle Pflichtfelder erfüllt + Lead-LA zugeordnet + Allergene HIGH/MED | Steady State |
| `archiviert` | GP nicht mehr aktiv, bleibt für Historie | manuell |

**Neue Pflichtangaben (§8.X) entstehen, wenn:**
- Ein neuer Begriff 3× in Excel/Briefing/Kunden-Anfrage auftaucht und in keine bestehende §8-Regel passt.

**Vokabular-Erweiterung (§9):** Owner entscheidet über Aufnahme neuer Verarbeitungs-/Zustands-Werte.

---

## §20 Merksätze

- **Warengruppe = WAS**, Produkttyp = ART, Attribute = WIE.
- **Singular** (Lemma-Form) verwenden — außer (a) Pluralia tantum / Lehnwörter (Spaghetti, Gnocchi, Penne) und (b) **Sammelware** in vier Gruppen: Eier, Hülsenfrüchte (Linsen, Kichererbsen), Nüsse/Kerne (Mandeln, Walnüsse), Beeren (Erdbeeren, Himbeeren). Echte Stückware (Apfel, Garnele, Dattel) bleibt Singular. → §6.1.
- **Grammatur** nur bei Portion; Fisch-Grammatur nur bei portioniertem Fisch, lose Filets ohne (§8.4).
- **Marke** nur nach §5: keine vergleichbare Spezifikation, Getränke (WG 15), Süßwaren/Eis-Markenartikel; sonst Qualität über §8.19.
- **Derivate** sind eigene GPs (§11): Konservierungs-Derivate wie Sauerkraut/Kimchi/Pickles (§11.1, `is_derivat=0`) ODER Nebenprodukt-Derivate wie Schalen/Karkassen/Parüren/Säfte (§11.2, `is_derivat=1` + `derivat_von_gp_id`).
- **Sorte** ist Bestandteil des Produktnamens, wo relevant (Apfel Boskoop, Reis Basmati, Mango Kent).
- **Verpackungsgewicht** ≠ GP-Stückgewicht. Ausnahme Getränke (WG 15): Einzelgebinde + Liter im Namen, Sammelgebinde nie (§7.1a).
- **Allergene** vererben von LA → GP → Basisrezept (§16).
- **Beispiele in §19 sind verbindlich.**
- **Struktur bleibt stabil – Attribute machen die Differenz.**
- **Echte Umlaute im GP-Namen.** `ae/oe/ue/ss` nur für Dateinamen, Marken, Eigennamen und Fremdwörter.
- **Non-Food = WG 16:** kein Zustand, keine Allergene, keine Nährwerte; Naming `Produkt: Eigenschaft, Größe`.
- **Non-Food ist nie Zutat**, nur Zubehör & Verpackung an der Darreichung.
- **Fehlende Food-Daten sind kein Beweis für Non-Food.**

## Verwandte Regeln
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben` — §7+§8
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular` — §4+§9
- `regelwerk-gp-12-anti-patterns` — §12
- `regelwerk-gp-16-18-non-food-allergen-audit-ausnahme` — Non-Food-Ausnahme im Audit
