---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Rezepturware – Gattungsliste, Teil 3 (Ergänzungen und Grenzfälle)
zweck: Ergänzt die Gattungsliste um die Gattungen aus dem Bestandslauf und regelt Grenzfälle zwischen Marke und keiner Marke.
---
# Regelwerk GP §5.1 — Rezepturware: Gattungsliste, Teil 3 (Ergänzungen und Grenzfälle)

> **Regelt:** Weitere Gattungen mit und ohne Marke und die Grenzfälle Kleineis, Pastete, Margarine. Fortsetzung von `regelwerk-gp-51-rezepturware-gattungsliste` und `-teil-2`; die Regeln dort gelten. Stand v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf). Nachtrag 14.11.: Aromen und Extrakte tragen die Marke. Liste freigegeben.

## Warum
Der Bestandslauf fand Gattungen ohne Zeile (Pesto, Jerky, Terrine). Ohne Zeile entscheidet die Startregel, und die passt bei Feinkost und Fleischzubereitungen oft nicht.

## Regel
1. Kleineis heißt nach der Gattung, der Markenname steht in der Klammer: `Eis: Cola, TK, 105 ml pro Stück / (Calippo)`.
2. Kochwurstartige Pasteten (Leberpastete, Sülze, Presskopf, Rillettes) tragen keine Marke und liegen in 04.7. Terrine und Pastete im Teig tragen die Marke (WG 13).
3. Pflanzliches Streichfett heißt `Margarine` und trägt die Marke. `Butter-Alternative` (WG 14) nur, wenn der Artikel „vegane Butter“ oder „Pflanzenbutter“ nennt.
4. Mischung, Paste oder Mus wird Rezepturware, sobald laut Zutatenliste eine zweite Zutat, Gewürz, Zucker, Öl, Salz, Säure oder Geliermittel dazukommt.

## Liste (Stand 14.11.2026)

| Gattung | Marke |
|---|---|
| Wrap, Sandwich; Kuchen, Torten, Feingebäck mit Rezeptur | ja |
| Dessertsauce, Coulis | ja |
| Pesto, Chutney, Relish, Confit, Dip, Marinade | ja |
| Salatmayonnaise, Salatcreme, Remoulade; Feinkostsalat; gefüllte Feinkost (Oliven, Peperoni, Weinblatt) | ja |
| Gegart Geformtes (Frikadelle, Köttbullar, Cevapcici, Köfte); Fleisch, Geflügel, Fisch gegart, auch nur mit Salz, auch Aufschnitt ohne Pökelung (Entscheid Dominique 14.11.2026) | ja |
| Terrine, Pastete im Teig; Jerky, Wurstsnack (09.6) | ja |
| Set, Lunchpaket; Dumpling; Duxelles | ja |
| Bratling ohne Fleischimitat (WG 13, `(Vegan)` nur mit Beleg) | ja |
| Obstsalat angemacht, Obstspieß; Fruchtaufstrich (Mus mit zweiter Zutat oder Geliermittel) | ja |
| Gemüse gewürzt oder mariniert (Antipasti) | ja |
| Würzpasten mit Zusätzen (Ingwer-, Knoblauch-, Currypaste, Harissa, Sardellen-, Garnelenpaste) | ja |
| Nusspaste mit Zucker, Öl, Salz oder Aroma; Erdnussbutter | ja |
| Texturgeber-Mischung (Eisstabilisator, Sahnesteif, Tortenguss, Geliermittel) | ja |
| Aromen und Extrakte, alle (Entscheid Dominique 14.11.2026) | ja |
| Molkerei und Käse mit Geschmack; Schmelzkäse, Käsemischung, Sprühsahne, Konditor-Eiweiß | ja |
| Reines Mus, reines Püree ohne Zusätze | nein |
| Getränke | nach `regelwerk-gp-828-getraenke-namen` (Mineralwasser ja, Kochgetränk nein) |

## Beispiele (richtig)
- `Eis: Cola, TK, 105 ml pro Stück / (Calippo)`
- `Butter: Kräuter, frisch / (Meggle)`
- `Pesto: Basilikum, konserviert / (Barilla)`
- `Erdnussbutter: konserviert / (Skippy)`
- `Rumaroma: konserviert / (Dr. Oetker)`
- `Leberpastete: frisch`

## Gegenbeispiele (falsch → richtig)
- `Calippo: Cola, TK, 105 ml pro Stück` → `Eis: Cola, TK, 105 ml pro Stück / (Calippo)`
- `Leberpastete: frisch / (Böklunder)` → `Leberpastete: frisch`
- `Butter-Alternative: frisch / (Rama)`, Artikel „Margarine“ → `Margarine: frisch / (Rama)`
- `Frikadelle: gegart, TK` ohne Klammer → Marke aus dem Artikel, sonst `marke_offen`
- `Vanilleextrakt: konserviert` ohne Klammer → mit Marke aus dem Artikel, sonst `marke_offen`

## Nicht belegt / Sonderfälle
- Roh geformte Fleischware bleibt ohne Marke: `regelwerk-gp-51-rezepturware-gattungsliste-teil-2`.

## Verwandte Regeln
- `regelwerk-gp-832-wuerzsaucen-mischungen` — Mischungen, Würzsaucen
- `regelwerk-gp-837-gewuerze-wuerzmittel` — Würzpasten
- `regelwerk-gp-838-fertiggerichte-feinkost` — Feinkost, gegarte Fleischware
