---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Governance, Status-Werte & Merksätze
zweck: Legt Owner, Review-Zyklus und Status-Werte der GP-Pflege fest und fasst die Kernregeln zusammen.
---
# Regelwerk GP §18+§20 — Governance & Merksätze (v3.10.0)

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Verweise auf die neuen Regeln für nicht belegte Angaben und die Wortliste ergänzt; mit Teil 2 (§20 Merksätze) verkettet.

> **Regelt:** Wer das GP-Regelwerk pflegt, welche Status-Werte ein GP annehmen kann und welche Kernsätze über allem stehen.

## §18 Governance

**Owner:** Dominique Beutin.

**Review-Cycle:** Quartalsweise via Skill `vault_audit_sync` — prüft:
- GPs ohne Pflicht-Pflichtangaben (§8) → Status `needs_review`. Fehlt die Angabe im Artikel, gilt `regelwerk-gp-91-angabe-nicht-belegt`: üblicher Wert + Kennzeichen „angenommen“, sonst „offen“ oder Prüfliste; nie raten.
- GPs ohne `default_lieferantenartikel` → Status `needs_supplier_match`
- GPs mit `allergene_quelle: null` oder `unbekannt` → Status `needs_allergen_review`
- Doppelte GP-Namen
- Anti-Pattern-Verstoß (§12) durch Regex-Check

**Non-Food (WG 16):** Die Audit-Treffer „ohne Pflichtangaben (§8)“, „`allergene_quelle` null/unbekannt“ und „Zustand fehlt“ überspringen WG 16 → `regelwerk-gp-16-18-non-food-allergen-audit-ausnahme`.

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

**Vokabular-Erweiterung (§9):** Owner entscheidet über Aufnahme neuer Verarbeitungs-/Zustands-Werte. Die Wortliste ist geschlossen (`regelwerk-gp-93-wortliste-zuschnitt-verarbeitung`); ein Wort, das dort fehlt, geht auf die Prüfliste.

---

## Verwandte Regeln
- `regelwerk-gp-1820-governance-merksaetze-v380-teil-2` — Teil 2: §20 Merksätze
- `regelwerk-gp-12-anti-patterns-v380` — §12 Anti-Patterns (Teil 2: `regelwerk-gp-12-anti-patterns-v380-teil-2`)
- `regelwerk-gp-91-angabe-nicht-belegt` — §9.1 Angabe nicht belegt, Prüfliste, inaktive Lieferanten
- `regelwerk-gp-16-18-non-food-allergen-audit-ausnahme` — Non-Food-Ausnahme im Audit
