---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §9 — Richtung und Auslösung des Vault-Syncs zwischen SQL und Markdown
zweck: Systemdoku zum Vault-Export der Basisrezepte — Sync-Richtung, Kennzeichnung generierter Dateien und das Feld für manuelle Notizen.
tags: [regelwerk, basisrezepte, sync, vault, systemdoku, notizen_manual]
---
# Regelwerk Basisrezepte — §9 EINBAHN-Sync SQL → MD

> **Regelt:** In welche Richtung der Vault-Sync läuft, wie generierte MD-Dateien gekennzeichnet sind und wo manuelle Notizen überleben.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

## §9 EINBAHN-Sync SQL ↔ MD

**GESETZT:**
- Konsistent zu LA-Regelwerk §9: **Vault-Sync EINBAHN: SQL → MD**.
- Header-Banner in jedem MD: „Generiert aus SQL — manuelle Edits werden überschrieben“.
- YAML-Flag `auto_generated: true`.

**GESETZT (User 2026-05-22 Runde 5):**
- **F9.1 → Eigenes SQL-Feld `recipes.notizen_manual`** (TEXT, NULL erlaubt). User editiert in MD-Bereich „Manuelle Notizen“, Sync extrahiert das Feld bidirektional. Strukturierter als Marker-Zeile, ermöglicht zukünftige Workflow-Tools (Notizen-Suche, Bulk-Edit).

**GESETZT (User 2026-05-22 Runde 6):**
- **F9.2 → Manuell on-demand.** User triggert `python 207_recipe_md.py` und `208_gp_md.py` wenn er Synchronisation will. Volle Kontrolle, kein Hintergrund-Rauschen während Edits. Konsistent zur LA-First-Pipeline-Praxis. Optional spätere Erweiterung: launchd-Schedule bei Bedarf.

## Verwandte Regeln
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — §1.7 `recipe_key` als Dateiname-Anker
