---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Allergen-Vererbung LA zu GP zu Basisrezept
zweck: Legt fest, wie Allergene von Lieferantenartikeln auf GPs und Basisrezepte vererbt und wie sie bewertet werden.
---
# Regelwerk GP §16 — Allergen-Vererbung

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique 13.11.: Marke in der Klammer). Regelklärung 14.11.2026: Ernährungs-Merkmale (vegan, vegetarisch, Tierart) in `regelwerk-gp-16-allergen-vererbung-teil-2`.

> **Regelt:** Auf welchem Pfad Allergene vom Lieferantenartikel zum GP und zum Basisrezept wandern, wie sie aggregiert werden und was bei Derivat-GPs anders ist.

> Details zu Aggregation und Konfidenz: Regelwerk Lieferantenartikel §10.

**Vererbungs-Pfad:**
```
Lieferantenartikel (LA) → Grundprodukt (GP) → Basisrezept (BR)
(Quelle)                (Aggregation §10)    (Snapshot)
```

- Allergene werden auf **LA-Ebene** gepflegt (14 EU-Keys, Werte: `enthalten` / `spuren` / `nicht_enthalten` / `unbekannt`).
- Mehrere LAs pro GP werden via **ALL-MAXIMAL** aggregiert (LA-Regelwerk §10):
  - Hierarchie: `enthalten > spuren > nicht_enthalten > unbekannt`
  - Bei Konflikt zwischen LAs gewinnt der höchste Rang
- **Homogenität (ab v3.4.2, Spec 82):** Ein GP ist im Merkmal „enthalten“ allergengleich. Neue LAs mit „enthalten“-Widerspruch werden nicht verknüpft (LA-Regelwerk §10a), Spuren-Unterschiede bleiben erlaubt. Ein abweichender Pin (Spec 77) ändert nie, ob ein Allergen enthalten ist.
- Aggregations-Ergebnis landet im GP-YAML als `allergene` + `allergene_quelle: la_union` + `allergene_konfidenz: HIGH | MED | LOW | NONE`.
- Beim Basisrezept-Snapshot wird die Vereinigung aller Zutaten-GP-Allergene gebildet (gleiche Hierarchie).

**Konfidenz-Logik (LA-Regelwerk §10):**

| Situation | `allergene_konfidenz` |
|---|---|
| Alle aktiven LAs mit identischem Profil | HIGH |
| LAs unterscheiden sich nur in `unbekannt` vs. konkretem Wert | HIGH |
| LAs unterscheiden sich auf gleicher Hierarchie-Stufe | MED |
| Konflikt `enthalten` ↔ `nicht_enthalten` | LOW + Status `needs_allergen_review` |
| GP hat keinen LA mit gepflegten Allergenen | NONE |

**Bei Markendifferenzen** (§5 Markenregel): Trägt das GP nach §5 eine Marke in der Klammer `/ (Marke)`, ist der Lead-LA (LA-Regelwerk §8) die Marken-Variante; ihr Allergen-Profil kann abweichen.

**Owner pro GP:** Status `needs_allergen_review`, sobald `allergene_quelle = unbekannt` ODER `allergene_konfidenz = LOW` ODER LA-Allergene unvollständig ODER das GP im Bericht `gp-homogenitaet-bericht` als uneinheitlich erscheint.

### Sonderfall: Nebenprodukt-Derivate (`is_derivat = 1`)

> Für Derivat-GPs nach §11.2 (Schalen, Karkassen, Parüren, Stiele, Knochen, Säfte, Zesten, Fett etc.) gilt eine **LIVE-Vererbung** statt Snapshot-Aggregation.

| Aspekt | Verhalten für Derivat-GPs |
|---|---|
| `allergene` | **NICHT als Snapshot ins YAML.** Zur Laufzeit aus `derivat_von_gp_id` (Mutter-GP) ziehen. |
| `allergene_quelle` | `derivat_inherited` (statt `la_union`) |
| `allergene_konfidenz` | Vererbt vom Mutter-GP. Falls Mutter `LOW` → Derivat `LOW`. |
| Auslöser bei Änderung | Mutter-Allergene ändern sich (LA-Update) → Derivat-Allergene **automatisch** beim nächsten Lesen. |
| LA-Aggregation | Wird übersprungen (`requires_la = 0`). |

**Begründung:** Ein Derivat ist Teil der Mutter; ein Snapshot würde abweichen.

**Vault-Sync (Skript 208 / Phase 7):** Für Derivat-GPs wird der Mutter-GP geladen und seine Allergen-Werte ins YAML kopiert, Kommentar `# inherited from <mutter_gp_name>`. Keine eigene Aggregation in der DB.

## Verwandte Regeln
- `regelwerk-gp-16-allergen-vererbung-teil-3` — Allergen-Konflikte
- `regelwerk-la-10a-homogenitats-riegel-beim-verknupfen` — §10a Homogenitäts-Riegel
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Derivat-Datenfelder
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5+§10 Markenregel
- `regelwerk-gp-17-necta-export-mapping--17-necta-export-mapping` — §17 Necta-Export-Felder
