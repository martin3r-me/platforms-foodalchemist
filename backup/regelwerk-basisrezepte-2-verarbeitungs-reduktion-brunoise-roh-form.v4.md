---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §2 — verarbeitete Zutatentexte auf die rohe Grundform matchen
zweck: Legt fest, dass Schnitt- und Verarbeitungsangaben einer Zutat nicht auf einen eigenen GP führen, sondern auf die Roh-Form, und wann ein verarbeiteter GP doch richtig ist.
tags: [regelwerk, basisrezepte, matching, zutaten, verarbeitung, rohform, convenience, leitplanke]
---
# Regelwerk Basisrezepte — §2 Verarbeitungs-Reduktion auf die Roh-Form

> **Regelt:** Dass Zutaten mit Verarbeitungs-Suffix („Brunoise“, „gewürfelt“) auf die rohe Grundform gematcht werden und ein verarbeiteter GP nur bei echtem Convenience-Zukauf greift.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

## §2 Verarbeitungs-Reduktion (Brunoise → Roh-Form)

**GESETZT (User 2026-05-22):**
- „Chili-Brunoise“, „Schalotten gewürfelt“, „Karotten geschnitten“ etc. → matche auf **rohe Grundform**.
- Die Verarbeitung wandert in `recipe_ingredients.note` (Audit-Trail) oder bleibt im `raw_text`.
- Verarbeitungs-Suffixe: `brunoise`, `würfel/wuerfel`, `gehackt`, `geschnitten`, `gerieben`, `geröstet`, `blanchiert`, `gestiftelt`, `gemahlen`, `püriert`, `in scheiben`, `in streifen`.

**GESETZT (User 2026-05-22):**
- **F2.2 → Tentative GP 'frisch' anlegen.** Wenn für eine Recipe-Zutat nur TK-GP existiert (z.B. Recipe „Karotten“, nur „Karotten: TK, Baby“ als GP): neuen GP `Karotten: frisch, ganz` tentative anlegen + TK-Variante als Sekundär-Option im Skript markieren. Konsistent zur Restaurant-/Catering-Herkunft (Frischeküche).
- **F2.3 → `Pfeffer schwarz: gemahlen` als Default** für `Pfeffer` ohne Modifikator (213× im Kochbuch, nur 6× „gemahlen“ explizit, 42× „Körner“ → Default-Annahme ist gemahlen). Bereits in §5 als Direct-Override gesetzt.

**GESETZT (User 2026-05-22 Runde 2):**
- **F2.1 → Convenience-Zukauf-Kriterium.** Spezifischer verarbeiteter GP nur dann, wenn der GP klar als **Convenience-Produkt zugekauft** wird (TK-Brunoise, Dosen-Tomaten-gehackt, vorgegarte Kartoffeln, fertige Sauce-Komponenten). Wenn Verarbeitung normalerweise in der Küche stattfindet (Würfeln, Hacken, Schneiden, Reiben) → Roh-Form. Saubere Trennung Convenience vs. Frischküche.

**GESETZT (User 2026-11-05) — Leitplanke Eigenleistung:**
- §2 gilt für **Eigenleistung**: Leitplanke `from_scratch` oder **keine Wahl** → Roh-Form (Default, unverändert).
- Leitplanke `teil_convenience`: bei genannter **Zubereitung** (gegart/gekocht) wird die vorhandene **Fertigware** genommen (z. B. „Rote Bete, gekocht“ → Rote Bete: gegart).
- Leitplanke `voll_convenience`: zusätzlich bei genannten **Schnittformen** (gewürfelt → Würfel).
- Ohne passenden GP bleibt immer die Roh-Form.
- Die Leitplanke ist beim Rezept-Import wählbar (Code #754).

## Verwandte Regeln
- `regelwerk-basisrezepte-5-default-gps-fur-generische-zutaten--5-default-gps-fuer-generische-zutaten` — §5 Direct-Overrides, u. a. Pfeffer
- `regelwerk-basisrezepte-15a-convenience-kennzeichnung-ffhf` — §1.5a Convenience im Rezeptnamen kennzeichnen
- `regelwerk-basisrezepte-10-anti-patterns` — §10 Parser-Garbage und Multi-Zutat-Zeilen
- `regelwerk-basisrezepte-11a-derivat-gps-grundregeln-schema-vokabular` — §11a Derivate sind KEINE Verarbeitungs-Variante der Mutter

## Changelog
- 2026-11-05: Leitplanke Eigenleistung ergänzt (teil_convenience → Fertigware bei Zubereitung, voll_convenience zusätzlich Schnittformen; ohne Wahl Roh-Form).
