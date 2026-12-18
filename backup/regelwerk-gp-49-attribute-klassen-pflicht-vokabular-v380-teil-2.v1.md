---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Attribute-Klassen & kontrolliertes Pflicht-Vokabular
zweck: Legt die Attribut-Klassen eines GP und die zugelassenen Werte je Klasse fest.
---
# Regelwerk GP §4+§9 — Attribute-Klassen & Pflicht-Vokabular (v3.8.0) — Teil 2

> **Regelt:** Welche Attribut-Klassen ein GP hat und welche Werte in jeder Klasse zugelassen sind.

### Zustand

> **Stellung im Namen (ab v3.8.0):** Der Zustand steht NACH Verarbeitung und Zuschnitt (§6). Käse: `gereift` ist Reifung (Eigenschaft/Pflichtangabe), der Zustand bleibt `frisch` (`Appenzeller Käse: gereift, ganz, frisch`). **Zuschnitt/Form** hat einen eigenen Vokabular-Block (ganz, halbiert, Würfel n mm, Scheiben, Streifen, Stifte, Bund, Stange, filetiert …); Formwörter nie als Pflichtangabe.

> **§9-Zusatz: Waren ohne Zustandswort (ab v3.6.1, entschieden 23.10.2026).** **Getränke (WG 15), Öle und Fette (WG 11: 11.1 Öl, 11.2 Aromatisierte Öle) und Sirupe/Dicksäfte/Melassen (WG 10/12, z. B. Ahornsirup, Dattelsirup, Glukosesirup, Agavendicksaft)** tragen **kein Zustandswort** im GP-Namen (`Olivenöl: extra vergine / (Bio)`, `Ahornsirup`, `Pils: 4,9 vol-%, Flasche 0,33 l`); das Feld `condition` bleibt **leer (NULL)**. Begründung: Ware ist immer flüssig bzw. haltbar; frisch/TK/trocken/konserviert unterscheidet hier nichts. Der Validator blockt das nicht (Zustand wird nur geprüft, wenn er gesetzt ist; Test `GpOhneZustandswortTest`); für Importer und Prüfungen gilt `condition = NULL` bei diesen Waren als gültig. Essig bleibt bei den normalen Zustandswörtern.
`frisch, tiefgekühlt (Kurzform: TK), trocken, konserviert, gepökelt, geräuchert, luftgetrocknet`

> **NEU ab v3.6 (Dominique 19.10.2026): `gepökelt`, `geräuchert`, `luftgetrocknet` sind drei eigene Zustandswörter** (vorher Verarbeitung). Beispiele: Kassler = `geräuchert`, Kochschinken = `gepökelt`, Serrano = `luftgetrocknet`.
> **Vorrang bei mehreren Behandlungen (entschieden 19.10.2026, Dominique):** `luftgetrocknet` > `geräuchert` > `gepökelt`. Fälle, in denen die Behandlung aus dem Artikel nicht erkennbar ist, bleiben auf der Restliste und werden nicht automatisch zugeordnet.
> **TK UND behandelt (entschieden 19.10.2026): die BEHANDLUNG gewinnt als Zustand, TK steht als Zusatz im Namen** — `Räucherlachs: geschnitten, geräuchert, TK`, `Forellenfilets: geräuchert, TK`. **Lagerzone:** alle drei Behandlungen (`gepökelt`, `geräuchert`, `luftgetrocknet`) = **Kühlung**; steht `TK` im Namen, ist es **Tiefkühlung**. TK und Nicht-TK sind damit weiter verschiedene GPs.
> `TK` ist die zugelassene Abkürzung für `tiefgekühlt`. Im Produktnamen kann beides verwendet werden — bevorzugt `TK` (kürzer, in Catering-Praxis etabliert).

### Verarbeitung

`roh, gegart, blanchiert, sous-vide, mariniert, fermentiert, eingelegt, pasteurisiert, konzentriert, pulverförmig, flüssig, geschnitten, Würfel <mm>, Brunoise <mm>, Streifen <mm>, Scheiben <mm>, geraspelt, gerieben, püriert, gehackt, filetiert, Mittelstück, geschält, entkernt, halbiert, geviertelt`
