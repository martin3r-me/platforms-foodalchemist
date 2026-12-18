# Lückenauftrag 14.11.2026: Regellücken aus dem Bestandslauf schließen

Du ergänzt Regelwerk-Dossiers im Wissensmodul von foodalchemist.io (Team 1). Nur Regeltexte deiner Slugs, keine GP-/Artikel-/Rezeptdaten.

## Zuerst lesen (Arbeitsordner = Ordner dieser Datei)
1. `aenderungsauftrag.md` – Werkzeuge, Team-Prüfung, Ablauf je Dossier, Schreibregeln, Berichtsform. Gilt weiter, mit diesen ÄNDERUNGEN:
   - Ausgangsbasis ist `aktuell/<slug>.md` (= Stand im Wissensmodul), nicht `backup/`. Vor dem Ändern per `knowledge.GET` (max_chars 100) Zeichenzahl gegen `aktuell/` prüfen; weicht sie ab, vollen Inhalt holen und `aktuell/` damit überschreiben.
   - Nach erfolgreichem PUT/POST die Datei aus `bearbeitet/` nach `aktuell/` kopieren.
   - Stand-Zeile: `v3.10.1, 14.11.2026 (Entscheid Dominique nach dem Bestandslauf)`.
   - Sammelware bleibt Plural (Eier, Hülsenfrüchte, Nüsse & Kerne, Beeren, dazu Kapern, Oliven).
2. `entscheidregister.md` ganz, besonders die Abschnitte L, M, N (neu, gehen allem Älteren vor).
3. `LUECKEN_SAMMEL_kurator_2026-11-14.md` – deine Abschnitte (siehe Themenblock). Jeder nummerierte Punkt ist zu behandeln.

## Wie du eine Lücke schließt
- Folgt die Antwort aus einem Entscheid (Register) oder klar per Analogie aus einer bestehenden Regel: als Regel mit Beispiel und Gegenbeispiel in das zuständige Dossier schreiben.
- Geht es um eine Liste (Wörter, Namen, Zustände, Kürzel): sinnvolle Einträge als „Startliste (14.11.2026, noch nicht einzeln bestätigt)“ aufnehmen; was nicht draufsteht → Prüfliste. Fachlich korrekt bleiben, nichts erfinden, was du nicht sicher weißt.
- Ist es eine echte Küchen- oder Geschmacksentscheidung, die sich nicht ableiten lässt: NICHT entscheiden. Im Text neutral lassen („Prüfliste“) und in deinem Bericht als Frage an Dominique formulieren (höchstens 6 Fragen, je mit zwei konkreten Namensbeispielen als Optionen und deiner Empfehlung).
- Reicht der Platz nicht (Limit 4.000 Zeichen): neues Dossier `<slug>-teil-2` bzw. `-teil-3` anlegen (POST) und gegenseitig verweisen.

## Geteilte Dossiers: NICHT anfassen, Wünsche in Dateien schreiben
Diese Dossiers ändert nur der Abschluss-Helfer: `regelwerk-gp-93-…` (Wortliste), `-316-heimat-tabelle` (+teil-2), `-62-ein-name-je-ware` (Namensliste), `-51-rezepturware-gattungsliste` (+teil-2), `-52-…`, `-67-…`, `-91-…`, `-92-…`, `-94-…`, `-75-…`, §12, §13, §18+§20, §4+§9, §6.
Brauchst du dort etwas, hänge es an die passende Datei in `wuensche/` an (anlegen, falls sie fehlt), eine Zeile je Wunsch mit Begründung/Quelle (WG + Punktnummer):
`wuensche/wortliste.md` (Wort | Feld Verarbeitung oder Zuschnitt/Form | ggf. Abbildung „X → Y“), `wuensche/heimat.md` (Ware | WG/Untergruppe), `wuensche/namensliste.md` (führender Name | Synonyme), `wuensche/gattungsliste.md` (Gattung | Marke ja/nein), `wuensche/startliste_91.md` (Ware | fehlende Angabe | üblicher Wert), `wuensche/sonstiges.md` (Slug | gewünschte Änderung).
In deinen eigenen Dossiers darfst du solche Wörter und Namen schon verwenden.

## Die Grundsatzentscheide in Kürze (Details: Register N)
- Gewicht: hergestellte Stückware trennt immer exakt; gewachsene Ware (Fleisch, Geflügel, Fisch) nur bei Stücken unter 1 kg; Obst/Gemüse-Kaliber nie; Format (Nudelbreite, GN) nie. Stellen in deinen Dossiers, die „jede belegte Sortierung ist GP-Merkmal“ sagen, daran anpassen (auch Beispiele wie `Hähnchen: ganz, frisch, 1200 g pro Stück`).
- Fehlende Angabe: genau ein GP mit belegter Angabe → Artikel hängt dort („angenommen“); mehrere → eigenes GP „offen“ + Prüfliste. Sätze wie „nie mit belegtem GP zusammenführen“ anpassen.
- Parken = GP bleibt, „offen“ + Prüfliste; nie lösen.
- Füllung/Sorte bei Backwaren und Fertiggerichten hinter dem Doppelpunkt; feste Einwortnamen bleiben; gefüllte Pasta behält die Füllung im Namen.
- Rohe geformte/gefüllte Fleischware: WG 04 ohne Marke. Fertig gegarte geformte Ware: WG 13 mit Marke. Vegane Bratlinge ohne Imitat: WG 13 mit `(Vegan)`; Imitate: WG 14 mit Marke.
- Steaks tragen den eigenen Steak-Namen. Algen: WG 01. NENI = Hersteller. Lohnfertigung: gleiche Zutatenliste ist kein Beleg für gleiche Ware.

## Abschlussbericht
Tabelle Slug | Version alt → neu | Zeichen | was geändert. Dann: je Lückenpunkt (WG + Nummer) ein Stichwort „geregelt in <slug> Regel n“ / „Startliste“ / „Wunschdatei“ / „Frage an Dominique“ / „Code/Kurator“ (für Daten- und Programmthemen). Dann die Fragen an Dominique. Dann Auffälliges.
