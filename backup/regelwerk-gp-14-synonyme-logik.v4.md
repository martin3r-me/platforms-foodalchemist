---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Synonyme im YAML-Feld statt im Produktnamen
zweck: Legt fest, wo weitere gaengige Namen eines Produkts gefuehrt werden.
---
# Regelwerk GP §14 — Synonyme-Logik

> **Regelt:** Wo weitere gängige Namen eines Produkts stehen — im YAML-Feld `synonyme`, nicht im Produktnamen.

## §14 Synonyme-Logik

Produkte mit mehreren gängigen Namen führen **Synonyme im YAML-Feld `synonyme`**, NICHT im Produktnamen.

| Kanonischer Name | Synonyme (`synonyme:`) |
|------------------|------------------------|
| Cherrytomaten | `[Kirschtomaten, Sherrytomaten]` |
| Möhren | `[Karotten, Gelbe Rüben]` |
| Auberginen | `[Melanzani]` |
| Zucchini | `[Courgette]` |
| Rucola | `[Rauke]` |
| Koriander | `[Cilantro]` |
| Garnelen | `[Shrimps, Crevetten]` |
| Sahne | `[Rahm]` |
| Quark | `[Topfen]` |
| Grüne Bohnen | `[Fisolen]` |

Doppelnamen mit `/` im Namen (z. B. `Garnelen / Shrimps`) sind nur für wirklich gleichwertig gängige Begriffe — alles andere geht ins YAML (siehe auch Dossier „§6 Benennungsschema", §6.2 Doppelnamen).

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter` — §6.2 Doppelnamen
- `regelwerk-gp-61-singular-pflicht-produktnamen` — §6.1 Singular-Pflicht & Match-Semantik
- `regelwerk-gp-17-necta-export-mapping--17-necta-export-mapping` — §17 `synonyme` ist Vault-only
