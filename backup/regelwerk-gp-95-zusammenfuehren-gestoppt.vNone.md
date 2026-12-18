---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Zusammenführen gestoppt – Allergene, Warengruppe, offene Angabe
zweck: Legt fest, was gilt, wenn zwei GPs denselben Zielnamen bekommen, das Zusammenführen aber wegen Allergenen, Warengruppe oder offener Angabe gestoppt wurde.
---
# Regelwerk GP §9.5 — Zusammenführen gestoppt: Allergene, Warengruppe, offene Angabe

> **Regelt:** Zwei GPs mit gleichem Zielnamen, die der Merge-Schutz nicht zusammenlegt. Stand v3.10.1, 14.11.2026 (Bestandslauf; Fantasiename-Klammer: Entscheid Dominique). Regelklärung 14.11.2026: Regel 8.

## Warum
72 GP-Paare bekamen denselben Namen, durften aber nicht zusammen.

## Regel
**A. Allergene oder Zusatzstoffe weichen ab**
1. Nie zusammenführen. Die Allergene bleiben, wie die Artikel sie belegen.
2. **Rohware und Einzelzutat** (Salat, Eier, Fleisch, Microgreens): Ein Allergen, das nicht zur Ware gehört (Sellerie am Salat, Senf am Steak), oder ein fehlendes Pflicht-Allergen (Eier ohne „Eier“) ist fast immer ein Datenfehler am Artikel. Der Name ändert sich nicht. Beide GPs gehen auf die Prüfliste „Allergendaten prüfen“; zusammengeführt wird erst nach Korrektur.
3. **Rezepturware:** Andere Allergene heißen andere Rezeptur, also zwei GPs. Es trennt die Marke. Bei gleicher Marke trennt der Fantasiename aus dem Artikel, der immer mit in der Marken-Klammer steht (`/ (Marke, Fantasiename)`, `regelwerk-gp-52-marke-klammer-eigenmarken` Regel 3), oder die belegte Zutat als Sorte hinter dem Doppelpunkt. Fehlt beides: `marke_offen` bzw. Prüfliste.
4. Ein Allergen allein steht nie im Namen („mit Sellerie“, „ohne Ei“); die Zutat schon (Regel 8).

**B. Gleicher Name in zwei Warengruppen**
5. Dieselbe Ware hat genau eine Heimat. Es gilt `regelwerk-gp-316-heimat-tabelle` (mit Teil 2 und 3) und `regelwerk-gp-51-rezepturware-gattungsliste`. Der gleiche Zielname ist Beleg genug für den Wechsel: Beide GPs ziehen in die Heimat-Warengruppe und werden dort nach den normalen Regeln zusammengeführt (Allergen-Riegel A gilt weiter).
6. Ist die Heimat nicht geregelt: nicht verschieben, Prüfliste.

**C. Offene Angabe gegen belegte**
7. Es gilt `regelwerk-gp-91-angabe-nicht-belegt` Regel 3 (Stand v3.10.1): Gibt es genau ein GP derselben Ware mit belegter Angabe, wird das offene GP dorthin zusammengeführt, Kennzeichen „angenommen“. Gibt es mehrere belegte Varianten, bleibt das offene GP mit dem Namen ohne die Angabe und geht auf die Prüfliste.

**D. Allergen-Abweichung ohne Namensmerkmal**
8. Nennt die Zutatenliste die Zutat, die das Allergen auslöst (Senfsaat, Sulfit, Sardelle), trennt sie als Sorte bzw. Verarbeitung, auch bei Konserven und Einzelzutaten. Nie zwei GPs mit verschiedenen Allergenen unter einem Namen. Regel 2 gilt nur, wenn keine Zutat das Allergen erklärt. Ohne erkennbare Zutat: Prüfliste, kein Doppelname, Kurator prüft Produktpass.

## Beispiele (richtig)
- `Lollo Bionda: frisch` mit einem Artikel „Sellerie“ → Name bleibt, beide GPs Prüfliste „Allergendaten prüfen“
- `Coleslaw: Möhre, frisch / (Base Culinar)` mit und ohne Milch → zwei GPs mit Fantasiename oder Sorte, sonst Prüfliste
- `Dressing: Caesar, frisch` in WG 13 und WG 10 → ein GP in WG 10
- `Raclette: Scheiben, frisch` (Fett offen) und `Raclette: Scheiben, frisch, 48 % Fett i. Tr.` → ein GP mit 48 %, „angenommen“
- `Gewürzgurke: Senfsaat, Scheiben, konserviert` und `Gewürzgurke: Scheiben, konserviert`

## Gegenbeispiele (falsch → richtig)
- `Lollo Bionda: mit Sellerie, frisch` → `Lollo Bionda: frisch`, Prüfliste
- zwei GPs `Dressing: Caesar, frisch` in WG 10 und 13 nebeneinander → eines in WG 10
- `Raclette: frisch` neben `Raclette: frisch, 48 % Fett i. Tr.` als zwei GPs → eines
- `Kartoffel: gegart, …` mit und ohne Sulfit → `Kartoffel: geschwefelt, gegart, …` und `Kartoffel: gegart, …`

## Verwandte Regeln
- `regelwerk-gp-91-angabe-nicht-belegt` · `regelwerk-gp-316-heimat-tabelle` · `regelwerk-gp-837-gewuerze-wuerzmittel` (Allergene) · `regelwerk-gp-52-marke-klammer-eigenmarken`
