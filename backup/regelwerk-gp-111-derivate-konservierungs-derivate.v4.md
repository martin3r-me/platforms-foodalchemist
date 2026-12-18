---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Konservierungs-Derivate als eigenstaendige GPs
zweck: Legt fest, wann Saeure, Salz, Fermentation oder Konservierung ein eigenstaendiges GP erzwingen.
---
# Regelwerk GP §11.1 — Konservierungs-Derivate

> **Regelt:** Wann ein durch Säure, Salz, Fermentation oder Konservierung verändertes Produkt ein eigenständiges GP wird statt ein Verarbeitungs-Attribut.

## §11 Derivate

> „Derivat" hat im GP-Regelwerk **zwei Bedeutungen**, je nach Entstehungsart. Beide bekommen eigene GPs, aber mit unterschiedlicher Modellierung. Dieses Dossier behandelt §11.1; das Gegenstück §11.2 (Nebenprodukt-Derivate) ist ein eigenes Dossier.

### §11.1 Konservierungs-Derivate (Säure / Salz / Fermentation / Konservierung)

> **Sobald Säure / Salz / Fermentation / Konservierung den Charakter eines Produkts wesentlich verändert → eigener GP, nicht Verarbeitungs-Attribut.**

Verarbeitete Produkte (mit Essig / Salz / Öl / Fermentation) sind keine Variante des Roh-Produkts, sondern eigene Familie. **Sie bekommen `is_derivat = 0`** — sind also eigenständige GPs ohne `derivat_von_gp_id`-Verweis (die Verarbeitung hat sie zu einem neuen Produkt gemacht).

#### Trigger-Liste

| Roh-Produkt | Derivat → eigenes GP |
|-------------|----------------------|
| Weißkohl | Sauerkraut |
| Chinakohl | Kimchi |
| Gurken | Saure Gurken / Senfgurken / Gewürzgurken |
| Mixed Vegetables | Mixed Pickles |
| Auberginen / Zucchini / Paprika | Antipasti in Öl |
| Sardellen | Sardellenfilets in Öl / Salzsardellen |
| Heringe | Eingelegte Heringe / Bismarckheringe / Bratheringe |
| Gemüse generell | Fermentiertes Gemüse (Kraut, Karotten, Rote Bete) |
| Oliven (frisch) | Oliven eingelegt (Lake / Öl) |
| Kapern (frisch) | Kapern in Lake / Kapern in Salz |

#### Begründung

- Andere Säure-/Salzkonzentration → andere Mikrobiologie + Lagerung
- Andere Allergen-Cross-Effekte (Fermentation kann Histamin bilden, Lake kann Sulfite enthalten)
- Andere Kalkulationsbasis (1 kg Sauerkraut ≠ 1 kg Weißkohl, anderer Putzverlust, anderer Geschmacksimpuls im Rezept)

## Verwandte Regeln
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate: Datenfelder & Vokabular
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--spezialregeln` — §11.2 Eigenschaften & Spezialregeln
- `regelwerk-gp-13-entscheidungsbaum-grundprodukt-ja-oder-nein` — §13 Entscheidungsbaum
- `regelwerk-gp-1820-governance-merksaetze` — §20 Merksätze
