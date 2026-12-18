---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §11a — Derivat-GP am Mutter-GP und Schema-Erweiterung
zweck: Definiert Nebenprodukte als abhängige GPs mit Live-Allergen-Vererbung und legt die Schema-Erweiterung fest.
tags: [regelwerk, basisrezepte, derivat, gp, schale, karkasse, zeste, abrieb]
---
# Regelwerk Basisrezepte — §11a Derivat-GPs: Grundregeln & Schema

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Derivate heißen ein Wort wie in der Küche: `Zitronensaft: frisch`, nicht `Zitrone: Saft, frisch`. Zeste und Abrieb sind zwei Waren.

> **Regelt:** Wie Nebenprodukte aus der Verarbeitung als abhängige GPs am Mutter-GP geführt werden.

## §11 Derivat-GPs

**Hintergrund:** ~500 Vorkommen im Kochbuch (1 alle 2.7 Rezepte). Derivate sind **Nebenprodukte beim Zerlegen/Verarbeiten eines Mutter-GPs** (z.B. Gurkenschale entsteht beim Schälen einer Gurke). Sie haben keinen eigenen Lieferanten-Artikel, aber müssen in Rezepten matchbar sein.

**GESETZT (User 2026-05-22 Runde 8):**

- **F11 → Hybrid-Modell: abhängige GPs mit `derivat_von_gp_id`.** Eigene Einträge in `wawi_gp_v2` mit `is_derivat=1`, Verweis auf Mutter-GP, `requires_la=0`. Allergene werden LIVE vom Mutter-GP vererbt (kein eigener Snapshot). Name in einem Wort wie in der Küche (Entscheid 14.11.2026): `Gurkenschale: frisch`, `Kalbsparüren: frisch`, `Zitronenzeste: frisch`; Quelle `regelwerk-gp-112-derivate-nebenprodukt-derivate--spezialregeln-v380`.
- **F11.1 → Default frisch gepresst = Derivat** für Säfte. Konsistent zur Restaurant-/Catering-Herkunft. Saft-Derivat von Mutter-Frucht (z.B. `Zitronensaft: frisch` als Derivat von `Zitrone: frisch`). Override-Marker im Rezept-Text („konserviert“, „Tetra“) wechselt zum Industrie-GP. Excel-Daten zeigen keinerlei explizite Industrie-Hinweise → reine Frisch-Default-Welt.
- **F11.2 → Getrennte `derivat_typ`-Werte `schale`, `zeste`, `abrieb`** (Zeste ≠ Abrieb: Entscheid 14.11.2026). `schale` = ganze Schale inkl. weißem Albedo (oft bitter, fürs Ölaromatisieren). `zeste` = feine Streifen der obersten Schicht. `abrieb` = fein gerieben. Kulinarisch unterschiedlich verwendbar, nie zusammenführen: `Zitronenzeste: frisch` und `Zitronenabrieb: frisch` sind zwei GPs.
- **F11.3 → Default Preis = NULL (Abfall-Verwertung).** Schale, Karkasse, Parüren, Knochen, Stiele = Reststoff bei Verarbeitung. Wareneinsatz schon im Mutter-Preis enthalten, kein doppelter Preis-Eintrag. Bei kommerzieller Großverwertung (z.B. Knochen-Großeinkauf für Fondküche) manueller Override möglich.

### Schema-Erweiterung `wawi_gp_v2`

```sql
ALTER TABLE wawi_gp_v2 ADD COLUMN is_derivat INTEGER DEFAULT 0;
ALTER TABLE wawi_gp_v2 ADD COLUMN derivat_von_gp_id INTEGER REFERENCES wawi_gp_v2(gp_v2_id);
ALTER TABLE wawi_gp_v2 ADD COLUMN derivat_typ TEXT;          -- Vokabular siehe unten
ALTER TABLE wawi_gp_v2 ADD COLUMN derivat_anteil_pct REAL;   -- 0-100, optional (z.B. Schale ~5%, Karkasse ~30%)
ALTER TABLE wawi_gp_v2 ADD COLUMN requires_la INTEGER DEFAULT 1;  -- Derivate: 0
```

## Verwandte Regeln
- `regelwerk-basisrezepte-11-derivat-typ-vokabular` — §11 kontrolliertes `derivat_typ`-Vokabular
- `regelwerk-basisrezepte-11b-derivat-gps-match-logik-spezialregeln-migration` — §11b Match-Logik & Spezialregeln
- `regelwerk-basisrezepte-2-verarbeitungs-reduktion-brunoise-roh-form` — §2 Derivat ≠ Schnittform
