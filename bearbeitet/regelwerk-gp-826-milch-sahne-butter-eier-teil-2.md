---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Molkerei-Zubereitungen, Eier, Flüssigei (Teil 2)
zweck: Legt fest, welche Molkerei-Zubereitungen die Marke tragen, wie Fruchtjoghurt heißt und wie Eier und Eiprodukte benannt werden.
---
# Regelwerk GP §8.26 — Molkerei-Zubereitungen, Eier, Flüssigei (Teil 2 von 3)

> **Regelt:** Marke bei Zubereitungen, Namen von Fruchtjoghurt und Quarkdessert, Eier, Flüssigei, gekochte Eier. Stand v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf).

## Warum
Unter `Sour Cream: frisch` lagen mehrere Hersteller mit eigenen Rezepturen. Der Geschmack von Fruchtjoghurt stand mal im Namen, mal dahinter.

## Regel
1. **Zubereitungen mit eigener Rezeptur tragen die Marke** in der Klammer: Fruchtjoghurt, Quarkdessert, Kräuterquark, Buttermischungen (`Butter: Kräuter`), Obazda, Rührei, Dips, Sour Cream, Joghurtdrink, Pudding.
1a. **Ware mit Geschmack** (Frischkäse mit Kräutern, Joghurt mit Vanille) ist ebenfalls Zubereitung: Grundware als Name, Geschmack als erste Angabe, Marke in der Klammer. Fett ist hier keine Pflicht.
2. Verschiedene Hersteller sind verschiedene GPs. Ist die Marke nicht belegt, bleibt die Klammer weg und das GP bekommt das Kennzeichen `marke_offen`.
3. **Fruchtjoghurt und Quarkdessert:** Der Geschmack steht als erste Angabe hinter dem Doppelpunkt: `Fruchtjoghurt: Erdbeere, …`. Nie im Namen, nie „Joghurt Kirsche“.
4. `zuckerreduziert` ist GP-Merkmal. „stichfest“ und „gerührt“ bleiben am Artikel.
5. **Eier:** Der Name ist immer `Eier` (Plural, Ausnahme vom Singular). Nie „Hühner-Eier“, nie „Stück“.
6. Die Größe steht hinter dem Zustand: `Größe S`, `Größe M`, `Größe L`, `Größe XL`. Die Mischgröße `Größe M-L` ist ein eigener Wert und ein eigenes GP.
7. Die Haltungsform (Boden, Freiland) steht nie im Namen, sie bleibt am Artikel. Bio steht als Klammer `/ (Bio)`.
8. **Flüssigei** heißt `Vollei`, `Eigelb` oder `Eiklar` und trägt `pasteurisiert, frisch`. „flüssig“ entfällt. „Volleier“ und „Eiweiß“ stehen nur im Synonymfeld.
9. **Gekochte Eier:** ohne Lake `frisch`, in Lake `konserviert, in Lake`.

## Beispiele (richtig)
- `Fruchtjoghurt: Erdbeere, frisch / (Zott)`
- `Quarkdessert: Erdbeere, zuckerreduziert, frisch / (Ehrmann)`
- `Sour Cream: frisch / (Apostels)`
- `Butter: Kräuter, frisch / (Meggle)` (nicht „Kräuterbutter“)
- `Frischkäse: Kräuter, frisch / (Exquisa)` · `Joghurt: Vanille, frisch / (Zott)`
- `Eier: frisch, Größe M`
- `Eier: frisch, Größe M-L / (Bio)`
- `Vollei: pasteurisiert, frisch`
- `Eigelb: pasteurisiert, frisch / (Bio)`
- `Eier: gekocht, geschält, frisch`
- `Eier: gekocht, geschält, konserviert, in Lake`

## Gegenbeispiele (falsch → richtig)
- `Sour Cream: frisch` mit Artikeln von Apostels, Base Culinar und Napuro → drei GPs, je mit Marken-Klammer
- `Obazda / Obatzda: frisch, verzehrfertig` → `Obazda: frisch` mit Marken-Klammer; Marke nicht belegt: `marke_offen`
- `Fruchtjoghurt Erdbeere: frisch` → `Fruchtjoghurt: Erdbeere, frisch / (Zott)`
- `Joghurt Kirsche: frisch` → `Fruchtjoghurt: Kirsche, frisch` mit Marken-Klammer
- `Kräuterfrischkäse: frisch` → `Frischkäse: Kräuter, frisch` mit Marken-Klammer
- `Eier: frisch, Freilandhaltung` (Artikel: Größe M) → `Eier: frisch, Größe M`
- `Eigelb: pasteurisiert, frisch, flüssig` → `Eigelb: pasteurisiert, frisch`
- `Eiklar / Eiweiß: frisch` → `Eiklar: pasteurisiert, frisch`

## Nicht belegt / Sonderfälle
- Größe der Eier nicht belegt: siehe `regelwerk-gp-91-angabe-nicht-belegt`.
- Zusammenführen bei fehlender Marke: nur nach `regelwerk-gp-52-marke-klammer-eigenmarken`.

## Verwandte Regeln
- `regelwerk-gp-826-milch-sahne-butter-eier` — Teil 1: Zustand, Fett, Butter
- `regelwerk-gp-826-milch-sahne-butter-eier-teil-3` — Fettbezug, Namen, Sprühsahne, gefärbte Eier
- `regelwerk-gp-51-rezepturware-gattungsliste` — wer die Marke trägt
- `regelwerk-gp-52-marke-klammer-eigenmarken` — was in der Marken-Klammer steht
- `regelwerk-gp-67-sorte-fuellung-fuellwoerter` — Sorte hinter dem Doppelpunkt
