---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Singular-Pflicht im Produktnamen & die vier Sammelware-Gruppen
zweck: Legt fest, wann ein GP-Name im Singular steht und welche geschlossenen Ausnahmen Plural bleiben.
---
# Regelwerk GP §6.1 — Singular-Pflicht (Produktnamen) (v3.8.0) — Teil 2

> **Regelt:** Wann ein GP-Name im Singular steht, welche Ausnahmen Plural bleiben und wie der Matcher Singular und Plural zusammenführt.

### §6.1 Singular-Pflicht

Grundprodukte werden **immer im Singular** (Lemma-Form) benannt. Diese Regel ersetzt ab v3.3 (2026-05-29) die frühere Plural-Pflicht — **User-Entscheidung: Singular ist die Truth.** Unzählbare Stoffe (Mehl, Zucker, Milch) sind ohnehin Singular und erfüllen die Regel automatisch.

| Richtig | Falsch |
|---------|--------|
| Zwiebel | Zwiebeln |
| Kartoffel | Kartoffeln |
| Möhre | Möhren, Karotte |
| Tomate | Tomaten |
| Rinderfilet | Rinderfilets |
| Dattel | Datteln |
| Garnele | Garnelen |
| Apfel | Äpfel |

**Ausnahmen (bleiben Plural) — zwei Klassen:**

**(a) Pluralia tantum / Lehnwörter** ohne brauchbaren deutschen Singular:
- Pasta-Lehnwörter: `Spaghetti`, `Penne`, `Tagliatelle`, `Gnocchi`, `Tortellini`
- Weitere: `Antipasti`, `Cornflakes`, `Pommes frites`

**(b) Sammelware** — Stückware, die im Handel/Gastro praktisch ausschliesslich als Schüttgut/Kollektiv geführt wird; die §8-Pflichtangaben (Größe, Sortierung) hängen an der Charge, nicht am Einzelstück. Genau **vier Gruppen** (geschlossene Liste, User-Entscheidung 2026-05-29):
- **Eier** (alle Eier-GPs): `Eier`
- **Hülsenfrüchte** (Schüttgut): `Linsen` (rot/grün/Beluga), `Kichererbsen`, getrocknete `Bohnen`, getrocknete `Erbsen`
- **Nüsse & Kerne** (Schüttgut): `Mandeln`, `Walnüsse`/`Walnusskerne`, `Haselnüsse`, `Pinienkerne`, `Cashewkerne`, `Pistazien`, `Sonnenblumenkerne`, `Kürbiskerne`
- **Beeren** (Schale/Schüttgut): `Erdbeeren`, `Himbeeren`, `Heidelbeeren`, `Brombeeren`, `Johannisbeeren`, `Cranberries`

**Echte Stückware mit sinnvoller Einzel-Einheit bleibt Singular** — auch gastro-typisch plural gehandelte Meeresfrüchte (`Garnele`, `Jakobsmuschel`, `Miesmuschel`, `Scampo`), Steinobst/Trockenfrüchte ausser den o.g. Beeren (`Dattel`, `Aprikose`, `Pflaume`), Wurzel-/Knollen-/Fruchtgemüse (`Kartoffel`, `Möhre`, `Tomate`, `Apfel`).

> **Grenzfälle** (z.B. Trockenfrüchte ausser den genannten, exotische Kerne): im Phase-G.1-Preview flaggen und vom User entscheiden lassen; die Entscheidung wird in diese geschlossene Liste übernommen — nicht ad-hoc raten.

**Match-Semantik (Singular ↔ Plural):** Der GP-Name folgt §6.1, aber Zutat-Strings aus Rezepten/KI kommen mal Singular, mal Plural. Damit der Matcher beide als gleich erkennt, reduziert er sie vor dem Vergleich über den zentralen Stemmer `stemming::stem_german` (App-Code). Der Matcher ist richtungsneutral — Ziel ist **Konvergenz**, nicht korrekte Lemmatisierung: „Tomate" und „Tomaten" ergeben beide den Stem „tomat". Umlaut-Plurale (Walnüsse↔Walnuss) werden über einen kuratierten Lookup gefangen. Die Singular-Umstellung der GP-Namen ist daher reine Naming-Konsistenz und ändert am Matching nichts. Details + Grenzen → [[Matching_Logik]].

**Auslegung der Sammelware (Kurator 26.10.2026):**
- **Samen gehören zur Gruppe „Nüsse & Kerne“** und bleiben **Plural**: `Chiasamen`, `Leinsamen`, `Sesamsamen`, `Hanfsamen`, `Fenchelsamen`. Keine neue Gruppe, sondern Auslegung der bestehenden.
- **Lehnwort-Plurale** bleiben unverändert: `Microgreens`, `Noodles` (wie `Antipasti`, `Cornflakes`). `Nudeln` → `Nudel`.
