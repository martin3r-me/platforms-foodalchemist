---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Zugekauftes Püree, Mus und Mark als eigene Hauptzutat
zweck: Legt fest, dass ein gekauftes Püree, Mus oder Mark ein eigenes Produkt ist und nie als Form der Rohware erscheint.
---
# Regelwerk GP §8.17 — Zugekauftes Püree, Mus & Mark (v3.10.1)

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf). Ergänzt: „100 % Frucht“ = `ungezuckert`, Abgrenzung Mus und Fruchtaufstrich, keine Konservierungsart. 14.11.: Derivate ebenso in einem Wort; Mischpüree Regelklärung 14.11.2026.

> **Regelt:** Wie ein zugekauftes Püree, Mus oder Mark benannt wird — als eigene Hauptzutat, nicht als Form der Rohware.

## §8.17 Zugekaufte Püree / Mus / Mark (ab v3.6, entschieden 19.10.2026)

- **Ein zugekauftes Püree, Mus oder Mark ist ein eigenes Produkt: die Hauptzutat trägt die Produktart** in einem Wort (`Mangopüree`, `Apfelmus`, `Mangomark`), nie die Rohware mit `Püree` als Form oder Verarbeitung und nie „Fruchtpüree Mango“. Der Zustand folgt der Ware (§9).
- Gilt für Frucht-, Gemüse- und Wurzel-Pürees gleichermaßen, wenn der Artikel als Püree/Mus/Mark **gekauft** wird. Selbst hergestelltes Püree ist ein Sub-Rezept (Basisrezepte §3), kein GP.
- **Zucker ist hier ein GP-Merkmal:** `gezuckert` / `ungezuckert`, hinter dem Zustand (§7.4). `ungezuckert` ohne Prozentangabe ist zulässig.
- Der Fruchtanteil (`85 % Frucht`) steht nur, wenn der Artikel ihn nennt und er unter 100 % liegt. „100 % Frucht“ ist kein eigenes Merkmal, es heißt `ungezuckert`.
- Püree, Mus und Mark sind Einzelzutat: keine Marken-Klammer. Das gilt für Ware aus Frucht oder Gemüse, mit oder ohne Zucker. Kommen Gewürze, Geliermittel oder eine zweite Zutat dazu, ist es Fruchtaufstrich: Rezepturware mit Marke (`regelwerk-gp-834-obst-kraeuter-teil-2`). Ausnahme: Püree aus mehreren Früchten ohne Zucker und Geliermittel heißt `Fruchtpüree: Waldfrüchte, TK / (Boiron)` (`regelwerk-gp-834-obst-kraeuter-teil-4`).
- Püree, Mus und Mark tragen nie eine Konservierungsart (`in Sirup`, `natur`), auch nicht mit Zustand `konserviert`.
- Konsequenz für Raw-GPs: `Mango: …` führt nie `Püree` in Verarbeitung/Form; Bestands-GPs mit dieser Form sind Umbenennungs-/Umhängungs-Kandidaten (Review).
- Konsistent zu Basisrezepte §3 und GP §6.2 (zusammengesetzte Hauptzutat). Dasselbe gilt für Derivate aus der eigenen Küche (§11.2): ein Wort, `Zitronensaft: frisch`, nie `Zitrone: Saft, frisch`.

**Mechanisch geprüft:** Regel `gp.8.17.pueree` blockiert `Püree`/`Mus`/`Mark` hinter dem Doppelpunkt; Knochen-Derivate (Knochenmark, §11.2) sind ausgenommen.

## Beispiele (richtig)

- `Mangopüree: TK, ungezuckert`
- `Erdbeerpüree: TK, 85 % Frucht, gezuckert`
- `Himbeerpüree: TK`
- `Apfelmus: konserviert, gezuckert`
- `Möhrenpüree: TK`

## Gegenbeispiele (falsch → richtig)

- `Mango: Püree, TK` → `Mangopüree: TK`
- `Fruchtpüree Mango: TK` → `Mangopüree: TK` (Fruchtpüree nur für Mischpüree)
- `Zitrone: Saft, frisch` (Derivat) → `Zitronensaft: frisch`
- `Erdbeerpüree: 85 % Frucht, TK, gezuckert` → `Erdbeerpüree: TK, 85 % Frucht, gezuckert`
- `Himbeerpüree: TK / (Boiron)` → `Himbeerpüree: TK`
- `Mangopüree: TK, 100 % Frucht, ungezuckert` → `Mangopüree: TK, ungezuckert`
- `Apfelmus: konserviert, natur` → `Apfelmus: konserviert, ungezuckert`
- `Pflaumenmus: konserviert, gezuckert` mit Zimt und Nelke in der Zutatenliste → `Fruchtaufstrich: Pflaume, konserviert / (Mühlhäuser)`

## Verwandte Regeln
- `regelwerk-gp-834-obst-kraeuter-teil-2` — Mus oder Fruchtaufstrich
- `regelwerk-gp-820-konservierungsart-teil-2` — keine Konservierungsart bei Püree
- `regelwerk-gp-834-obst-kraeuter` — §8.34 Fruchtpüree: Name, Zucker, Fruchtanteil
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380-teil-2` — §8 Pflichtangaben
- `regelwerk-gp-72-74-toleranzen-keine-gp-merkmale-v380` — §7.4 Zucker als GP-Merkmal
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Knochenmark
