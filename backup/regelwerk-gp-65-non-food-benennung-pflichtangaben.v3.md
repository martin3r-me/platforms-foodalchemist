---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Non-Food: Benennung §6.5 und Pflichtangaben §8.18
zweck: Legt die Namenssyntax und die Pflichtangaben fuer Non-Food-GPs (Warengruppe 16) fest.
---
# Regelwerk GP §6.5 + §8.18 — Non-Food: Benennung & Pflichtangaben

> **Regelt:** Wie ein Non-Food-GP (WG 16) heißt, wie seine Größe aus den Maßen entsteht und welche Pflichtangaben gelten.

## §6.5 Non-Food-Syntax (WG 16)

Die Lebensmittel-Syntax `Produktname: Eigenschaft, Zustand/Zuschnitt, Grammatur / (Zusatz)` (§6) bleibt für WG 1–15. Für WG 16 gilt:

```text
Produkt: Eigenschaft, Größe
```

| Bestandteil | Regel | Beispiel |
|---|---|---|
| Produkt | Singular/Lemma (§6.1), Oberbegriff, ohne Marke und ohne Gebinde | `Serviette`, `Handschuh`, `Reiniger` |
| Eigenschaft | Material, Art, Farbe — nur was Artikel trennt | `Nitril, puderfrei`, `Papier, 2-lagig`, `weiß` |
| Größe | Maß oder Menge je Stück, nicht das Gebinde (§7.1 gilt sinngemäß) | `33 x 33 cm`, `Größe M`, `5 l` |

**Größe aus den Maßen (Entscheid Dominique 2026-10-16):** Maße (Ø, Länge, Breite, Höhe, Volumen) sind Felder am GP (gespeichert in mm bzw. ml). Gesagt und geschrieben wird in cm mit Dezimalkomma (`Ø 27 cm`, `30 x 20 x 5 cm`, `Ø 7,5 cm`), Volumen in ml bzw. ab 1000 in l (`212 ml`, `1,5 l`). Bei mehreren Maßen steht **eine** Größe im Namen: Ø vor L×B×H vor Volumen. Weicht ein Lieferant in den Maßen ab, ist das ein anderer GP, keine LA-Abweichung; der LA erbt die Maße nur zur Anzeige.

Beispiele: `Serviette: Papier, 2-lagig, 33 x 33 cm` · `Handschuh: Nitril, puderfrei, Größe M` · `Reiniger: Backofen, 5 l` · `Kochjacke: weiß, Größe 52` · `Frischhaltefolie: PVC, 45 cm`.

- Keine §5-Prüfung (Marke steht am LA).
- Keine Zusatz-Tokens Diät/Religion/Nachhaltigkeit (§9) — `Bio`, `Vegan`, `Halal` sind bei Non-Food bedeutungslos.
- Anti-Pattern: Lebensmittel-Tokens im Non-Food-Namen (`frisch`, `TK`, `trocken`, `Portion`).

## §8.18 Pflichtangabe Non-Food

| § | Kategorie | Pflichtangabe |
|---|---|---|
| **8.18** | **Non-Food (WG 16)** | **Unterkategorie (16.1–16.7) und Größe/Maß (Felder Ø, L, B, H, Volumen). Keine Allergene, Nährwerte, Zusatzstoffe, Zustand, Verarbeitung, Form.** |

Die Pflichtangaben aus §8.1–§8.17 (Fettstufe, Eiergröße, Reifegrad, Kochtyp, Fleisch, Fisch, Molkerei …) gelten nicht für WG 16. (Bis 19.10.2026 als §8.13 geführt; §8.13 ist seit v3.6 Fleisch & Wurst.)

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter` — §6 Benennungsschema
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben` — §7+§8 Pflichtangaben
- `regelwerk-gp-3-strukturbaum-wg-16-non-food` — WG 16 Strukturbaum
