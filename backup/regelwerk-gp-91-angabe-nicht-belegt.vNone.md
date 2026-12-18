---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Angabe nicht belegt – übliche Werte, Kennzeichen, Prüfliste
zweck: Legt fest, was gilt, wenn der Lieferantenartikel eine Pflichtangabe nicht nennt, und was mit Artikeln inaktiver Lieferanten geschieht.
---
# Regelwerk GP §9.1 — Angabe nicht belegt: übliche Werte, Kennzeichen, Prüfliste

> **Regelt:** Das Vorgehen, wenn eine Pflichtangabe im Artikel fehlt; dazu inaktive Lieferanten und vorläufige GPs. Teil 2: weitere Werte; Teil 3: Beleg, Kürzel. Stand v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf; Beleg 14.11. spät; R5 14.11. nachts).

## Warum
Viele Pflichtangaben fehlen im Artikel. Geraten ist falsch; jedes fehlende Wort als eigenes GP zerlegt den Bestand.

## Regel
„Belegt“ heißt: Die Angabe steht im Lieferanten-Artikel (Bezeichnung, Zutatenliste, Produktpass) eines aktiven Lieferanten. Der Necta-Name zählt nie (Teil 3). Fehlt eine Pflichtangabe, gilt diese Reihenfolge:
1. **Einzelregel der Warengruppe.** Sie geht immer vor. Beispiel: Fleisch ohne Zuschnittmaß, Käse ohne Formhinweis → Prüfliste.
2. **Üblicher Wert.** Steht die Ware in der Liste, wird der übliche Wert angenommen: Kennzeichen „angenommen“. Nennt später ein Artikel oder Produktpass einen anderen Wert, wird korrigiert.
3. **Kein üblicher Wert.** Gibt es genau ein GP derselben Ware, bei dem die Angabe belegt ist, hängt der Artikel dort mit; Kennzeichen „angenommen“. Gibt es mehrere belegte Varianten, bleibt er in einem eigenen GP ohne die Angabe: Kennzeichen „offen“ und Prüfliste. Gibt es keine: GP ohne die Angabe, „offen“.

Außerdem:
4. Ein Wert ohne Beleg, der schon im Namen steht und weder durch Einzelregel noch durch die Liste gedeckt ist, wird entfernt.
5. Artikel inaktiver Lieferanten zählen nicht als Beleg; Ausnahme Marke: `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380-teil-5`.
6. Ein GP, das nur an Artikeln inaktiver Lieferanten hängt, kommt auf die Liste zum Stilllegen. Stillgelegt wird erst nach Freigabe.
7. Vorläufige GPs ohne Warengruppe gehen auf die Restliste. Der Lauf sortiert sie nicht selbst ein.

## Liste (Stand 14.11.2026)
Weitere Werte: `regelwerk-gp-91-angabe-nicht-belegt-teil-2`. Was auf keiner Liste steht, hat keinen üblichen Wert: Regel 3.

| Ware | fehlende Angabe | üblicher Wert |
|---|---|---|
| TK-Gemüse in Würfeln | Maß | `Würfel 10 mm` |
| Honig | Konsistenz | `flüssig` |
| Wurst außer Brat- und Grillwurst | gebrüht oder roh | je Sorte angenommen, nicht geschrieben |
| Kaviar, Rogen ohne Lagerdaten | Zustand | pasteurisiert `konserviert`, sonst `frisch` |
| alle Ware | Zustand | nach Lagerung |

Nie annehmen, auch nicht nach Regel 3: die Güteklasse bei Olivenöl; die Sorte bei Mineralwasser (`still`); Trimm-Angaben bei Fleisch (`regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht-teil-4`).

## Beispiele (richtig)
- `Möhre: Würfel 10 mm, TK` (Maß angenommen)
- `Akazienhonig: flüssig` (Konsistenz angenommen)
- `Bockwurst: frisch` (gebrüht angenommen, nicht geschrieben)
- `Gouda: Scheiben, frisch, 48 % Fett i. Tr.` mit einem zweiten Artikel ohne Fettangabe: ein GP („angenommen“)

## Gegenbeispiele (falsch → richtig)
- `Möhre: Würfel, TK` → `Möhre: Würfel 10 mm, TK`, Kennzeichen „angenommen“
- `Kartoffel: Würfel 5 mm, frisch, vorwiegend festkochend`, Artikel nennt keinen Kochtyp → `Kartoffel: Würfel 5 mm, frisch`
- `Sardellenfilet: konserviert, in Öl`, Artikel nennt weder Öl noch Salz, es gibt GPs in Öl und in Salz → `Sardellenfilet: konserviert`, „offen“, Prüfliste

## Nicht belegt / Sonderfälle
- „angenommen“ und „offen“ sind interne Kennzeichen, nie im Namen.
- Regel 3 legt nie zusammen: Rezepturware verschiedener Marken, Ware mit abweichenden Allergenen.
- „Parken“: GP bleibt, „offen“, Prüfliste; der Lauf löst nichts aus Rezepten.
- Marke fehlt: `regelwerk-gp-52-marke-klammer-eigenmarken`.

## Verwandte Regeln
- `regelwerk-gp-91-angabe-nicht-belegt-teil-2` — weitere übliche Werte
- `regelwerk-gp-92-zustand-nach-lagerung` — Zustand ohne Beleg
