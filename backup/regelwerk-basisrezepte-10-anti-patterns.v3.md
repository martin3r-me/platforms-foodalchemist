---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §10 — unbrauchbare Zutatenzeilen erkennen und richtig behandeln
zweck: Legt fest, was beim Parsen einer Zutatenzeile ignoriert, gesplittet oder als Annotation abgelegt wird und welche GP-Wahl dabei vermieden wird.
tags: [regelwerk, basisrezepte, parsing, matching, anti_pattern, zutaten, note]
---
# Regelwerk Basisrezepte — §10 Anti-Patterns beim Zutaten-Parsing

> **Regelt:** Wie unbrauchbare, mehrfach belegte oder geklammerte Zutatenzeilen behandelt werden und welche GP-Auswahl dabei als Fehler gilt.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

## §10 Anti-Patterns

**GESETZT:**
- Parser-Garbage (Temperaturen `65°C`, Adjektive `vakuumiert`, Sub-Section-Header `Boden:`, Multi-Zutat `Vanille, Zitrone, Zimt`) → `match_method='ignored'` in recipe_ingredients.
- Bio-Leakage vermeiden (Standard > Bio außer Recipe verlangt).
- Generisches > Spezifisches vermeiden (z.B. „Brauner Zucker → Rohrzucker: braun“ statt generisch „Rohrzucker“).

**GESETZT (User 2026-05-22 Runde 5):**
- **F10.3 → status='draft' + User-Review-Queue.** Wie aktuell in Pipeline. Rezept wird angelegt, aber als `draft` markiert. Bleibt aus KI-Beschreibung-Phase (206) ausgeschlossen bis Mapping-Quote ≥50% steigt. Kontinuierlicher Fortschritt möglich, keine Migration-Blockade.

**GESETZT (User 2026-05-22 Runde 7):**
- **F10.1 → Multi-Zutat-Zeilen werden gesplittet, Mengen via Gemini aus Rezept-Kontext geschätzt.** Z.B. „Vanille, Zitrone, Zimt, Rum“ → 4 ingredient-Zeilen. Gemini bekommt Hauptzutat-Liste + Original-Zubereitungstext + Excel-Gesamtmenge des Rezepts als Kontext, schätzt plausible Mengen pro Sub-Zutat. `match_method='ki_estimated_split'`, Konfidenz `MEDIUM`. Genauer als Default-ignore-Verhalten.
- **F10.2 → Klammer-Fragmente als Annotation in `recipe_ingredients.note`.** Hauptzutat (z.B. Cognac) wird gematched, Klammer-Text („je nach Ansatz“, „oder Whisky“) landet in `note`-Feld. Keine Alternativ-Mengen, eine Match-Zeile.

## Verwandte Regeln
- `regelwerk-basisrezepte-2-verarbeitungs-reduktion-brunoise-roh-form` — §2 Verarbeitungs-Suffixe wandern ebenfalls in `note`
- `regelwerk-basisrezepte-5-default-gps-fur-generische-zutaten--5-default-gps-fuer-generische-zutaten` — §5 Kein Bio als Default
- `regelwerk-basisrezepte-110-111-anti-patterns-verbindliche-beispiele` — §1.10–§1.11 Anti-Patterns der Namensgebung (anderer Gegenstand)
