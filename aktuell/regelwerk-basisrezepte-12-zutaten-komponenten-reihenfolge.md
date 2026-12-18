---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §12 — Soll-Ordnung des `position`-Felds nach Koch- und Plating-Reihenfolge
zweck: Legt fest, dass Zutaten und Komponenten in Einsatz- bzw. Aufbau-Reihenfolge stehen und nicht nach Mengenanteil sortiert werden.
tags: [regelwerk, basisrezepte, reihenfolge, position, koch_sequenz, plating, role, teller_rolle]
---
# Regelwerk Basisrezepte — §12 Zutaten- & Komponenten-Reihenfolge

> **Stand:** 13.11.2026 (Entscheid Dominique). Neu: eigene Kalt-Reihenfolge; Verweis auf §18.

> **Regelt:** In welcher Reihenfolge Zutaten eines Basisrezepts und Komponenten eines Gerichts stehen — Koch- bzw. Aufbau-Reihenfolge, nie nach Mengenanteil.

**VERBINDLICH.** Soll-Ordnung des `position`-Felds: **Koch-/Aufbau-Reihenfolge**, **NICHT** nach Menge/Anteil-%.

## §12.1 Basisrezept — Zutaten-Reihenfolge (Koch-Sequenz)

| # | Stufe | Typische Zutaten |
|---|---|---|
| 1 | Mise-en-place / Ansatz | vorbereitete Hauptzutat, Einweichgut, Fond-Basis |
| 2 | Basis / Fett | Öl, Butter, Speck, Bratfett |
| 3 | Aromaten | Zwiebel, Knoblauch, Karotte, Sellerie, Lauch |
| 4 | Hauptmasse | Leitkomponente (Tomaten, Fleisch, Gemüse-Hauptmenge) |
| 5 | Flüssigkeit / Fond | Brühe, Fond, Wein, Sahne, Wasser |
| 6 | Bindung | Mehlschwitze, Stärke, Ei, Püree-Rückführung |
| 7 | Würze / Säure / Finish | Salz, Pfeffer, Zucker, Säure, Kräuter |
| 8 | Garnitur & Abschmecken | zuletzt |

Garnitur und Abschmecken stehen **immer am Ende**. Zeilen eines Basisrezepts tragen **keine** Teller-Rolle.

**Beispiel Tomatencremesuppe:** Olivenöl → Zwiebel/Knoblauch → Karotte/Sellerie → Tomaten → Tomatenmark → Gemüsefond → Sahne → Salz/Pfeffer → Basilikum. NICHT Tomaten zuerst wegen 56 % Anteil.

**Kalt gerührt oder gemixt** (die 8 Stufen gelten nur für warme Zubereitungen): Hauptmasse → Aromaten → Flüssigkeit und Öl → Würze. Beispiele: §18. Freigegebene Rezepte werden nicht umsortiert.

## §12.2 Gericht — Komponenten-Reihenfolge (Aufbau / Plating)

Die Teller-Rolle (`role`) jeder Komponente ist der **Sortier-Anker**. **Welche Rollen es gibt und in welcher Reihenfolge angerichtet wird, steht allein in der Regel `gericht.teller_rolle`** (Regel-Block im Prompt).

Rollenwahl (Gesamt-Gericht-Sicht, je Komponente eine Rolle; Dominique 11.10.):
- **Protein** = Hauptelement aus Fleisch, Fisch, Meeresfrüchten, Ei, Käse (z. B. Burrata), Tofu, Tempeh, Seitan — sonst NICHT.
- **Hauptkomponente** = jedes andere Hauptelement: Gemüse (Ochsenherztomate), Pasta, Milchreis, Mousse, Parfait, Kuchen, Tarte. Auf einer Fingerfood-Platte ist jedes eigenständige Häppchen eine Hauptkomponente.
- **Träger** = Bun, Cracker, Tartelette, Löffel-Basis, Brot beim Fingerfood/Street Food.
- **Tellerbasis** = Untergrund (Püree, Creme), nicht die Sauce.
- **Frucht** = Kompott, Grütze, Chutney, frische oder marinierte Frucht, Röster.
- **Sauce/Jus** wird angegossen, nachdem Hauptelement und Beilage liegen.
- **Eis** = Eis, Sorbet, Granita. **Crunch** = knusprig, **Säure** = Gel, Pickle, Gastrique, **Aroma** = Öl-/Würz-Akzent, **Garnitur** = Finish zuletzt.

**Beispiel Rinderfilet:** Kürbispüree (Tellerbasis) → Rinderfilet (Protein) → Tellerlinsen (Beilage) → Rinderjus (Sauce) → Kürbiskern-Crunch → Kürbiskernöl (Aroma) → Kresse (Garnitur).

## §12.3 Abgrenzungen

- **LMIV-Deklaration** (Mengen-Reihenfolge) ist ein separater Export — überschreibt NICHT die `position`.
- **VK-/Gerichtsname** folgt Regelwerk Verkaufsgerichte §1 — betrifft nur den Namen.

## §12.4 Anti-Pattern

- **Liste nach Anteil-% sortiert.**
- **`role` erfasst, aber ungenutzt** — `role` MUSS die Reihenfolge bestimmen.
- **Alte V-21-Rollen** `aroma_treiber`, `komponente` — ungültig.

## Verwandte Regeln
- Regel `gericht.teller_rolle` — Werte und Anrichte-Reihenfolge (Pflegeseite „Regeln“)
- `regelwerk-basisrezepte-6-mengen-einheiten-yield` — §6
- `regelwerk-basisrezepte-18-zutaten-abschnitte-reihenfolge` — §18 Zutatenzeilen und Kalt-Reihenfolge; geht bei Widerspruch vor
