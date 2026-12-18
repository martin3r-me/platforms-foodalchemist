---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: Zukauf, Dubletten, was der Lauf darf
zweck: Legt fest, wie Zukauf gekennzeichnet wird, wann zwei Basisrezepte dasselbe sind und was ein automatischer Lauf umbenennen darf.
---
# Regelwerk Basisrezepte §17 — Zukauf, Dubletten, was der Lauf darf

> **Regelt:** Marker `(Zukauf)`, Feld Fertigungstiefe, Dubletten, automatisches Umbenennen. Ergänzt das Basisrezepte-Regelwerk §1–§15 und geht bei Widerspruch vor. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
Das Regelwerk verlangte `(FF)` und `(HF, Basis)`, das System baut `(Zukauf)`. Für gleichnamige Rezepte fehlte ein Kriterium. Der Workflow verbot jedes Umbenennen; so lässt sich kein Kochbuch importieren.

## Regel
**Zukauf und Fertigungstiefe**
1. Der einzige Marker im Namen ist `(Zukauf)`. Er steht, wenn die Komponente fertig gekauft und nicht selbst hergestellt wird.
2. `(Zukauf)` ist immer die letzte Klammer.
3. `(FF)` und `(HF, Basis)` gibt es nicht mehr. Aus „FF“ in Altnamen wird `(Zukauf)`.
4. Halbfertig steht nie im Namen, nur im Feld „Fertigungstiefe“.
5. Enthält ein selbst hergestelltes Rezept mindestens eine Fertigzutat (zugekaufte, fertig zubereitete Zutat), steht im Feld „teilfertig“. Es gibt keinen Schwellenwert und keine Ausnahme: Auch Ingwerpaste, TK-Fruchtpüree, Senf und Tomatenmark zählen.

**Dubletten**
6. Verglichen wird der Name nach §16 (Typ, Bezeichnung, Klammern).
7. Gleiche Zeile im Kochbuch oder gleicher Name mit gleichen Zutaten: dasselbe Rezept. Der Lauf führt nicht selbst zusammen, er macht einen Vorschlag.
8. Gleicher Name mit anderen Zutaten: zwei Rezepte. Eines bekommt eine Variante in Klammer (Klassen aus §16 Teil 2). Das freigegebene Rezept bleibt ohne Klammer, sonst das ältere.
9. Den Zähler `(2)` gibt es nicht mehr.

**Umbenennen durch den Lauf**
10. Entwürfe (Status `draft`) und importierte, noch nicht freigegebene Rezepte darf der Lauf automatisch nach §16 umbenennen.
11. Freigegebene Rezepte (Status `approved`) benennt der Lauf nicht um. Er schreibt alten und vorgeschlagenen Namen auf eine Vorschlagsliste. Die Küchenleitung entscheidet.
12. Regel 10 ist eine ausdrückliche Ausnahme zur Workflow-Regel „Bestehendes nie ohne Anweisung umbenennen“. Für alles andere gilt die Workflow-Regel weiter.
13. Der `recipe_key` bleibt bei jeder Umbenennung gleich. Der Originalname wird als Suchname gesichert.
14. Passt kein Typ des Vokabulars: nicht umbenennen, Prüfliste.

## Beispiele (richtig)
- `Hollandaise: Klassisch (Zukauf)` — fertig gekauft
- `Hollandaise: Klassisch` — selbst hergestellt; beide dürfen nebeneinander stehen
- Ein Chutney mit 15 g Ingwerpaste auf 850 g Masse: Name ohne Marker, Feld Fertigungstiefe „teilfertig“
- `Fond: Gurke` und `Fond: Gurke (gebunden)` — gleicher Name, andere Zutaten: zwei Rezepte

## Gegenbeispiele (falsch → richtig)
- `Sauce: Hollandaise (FF)` → `Hollandaise: Klassisch (Zukauf)`
- `Sauce: Tomate (HF, Basis)` → `Sauce: Tomate`; Feld Fertigungstiefe „teilfertig“
- `Hollandaise: Klassisch (Zukauf) (warm)` → `Hollandaise: Klassisch (warm) (Zukauf)`
- `Fond: Gurke (2)` → `Fond: Gurke (gebunden)`
- Zwei `Sorbet: Birne` mit gleichen Zutaten automatisch zusammengeführt → falsch; richtig: Vorschlag
- Freigegebenes `Relish: Pflaumen` automatisch umbenannt → falsch; richtig: `Relish: Pflaume` auf die Vorschlagsliste

## Nicht belegt / Sonderfälle
- Gleiche Bezeichnung, anderer Typ (`Aufstrich: Rucola` / `Pesto: Rucola`): erst den Typ nach §16 klären. Danach gilt Regel 7 oder 8.
- Beschreibt keine Klammer-Klasse den Unterschied: Prüfliste.

## Verwandte Regeln
- `regelwerk-basisrezepte-16-typ-und-name` — Typ, Eigenname als Typ
- `regelwerk-basisrezepte-16-typ-und-name-teil-2` — Klammern, Schwester-Regel
