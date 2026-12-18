---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Nebenprodukt-Derivate - Eigenschaften, Spezialregeln & Begruendung
zweck: Legt das Verhalten von Derivat-GPs fest und entscheidet die Abgrenzungsfaelle gegen Stamm-GPs.
---
# Regelwerk GP §11.2 — Nebenprodukt-Derivate: Eigenschaften, Spezialregeln & Begründung (v3.9.0)

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Derivate heißen ein Wort wie in der Küche: `Zitronensaft: frisch`, nicht `Zitrone: Saft, frisch`.

> **Regelt:** Wie sich ein Nebenprodukt-Derivat-GP bei Naming, Allergenen, LA-Match, Preis und Export verhält und welche Grenzfälle KEIN Derivat sind. Art (`nebenprodukt`/`zweck`) und Ausbeute: eigenes Dossier §11.2 „Derivat-Art & Ausbeute“ (v3.9.0).

#### Eigenschaften

| Aspekt | Verhalten |
|---|---|
| **Naming** | Ein Wort aus Mutter und Teil, wie in der Küche, dann das Schema (§6): `Gurkenschale: frisch`, `Kalbsparüren: frisch`, `Zitronenzeste: frisch`, `Limettensaft: frisch`. Falsch: `Zitrone: Saft, frisch` → `Zitronensaft: frisch`. Die Mutter steht nur in `derivat_von_gp_id`. |
| **Allergene** | **LIVE vom Mutter-GP gelesen** (siehe §16). Kein eigener Snapshot. Ändern sich Mutter-Allergene, ändern sich Derivat-Allergene automatisch. |
| **LA-Match** | `requires_la = 0` → wird in der LA-First-Pipeline übersprungen. Das Derivat selbst hat keinen Lieferantenartikel. Bei `zweck` wird die **Mutter** bestellt (Menge ÷ Ausbeute), bei `nebenprodukt` nichts. |
| **Preis** | `nebenprodukt`: **0 €**, zählt als bepreist (im Mutter-Preis enthalten). `zweck`: Mutter-Preis ÷ Ausbeute; ohne Ausbeute unbepreist mit Reife-Lücke „Ausbeute fehlt“. |
| **Putz-/Garverlust** | Nicht relevant — das Derivat IST schon der Putzverlust bzw. die Ausbeute. |
| **Necta-Export** | Derivat-GPs werden **nicht exportiert** (Necta kennt nur einkaufbare Produkte). |

#### Spezialregeln

- **Saft (v3.9.0, Spec 96):** Nennt die Zeile die Frucht („Limette (Saft)“, „Saft von 2 Zitronen“) oder „frisch gepresst“ → Derivat. Kompositum ohne Mutter-Nennung („Limettensaft“): Leitplanke Eigenleistung entscheidet — ohne Wahl / `from_scratch` → Derivat, Convenience → gekaufter Saft (eigener Stamm-GP, `is_derivat=0`). Override-Marker („konserviert“, „Tetra“, „im Glas“) → Industrie-GP. Gemüse-/Getränkesäfte (Tomaten-, Karottensaft) nie Derivat.
- **Fett-Disambiguierung:** „Hühnerfett“ = Default-Derivat (selbst ausgelassen). „Hühnerschmalz im Glas“ → Industrie-GP.
- **Anti-Pattern:** Pinienkerne / Walnusskerne / Kürbiskerne sind **KEINE Derivate** — eigene Stamm-GPs (gekauft als Nüsse/Kerne).
- **Grün-Disambiguierung:** „Karottengrün“ = Derivat von Karotte. „Grüner Spargel“ = eigene Sorte (eigener GP). „Grüne Chili“ = eigene Variante.
- **Schale, Zeste, Abrieb:** drei Waren (Schale = ganz inkl. bitterem Albedo, Zeste = feine Streifen, Abrieb = fein gerieben). Eigene `derivat_typ`-Werte, nie zusammenführen: `Zitronenzeste: frisch` ≠ `Zitronenabrieb: frisch`.

#### Begründung für eigene GPs (statt Inline-Note im Rezept)

- ~500 Vorkommen im Kochbuch (1 alle 2.7 Rezepte) — zu häufig für ad-hoc-Behandlung
- Match-Logik im Rezept braucht stabilen GP-Anker
- Allergen-Aggregation braucht eindeutige GP-Identität
- Konsistenz mit bestehendem Naming-Schema (§6) ohne Sonderfälle

#### Querverweis

Vollständige Match-Logik + Migrations-Vorgehen siehe Regelwerk Basisrezepte, §11.

## Verwandte Regeln
- `regelwerk-gp-112-derivate-art-ausbeute-v390` — §11.2 Derivat-Art & Ausbeute (EK, Bestellung, Matching Frucht-Teil)
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Datenfelder & `derivat_typ`-Vokabular
- `regelwerk-gp-111-derivate-konservierungs-derivate` — §11.1 Konservierungs-Derivate (`is_derivat=0`)
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergen-Vererbung (LIVE beim Derivat)
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Benennungsschema
- `regelwerk-gp-12-anti-patterns-v380` — §12 Anti-Patterns
