---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Non-Food: Ausnahme bei Allergen-Vererbung §16 und Audit §18
zweck: Legt fest, dass Non-Food-GPs nicht an der Allergen-Vererbung teilnehmen und im Audit übersprungen werden.
---
# Regelwerk GP §16+§18 — Non-Food-Ausnahme

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Verweis auf die gültige Fassung von §18 umgestellt.

> **Regelt:** Warum Non-Food-GPs (WG 16) keine Allergene tragen und welche Audit-Treffer und Status-Werte für sie entfallen.

## §16 Ausnahme: Allergen-Vererbung

Non-Food-GPs nehmen **nicht** an der Allergen-Vererbung teil: kein LA→GP-Aggregat, kein `allergene_konfidenz`, kein `needs_allergen_review`, kein Beitrag zum Allergen-Snapshot eines Rezepts. Ihr Allergen-Status ist „nicht anwendbar“, nicht „unbekannt“.

## §18 Folge für die Governance

Die Audit-Treffer „GPs ohne Pflichtangaben (§8)“, „GPs mit `allergene_quelle: null/unbekannt`“ und „Zustand fehlt“ **überspringen WG 16**. Die Status-Werte `needs_allergen_review` und die Zustand-Pflicht entfallen für Non-Food; `needs_supplier_match` und `needs_lead_la_review` gelten weiter (Bestellung und Lager brauchen den Lead-LA).

## Verwandte Regeln
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergen-Vererbung
- `regelwerk-gp-1820-governance-merksaetze-v380` — §18 Governance, Status-Werte
- `regelwerk-gp-65-non-food-benennung-pflichtangaben` — Pflichtangaben Non-Food (§8.18)
