---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §7 — ALL-MAXIMAL-Vererbung, Guards bei ungemappten Zutaten, Herkunft der Konfidenz
zweck: Legt fest, wie Allergene und Zusatzstoffe rekursiv nach Worst Case aggregiert werden, wann das Profil auf `unbekannt` fällt und woraus die Konfidenz stammt.
tags: [regelwerk, basisrezepte, allergene, zusatzstoffe, vererbung, konfidenz, lmiv]
---
# Regelwerk Basisrezepte — §7 Allergen-Vererbung ALL-MAXIMAL (F7.1–F7.4)

> **Regelt:** Wie ein Rezept seine Allergene und Zusatzstoffe aus Zutaten und Sub-Rezepten erbt — Worst-Case-Union, Guard bei ungemappten Pflicht-Zutaten und die Quelle der Konfidenz.

## §7 Allergen + Zusatzstoff-Vererbung

**GESETZT:**
- ALL-MAXIMAL Union (worst case) — konsistent zu LA-Regelwerk §10.
- 4-Wert-Modell: `enthalten | spuren | nicht_enthalten | unbekannt`. Default `unbekannt` (kein false-confident).
- Rekursiv durch Sub-Rezept-Graph (Topo-Sort).
- 18 Zusatzstoffe aus `declarations`-Tabelle: 0/1/NULL.
- Konfidenz: HIGH/MEDIUM/LOW/UNKNOWN.

**GESETZT (User 2026-05-22 Runde 4):**
- **F7.1 → Ungemappte NICHT-OPTIONALE Zutaten = alle 14 EU-Allergene `unbekannt`.** Konservativ: solange auch nur 1 **nicht-optionale** Zutat im Rezept ungemappt ist, gesamtes Allergen-Profil = `unbekannt` mit Konfidenz `LOW`. **Optionale Zutaten (`is_optional=1`) lösen den Guard NICHT aus** (Verfeinerung v1.6, User-Entscheid 2026-08-22): sie sind aus der ALL-MAXIMAL-Aggregation (`aggregationsZutaten` = nicht-optional + gemappt) ohnehin ausgeschlossen, also darf eine ungemappte optionale Garnitur/Deko das bekannte Profil der Pflicht-Zutaten nicht auf `unbekannt` verwerfen — das versteckt bekannte Aussagen ohne Sicherheitsgewinn (die optionale Zutat wird nie aggregiert). Bei ungemappten **Pflicht-Zutaten** feuert der Guard weiter. Sobald alle nicht-optionalen Zutaten gemappt sind, wird ALL-MAXIMAL aggregiert. Spiegel: `RecipeRecomputeService::hatUngemappteRelevante()`.
- **F7.2 → Eine LA mit `spuren` reicht** für GP-Aggregation = `spuren`. Worst-case-konsistent zum LA-Regelwerk §10 (ALL-MAXIMAL). Sicherste Aussage für Gäste, kein Restrisiko.

**GESETZT (User 2026-05-22 Runde 5):**
- **F7.3 → Stub-Allergene = alles `unbekannt`.** Konsistent zu F7.1. Solange Zutaten leer sind, keine Allergen-Aussage. Konfidenz `UNKNOWN`. User muss Stub befüllen damit Allergen-Tags greifen.

**GESETZT (User 2026-07-31 — Konfidenz-Quelle):**
- **F7.4 → Die Rezept-Allergen-Konfidenz kommt aus den Allergen-Daten der GPs, NICHT aus der Match-Methode.** Sie ist das **schwächste Glied** aus drei Quellen: (a) Mapping-Vollständigkeit (leeres Rezept → `UNKNOWN`, min. 1 ungemappte Zutat → `LOW`, F7.1), (b) die Allergen-Konfidenz der gemappten GP-Zutaten (**Bezugsquelle präzisiert durch F7.6** — ursprünglich die Spalte `gps.allergens_confidence`, decimal 0–1 → Tier: ≥0.85 `HIGH`, ≥0.50 `MEDIUM`, sonst `LOW`; `NULL`/0 → `LOW`; die *Werte* kommen trotzdem aus dem GP), (c) Sub-Rezept-Allergen-Konfidenz (§7 rekursiv). **Korrigiert die alte Regel `match_method=gemini_proposed ⇒ MEDIUM`**, die die KI-Herkunft der Zutat→GP-Verknüpfung mit der Sicherheit der Allergen-Aussage verwechselte — dadurch klebte der ganze LA-First-Bestand auf `MEDIUM`, obwohl die GP-Allergene `HIGH` waren. Ein voll bewerteter GP (z.B. Hartkäse = Milch, Konfidenz 1.0) liefert jetzt korrekt `HIGH`. Spiegel: `RecipeRecomputeService::gpKonfidenzRang()`. Die *Match-Methode* deckelt weiterhin die **spec_confidence** (Vegan/GF), nicht die Allergen-Konfidenz.

## Verwandte Regeln
- `regelwerk-basisrezepte-7-allergen-zusatzstoff-vererbung--gesetzt-user-2026-09-04-konfidenz-deckelt-sie-lo` — §7 F7.5–F7.6 Konfidenz deckelt, löscht nicht
- `regelwerk-gp-16-allergen-vererbung` — GP §16 Allergen-Vererbung LA → GP
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 Stubs und Rekursionstiefe
