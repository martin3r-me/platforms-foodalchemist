---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Attribute-Klassen & kontrolliertes Pflicht-Vokabular
zweck: Legt die Attribut-Klassen eines GP und die zugelassenen Werte je Klasse fest.
---
# Regelwerk GP §4+§9 — Attribute-Klassen & Pflicht-Vokabular (v3.10.0) — Teil 2

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf). Ausnahme getrocknete Tomate; Essig und Honig ohne Zustandswort; im Namen immer `TK`; TK + Behandlung wie in §6.

> **Regelt:** §9 Zustandswörter, Waren ohne Zustandswort, TK + Behandlung.

### Zustand

> **Stellung im Namen (ab v3.8.0):** Der Zustand steht NACH Verarbeitung und Zuschnitt (§6). Käse: Eine Reifestufe ist kein Zustand, der Zustand bleibt `frisch` (`Gouda: mittelalt, Scheiben, frisch, 48 % Fett i. Tr.`); bloßes „gereift“ entfällt (`regelwerk-gp-825-kaese`). **Formwörter** (ganz, halbiert, Würfel n mm, Scheiben, Bund, Stange …) stehen samt Maß im Feld Zuschnitt/Form, nie als Pflichtangabe und nie in der Verarbeitung.

> **§9-Zusatz: Waren ohne Zustandswort (ab v3.6.1, entschieden 23.10.2026; Essig und Honig seit 13.11.2026).** **Getränke (WG 15), Öle, Fette und Essig (WG 11), Sirupe/Dicksäfte/Melassen (WG 10/12, z. B. Ahornsirup, Dattelsirup, Glukosesirup, Agavendicksaft) und Honig** tragen **kein Zustandswort** im GP-Namen (`Olivenöl: nativ extra / (Bio)`, `Rotweinessig`, `Ahornsirup`, `Pils: 4,9 vol-%, Glasflasche 0,33 l / (Jever)`); das Feld `condition` bleibt **leer (NULL)**. **Honig** trägt statt des Zustands die Konsistenz `flüssig` oder `cremig` (`Akazienhonig: flüssig`); `cremig` ist ein eigenes GP, ohne Angabe im Artikel gilt `flüssig`. Für Importer und Prüfungen gilt `condition = NULL` hier als gültig (Test `GpOhneZustandswortTest`; Code für Essig und Honig beauftragt).

`frisch, TK, trocken, konserviert, gepökelt, geräuchert, luftgetrocknet`

> **NEU ab v3.6 (Dominique 19.10.2026): `gepökelt`, `geräuchert`, `luftgetrocknet` sind drei eigene Zustandswörter** (vorher Verarbeitung). Beispiele: Kassler = `geräuchert`, Kochschinken = `gepökelt`, Serrano = `luftgetrocknet`. Tabelle je Warenart: `regelwerk-gp-821-wurst-schinken-zustand`.
> **Vorrang bei mehreren Behandlungen (entschieden 19.10.2026, Dominique):** `luftgetrocknet` > `geräuchert` > `gepökelt`. Fälle, in denen die Behandlung aus dem Artikel nicht erkennbar ist, bleiben auf der Restliste und werden nicht automatisch zugeordnet.
> **TK UND behandelt (entschieden 19.10.2026): die BEHANDLUNG gewinnt als Zustand (Feld Zustand = Behandlung), `TK` steht im Namen direkt dahinter** — `Forellenfilet: geräuchert, TK`, `Bacon: Scheiben, geräuchert, TK`. Falsch: `Forellenfilet: TK, geräuchert`. Einziger Doppelzustand; gleiche Regel in §6 (Teil 3). **Lagerzone:** alle drei Behandlungen (`gepökelt`, `geräuchert`, `luftgetrocknet`) = **Kühlung**; steht `TK` im Namen, ist es **Tiefkühlung**. TK und Nicht-TK sind damit weiter verschiedene GPs.
> Im Namen steht immer `TK`, nie „tiefgekühlt“, und immer `trocken`, nie „getrocknet“: `Aprikose: getrocknet, trocken` → `Aprikose: trocken`. Einzige Ausnahme (Entscheid 14.11.2026): bei Tomate sind `getrocknet` und `halbgetrocknet` Verarbeitung, der Zustand folgt der Ware: `Tomate: getrocknet, konserviert, in Öl`, `Tomate: halbgetrocknet, TK`.
> **Zustand nicht belegt:** Er folgt der Lagerung (`regelwerk-gp-92-zustand-nach-lagerung`). Andere Pflichtangabe nicht belegt: `regelwerk-gp-91-angabe-nicht-belegt`.

### Verarbeitung

Erlaubte Wörter und Feld: `regelwerk-gp-93-wortliste-zuschnitt-verarbeitung` (mit Teil 2 und 3).

## Verwandte Regeln
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380` — Teil 1: §4 Attribute, Wegweiser §9
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380-teil-3` — Teil 3: Form, Zusatz-Vokabular
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-3` — §6 Reihenfolge-Regeln, TK + Behandlung
- `regelwerk-gp-830-essig-oel` — Essig und Öl
- `regelwerk-gp-93-wortliste-zuschnitt-verarbeitung` — Wortliste
