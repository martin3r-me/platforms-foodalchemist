---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel — Marke nur als Ausnahme
zweck: Entscheidet, wann ein GP eine Marke trägt und wann es generisch bleibt.
---
# Regelwerk GP §5+§10 — Markenregel (Marke nur als Ausnahme) (v3.10.0)

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Kleineis heißt `Eis` mit Marke in der Klammer; Fantasiename steht mit in der Marken-Klammer.

> **Regelt:** Wann ein GP eine Marke trägt. Teil 1 von 4.

## §5 Markenregel (seit v3.7.0, 24.10.2026)

> **Qualität wird über MESSBARE MERKMALE abgebildet, nicht über den Hersteller.** Gleichwertige Hersteller landen im selben GP. Eine Wunschmarke regelt der **Leitartikel je Mandant** (Spec 77), nicht das GP.

### Schema

```text
Hauptzutat: [Geschmack], [Verarbeitung], [Zuschnitt/Form], Zustand, [x g|ml pro Stück], [Pflichtangabe] / (Marke) / (Land) / (Bio) / (MSC) / (Vegan) / (Glutenfrei) / (Laktosefrei)
```

### Grundregel

- **Standard: keine Marke.** Was die Ware unterscheidet, steht als Merkmal im Namen (§8.19): Fruchtanteil %, Zucker, Kakao %, Fett %, Sorte, Reifung. Der Wert kommt **aus Artikeldaten oder Produktpass**, nie geschätzt.
- **Die Marke steht nie im Produktnamen**, nur in der Klammer `/ (Marke)` (einzige Abweichung: Getränke-Markenprodukt, Ausnahme 1). **Die Klammer trägt nur Ware der Gattungsliste** `regelwerk-gp-51-rezepturware-gattungsliste` (Ausnahmen 2 und 3) und Getränke (Ausnahme 1). Ware ohne Listenzeile geht auf die Prüfliste. Was in der Klammer steht: `regelwerk-gp-52-marke-klammer-eigenmarken`. Marken-Merge-Entscheide aus §7.4a bleiben gültig.
- **Ausnahme 1: Getränke (WG 15).** **Gattungsname + Hersteller → Marke in die Klammer:** `Ananassaft: Tetra Pak 1 l / (Happy Day)`, `Weißbier: 5,5 vol-%, Glasflasche 0,5 l / (König Ludwig)`. **Markenprodukt ohne Gattungsnamen → die Marke ist der Name, keine Klammer:** `Coca-Cola: Dose 0,33 l`; ebenso Fanta Orange, Aperol, Biere mit Fantasienamen (Delirium Red). Marke nur mit Beleg im Artikel. Der reine Händlername steht nie in der Klammer; eine Eigenmarke mit eigenem Markennamen zählt: `Apfelsaft: Tetra Pak 1 l / (Base Culinar)`. Einzelheiten: `regelwerk-gp-828-getraenke-namen`; Gebinde: `regelwerk-gp-71a-getraenke-gebinde-im-namen`.
- **Ausnahme 2: Markenartikel bei Süßwaren und Eis** — Marke **in der Klammer, Produktname = Gattung** (12.11.2026): `Schokoriegel: trocken, 50 g pro Stück / (Snickers)`, `Eis: Vanille, TK / (Langnese)`; auch Kleineis mit eigenem Namen (14.11.2026): `Eis: Cola, TK, 105 ml pro Stück / (Calippo)`. Falsch: `Snickers: …`, `Calippo: …`. In der Klammer steht die Produktmarke (Duplo, Snickers), nicht der Konzern; ein Fantasiename aus dem Artikel steht mit darin: `/ (Haribo, Weiße Mäuse)`. Gilt für den fertigen Markenartikel (Riegel, Tafel, Eis, Fruchtgummi), nicht für Rohware mit einer Hauptzutat (Zucker, Kakaomasse, Kakaopulver): dort §8.19. Eis: `regelwerk-gp-831-belegte-backwaren-eis-dessert`.
- **Ausnahme 3: Rezepturware trägt die Marke als Klammer**, von Anfang an: `Ochsenbacke: gegart, in Sauce, TK / (Block House)`.
  - **Was Rezepturware ist, entscheidet allein die Gattungsliste**: `regelwerk-gp-51-rezepturware-gattungsliste` (trägt Marke) und `regelwerk-gp-51-rezepturware-gattungsliste-teil-2` (trägt keine). Nicht die Zutatenliste, nicht die Warengruppe.
  - **Kuvertüre/Schokolade** (12.11.2026): nur die Marke in die Klammer, nie die Produktlinie; der Kakaoanteil bleibt Pflicht. Falsch: `Schokolade Dulcey: trocken, 32 % Kakao` → richtig: `Kuvertüre: trocken, blond, 32 % Kakao / (Valrhona)`; „Dulcey“ steht nur im Synonymfeld.

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-2` — Geltungsbereich, Quelle
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-3` — Händler, Eigenmarken, Kürzel
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-4` — Datenmodell, Beispiele, §10
- `regelwerk-gp-94-zusatz-klammern` — Klammern
- `regelwerk-gp-819-messbare-qualitaetsmerkmale` — §8.19
