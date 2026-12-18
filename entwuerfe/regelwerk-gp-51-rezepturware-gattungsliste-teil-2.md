---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Rezepturware – Gattungsliste, Teil 2 (trägt keine Marke)
zweck: Nennt die Gattungen, die keine Rezepturware sind und deshalb nie eine Marken-Klammer tragen.
---
# Regelwerk GP §5.1 — Rezepturware: Gattungsliste, Teil 2 (ohne Marke)

> **Regelt:** Welche Ware keine Rezepturware ist und nie die Klammer `/ (Marke)` trägt. Fortsetzung von `regelwerk-gp-51-rezepturware-gattungsliste`. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
Rohware und Einzelzutaten sind zwischen Herstellern austauschbar. Eine Marke im Namen spaltet dieselbe Ware in viele GPs und verhindert den Preisvergleich.

## Regel
1. Ware der Liste unten trägt nie eine Marken-Klammer. Artikel verschiedener Hersteller hängen am selben GP.
2. Nennt der Artikel eine Marke, bleibt sie am Lieferantenartikel.
3. Die Klammern `(Bio)`, `(Vegan)`, `(Glutenfrei)`, `(Laktosefrei)` sind davon unabhängig: `regelwerk-gp-94-zusatz-klammern`.
4. Wird aus Einzelware eine Zubereitung, wechselt sie auf die Ja-Liste: Nuss gesalzen oder gewürzt, Fleisch paniert, Butter mit Kräutern, Gemüse tischfertig gewürzt.
5. Marinierte und gewürzte Rohware bleibt ohne Marke. Der Geschmack steht hinter dem Doppelpunkt, wenn der Artikel ihn nennt, sonst `mariniert`.

## Startliste (13.11.2026, noch nicht einzeln bestätigt)
Was nicht auf der Liste steht, geht auf die Prüfliste.

| Gattung | Marke |
|---|---|
| Rohware und Einzelzutaten: Fleisch, Fisch, Gemüse, Obst, Milch, Sahne, Butter, Käse, Eier, Trockenware, Öl, Essig, Einzelgewürze | nein |
| Natur gegarte, geschnittene, pürierte oder vorfrittierte Ware (Pommes frites, Fruchtpüree, TK-Gemüse) | nein |
| Wurst | nein, immer |
| Marinierte oder gewürzte Rohware, Patties | nein |
| Nüsse, nur geröstet | nein |
| Pflanzendrinks | nein |
| Tofu, Tempeh, Seitan, Sojaschnetzel | nein |
| Würzmittel-Liste: Sojasauce, Fischsauce, Worcestersauce, Mirin, Tomatenmark, Tahini, Miso, Sambal Oelek | nein |
| Kochgetränke (Rum, Wein und Ähnliches zum Kochen) | nein |
| Gemüse nur in Lake, Essig oder Salz | nein |

## Beispiele (richtig)
- `Hähnchenbrustfilet: gegart, TK, 100 g pro Stück`
- `Mangopüree: TK`
- `Putenschnitzel: mariniert, frisch`
- `Erdnüsse: geröstet, trocken`
- `Haferdrink: Barista, konserviert`
- `Sojasauce: dunkel, konserviert`
- `Rum: 40 vol-%`
- `Sauerkraut: konserviert`

## Gegenbeispiele (falsch → richtig)
- `Sojasauce: dunkel, konserviert / (Kikkoman)` → `Sojasauce: dunkel, konserviert`
- `Haferdrink: Barista, konserviert / (Oatly)` → `Haferdrink: Barista, konserviert`
- `Salami: Scheiben, luftgetrocknet / (Wiltmann)` → `Salami: Scheiben, luftgetrocknet`
- `Mangopüree: TK / (Boiron)` → `Mangopüree: TK`
- `Putenschnitzel: mariniert, frisch` mit Kennzeichen `marke_offen` → ohne Kennzeichen; marinierte Rohware braucht keine Marke.

## Nicht belegt / Sonderfälle
- Hackware: gewürzt und ungewürzt sind zwei GPs, beide ohne Marke.
- Ein rohes Patty ist geformt und bleibt trotzdem ohne Marke. Die Zeile der Liste geht der Startregel vor.
- Senf, Ketchup, Mayonnaise stehen nicht auf der Würzmittel-Liste. Sie tragen die Marke.

## Verwandte Regeln
- `regelwerk-gp-51-rezepturware-gattungsliste` — Regel und Ja-Liste
- `regelwerk-gp-52-marke-klammer-eigenmarken` — Inhalt der Marken-Klammer
- `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht` — Marinade, Hack, Patties
- `regelwerk-gp-836-backwaren-gewuerze-nuesse` — Nüsse
- `regelwerk-gp-827-ersatzprodukte` — Pflanzendrinks, Tofu
