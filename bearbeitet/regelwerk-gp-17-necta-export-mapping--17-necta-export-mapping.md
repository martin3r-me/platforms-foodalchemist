---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Necta-Export-Mapping der GP-Felder
zweck: Legt fest, welche GP-YAML-Felder nach Necta exportiert werden und welche im Vault bleiben.
---
# Regelwerk GP §17 — Necta-Export-Felder & Vault-only-Felder

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Verweis auf §6 umgestellt, Umlaute im Fließtext.

> **Regelt:** Welches GP-YAML-Feld auf welche Necta-Spalte geht, welche Felder Pflicht sind und welche nur im Vault leben.

## §17 Necta-Export-Mapping

Nur die **Necta-Pflichtfelder** im GP-Frontmatter werden exportiert. Vault-only-Felder bleiben im Vault.

> **Schreibrichtungs-Verbot für LA-Felder:** Die `wawi_*` + `lieferantenartikel` + `preis_*`-Felder werden vom Sync-Skript aus der SQL-Master-DB geschrieben (LA-Regelwerk §9). Manuelle YAML-Edits an diesen Feldern werden beim nächsten Sync-Lauf überschrieben.

### Necta-Export-Felder (GP-eigene Daten)

| YAML-Feld (GP) | Necta-Spalte | Pflicht | Hinweis |
|----------------|--------------|---------|---------|
| `name` | Produktname | ✅ | Vollständiger Name nach §6 |
| `produktcode` | Produktcode | ✅ | wird in Necta vergeben |
| `warengruppe` | Warengruppe | ✅ | 01-15 nach §3 |
| `produkttyp` | Produktklasse | ✅ | Subtyp innerhalb der Warengruppe |
| `sub_kategorie` | Produktkategorie | optional | z. B. `13.1 Komponenten warm` |
| `marke` | Marke | bedingt | nur als Ausnahme nach §5 |
| `produktbereich` | Produktbereich | ✅ | Default: `Lebensmittelgrundartikel` |
| `klassifizierung` | Klassifizierung | optional | freier Text |
| `kalkulationseinheit` | Kalkulationseinheit | ✅ | `kg` / `l` / `Stk` / `Bund` / `Pkt` |
| `putzverlust` | Putzverlust % | ✅ | 0 wenn nicht relevant |
| `garverlust` | Garverlust % | ✅ | 0 wenn nicht relevant |
| `relationen` | Einheiten-Relation | bedingt | Pflicht wenn Kalkulationseinheit ≠ kg/g |
| `allergene` | Allergene (14 EU) | ✅ | siehe §16 Vererbung |
| `allergene_konfidenz` | Allergen-Konfidenz | ✅ | HIGH/MED/LOW/NONE (LA-Regelwerk §10) |
| `naehrwerte` | Nährwerte | optional | pro 100 g |
| `haltbarkeit_tage` | Haltbarkeit | optional | Lagerlogistik |
| `lagertemperatur_min/max` | Lagertemperatur | optional | Lagerlogistik |
| `herkunft` | Herkunft | optional | Land/Region |
| `eigenschaften` | Eigenschaften-Flags | optional | bio/vegan/vegetarisch/glutenfrei/laktosefrei/regional/saisonal |

### LA-Mapping-Felder (gespiegelt aus SQL, LA-Regelwerk §9)

| YAML-Feld | Quelle | Hinweis |
|-----------|--------|---------|
| `wawi_gp_id` | `wawi_grundprodukte.gp_id` | konstant nach Anlage |
| `wawi_supplier_items[]` | aktive `wawi_gp_la.supplier_item_id` | nur `ausgelistet=0` |
| `default_supplier_item_id` | Lead-LA per LA-Regelwerk §8 | genau eines |
| `default_lieferant` | `suppliers.name` des Lead-LA | menschenlesbar |
| `n_lieferantenartikel` | COUNT aktiver LAs | |
| `n_aktive_lieferanten` | COUNT distinct supplier_id | |
| `preis_default_netto` | `ek_preis` des Lead-LA | EUR/kalkulationseinheit |
| `preis_min_netto` | min über alle aktiven LAs | |
| `preis_max_netto` | max über alle aktiven LAs | |
| `preis_aktualisiert_am` | letzter Sync-Lauf | ISO-Date |
| `lieferantenartikel[]` | formattierte Liste § 9 | `'[[Lieferant]] (Item: <id>, ArtNr: <nr>[, bevorzugt])'` |

**Necta-Export der LA-Felder:** `default_supplier_item_id`, `default_lieferant`, `preis_default_netto` werden in Necta-Stammdaten gespiegelt. Lieferantenartikel-Stammdaten selbst leben in Necta — im Vault nur Mapping + Snapshot für Kalkulation.

### Vault-only (NICHT exportiert)

`aroma`, `textur`, `typische_kochtechniken`, `saison`, `referenzen`, `tags`, `status`, `synonyme`, `letzte_sync`, `angelegt`.

## Verwandte Regeln
- `regelwerk-gp-17-necta-export-mapping--derivat-gp-felder-vault-only-nicht-in-necta` — Derivat-GP-Felder
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergen-Vererbung
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Benennungsschema
