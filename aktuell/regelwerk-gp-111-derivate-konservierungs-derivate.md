---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Konservierungs-Derivate als eigenständige GPs
zweck: Legt fest, wann Säure, Salz, Fermentation oder Konservierung ein eigenständiges GP erzwingen.
---
# Regelwerk GP §11.1 — Konservierungs-Derivate

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf): gewürzt oder ungewürzt, Derivate ein Wort. Name gewürzter Antipasti: Regelklärung 14.11.2026.

> **Regelt:** Wann Konservierung ein eigenes GP statt eines Verarbeitungs-Attributs ergibt.

## §11 Derivate

> „Derivat" hat **zwei Bedeutungen**. Hier §11.1; §11.2 (Nebenprodukt-Derivate, ein Wort: `Zitronensaft: frisch`) ist ein eigenes Dossier.

### §11.1 Konservierungs-Derivate (Säure / Salz / Fermentation / Konservierung)

> **Sobald Säure / Salz / Fermentation / Konservierung den Charakter eines Produkts wesentlich verändert → eigener GP, nicht Verarbeitungs-Attribut.**

Eigene Familie (andere Lagerung, Allergene, Kalkulation), keine Variante der Rohware: **`is_derivat = 0`**, kein `derivat_von_gp_id`.

#### Trigger-Liste

| Roh-Produkt | Derivat → eigenes GP |
|-------------|----------------------|
| Weißkohl | Sauerkraut |
| Chinakohl | Kimchi |
| Gurke | Saure Gurke, Senfgurke, Gewürzgurke |
| Mixed Vegetables | Mixed Pickles |
| Aubergine, Zucchini, Paprika | Gemüse in Öl, ungewürzt |
| Sardelle | Sardellenfilet in Öl, Sardellenfilet in Salz |
| Hering | eingelegter Hering, Bismarckhering, Brathering |
| Gemüse generell | Fermentiertes Gemüse (Kraut, Möhre, Rote Bete) |
| Oliven (frisch) | Oliven in Lake, Oliven in Öl |
| Kapern (frisch) | Kapern in Lake, Kapern in Salz |

Die rechte Spalte nennt die Ware, nicht den GP-Namen.

#### Gewürzt oder ungewürzt (Klarstellung 14.11.2026)

- **Ungewürzt:** Gemüse nur in Lake, Essig, Salz oder Öl bleibt in WG 01, ohne Marke. Die Konservierungsart ist Pflichtangabe.
- **Gewürzt:** Nennt die Zutatenliste Kräuter, Knoblauch, Gewürze oder eine Marinade, ist die Ware tischfertig gewürzt: Rezepturware in WG 13 mit Marke, ohne Konservierungsart (`regelwerk-gp-832-wuerzsaucen-mischungen` Regel 6). Die führende Würzzutat der Zutatenliste (Kräuter, Knoblauch, Chili) steht als Sorte vorn. `mariniert` nur, wenn der Artikel es nennt.
- Salz, Zucker, Essig, Öl, Zusatzstoffe und „natürliches Aroma“ allein gelten nicht als Würzung.

#### Schreibweise im GP-Namen (§8.20)

- Die Konservierungsart steht nie im Produktnamen. Sie steht als Pflichtangabe hinter dem Zustand `konserviert`: `in Öl`, `in Salz`, `in Lake`, `in Essig`, `in Sirup`, `im eigenen Saft`, `natur`. Maßgeblich ist `regelwerk-gp-820-konservierungsart`.
- Unterschiedliche Konservierungsart = eigenes GP.
- Derivate mit eigenem Namen (Sauerkraut, Kimchi, Pickles) tragen keine Konservierungsart.
- Abtropf- und Füllgewicht stehen nie im GP-Namen, nur am Lieferantenartikel.

Beispiele (richtig):
- `Sardellenfilet: konserviert, in Öl`
- `Sardellenfilet: konserviert, in Salz`
- `Kapern: konserviert, in Lake`
- `Sauerkraut: konserviert`
- `Aubergine: gegrillt, konserviert, in Öl` (WG 01)
- `Aubergine: Knoblauch, gegrillt, konserviert / (Dittmann)` (WG 13; Knoblauch erste Würzzutat)

Gegenbeispiele (falsch → richtig):
- `Sardellenfilets in Öl: konserviert` → `Sardellenfilet: konserviert, in Öl`
- `Kapern: konserviert, in Lake, 60 g Abtropfgewicht` → `Kapern: konserviert, in Lake`
- `Antipasti: konserviert, in Öl` in WG 01, Zutatenliste nennt Knoblauch und Oregano → WG 13 mit Marke
- `Zucchini: gegrillt, mariniert, konserviert / (Marke)` ohne Beleg → `Zucchini: Kräuter, gegrillt, konserviert / (Marke)`

## Verwandte Regeln
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate: Datenfelder & Vokabular
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--spezialregeln-v380` — §11.2 Eigenschaften & Spezialregeln
- `regelwerk-gp-820-konservierungsart` — §8.20 Konservierungsart als Pflichtangabe
- `regelwerk-gp-820-konservierungsart-teil-2` — Zutatenliste als Beleg, Mischaufguss
