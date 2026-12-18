---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Synonyme im YAML-Feld statt im Produktnamen
zweck: Legt fest, wo weitere gängige Namen eines Produkts geführt werden.
---
# Regelwerk GP §14 — Synonyme-Logik

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Fantasiename bei Markenware zusätzlich in der Marken-Klammer; Doppelnamen mit `/` gibt es nicht mehr.

> **Regelt:** Wo weitere gängige Namen eines Produkts stehen — im YAML-Feld `synonyme`, nicht im Produktnamen.

## §14 Synonyme-Logik

Produkte mit mehreren gängigen Namen führen **Synonyme im YAML-Feld `synonyme`**, NICHT im Produktnamen. Jede Ware hat genau einen führenden Namen; jeder weitere Name steht im Synonymfeld und bleibt suchbar.

| Kanonischer Name | Synonyme (`synonyme:`) |
|------------------|------------------------|
| Möhre | `[Karotte, Gelbe Rübe]` |
| Aubergine | `[Melanzani]` |
| Zucchini | `[Courgette]` |
| Rucola | `[Rauke]` |
| Koriander | `[Cilantro]` |
| Garnele | `[Shrimp, Crevette]` |
| Sahne | `[Rahm]` |
| Quark | `[Topfen]` |
| Porree | `[Lauch]` |
| Rotbarsch | `[Goldbarsch]` |

**Regeln:**
1. Doppelnamen mit `/` im Namen gibt es nicht mehr. Ausnahmen nur aus einer bestätigten Liste; sie ist derzeit leer.
2. Welcher Name führt, steht in der Namensliste in `regelwerk-gp-62-ein-name-je-ware`. Zwei Namen werden nur zusammengeführt, wenn die Liste sie gleichsetzt. Ein Paar, das dort fehlt, geht auf die Prüfliste.
3. Der kanonische Name steht im Singular (§6.1; Plural nur bei Lehnwörtern und Sammelware).
4. Ähnlich klingend ist nicht gleich: `Alaska-Seelachs` ist kein Synonym von `Seelachs`. Verbindet ein Doppelname zwei verschiedene Waren, wird das GP nach den Artikeln geteilt.
5. Fremdsprachige Namen und Fantasienamen der Lieferanten sind Synonyme; die deutsche Gattung führt (`Erbsensuppe`, Synonym „Erwtensoep“). Bei Markenware steht der Fantasiename zusätzlich mit in der Marken-Klammer (`/ (Haribo, Weiße Mäuse)`, `regelwerk-gp-52-marke-klammer-eigenmarken`).

**Gegenbeispiele (falsch → richtig):**
- `Sahne / Rahm: frisch, 30 %` → `Sahne: frisch, 30 % Fett`, `synonyme: [Rahm]`
- `Koriander / Cilantro: frisch` → `Koriander: frisch`, `synonyme: [Cilantro]`
- `Garnelen / Shrimps: geschält, TK, 16/20` → `Garnele: roh, geschält, TK, 16/20`, `synonyme: [Shrimp]`
- `Auberginen / Melanzani: frisch` → `Aubergine: frisch`, `synonyme: [Melanzani]`
- `Grana Padano / Parmesan` → kein Synonympaar: nach Artikeln teilen; `Grana Padano` ist eine eigene Ware.

## Verwandte Regeln
- `regelwerk-gp-62-ein-name-je-ware` — §6.2 ein Name je Ware, Namensliste
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-2` — §6.2 Doppelnamen, §6.3 Fremdwörter
- `regelwerk-gp-61-singular-pflicht-produktnamen-v380-teil-2` — §6.1 Singular-Pflicht, Sammelware
- `regelwerk-gp-61-singular-pflicht-produktnamen-v380-teil-3` — §6.1 Match-Semantik (Singular ↔ Plural)
- `regelwerk-gp-17-necta-export-mapping--17-necta-export-mapping` — §17 `synonyme` ist Vault-only
