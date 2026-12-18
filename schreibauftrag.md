# Schreibauftrag: Regel-Dossiers als lokale Entwürfe

Du schreibst Regeltexte (Dossiers) für das Wissensmodul von Food Alchemist (foodalchemist.io). **Nur lokale Dateien schreiben. Keine MCP-/Plattform-Aufrufe, nichts hochladen.**

## Wozu
Ein automatischer Lauf bereinigt bald ~6.800 Grundprodukte (GP) und später ~1.300 importierte Rezepte: umbenennen, zusammenführen, Artikel umhängen, Marke setzen. Leitsatz: **Ein GP = genau eine Ware.** Die Dossiers sind die Regeln, nach denen Agenten (KI) und Mitarbeitende entscheiden. Künftig lesen Agenten ALLER Mandanten diese Texte per MCP. Ein Agent ohne Vorwissen muss jede Regel anwenden können.

## Quellen (im selben Ordner wie diese Datei)
- `entscheidregister.md` — alle Entscheide von Dominique (Owner, Küchenchef). Verbindlich. Kürzel wie F1, M2, G14 verweisen auf Fragen.
- `regelwerk-entscheide.html` — die Fragen im Volltext (JS-Array `S`): je Frage ID, Titel, Befund, Beispiel aus dem echten Bestand, Optionen A/B/C, Empfehlung. Die gewählte Option steht im Entscheidregister. Lies zu jeder Frage, die du umsetzt, den Volltext; übernimm die echten Beispiele.
Grundregel: Wo eine Einzelantwort einem Grundsatz (G…) widerspricht, gilt die Einzelantwort.

## Feste Namens-Syntax für GPs (Code, nicht änderbar)
```text
Hauptzutat: [Geschmack], [Verarbeitung], [Zuschnitt/Form], Zustand, [x g|ml pro Stück], [Pflichtangabe] / (Marke) / (Bio) / (Vegan) / (Glutenfrei) / (Laktosefrei)
```
- Zustand-Vokabular: `frisch`, `TK`, `trocken`, `konserviert`, `gepökelt`, `geräuchert`, `luftgetrocknet`. Ohne Zustandswort: Getränke, Öle, Essig (neu), Sirupe, Honig (neu).
- TK + Behandlung: `Räucherlachs`-Fall heißt `Lachs: geschnitten, geräuchert, TK`.
- Hauptzutat im Singular (Ausnahme laut Entscheid, z. B. Hülsenfrüchte, Eier). Echte Umlaute und ß.
- Neu beschlossen, braucht noch Code: Klammer `/ (MSC)` bzw. `/ (ASC)`, Herkunfts-Klammer `/ (Land)`. Reihenfolge der Klammern: Marke, Herkunft, Bio, MSC/ASC, Vegan, Glutenfrei, Laktosefrei. Im Text als „ab Code-Freigabe“ kennzeichnen.
- Gebinde-/Füll-/Abtropfgewicht steht nie im GP-Namen (nur am Lieferantenartikel); Ausnahme Getränke (Gebinde + Füllmenge).
- Grundsatz G1: Fehlt eine Pflichtangabe im Artikel, wird der übliche Wert angenommen und intern als „angenommen“ markiert; gibt es keinen üblichen Wert, bleibt das GP ohne Angabe. Einzelentscheide gehen vor (z. B. „Prüfliste“ bei F10, M5).

## Format je Dossier (verbindlich)
- Eine Datei je Dossier: `entwuerfe/<slug>.md`, UTF-8. Die Datei enthält genau den späteren Dossier-Inhalt.
- **Höchstens 3.800 Zeichen je Datei** (hartes Limit des Wissensmoduls: 4.000). Prüfe mit `wc -m`. Passt es nicht, teile in zwei Dossiers mit eigenem Slug (`…-teil-2`) und verweise gegenseitig.
- Aufbau wie dieses bestehende Dossier (Vorlage):

```markdown
---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Konservierungsart als Pflichtangabe
zweck: Legt fest, dass ein GP mit Zustand „konserviert“ sagt, WORIN bzw. WIE es haltbar gemacht ist.
---
# Regelwerk GP §8.20 — Konservierungsart bei „konserviert“

> **Regelt:** Welche Pflichtangabe ein GP mit Zustand `konserviert` im Namen trägt. Stand v3.10.0, 13.11.2026 (Entscheid Dominique).

## Warum
(1–3 Sätze: was in der Küche oder im Bestand schiefgeht, wenn die Regel fehlt)

## Regel
- (nummerierbare, eindeutige Regeln; je Regel so, dass eine Maschine entscheiden kann)

## Beispiele (richtig)
- `Sardellenfilet: konserviert, in Öl`

## Gegenbeispiele (falsch → richtig)
- `Sardellen in Öl: konserviert` → `Sardellenfilet: konserviert, in Öl`

## Nicht belegt / Sonderfälle
- (was gilt, wenn der Artikel nichts sagt; Prüfliste; Kennzeichen)

## Verwandte Regeln
- `slug` — Kurzbeschreibung
```
- Pflichtteile: Frontmatter, H1 mit Paragraf, „Regelt“-Zeile mit `Stand v3.10.0, 13.11.2026 (Entscheid Dominique)`, **Regel**, **Beispiele (richtig)**, **Gegenbeispiele (falsch → richtig)**. „Warum“ kurz. Für Basisrezepte `typ: regelwerk.basisrezepte`, `thema: Basisrezepte`.
- Beispiele und Gegenbeispiele sind echte oder realistische GP-Namen in der festen Syntax. Jedes „richtig“-Beispiel muss alle Regeln aller Dossiers einhalten (Syntax, Singular, keine Füllwörter, Klammer-Reihenfolge).
- Listen, die Dominique noch nicht einzeln bestätigt hat (Namenslisten, übliche Werte, Gattungslisten), als `## Startliste (13.11.2026, noch nicht einzeln bestätigt)` kennzeichnen und dazuschreiben: „Was nicht auf der Liste steht, geht auf die Prüfliste.“
- Sprache: Deutsch, kurze Sätze, keine Abkürzungen ohne Erklärung, keine teaminternen IDs, keine Lieferanten-Interna außer als Beispiel. Händlernamen nur dort, wo die Regel sie braucht. Keine Zahlen aus dem Bestand („131 GPs“) in den Regeltext; die gehören nicht in eine Regel.
- Nichts erfinden, was nicht entschieden ist. Wo ein Entscheid eine Lücke lässt, die du nicht schließen kannst, schreibe die Regel so weit wie entschieden und melde die Lücke im Abschlussbericht (nicht ins Dossier).
- Verweise auf andere neue Dossiers nur über die Slugs aus der Slug-Tabelle unten.

## Slug-Tabelle der neuen Dossiers (alle mit Präfix `regelwerk-gp-`, außer Basisrezepte)
| Slug | Paragraf / Titel | Entscheide |
|---|---|---|
| `regelwerk-gp-821-wurst-schinken-zustand` | §8.21 Wurst, Schinken, Speck: Zustand und gebrüht/roh | F1, F7 |
| `regelwerk-gp-822-fleisch-teilstueck-namen` | §8.22 Fleisch: Namen der Teilstücke, Tierart, Rasse | F4, F15, G9 |
| `regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht` | §8.23 Fleisch: Zuschnitt, Trimm, Herkunft, Dry Aged, Gewicht, Marinade | F2, F3, F5, F8, F9, F10, F16, F6 |
| `regelwerk-gp-824-fisch-detail` | §8.24 Fisch und Meeresfrüchte: Art, Haut, Garnelen, Räucherfisch, Gewicht | F5, F11, F12, F13, F14, F17 |
| `regelwerk-gp-825-kaese` | §8.25 Käse: Name, Form, Reifung, geschützte Sorten, Milchart | M1, M5, M7, M8, M10, M13, G9 |
| `regelwerk-gp-826-milch-sahne-butter-eier` | §8.26 Milch, Sahne, Joghurt, Butter, Eier | M2, M3, M4, M6, M9, M11, M12, M14 |
| `regelwerk-gp-827-ersatzprodukte` | §8.27 Vegane Ersatzprodukte (WG 14) | V1, V2, V3, V4 |
| `regelwerk-gp-828-getraenke-namen` | §8.28 Getränke: Name, Gattung, Marke, Teilen und Zusammenführen | D2, D3, D4, D7, D8, D12 |
| `regelwerk-gp-829-getraenke-merkmale` | §8.29 Getränke: Gebinde-Wörter, vol-%, Jahrgang, Kaffee, Tee, Sirup, Untergruppen | D1, D5, D6, D9, D10, D11, D13, D14 |
| `regelwerk-gp-830-essig-oel` | §8.30 Essig und Öl | O1, O2, O3, O4, O5 |
| `regelwerk-gp-831-belegte-backwaren-eis-dessert` | §8.31 Belegte Backwaren, Eis und Sorbet, Dessert im Glas | C1, C2, C4, C3 |
| `regelwerk-gp-832-wuerzsaucen-mischungen` | §8.32 Würzsaucen, Würzmittel, Gemüse- und Salatmischungen, gewürzte Konserven | C5, C6, C7, C8, C9, C10 |
| `regelwerk-gp-833-gemuese-kartoffel-zuschnitt` | §8.33 Gemüse: Kartoffel, Zuschnittmaß, Größenwörter | P2, P3, P4 |
| `regelwerk-gp-834-obst-kraeuter` | §8.34 Obst und Kräuter: Püree, Trockenobst, Reife, Bund/Topf, Kressen | P5, P6, P7, P8, P9, P10 |
| `regelwerk-gp-835-reis-mehl-teigwaren` | §8.35 Reis, Mehl, Hülsenfrüchte, Teigwaren | T1, T2, T3, T4, T5 |
| `regelwerk-gp-836-backwaren-gewuerze-nuesse` | §8.36 TK-Backwaren, Brot, Gewürze, Salz, Nüsse | T6, T7, T8, T9, T10 |
| `regelwerk-gp-51-rezepturware-gattungsliste` | §5.1 Rezepturware: Gattungsliste (wer trägt die Marke) | G3 + alle Marken-Entscheide (F6, F8, M6, V1, C8, C9, C10, T10, Kurator 5, 6) |
| `regelwerk-gp-52-marke-klammer-eigenmarken` | §5.2 Marken-Klammer: Hersteller, Eigenmarken, Kürzel, fehlende Marke | G4, G5, G6, V2, C5, T7, Kurator 4 |
| `regelwerk-gp-62-ein-name-je-ware` | §6.2 Ein Name je Ware: keine Doppelnamen, Schreibweise, Namenslisten | G7, G8, G9 |
| `regelwerk-gp-67-sorte-fuellung-fuellwoerter` | §6.7 Sorte, Farbe, Füllung; Wörter ohne Trennwirkung | G10, G11, G12 (Ausnahmen T4, C3, P4) |
| `regelwerk-gp-75-stueckgewicht-portionspackung` | §7.5 Stückgewicht exakt; Portionspackungen | G14, G15, F5, Kurator 7, 9 |
| `regelwerk-gp-91-angabe-nicht-belegt` | §9.1 Angabe nicht belegt: übliche Werte, Kennzeichen „angenommen“, Prüfliste, inaktive Lieferanten | G1, G21, G23 |
| `regelwerk-gp-92-zustand-nach-lagerung` | §9.2 Zustand ohne Beleg: nach Lagerung | G2 (+ F1, O1, Honig als Verweise) |
| `regelwerk-gp-93-wortliste-zuschnitt-verarbeitung` | §9.3 Wortliste Zuschnitt und Verarbeitung | G13 |
| `regelwerk-gp-94-zusatz-klammern` | §9.4 Zusatz-Klammern: Bio, MSC/ASC, Vegan, Glutenfrei, Laktosefrei, Herkunft | G16, G17, F2, Kurator 3 |
| `regelwerk-gp-316-heimat-tabelle` | §3.16 Heimat-Tabelle: welche Ware in welche Warengruppe | G18, G19, G15, G17 + D3, D9, D11, C7, C10, F6, F17, P9, P10, T2, V4, C2, Honig, Kurator 9 |
| `regelwerk-basisrezepte-16-typ-und-name` | Basisrezepte §16 Typ und Name: Typen, Eigennamen, Hauptgruppe, Klammern, Reihenfolge, Schreibregeln | R3, R4, R5, R6, R9, R10, R11, R12, R13, R14, R19 |
| `regelwerk-basisrezepte-17-zukauf-dubletten-lauf` | Basisrezepte §17 Zukauf, Dubletten, was der Lauf darf | R1, R2, R7, R8 |
| `regelwerk-basisrezepte-18-zutaten-abschnitte-reihenfolge` | Basisrezepte §18 Zutatenzeilen: Zwischenprodukte, Standard-Zutaten, Abschnitte, Kochmedien, Derivate, Reihenfolge | R15, R16, R17, R18, R20 |

Darf ein Dossier wegen des Zeichenlimits geteilt werden: ja, als `<slug>-teil-2` (im Bericht melden).

## Abschlussbericht (deine Antwort)
Kurz: Liste der geschriebenen Dateien mit Zeichenzahl; je Datei die umgesetzten Entscheide; offene Lücken oder Widersprüche zwischen Entscheiden, die du nicht auflösen konntest (mit Vorschlag). Keine Dossier-Inhalte in die Antwort kopieren.
