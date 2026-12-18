---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §6a — Nährwerte je 100 g auf die Ausbeute, Kochmedium nur anteilig
zweck: Legt fest, auf welche Masse die Nährwerte eines Rezepts bezogen werden und wie Kochmedium, Garverlust und Wasseraufnahme einfließen.
tags: [regelwerk, basisrezepte, naehrwerte, yield, medium, garverlust]
---
# Regelwerk Basisrezepte §6a — Nährwerte auf Ausbeute, Medium nur anteilig

> **Regelt:** Bezugsmasse der Nährwerte und den Umgang mit der Zeilenart „Medium“ (§18.7). Stand 17.11.2026; Entscheid Dominique 17.11.2026 (Wasseraufnahme über das Medium, KI-Vorschlag; Frittieren über Garverlust am Medium).

## Warum
Linguine mit 5 l Wasser und 50 g Salz ergab 9 g Salz je 100 g, weil das abgegossene Kochwasser mitgerechnet wurde. Richtig sind etwa 0,5 g.

## Regel
1. **Bezugsmasse ist die Ausbeute** (`yield_kg` nach §6, nach Putz- und Garverlust), nie die Rohmasse.
2. **Garverlust an einer normalen Zeile** heißt: Wasser verdampft, die Masse schrumpft. Die Nährstoffe bleiben voll, je 100 g steigen sie.
3. **Wasseraufnahme kommt über das Medium.** Nimmt eine Ware beim Garen Wasser auf (Pasta, Reis, Hülsenfrüchte, Getreide), ist der Teil des Kochwassers, der bleibt, das aufgenommene Wasser. Die Ware selbst bekommt keine Gewichtszunahme und kein Derivat.
4. **Medium** (Frittieröl, Confit-Öl, Lake, Koch- und Blanchierwasser, Salz darin, weggegossener Pochierfond) wird verworfen und nimmt seine Nährstoffe mit. Es zählen nur Masse und Nährstoffe des Anteils, der bleibt (1 − Garverlust).
5. **Die KI schlägt den Garverlust am Medium vor** (Quelle `ki`, im Editor violett, von Hand überschreibbar). Richtwert Aufnahme: Pasta etwa ihr Trockengewicht, Reis 1,5- bis 2-fach, Hülsenfrüchte 1- bis 1,5-fach; Blanchier- und Pochierwasser ohne Aufnahme 100 %. Ohne Vorschlag und ohne Angabe gilt das Medium als 100 % verworfen.
6. **Frittieren:** Das aufgenommene Fett steckt im Garverlust der Medium-Zeile (z. B. 3 l Öl, Garverlust 98 % → 60 ml bleiben am Produkt).
7. **Salz im Kochwasser** ist Medium und bekommt denselben Garverlust wie das Wasser. Salz, das ins Produkt gerührt wird, ist eine normale Zeile.
8. **Fond oder Medium:** Wird die Flüssigkeit Teil des Produkts (serviert, eingekocht, gebunden), ist sie eine normale Zeile mit Einkochverlust (§6 F6.5). Wird sie weggegossen, ist sie Medium. Geht ein Teil in die Sauce (Pochierfond, Nudelwasser), wird die Zeile geteilt.
9. **Was am Produkt bleibt,** ist eine normale Zutatenzeile (§18.7).
10. **Kosten unverändert:** Medium zählt voll in den Wareneinsatz.

## Beispiele (richtig)
- Linguine: 500 g trocken; Kochwasser 5 l Medium, Garverlust 90 % (KI: Aufnahme 500 g) → 500 g bleiben; Salz 50 g Medium, 90 % → 5 g → Ausbeute 1,005 kg, ≈ 0,5 g Salz je 100 g.
- Rinderbraten 1 kg, Garverlust 30 %: 700 g, Nährstoffe voll → je 100 g höher als roh.
- `Confit: Thunfisch`: 150 ml Öl am Fisch = Zutatenzeile; 1.350 ml Garöl = Medium.
- Pommes frittiert: 3 l Frittieröl Medium, Garverlust 98 %.
- Kalbsfond: Wasser normale Zeile mit Einkochverlust; Knochen und Röstgemüse 100 % (§6 F6.5).

## Gegenbeispiele (falsch → richtig)
- Linguine, Kochwasser und Salz als normale Zeilen → 9 g Salz je 100 g → Medium, ≈ 0,5 g
- Nährwerte je 100 g Rohmasse → je 100 g Ausbeute
- Linguine mit Gewichtszunahme 200 % an der Nudel-Zeile → Nudel ohne Zunahme, Aufnahme über das Kochwasser (Medium, Garverlust 90 %)
- Blanchierwasser ohne Angabe voll mitgerechnet → 100 % verworfen

## Verwandte Regeln
- `regelwerk-basisrezepte-6-mengen-einheiten-yield` — Ausbeute, Garverlust je Zeile
- `regelwerk-basisrezepte-18-zutaten-abschnitte-reihenfolge` — §18.7 Zeilenart Medium
- KI-Quelle `cooking_loss_source` wie §6 F6.5
