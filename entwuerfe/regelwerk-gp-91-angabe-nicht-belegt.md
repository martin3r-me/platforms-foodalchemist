---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Angabe nicht belegt – übliche Werte, Kennzeichen, Prüfliste
zweck: Legt fest, was gilt, wenn der Lieferantenartikel eine Pflichtangabe nicht nennt, und was mit Artikeln inaktiver Lieferanten geschieht.
---
# Regelwerk GP §9.1 — Angabe nicht belegt: übliche Werte, Kennzeichen, Prüfliste

> **Regelt:** Das Vorgehen, wenn eine Pflichtangabe im Artikel fehlt; dazu inaktive Lieferanten und vorläufige GPs. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
Viele Pflichtangaben stehen in keinem Artikel. Geratene Werte sind falsch, fehlende führen verschiedene Ware zusammen.

## Regel
„Belegt“ heißt: Die Angabe steht im Artikel oder Produktpass eines aktiven Lieferanten. Fehlt eine Pflichtangabe, gilt diese Reihenfolge:
1. **Einzelregel der Warengruppe.** Sie geht immer vor. Beispiele: Fehlt bei Fleisch das Zuschnittmaß oder bei Käse jeder Hinweis auf die Form, geht das GP auf die Prüfliste.
2. **Üblicher Wert.** Steht die Ware in der Startliste, wird der übliche Wert angenommen. Das GP bekommt intern das Kennzeichen „angenommen“. Nennt später ein Artikel oder Produktpass einen anderen Wert, wird korrigiert.
3. **Kein üblicher Wert.** Das GP bleibt ohne die Angabe und bekommt das Kennzeichen „offen“. Es wird nie mit einem GP zusammengeführt, bei dem die Angabe belegt ist.

Außerdem:
4. Ein Wert ohne Beleg, der schon im Namen steht und weder durch Einzelregel noch durch Startliste gedeckt ist, wird entfernt.
5. Artikel inaktiver Lieferanten zählen nicht als Beleg.
6. Ein GP, das nur an Artikeln inaktiver Lieferanten hängt, kommt auf die Liste zum Stilllegen. Stillgelegt wird erst nach Freigabe.
7. Vorläufige GPs ohne Warengruppe gehen auf die Restliste. Der Lauf sortiert sie nicht selbst ein.

## Startliste (13.11.2026, noch nicht einzeln bestätigt)
Was nicht auf der Liste steht, hat keinen üblichen Wert: Es gilt Regel 3. Ein vermuteter neuer üblicher Wert geht auf die Prüfliste, nicht in den Namen. Die Liste wird von Dominique ergänzt.

| Ware | fehlende Angabe | üblicher Wert |
|---|---|---|
| TK-Gemüse in Würfeln | Maß | `Würfel 10 mm` |
| Honig | Konsistenz | `flüssig` |
| Wurst | gebrüht oder roh | je Sorte angenommen, nicht geschrieben |
| alle Ware | Zustand | nach Lagerung |

Ausdrücklich nicht annehmen: die Güteklasse bei Olivenöl.

## Beispiele (richtig)
- `Möhre: Würfel 10 mm, TK` (Maß angenommen)
- `Akazienhonig: flüssig` (Konsistenz angenommen)
- `Bockwurst: frisch` (gebrüht angenommen, nicht geschrieben)
- `Ananas: Scheiben, konserviert` (Konservierungsart nicht belegt, „offen“)
- `Olivenöl` (Güteklasse nicht belegt, „offen“)

## Gegenbeispiele (falsch → richtig)
- `Möhre: Würfel, TK` → `Möhre: Würfel 10 mm, TK`, Kennzeichen „angenommen“
- `Kartoffel: Würfel 5 mm, frisch, vorwiegend festkochend`, Artikel nennt keinen Kochtyp → `Kartoffel: Würfel 5 mm, frisch`
- `Sardellenfilet: konserviert, in Öl`, Artikel nennt weder Öl noch Salz → `Sardellenfilet: konserviert`, Kennzeichen „offen“
- `Rindergulasch: geschnitten, frisch`, Artikel ohne Maß → kein Maß annehmen; Prüfliste.

## Nicht belegt / Sonderfälle
- „angenommen“ und „offen“ sind interne Kennzeichen. Sie stehen nie im Namen.
- Prüfliste: Fälle, die ein Mensch entscheidet. Restliste: zum Beispiel `Rote Äpfel`, `Ei, hartgekocht`.
- Fehlende Marke bei Rezepturware: `regelwerk-gp-52-marke-klammer-eigenmarken`.

## Verwandte Regeln
- `regelwerk-gp-92-zustand-nach-lagerung` — Zustand ohne Beleg
- `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht` — Zuschnittmaß Fleisch
- `regelwerk-gp-833-gemuese-kartoffel-zuschnitt` — Zuschnittmaß Gemüse, Kochtyp
