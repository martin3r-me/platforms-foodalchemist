---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Derivat-GP-Felder im Vault und ihr Necta-Export-Filter
zweck: Legt die Vault-only-Felder eines Derivat-GPs fest und schließt Derivate vom Necta-Export aus.
---
# Regelwerk GP §17 — Derivat-GP-Felder: Vault-only, kein Necta-Export

> **Regelt:** Welche Felder ein Derivat-GP im Vault führt und warum Derivate nicht nach Necta exportiert werden.

### Derivat-GP-Felder (Vault-only, NICHT in Necta)

| Feld | Quelle | Zweck |
|---|---|---|
| `is_derivat` | `wawi_gp_v2.is_derivat` | 0/1-Flag |
| `derivat_von_gp_id` | `wawi_gp_v2.derivat_von_gp_id` | FK zum Mutter-GP |
| `derivat_typ` | Vokabular §11.2 | schale / zeste / abrieb / karkasse / paruere / abschnitt / stiel / strunk / gruen / saft / fett / haut / knochen / innerer_kern |
| `derivat_anteil_pct` | optional 0-100 | Anteil am Mutter-Gewicht |
| `requires_la` | Default 1, Derivate 0 | Steuert LA-First-Pipeline |

**Necta-Export-Filter:** GPs mit `is_derivat=1` werden vom Necta-Export ausgeschlossen (`WHERE is_derivat=0 OR is_derivat IS NULL`). Derivate sind Vault-interne Modellierung für Rezept-Match + Allergen-Vererbung, kein einkaufbares Produkt.

## Verwandte Regeln
- `regelwerk-gp-17-necta-export-mapping--17-necta-export-mapping` — §17 Necta-Export-Felder & Vault-only-Felder
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate: Vokabular & Eigenschaften
- `regelwerk-gp-111-derivate-konservierungs-derivate` — §11.1 Konservierungs-Derivate (`is_derivat=0`)
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergen-Vererbung bei Derivaten
