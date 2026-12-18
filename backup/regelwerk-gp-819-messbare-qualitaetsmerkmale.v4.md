---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Messbare Qualitaetsmerkmale statt Hersteller
zweck: Legt fest, wie Qualitaetsunterschiede zwischen Herstellern ueber messbare Merkmale im GP-Namen gefuehrt werden statt ueber die Marke.
---
# Regelwerk GP §8.19 — Messbare Qualitätsmerkmale statt Marke

> **Regelt:** Welche messbaren Merkmale Qualitätsunterschiede im GP abbilden, wie sie geschrieben werden und wann Hersteller ein gemeinsames GP teilen.

## §8.19 Messbare Qualitätsmerkmale (ab v3.7.0, Entscheid Dominique 24.10.2026)

Qualitätsunterschiede zwischen Herstellern werden **nicht** über die Marke, sondern über **messbare Merkmale** im GP geführt — soweit sie die Ware tatsächlich unterscheiden:

| Merkmal | Schreibweise im Namen | Beispiel |
|---|---|---|
| Fruchtanteil | `<n> % Frucht` | `Passionsfruchtpüree: TK, 90 % Frucht, gezuckert` |
| Zucker | `gezuckert` / `ungezuckert` | `Himbeerpüree: TK, 100 % Frucht, ungezuckert` |
| Kakaoanteil | `<n> % Kakao` | `Schokolade Dulcey: trocken, 32 % Kakao` |
| Fettanteil | `<n> % Fett` (Molkerei-Handelsklassen ausgenommen, §7.4a) | `Sahne: frisch, 30 % Fett` |
| Sorte | Sortenname, wenn küchenrelevant | `Strauchtomaten`, `Kiwi Gold` |
| Herkunft | Land/Region, wenn Qualitätsmerkmal | `Parmaschinken: luftgetrocknet, 14 Monate` |
| Reifung | Stufe/Monate (§7.4a) | `Parmesan: gereift, 36 Monate` |

**Regeln:**
1. Der Wert muss aus Artikel/Produktpass belegt sein, sonst Rückfrage statt Schätzung.
2. Hersteller mit gleichem Merkmalssatz sind **ein** GP (Boiron, Ponthier, gleichwertige).
3. Wunschmarke = Leitartikel je Mandant (Spec 77), nicht GP. Die Artikelwahl je Rezeptzutat („Variante 2“) entfällt.
4. Marke im Namen nur als Ausnahme nach §5 (keine vergleichbare Spezifikation sowie Getränke (WG 15) und Süßwaren/Eis-Markenartikel).

**Folge für §7.4a (Qualitätsmerkmale im GP):** Der dort offene Sonderfall „Qualitätsanspruch“ (z. B. Boiron-Premiumpüree vs. Standardpüree) ist mit v3.7.0 entschieden: Qualität über messbare Merkmale, nicht über den Hersteller. Die Sammlung `_Qualitaetsunterschiede_Entscheid_offen` wird nach dieser Regel abgearbeitet.

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker` — §5+§10 Markenregel (Marke nur als Ausnahme)
- `regelwerk-gp-66-geschmackszutat` — §6.6 Geschmackszutat
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben` — §8 Pflichtangaben (Fettstufe, Kakaoanteil)
- `regelwerk-gp-72-74-toleranzen-keine-gp-merkmale` — §7.4 Milch-Handelsklassen, Zucker bei Püree
- `regelwerk-gp-817-zugekauftes-pueree-mus-mark` — §8.17 Püree als eigene Hauptzutat
- `regelwerk-gp-813-814-fleisch-wurst-herkunft-dry-aged` — §8.14 Herkunft
