---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Zusammenführen gestoppt – Allergene, Warengruppe, offene Angabe
zweck: Legt fest, was gilt, wenn zwei GPs denselben Zielnamen bekommen, das Zusammenführen aber wegen Allergenen, Warengruppe oder offener Angabe gestoppt wurde.
---
# Regelwerk GP §9.5 — Zusammenführen gestoppt: Allergene, Warengruppe, offene Angabe

> **Regelt:** Zwei GPs mit gleichem Zielnamen, die der Merge-Schutz nicht zusammenlegt. Stand v3.10.1, 14.11.2026 (Bestandslauf; Fantasiename-Klammer: Entscheid Dominique). R3, R4, R8: Entscheid Dominique/Georg 15.11.2026.

## Warum
72 GP-Paare bekamen denselben Namen, durften aber nicht zusammen.

## Regel
**A. Allergene oder Zusatzstoffe weichen ab**
1. Nie zusammenführen. Die Allergene bleiben, wie die Artikel sie belegen.
2. **Rohware und Einzelzutat** (Salat, Eier, Fleisch, Microgreens): Ein Allergen, das nicht zur Ware gehört (Sellerie am Salat, Senf am Steak), oder ein fehlendes Pflicht-Allergen (Eier ohne „Eier“) ist fast immer ein Datenfehler am Artikel. Der Name ändert sich nicht. Beide GPs gehen auf die Prüfliste „Allergendaten prüfen“; zusammengeführt wird erst nach Korrektur.
3. **Rezepturware:** Andere Allergene heißen andere Rezeptur, also zwei GPs. Es trennt die Marke. Bei gleicher Marke trennt der Fantasiename aus dem Artikel, der immer mit in der Marken-Klammer steht (`/ (Marke, Fantasiename)`, `regelwerk-gp-52-marke-klammer-eigenmarken` Regel 3). Fehlt er: `marke_offen` bzw. Prüfliste.
4. Weder das Allergen („mit Sellerie“, „ohne Ei“) noch die Zutat, die es auslöst (Senfsaat, Sardelle, Sulfit), steht im Namen. Ausnahmen: `regelwerk-gp-16-allergen-vererbung-teil-3` Regel 1.

**B. Gleicher Name in zwei Warengruppen**
5. Dieselbe Ware hat genau eine Heimat. Es gilt `regelwerk-gp-316-heimat-tabelle` (mit Teil 2 und 3) und `regelwerk-gp-51-rezepturware-gattungsliste`. Der gleiche Zielname belegt den Wechsel: Beide GPs ziehen in die Heimat und werden dort nach den normalen Regeln zusammengeführt (Allergen-Riegel A gilt).
6. Ist die Heimat nicht geregelt: nicht verschieben, Prüfliste.

**C. Offene Angabe gegen belegte**
7. Es gilt `regelwerk-gp-91-angabe-nicht-belegt` Regel 3 (Stand v3.10.1): Gibt es genau ein GP derselben Ware mit belegter Angabe, wird das offene GP dorthin zusammengeführt, Kennzeichen „angenommen“. Bei mehreren belegten Varianten bleibt das offene GP ohne die Angabe, Prüfliste.

**D. Allergen-Abweichung ohne Namensmerkmal**
8. Erklärt eine Zutat das Allergen (Senfsaat, Sulfit, Sardelle): nie zusammenführen, Zutat nicht in den Namen, kein zweites GP gleichen Namens. Der Artikel bleibt unverknüpft auf der Prüfliste; Kurator prüft den Produktpass. Bestehen schon zwei GPs (auch mit Zutat im Namen), bleiben beide (16 Teil 3 Regel 2). Ohne Zutat: Regel 2.

## Beispiele (richtig)
- `Lollo Bionda: frisch` mit einem Artikel „Sellerie“ → Name bleibt, beide GPs Prüfliste „Allergendaten prüfen“
- `Coleslaw: frisch / (Base Culinar)` mit und ohne Milch → zwei GPs, getrennt durch den Fantasienamen, sonst Prüfliste
- `Dressing: Caesar, frisch` in WG 13 und WG 10 → ein GP in WG 10
- `Raclette: Scheiben, frisch` (Fett offen) und `Raclette: Scheiben, frisch, 48 % Fett i. Tr.` → ein GP mit 48 %, „angenommen“
- `Gewürzgurke: Scheiben, konserviert` besteht, Artikel mit Senfsaat → nicht verknüpfen, Prüfliste

## Gegenbeispiele (falsch → richtig)
- `Lollo Bionda: mit Sellerie, frisch` → `Lollo Bionda: frisch`, Prüfliste
- zwei GPs `Dressing: Caesar, frisch` in WG 10 und 13 nebeneinander → eines in WG 10
- `Raclette: frisch` neben `Raclette: frisch, 48 % Fett i. Tr.` als zwei GPs → eines
- neues GP `Kartoffel: geschwefelt, gegart, …` neben `Kartoffel: gegart, …` → kein neues GP, Artikel unverknüpft, Prüfliste

## Verwandte Regeln
- `regelwerk-gp-91-angabe-nicht-belegt` · `regelwerk-gp-316-heimat-tabelle` · `regelwerk-gp-837-gewuerze-wuerzmittel` (Allergene) · `regelwerk-gp-52-marke-klammer-eigenmarken` · `regelwerk-gp-16-allergen-vererbung-teil-3`
