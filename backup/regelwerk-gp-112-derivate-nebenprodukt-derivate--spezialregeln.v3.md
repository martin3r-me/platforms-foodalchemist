---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Nebenprodukt-Derivate - Eigenschaften, Spezialregeln & Begruendung
zweck: Legt das Verhalten von Derivat-GPs fest und entscheidet die Abgrenzungsfaelle gegen Stamm-GPs.
---
# Regelwerk GP §11.2 — Nebenprodukt-Derivate: Eigenschaften, Spezialregeln & Begründung

> **Regelt:** Wie sich ein Nebenprodukt-Derivat-GP bei Naming, Allergenen, LA-Match, Preis und Export verhält und welche Grenzfälle KEIN Derivat sind.

#### Eigenschaften

| Aspekt | Verhalten |
|---|---|
| **Naming** | Bestehendes Schema (§6): `<Mutter>: frisch, <Derivat-Form>` z.B. `Gurke: frisch, Schale`, `Kalb: frisch, Parüren`, `Zitrone: frisch, Zeste`, `Geflügel: frisch, Karkasse` |
| **Allergene** | **LIVE vom Mutter-GP gelesen** (siehe §16, eigenes Dossier). Kein eigener Snapshot. Konsistenz garantiert: ändern sich Mutter-Allergene, ändern sich Derivat-Allergene automatisch. |
| **LA-Match** | `requires_la = 0` → wird in LA-First-Pipeline übersprungen. Kein Lieferanten-Match nötig (Derivate werden nicht zugekauft). |
| **Preis** | Default `preis_default_netto = NULL` (Abfall-Verwertung, im Mutter-Preis enthalten). Bei kommerzieller Großverwertung (z.B. Knochen-Großeinkauf) manueller Override möglich. |
| **Putz-/Garverlust** | Nicht relevant — das Derivat IST schon der Putzverlust. |
| **Necta-Export** | Derivat-GPs werden **nicht exportiert** (Necta kennt nur einkaufbare Produkte). Details siehe Dossier „§17 Necta-Export-Mapping". |

#### Spezialregeln

- **Saft-Default = frisch gepresst** (Derivat). Override-Marker im Rezept-Text („konserviert", „Tetra", „im Glas") wechselt zum Industrie-GP (eigener Stamm-GP, `is_derivat=0`).
- **Fett-Disambiguierung:** „Hühnerfett" = Default-Derivat (selbst ausgelassen). „Hühnerschmalz im Glas" → Industrie-GP.
- **Anti-Pattern:** Pinienkerne / Walnusskerne / Kürbiskerne sind **KEINE Derivate** — eigene Stamm-GPs (gekauft als Nüsse/Kerne).
- **Grün-Disambiguierung:** „Karottengrün" = Derivat von Karotte. „Grüner Spargel" = eigene Sorte (eigener GP). „Grüne Chili" = eigene Variante.
- **Schale vs. Zeste:** kulinarisch unterschiedlich (Schale = ganz inkl. bitterem Albedo, Zeste = nur oberste aromatische Schicht). Zwei separate `derivat_typ`-Werte.

#### Begründung für eigene GPs (statt Inline-Note im Rezept)

- ~500 Vorkommen im Kochbuch (1 alle 2.7 Rezepte) — zu häufig für ad-hoc-Behandlung
- Match-Logik im Rezept braucht stabilen GP-Anker (`recipe_ingredients.gp_v2_id` FK)
- Allergen-Aggregation braucht eindeutige GP-Identität
- Konsistenz mit bestehendem Naming-Schema (§6) ohne Sonderfälle

#### Querverweis

Vollständige Match-Logik + Migrations-Vorgehen siehe Regelwerk Basisrezepte, §11.

## Verwandte Regeln
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Datenfelder & `derivat_typ`-Vokabular
- `regelwerk-gp-111-derivate-konservierungs-derivate` — §11.1 Konservierungs-Derivate (`is_derivat=0`)
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergen-Vererbung (LIVE beim Derivat)
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter` — §6 Benennungsschema
- `regelwerk-gp-12-anti-patterns` — §12 Anti-Patterns
