---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Singular-Pflicht im Produktnamen – Auslegung und Einzelfälle
zweck: Legt fest, wie Singular-Pflicht und Sammelware-Plural bei Samen, Lehnwörtern, Hülsenfrüchten, zusammengesetzten Namen und Mischungen angewendet werden.
---
# Regelwerk GP §6.1 — Singular-Pflicht (Produktnamen) (v3.10.0) — Teil 3

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Hülsenfrüchte in jedem Zustand im Plural; Doppelnamen gestrichen; Match-Semantik aus Teil 2 hierher verschoben.

> **Regelt:** Einzelfälle der Singular-Pflicht. Die Regel und die vier Sammelware-Gruppen (Eier, Hülsenfrüchte, Nüsse & Kerne, Beeren) stehen in Teil 2. Dazu: wie der Matcher Singular und Plural zusammenführt.

### §6.1 Singular-Pflicht (Fortsetzung 2)

**Auslegung der Sammelware (Kurator 26.10.2026):**
- **Samen gehören zur Gruppe „Nüsse & Kerne“** und bleiben **Plural**: `Chiasamen`, `Leinsamen`, `Sesamsamen`, `Hanfsamen`, `Fenchelsamen`. Keine neue Gruppe, sondern Auslegung der bestehenden.
- **Lehnwort-Plurale** bleiben unverändert: `Microgreens`, `Noodles` (wie `Antipasti`, `Cornflakes`). `Nudeln` → `Nudel`.
- **Hülsenfrüchte:** Plural in jedem Zustand, nicht nur getrocknet: `Kidneybohnen: trocken`, `Kichererbsen: gegart, konserviert, natur`. Frischgemüse steht im Singular (`Buschbohne`, `Zuckerschote`). Maßgeblich: `regelwerk-gp-835-reis-mehl-teigwaren`.
- **Zusammengesetzte Namen:** Nur das Grundwort (der letzte Wortteil) steht im Singular; der vordere Teil bleibt, wie er ist: `Erbsensuppe`, `Bohnensalat`, `Kartoffelsalat`.
- **Doppelnamen gibt es nicht mehr.** Falsch: `Möhre / Karotte: frisch` → richtig: `Möhre: frisch`, Synonym Karotte (`regelwerk-gp-62-ein-name-je-ware`).
- **Mischungen:** Die Zutaten hinter dem Doppelpunkt stehen im Singular: `Salatmischung: Eisbergsalat, Möhre, Radieschen, frisch / (Kluth)`. Falsch: `Salatmix: frisch, mit Eisberg, Möhren und Radieschen` (`regelwerk-gp-832-wuerzsaucen-mischungen`).
- Gemüse-/Frucht-Singular bei Stückware, `Kakaobohne` Singular, `Eieromelett` Singular, `Patty` Singular.

**Match-Semantik (Singular ↔ Plural):** Der GP-Name folgt §6.1, aber Zutat-Strings aus Rezepten/KI kommen mal Singular, mal Plural. Damit der Matcher beide als gleich erkennt, reduziert er sie vor dem Vergleich über den zentralen Stemmer `stemming::stem_german` (App-Code). Der Matcher ist richtungsneutral — Ziel ist **Konvergenz**, nicht korrekte Lemmatisierung: „Tomate“ und „Tomaten“ ergeben beide den Stamm „tomat“. Umlaut-Plurale (Walnüsse↔Walnuss) werden über einen kuratierten Lookup gefangen. Die Singular-Umstellung der GP-Namen ist daher reine Namens-Konsistenz und ändert am Matching nichts.

## Verwandte Regeln
- `regelwerk-gp-61-singular-pflicht-produktnamen-v380` — Wegweiser §6.1
- `regelwerk-gp-61-singular-pflicht-produktnamen-v380-teil-2` — Teil 2: Regel und Ausnahmen
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Benennungsschema
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380-teil-2` — §8 Pflichtangaben je Warengruppe
- `regelwerk-gp-12-anti-patterns-v380` — §12 Anti-Patterns (Singular/Plural-Fehler)
- `regelwerk-gp-1820-governance-merksaetze-v380-teil-2` — §20 Merksätze
