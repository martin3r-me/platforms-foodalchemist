---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §11b — wie ein Derivat im Zutatentext erkannt und auf den richtigen GP gematcht wird
zweck: Beschreibt die Erkennungs- und Match-Kette für Derivate samt Allergen-Live-Vererbung und die Abgrenzungsfälle, die KEIN Derivat sind.
tags: [regelwerk, basisrezepte, derivat, matching, pipeline, allergene, abgrenzung]
---
# Regelwerk Basisrezepte — §11b Derivat-GPs: Match-Logik & Spezialregeln

> **Regelt:** Wie ein Derivat-Marker im Zutatentext erkannt, der Mutter-GP gefunden und das Derivat gematcht oder angelegt wird — und welche Fälle ausdrücklich kein Derivat sind.

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Derivat-Name ein Wort (`Gurkenschale: frisch`); Zeste und Abrieb sind zwei Typen.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

### Match-Logik (Pipeline 203/203b/203c)

1. **Derivat-Marker-Erkennung** im Recipe-Zutat-Text: regex-Patterns für `schale`, `karkasse`, `paruere`, `abschnitt`, `zeste`, `abrieb` (zwei Typen, nie gleichsetzen), `stiel`, `saft`, `fett`, `knochen`, `haut`, `gruen`, `strunk`, `innerer kern`.
2. **Mutter-GP-Suche:** Hauptzutat (Wort vor Derivat-Marker) gegen `wawi_gp_v2` matchen — z.B. „Gurkenschale“ → Mutter = `Gurke: ganz, frisch` (Zuschnitt vor Zustand).
3. **Derivat-GP-Lookup:** existiert das Derivat im Namen aus einem Wort (`Gurkenschale: frisch`, nicht `Gurke: frisch, Schale`) mit `is_derivat=1`?
   - **Ja:** matchen mit `match_method='derivat_direct'`.
   - **Nein:** Mutter gefunden → neuen Derivat-GP `tentative` anlegen mit `derivat_von_gp_id=mutter_id`, `derivat_typ='schale'`, `requires_la=0`. Markieren in Review-Queue.
4. **Allergen-Aggregation (205):** Derivat-GPs werden ÜBERSPRUNGEN bei der LA-Aggregation. Allergen-Status wird ON-THE-FLY vom Mutter-GP gelesen (LIVE-Vererbung). Konsistenz: wenn Mutter-Allergene sich ändern, ändern sich Derivat-Allergene automatisch.
5. **LA-First-Pipeline:** Derivat-GPs sind `requires_la=0` → werden ignoriert bei Lieferanten-Matching. Saubere Trennung.

### Spezialregeln

- **Saft-Override:** Wenn Rezept explizit „Zitronensaft konserviert“ / „Tetra“ / „aus Glas“ sagt → Industrie-GP (eigener Stamm-GP, kein Derivat). Default ohne Hinweis = frisch gepresst.
- **Fett-Disambiguierung:** „Hühnerfett“ im Rezept = Default-Derivat (selbst ausgelassen). „Hühnerschmalz im Glas“ → Industrie-GP. Marker-Heuristik in Pipeline.
- **Anti-Pattern:** Pinienkerne, Walnusskerne, Kürbiskerne = KEIN Derivat (eigener Stamm-GP, gekauft als Nüsse/Kerne). „Kerne“ im Sinne von Frucht-Kernen (Apfelkerne, Kirschkerne) wäre Derivat, kommt aber im Kochbuch nicht vor.
- **Grün-Disambiguierung:** „Karottengrün“ = Derivat von Karotte. „Grüner Spargel“ = eigene Sorte (eigener GP). „Grüne Chili“ = eigene Variante.

## Verwandte Regeln
- `regelwerk-basisrezepte-11a-derivat-gps-grundregeln-schema-vokabular` — §11a Grundregeln, Schema & `derivat_typ`-Vokabular
- `regelwerk-basisrezepte-7-allergen-zusatzstoff-vererbung--7-allergen-zusatzstoff-vererbung` — §7 Allergen-Aggregation, in die das Derivat live einfließt
- `regelwerk-basisrezepte-2-verarbeitungs-reduktion-brunoise-roh-form` — §2 Abgrenzung Schnittform vs. Derivat
