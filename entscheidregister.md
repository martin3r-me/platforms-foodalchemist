# Entscheidregister Regelwerk GP + Basisrezepte (Georg-Session, Stand 13.11.2026)

Entscheider: Dominique. Quelle der Antworten: Seite https://claude.ai/artifact/5q2fF6hSUgBwpGgYgKi6aY (Artifact-DB `entscheide/dominique`, Feld `a`) + Fragedialoge im Chat. Fragetexte und Optionen: `regelwerk-entscheide.html` (gleicher Ordner).
Grundregel: Wo eine Einzelantwort einem Grundsatz widerspricht, gilt die Einzelantwort.
Stand 13.11.2026 abends: 34 neue Dossiers hochgeladen (Slugs = Dateinamen in `entwuerfe/`, Längen geprüft; 75 und 93 schon in Version 2). 20 alte Fassungen deaktiviert (Abschnitt J). Bestehende Dossiers werden von 7 Helfern nach `aenderungsauftrag.md` geändert (Arbeitsstände in `bearbeitet/`, Altstände in `backup/`). Wiederhergestellte Prüfberichte: `wiederhergestellt/`.

## Schreibregeln fürs Wissensmodul
- Connector foodalchemist.io (MCP 904875c8…), vor JEDEM Schreiben `core.context.GET` prüfen bzw. `core.team.switch team_id=1` (Team-Auswahl ist zwischen Sessions geteilt).
- knowledge.PUT (bestehend, content_md ⇒ version+1; `active:false` deaktiviert) / knowledge.POST (neu). Dossiers ≤ 4.000 Zeichen. Version und Datum im Text.
- Agententauglich: je Regel Regel + Beispiel + Gegenbeispiel; keine teaminternen Kürzel voraussetzen (künftig für alle Teams per MCP lesbar).
- Vor Änderung aktuellen Stand neu lesen (Kurator hat am 13.11. geändert: 7 Aliase an VK §1; workflow.gericht_weg_b_eigenregie v5). Nicht aus alten Kopien überschreiben.
- Keine GP-/Artikel-/Rezeptdaten ändern, nur Regelwerk-Texte.
- Feste GP-Syntax (Code): `Hauptzutat: [Geschmack], [Verarbeitung], [Zuschnitt/Form], Zustand, [x g|ml pro Stück], [Pflichtangabe] / (Marke) / (Bio) / (Vegan) / (Glutenfrei) / (Laktosefrei)`.

## A. Vom Kurator übergebene Entscheide (12.11.)
1. §8.20: Abtropf-/Füllgewicht nie im GP-Namen (nur Lieferantenartikel, §7.1).
2. Honig: Konsistenz laut Artikel `flüssig` | `cremig`; cremig = eigenes GP; ohne Angabe flüssig. Kein Zustandswort (wie Sirup): `Akazienhonig: flüssig`. Heimat 10.6. (Code: ohneZustandswort um Honig erweitern.)
3. Reiner Bio-Händler (z. B. EPOS Bio Partner Süd) → Ware gilt als Bio → `/ (Bio)`. (Code: Lieferanten-Eigenschaft.)
4. Händler nie Marke; der Händlername nie in der Klammer (Delta Fleisch, Gilde, Handelshof, Chefs Culinar, Hanos). Eigenmarke nur mit echtem Markennamen → siehe G6.
5. Cornflakes/Müsli/Cerealien = Rezepturware → Marke in Klammer.
6. Konfitüre/Fruchtaufstrich = Rezepturware → Marke in Klammer; Fruchtanteil % Pflicht, wo der Artikel ihn nennt.
7. Eis: Kleineis `x ml pro Stück` (C2), Großgebinde ohne Gebindeangabe.
8. Kuvertüre-Formregel (kleine Stücke ohne Form, nur „Block“) bleibt Ausnahme; bei Käse, Nüssen usw. Form Pflicht. Kuvertüre: nur Marke, nie Linie.
9. Zuckersticks: Form `Sticks` im Namen; Süßwaren = verzehrfertige Naschware, Zutaten (Honig, Konfitüre, Zucker) nach WG 10/12.
+ VK §1.2: neue Zeile Gefäß/Darreichung (`im Glas`, `im Weckglas`, `auf Schiefer`) → nicht in den Namen, sondern Darreichung (recipe_darreichung).

## B. Grundsätze
- G1 = C: Pflichtangabe nicht belegt → üblichen Wert annehmen, intern als „angenommen“ markieren; wird korrigiert, sobald Artikel/Produktpass anderes sagt. Kein üblicher Wert (z. B. Sardellen in Öl/Salz) → ohne Angabe. Einzelantworten gehen vor (M1, M5, P2, F10, D5 …). Liste der üblichen Werte: Entwurf Georg, Dominique bestätigt.
- G2 = A: Zustand ohne Beleg folgt der Lagerung: gekühlt = frisch; ungekühlt haltbar, nicht trocken = konserviert; `trocken` nur rieselfähig/hart; TK nur mit Beleg oder TK-Lieferant.
- G3 = A: Rezepturware über gepflegte Gattungsliste. Startregel: natur gegart, geschnitten, püriert, vorfrittiert = nein; paniert, geformt (Krokette, Rösti, Kloß), gefüllt, in Sauce = ja.
- G4 = B: Rezepturware ohne belegte Marke, mehrere Lieferanten: zusammenlassen bei gleicher Bezeichnung + gleichem Stückgewicht (Marke vom belegten Artikel übernehmen), sonst teilen; nie nur wegen Gebinde teilen.
- G5 = A: Klammer = Hersteller/Dachmarke; Fantasiename nur zusätzlich, wenn zwei GPs derselben Marke sonst gleich hießen (`/ (D'Arta, Mambonito)`).
- G6: Als Marke zählen Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie. Reiner Händlername nie.
- G7 = A: Keine Doppelnamen; zweiter Name ins Synonymfeld; Ausnahmen nur aus bestätigter Liste.
- G8 = A: Feste Namensliste je Bereich (Entwurf Georg).
- G9 = A: Zusammenschreibung ohne Bindestrich, Tierart vorn, kein „vom/von“, Bindestrich nur vor Fremdwort, Käse nur Sortenname.
- G10 = A: Sorte/Farbe im Namen (`Paprika rot`), Type/Kochtyp/Fett hinten.
- G11 = A: Sorte/Füllung/Belag hinter dem Doppelpunkt für feste Gattungsliste (Eis, Sorbet, Pudding, Mousse, Quiche, Pesto, Dressing, Chutney, Hummus, Aufstrich, Wrap, Sandwich, Brötchen, Fruchtjoghurt). AUSNAHME gefüllte Pasta (T4 = B: Füllung bleibt im Namen).
- G12 = A: Wörter ohne Trennwirkung streichen (verzehrfertig, Topping, natur, „gereift“ ohne Stufe, roh, portioniert ohne Gewicht, Premium; „ganz“ nur bei Schnitt-Geschwister). Ausnahmen aus Einzelantworten: C3 (flüssig/Pulver bleibt wie es ist), P4 (Größenwörter bleiben).
- G13 = A: Geschlossene Wortliste Zuschnitt/Verarbeitung mit Synonym-Abbildung (Entwurf Georg).
- G14 = C: Stückgewicht exakt wie im Artikel; die ±10-%-Regel (§7.2) entfällt. Spannen aus dem Artikel bleiben Spannen.
- G15 = B: Portionspackung = eigenes GP mit Form (`Sticks`, `Portion`) + `x g pro Stück`; neue Untergruppen `06.9 Portionsware` (Butter, Margarine, Frischkäse) und `10.8 Portionsware` (Zucker, Salz, Pfeffer, Ketchup, Senf, Mayonnaise, Konfitüre, Honig).
- G16: Nur MSC/ASC wird eigene Klammer (`/ (MSC)`). Vegetarisch und Halal NICHT als Klammer (nur Artikel/Schlagwort). (Code nötig für MSC/ASC-Klammer.)
- G17 = A: Vegan/Glutenfrei/Laktosefrei nur, wo sie innerhalb der Ware unterscheiden; `(Vegan)` nur mit Beleg; 06.8 auflösen.
- G18 = A: Ware bestimmt die WG; gegarte Einzelzutat bleibt in der Rohwaren-WG; WG 13 nur Rezepturware.
- G19 = A: Heimat-Tabelle (Entwurf Georg): Zucker/Honig 10.6, Mehl 12.1, Texturgeber 12.2, Eis 09.5, Margarine 06.6, Cerealien 07.2; Dublettenprüfung über die ganze WG.
- G20 = A: Sortimente = eigenes GP mit „sortiert“.
- G21 = B: Artikel inaktiver Lieferanten zählen nicht als Beleg; GPs nur an inaktiven Artikeln (53) → Liste zum Stilllegen (Freigabe Dominique).
- G22 = A: 20 alte Fassungen deaktivieren (vorher 6 Ergänzungen übernehmen), 31 Querverweise umbiegen, §19-Beispiele neu schreiben.
- G23 = A: vorläufige GPs ohne WG → Restliste.

## C. Fleisch/Fisch
F1 A Zustandstabelle Wurst/Schinken (Rohschinken+Salami luftgetrocknet; Schwarzwälder/Bacon/Kassler/Mettenden geräuchert; Kochschinken/Putenbrust-Aufschnitt/Pastrami gepökelt; Brüh-/Koch-/Bratwurst frisch; kein „trocken“, kein Doppelzustand). F2 B Herkunft `/ (Land)` nur Nicht-EU + rohe Teilstücke (Code: Klammer). F3 B Dry Aged nur Teilstücke/Steaks, Tage nur belegt. F4 A deutscher Fachname führt (Ausnahmen Tomahawk, T-Bone, Short Rib, Flap). F5 A jede belegte Sortierung ist GP-Merkmal. F6 C panierte Ware = Rezepturware → WG 13. F7 A gebrüht/roh je Sorte angenommen. F8 A marinierte Rohware ohne Marke, Geschmack hinter Doppelpunkt, Hack gewürzt/ungewürzt trennt. F9 A Trimm-Liste. F10 B Zuschnittmaß Fleisch bleibt Pflicht (unbelegt → Prüfliste). F11 A Haut wenn belegt. F12 A Garnelen: Kaliber nackt, Art am Namen, roh/gekocht Pflicht. F13 A Handelsbezeichnung Fischart. F14 A Fisch + Zustand geräuchert. F15 A Rasse-Liste, Ochse = Rind. F16 B Ring bleibt als Form erlaubt. F17 A Untergruppen WG 05 neu, 04.7 umbenennen.

## D. Molkerei/Ersatz
M1 A Käse-Trio gestrichen. M2 B jeder exakte Fettwert eigenes GP (§7.4-Gleichsetzungen streichen). M3 B Sahne 30/33/35 getrennt. M4 A Schreibweise `N % Fett` / `N % Fett i. Tr.` hinter Zustand. M5 B Käse ohne Formhinweis → Prüfliste; Formliste wie vorgeschlagen. M6 B alle Molkerei-Zubereitungen mit Marke. M7 A geschützte Namen. M8 A Reifung nur benannte Stufe. M9 A `Fruchtjoghurt: Erdbeere`. M10 A Mozzarella/Burrata. M11 A Eier (Haltungsform am Artikel, `Größe M-L`). M12 A Eiprodukte. M13 A Milchart nur bei Abweichung. M14 A Buttersorte Pflicht statt Fett.
V1 B WG 14 Marke außer Einzelzutaten; Pflanzendrinks ohne Marke. V2 B Lauf darf eindeutige Kürzel selbst auflösen. V3 A `X-Alternative: Basis … / (Marke) / (Vegan)`. V4 A WG 14 nur echter Ersatz.

## E. Convenience/Würzmittel
C1 A belegte Backwaren: Gebäckart, Belag hinter Doppelpunkt, halb/ganz zwei GPs; ABWEICHUNG: Garnitur IST Merkmal (`mit Garnitur`/`ohne Garnitur`). C2 A Sorbet eigene Gattung, Eis 09.5, ml pro Stück. C3 B Pulver/Paste/Konzentrat: so lassen. C4 B Weckglas/Refill zwei GPs. C5 A Rolle je Lieferant+Warenart. C6 A deutsche Gattung, Original als Synonym. C7 A kalte Würzsaucen nach WG 10. C8 A Gattungs-Würzmittel ohne Marke (Liste). C9 B alle Gemüse-/Salatmischungen mit Marke. C10 A tischfertig gewürzt → WG 13 mit Marke.

## F. Getränke/Essig/Öl
D1 A Gebinde-Wörter. D2 A Schlüssel Marke+Produkt+Gebinde+Füllmenge, automatisch. D3 A Kochgetränk generisch in 10.2. D4 A Bier-Gattungsliste. D5 B vol-% Pflicht nur Spirituosen/Kochgetränke. D6 A Jahrgang kein Merkmal. D7 A Wein-Schema. D8 A alkoholfrei erste Angabe. D9 A Untergruppen. D10 A TK/frisch sichtbar. D11 A Sirupe nach 10.7. D12 A Saft/Nektar. D13 A Kaffee-Darreichung. D14 A Tee lose/Beutel.
O1 A Essig ohne Zustandswort. O2 A Öl-Güte (`nativ extra`). O3 A Frittieröl/-fett. O4 B `Olivenöl: Knoblauch` nur bei belegtem Basisöl. O5 A Säure/Balsamico.

## G. Gemüse/Obst/Kräuter
P1 A Konservierungsart-Abbildung. P2 A Kochtyp nur rohe ganze Ware. P3 A Zuschnittmaß + Notiz: TK-Würfel ohne Maß = 10 mm (10x10). P4 C Größenwörter behalten. P5 A `Mangopüree`. P6 A Trockenobst. P7 B Reifegrad/Flugware ist GP-Merkmal. P8 A Bund/lose ein GP, Topf eigenes. P9 A getrocknete Kräuter 10.1. P10 B Kressen/Microgreens 03.1, Sprossen 01.8.

## H. Trockenware
T1 A Reis. T2 A Mehl 12.1. T3 A Hülsenfrüchte Plural. T4 B Füllung bleibt im Namen (gefüllte Pasta). T5 A Pasta mit Ei. T6 A Backgrad nur belegt + Kürzelliste. T7 B Edna = Händler, keine Klammer. T8 A Laibgewicht. T9 A Gewürz/Salz/Nusspaste. T10 A Nüsse.

## I. Basisrezepte
R1 → nur `(Zukauf)` (Notiz Dominique: „bin auch nur für Zukauf“; halbfertig nur Feld). R2 B jede Fertigzutat zählt (Feld halbfertig). R3 A Typen erweitern. R4 B Eigenname ist Typ (`Hollandaise: Klassisch`). R5 A eine Kategorie = ein Typ + Abgrenzung. R6 B Hauptgruppe führt, Name wird angepasst. R7 A Dubletten. R8 A Umbenennen: Entwürfe/Importe automatisch, Freigegebenes Vorschlag. R9 A Klammer-Klassen. R10 A Schwester-Regel. R11 A Reihenfolge nach Menge. R12 A Eigennamen/Herkunft. R13 A Schreibregeln. R14 A Katalog-Kürzel. R15 A Zwischenprodukte. R16 A Standard-Zutaten (Liste an Dominique). R17 A Abschnitte/Kochmedien. R18 A Derivate: GP-Regel ist Quelle. R19 A süß/würzig, vegan. R20 B eigene Kalt-Reihenfolge (Hauptmasse, Aromaten, Flüssigkeit, Würze).

## J. Aufräumen alt ↔ v380 (aus Prüfbericht; Slugs ohne Präfix `regelwerk-gp-`)
Gültig ist überall die v380-Fassung. Zu deaktivieren (20):
`3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen`, `…-warengruppen-2`, `49-attribute-klassen-pflicht-vokabular`, `510-markenregel-4-punkt-tiebreaker`, `6-benennungsschema-doppelnamen-fremdwoerter`, `61-singular-pflicht-produktnamen`, `66-geschmackszutat`, `78-grammatur-regeln-produktspezifische-pflichtangaben`, `72-74-toleranzen-keine-gp-merkmale`, `813-814-fleisch-wurst-herkunft-dry-aged`, `815-816-fisch-molkerei`, `817-zugekauftes-pueree-mus-mark`, `112-derivate-nebenprodukt-derivate--spezialregeln`, `12-anti-patterns`, `13-entscheidungsbaum-grundprodukt-ja-oder-nein`, `1820-governance-merksaetze`, `19-13-beispiele-warengruppen-01-05`, `19-23-beispiele-warengruppen-06-11`, `19-33-beispiele-warengruppen-12-15`, `19-43-beispiele-warengruppen-14-15`.
Vorher übernehmen: §8.17 (Zucker gezuckert/ungezuckert als GP-Merkmal; Regel `gp.8.17.pueree`, Knochen-Derivate ausgenommen) · §12 (5 Zeilen: Wuerfel/ae-Beispiel, Broetchen-Beispiel, `Serviette: frisch`, `Rinderknochen TK a 5 kg/Karton`, Non-Food-GP als Zutat → Teil 2 nötig) · §13 (Non-Food-Einstiegsast) · §18+§20 (4 Merksätze: echte Umlaute, Non-Food = WG 16, Non-Food nie Zutat, fehlende Food-Daten kein Beweis für Non-Food) · §19 WG 05 (Singular Forellenfilet, Matjesfilet) · §7+§8 („Ausnahme Getränke → §7.1a“).
31 Verweise auf alte Slugs umbiegen in: `111-derivate-konservierungs-derivate`, `12-ziel-grundprinzip-wasartwie`, `14-synonyme-logik`, `15-dateiname-konvention-ordner-mapping`, `16-18-non-food-allergen-audit-ausnahme`, `16-allergen-vererbung`, `17-necta-export-mapping--17-necta-export-mapping`, `3-strukturbaum-wg-16-non-food`, `313-convenience-klasse-detail-wg-13`, `65-non-food-benennung-pflichtangaben`, `71a-getraenke-gebinde-im-namen`, `819-messbare-qualitaetsmerkmale`.
Händler-Eigenmarke-Stellen anpassen (G6): `510-…-v380` (Ausnahme 1), `-teil-2`, `-teil-3` (2 Stellen), `19-43-…-v380`, `workflow-neuer-lieferant-gp-anlage-teil-1-v380`.
Widersprüche innerhalb v380 (auflösen nach Entscheiden): Essig-Zustand (6-teil-2 vs 49-teil-2 → O1), Süßwaren/Eis „im Namen“ in 6-v380/13-v380/1820-v380-teil-2/12-v380, Dulcey in 510-teil-4/6-v380/72-74-teil-2/819, Sammelklammern (`(Heisters, vegan)`), §6.6 Mambonito vs G5, Doppelnamen (G7), Formwörter Feld (49 vs 6-teil-2), Öl „flüssig“ in §19, Fettschreibweise (M4), §8.20 vs alte Konserven-Beispiele, Schema-Zeilen mit Zustand vorn (510-v380, 65, 66).

## K. Code-Bedarf für die Kurator-Session
- ohneZustandswort: Honig und Essig aufnehmen. · Klammern: `(MSC)`/`(ASC)`, Herkunft `/ (Land)`. · Lieferanten-Eigenschaft „reiner Bio-Händler“. · Kennzeichen „angenommen“ (G1) und Prüflisten-Gründe. · Untergruppen 06.9 und 10.8 Portionsware anlegen, 06.8 und 15.9 auflösen, WG 05 neu gliedern, 04.7 umbenennen, „Aperitifs“ streichen, „Gefüllte Teigwaren“? (T4 B: Füllung im Namen; Untergruppe nicht gewählt → nicht anlegen). · Getränke: 273 GPs Name ≠ Felder; eigene Felder Gebinde/Füllmenge/vol-% oder feste Reihenfolge in pflichtangabe; `updateGp` rendert ohne Namen aus Feldern → Rückfallgefahr; MW/EW nicht als Material. · §7.2-Schwelle 10 % entfällt (G14). · TK+Behandlung: Feldmodell klären (§9 vs §6 Teil 2). · ml pro Stück geht bereits. · Eigenmarken-Liste (G6) in artikel.MARKE. · Basisrezepte: Prüfung „ohne Typ-Präfix / Großbuchstaben“, Namens-Parser, Typ↔Hauptgruppe, ein Dublettenschlüssel + Zutatenvergleich, Herkunftsfeld + Originalname, `(Zukauf)` bleibt, Katalog-Marker auch für Basisrezepte, Stapellauf mit Probelauf.
- Hinweis: Die Audit-Dateien im /tmp-Scratchpad (gp_audit, Berichte, Dossier-Kopien) sind seit 13.11. gelöscht.

## L. Nachträge 13.11.2026 abends (Fragedialog, Dominique)
- N1 Räucherlachs in Scheiben: `geschnitten` (nicht `Scheiben`): `Lachs: geschnitten, geräuchert, TK`. „geschnitten“ steht in der Wortliste für Brot und Räucherfisch.
- N2 Heiß geräuchertes Lachsfilet heißt `Stremellachs: geräuchert` (führender Name). Sonst kein Zusatzwort für heiß/kalt; gibt es beide Arten derselben Ware → Prüfliste. `heißgeräuchert` aus der Wortliste gestrichen.
- N3 Buttermischungen: `Butter: Kräuter, frisch / (Meggle)`, nicht `Kräuterbutter` (§6.6 gilt auch für Butter; Marke nach 826-teil-2).
- N4 `Kapern` und `Oliven` stehen in der Mehrzahl.
- Klarstellung: Sammelware bleibt Plural wie am 29.05.2026 entschieden (Eier, Hülsenfrüchte, Nüsse & Kerne, Beeren). Die Einzahl bei Nüssen/Beeren in den Entwürfen war ein Fehler und ist korrigiert.
Geschrieben: 824 v2, 19-13-v380-teil-2 v3, 826-teil-2 v2, 66-v380 v3, 61-v380-teil-2 v4, 111 v6, 93 v4. Stand aller Dossiers: lokal in `aktuell/` (= Wissensmodul, per Zeichenzahl geprüft).

## M. Lücken aus dem Probelauf WG 11 (14.11.2026)
Entscheide Dominique (Fragedialog): M1 Schmalz: alles nach WG 11, neue Untergruppe „Schmalz & feste Fette“ (Schweine-, Gänse-, Enten-, Griebenschmalz, Butterschmalz, Ghee). M2 Öl-Verschnitt aus zwei Güten: Güte `raffiniert und nativ`. M3 Flüssige Brat-/Backfette: WG 11, `Bratfett: Butteraroma, flüssig / (Phase)`. M4 Gewürzte oder milde Essig-Zubereitungen (< 5 % Säure): Würzsauce in WG 10, Gattung `Würzessig`, mit Marke.
Von Georg aus bestehenden Entscheiden abgeleitet: mehrere Gütewörter → das strengere führt (nativ extra > nativ > kaltgepresst > raffiniert); aromatisierter Essig analog Öl (O4): Basis genannt → `Basisessig: Aroma`, sonst Einwort; Frittierfett ohne Konsistenz → `Frittierfett` + „offen“ (G1/91); Fremdwort + essig/öl zusammen (`Cidreessig`), Bindestrich nur, wenn das Fremdwort hinten steht (G9); Verjus bleibt bei Essig, ohne Zustand/Marke; Schmalz ohne Zustandswort und ohne Marke; Güte = Feld Pflichtangabe.
Geschrieben: `regelwerk-gp-830-essig-oel-teil-2` v1 (neu), `regelwerk-gp-830-essig-oel` v2.

Nachtrag 14.11.: `regelwerk-gp-316-heimat-tabelle` v2 – Zeilen „Schmalz … | 11.4 Schmalz & feste Fette“, „Bratfett | WG 11“ und Würzessig bei WG 10 ergänzt (Wunsch Kurator; Untergruppe heißt 11.4).

## N. Grundsatzentscheide nach dem Bestandslauf (14.11.2026, Fragedialog Dominique)
- N-G1 Gewicht: Hergestellte Stückware (Backwaren, Kuchen, Wurst, Convenience, Portionspackungen, Kleineis) trennt immer nach exaktem Stückgewicht. Gewachsene Ware (Fleisch, Geflügel, Fisch, Meeresfrüchte) trennt nur, wenn das Stück unter 1 kg wiegt (untere Grenze der Spanne < 1000 g); ab 1 kg und bei „ca.“-Kilogewichten bleibt das Gewicht am Artikel. Garnelen-/Schalentier-Kaliber trennt. Obst/Gemüse: Kaliber, Gramm-Spannen, Stück je Kiste nie, nur Größenwörter. Format (Pasta-Breite, GN) nie (abgeleitet). ERSETZT F5 A und die Lesart von G14 für gewachsene Ware.
- N-G2 Fehlende Angabe: genau ein GP derselben Ware mit belegter Angabe → Artikel ohne Angabe hängt dort („angenommen“). Mehrere belegte Varianten → eigenes GP „offen“ + Prüfliste. Keine → „offen“. ERSETZT 91 R3 („nie zusammenführen“).
- N-G3 Parken = GP bleibt, „offen“ + Prüfliste, nie lösen (bestätigt, abgeleitet aus 91 R6).
- N-G4 Füllung/Sorte bei Backwaren und Fertiggerichten hinter dem Doppelpunkt (`Berliner: Karamell`, `Lasagne: Bolognese`); feste Einwortnamen bleiben; Pasta-Ausnahme T4 bleibt.
- N-G5 Rohe geformte/gefüllte Fleischware → WG 04 ohne Marke; fertig gegarte geformte Ware → WG 13 mit Marke. Vegane Bratlinge ohne Imitat → WG 13 mit (Vegan); Imitate (auch paniert) → WG 14 mit Marke (abgeleitet aus V4, 316).
- N-G6 NENI am Tisch = Hersteller. Bergischländer = Händler; Hersteller der Saucen/Stufato laut Dominique „Nickgut/Niggut“ (Schreibweise unsicher). Deutsche See, Kluth-Feinkost: ungeklärt.
- Steaks: eigener Steak-Name (`Rumpsteak`, `Rinderfiletsteak`, `Hüftsteak`) mit Stückgewicht. Algen: alle nach WG 01.
- Lohnfertigung: identische Zutatenliste ist kein Beleg für gleiche Ware (abgeleitet).
Lückenliste des Kurators: `LUECKEN_SAMMEL_kurator_2026-11-14.md` (Kopie).

- Kikok (14.11., Dominique): wichtig wie eine Rasse → eigene Linie, hinter dem Teilstück (`Hähnchenbrustfilet Kikok`), trennt; nicht = Maishähnchen. Geschrieben: 822 v3, 822-teil-2 v2.

## O. Restfragen aus dem Lückenlauf (14.11.2026)
Von Dominique im Fragedialog entschieden:
- O1 Gnocchi, Spätzle, Knöpfle, Schupfnudeln: MIT Marke (geformte Rezepturware): `Gnocchi: frisch / (Rana)`. (Gegen Empfehlung.)
- O2 Margarine mit Marke, 06.6: `Margarine: frisch / (Rama)`. Pflanzliches Streichfett = Margarine; `Butter-Alternative` (WG 14) nur, wenn der Artikel ausdrücklich „vegane Butter“/„Pflanzenbutter“ nennt.
- O3 Kochwurstartige Pasteten (Leberpastete, Sülze, Presskopf, Rillettes) → 04.7 ohne Marke; Terrine und Pastete im Teig → WG 13 mit Marke; Jerky → 09.6 Snack mit Marke, Zustand `konserviert`.
- O4 Kleineis wie Schokoriegel: `Eis: Cola, TK, 105 ml pro Stück / (Calippo)` – Gattung vorn, Markenname in der Klammer. (Ersetzt `Calippo: Cola …`.)
- O5 Rib Eye = Entrecôte, ein GP. Führender Name `Entrecôte` (Empfehlung, Dominique: „Synonym, eigentlich das Gleiche“), Rib Eye ins Synonymfeld.
- O6 Ausgelöste Hähnchenbrust heißt `Hähnchenbrust` (nicht `Hähnchenbrustfilet`): `Hähnchenbrust: ohne Haut, frisch`; „Hähnchenbrustfilet“ ins Synonymfeld. (Gegen Empfehlung.) Analog `Hähnchenbrust Kikok`.
- O7 Steakhüfte = Rinderhüfte, ein GP (`Rinderhüfte`, Synonym Steakhüfte).
- O8 `Mini-` mit Bindestrich (`Mini-Berliner`), bewusste Ausnahme von G9.
Nach Empfehlung übernommen (nicht einzeln gefragt, Dominique wird informiert): Getrocknete Tomate `Tomate: getrocknet, konserviert, in Öl` / `Tomate: halbgetrocknet, TK`; `Passionsfrucht` (Synonym Maracuja); Zwetschge und Pflaume getrennt; Riesenbohnen und Butterbohnen getrennt; `Polenta` (Synonym Maisgrieß); „Kulturen“ belegt keine Buttersorte; Milch-/Joghurt-/Mascarponepulver, Albumin → WG 06; Fruchtpulver, Kokoscremepulver, Maca, Hefeflocken → 12.4; Mischlake wie 820-teil-2 (erste Zutat nach Wasser, Zucker zählt nicht); Stilwörter Feinkost ins Synonymfeld (außer sie trennen zwei GPs derselben Marke); Dressingart nur Essig-Öl/Mayonnaise/Joghurt wenn genannt, „klar/cremig“ nie; Kochgetränk ohne Marke → 10.2; belegte Backwaren und Wraps → 13.7.
- O9 Stilwörter bei Würzsaucen („mediterran“, „italienisch“, „asiatisch“) stehen als Sorte im Namen und trennen: `Tomatensauce: mediterran, konserviert / (Knorr)`. Bei Feinkostsalaten nur Synonymfeld. (Dominique, 14.11.) Geschrieben: 832-teil-2 v2.

## P. Letzte Restfragen (14.11.2026, Fragedialog Dominique)
- P1 Rosinen, Sultaninen, Korinthen, Maronen: Mehrzahl (Sammelware). Maronen bei Nüssen & Kernen (12.3): `Maronen: gegart, konserviert`, `Rosinen: trocken`.
- P2 Mayonnaise ohne Fettangabe: üblicher Wert annehmen, Mayonnaise `80 % Fett`, Salatmayonnaise `50 % Fett`, Kennzeichen „angenommen“.
- P3 `Paniermehl` führt, Semmelbrösel Synonym.
- P4 Aromen UND Extrakte tragen alle die Marke (gegen Empfehlung): `Vanilleextrakt: konserviert / (Marke)`, `Rumaroma: konserviert / (Dr. Oetker)`.
- P5 Krupuk: ungebacken → Trockenware WG 12 (`Krupuk: ungebacken, trocken`); fertig gebacken → 09.6 Snacks mit Marke.
- P6 Borlotti = Wachtelbohnen: `Borlottibohnen`, Synonym Wachtelbohnen.

## Q. Fantasiename (14.11.2026, Fragedialog Dominique)
- Q1 Der Fantasie- bzw. Produktname aus dem Artikel steht IMMER mit in der Marken-Klammer: `Schaumzucker: trocken / (Haribo, Weiße Mäuse)`, `Reissalat: … / (D'Arta, Mambonito)`. ERSETZT G5 („nur wenn zwei GPs derselben Marke sonst gleich hießen“). Exakt aus dem Artikel, nie selbst gebildet; im Synonymfeld zusätzlich.
- Bleibt: Kuvertüre nur Marke, nie Linie (Kurator-Entscheid 8, Dulcey). Händler-Produktlinien („Fix und fertig“ bei Edna) sind kein Fantasiename einer Marke → keine Klammer. Markenprodukt ohne Gattung bei Getränken bleibt Name (`Coca-Cola: Dose 0,33 l`). Kleineis bleibt `Eis: Cola, TK, 105 ml pro Stück / (Calippo)` (Produktmarke ist der Fantasiename; Konzern nicht).
- Abgrenzung zu Sorte/Geschmack: Was die Ware beschreibt (Erdbeere, Vanille) steht hinter dem Doppelpunkt; nur der reine Produkt-/Fantasiename (Weiße Mäuse, Mambonito, Toscana) in die Klammer.

## R. Fragerunde 14.11.2026 (spät)
- R1 Derivate/Nebenprodukte: ein Wort, wie in der Küche: `Zitronensaft: frisch`, `Orangenabrieb: TK`, `Zitronenzeste: frisch`. ERSETZT das Muster `Zitrone: Saft, frisch`. Nur die Namensform ändert sich: selbst gewonnenes Nebenprodukt bleibt Derivat (`is_derivat=1`, `derivat_von_gp_id` → Zitrone); gekaufter, konservierter oder TK-Saft/-Abrieb bleibt Stamm-GP wie bisher (Georg, nach Helferbericht). Matcher: alter Name `Zitrone: Saft, …` → neuer Name (Kurator).
- R2 Walnüsse: geschälte Ware `Walnusskerne` (Hälften nach Wortliste `halbiert`: `Walnusskerne: halbiert, trocken`; Schalenware `Walnüsse: mit Schale, trocken`), Ware mit Schale `Walnüsse`. Zwei GPs. Andere Nüsse: nicht entschieden, bleiben wie im Regelwerk (Georg).
- R3 „Scampi“ im Artikel = immer `Garnele` (mit Kaliber, roh/gekocht), „Scampi“ ins Synonymfeld. `Kaisergranat` nur, wenn der Artikel Kaisergranat/Langustine/Nephrops nennt.
- R4 Startlisten freigegeben: Vermerk „noch nicht einzeln bestätigt“ entfällt überall; Listen gelten. Fehler werden im Lauf korrigiert.
- R5 Zeste und Abrieb sind zwei Waren: `Zitronenzeste: TK` und `Zitronenabrieb: TK` getrennt, nie zusammenführen. Derivat-Vokabular `zeste = abrieb` ist damit falsch.
- R6 Alle „Vorschlag“-Einträge im Regelwerk sind freigegeben (Heimat-Tabelle „(V)“, Basisrezepte 16 „Nur Vorschlag“, 833-teil-2, 834-teil-2, 835-teil-2). Vermerk entfällt, Fehler werden im Lauf korrigiert.

## S. Delta-Lauf 14.11.2026 abends (Fragedialog Dominique + Georg)
### Dominique
- S1 Stückgewicht hergestellter Stückware (Backwaren, Kuchenstücke, Brötchen, Kleineis, Süßwaren, Snacks) zählt auch aus den Packungsdaten („24 x 90 g“ → `90 g pro Stück`). ERSETZT 836-teil-3 R6 „nur aus Bezeichnung/Produktpass“.
- S2 „Nümbrechter Original“ ist als Ganzes ein Fantasiename: `/ (Hersteller, Nümbrechter Original)`, ohne belegten Hersteller `/ (Nümbrechter Original)` (siehe S9).
- S3 Stilwörter bei Gerichten, Suppen und Salaten trennen, hinter dem Doppelpunkt: `Kartoffelsalat: Pfälzer Art, frisch`, `Kalbsgeschnetzeltes: Züricher Art, TK`. Wie O9 Würzsaucen. ERSETZT „Stilwort nur Synonym“ bei Feinkost.
- S4 Benannte Currys: `Curry: Sorte`: `Curry: Panang, Hähnchen, TK`, `Curry: Butter Chicken, TK`, `Curry: Tikka Masala, …`.
- S5 Gyros mit Teilstück: `Hähnchenkeulengyros: frisch`, `Hähnchenbrustgyros: frisch`, `Schweinenackengyros`; Teilstück trennt. Ohne belegtes Teilstück: `Hähnchengyros` + Prüfliste.
- S6 Trimm-Angaben trennen immer, auch bei ungenauer Beschreibung (kein G2 für Trimm). Kurator-Vorschlag abgelehnt.
- S7 Geräucherter und nicht geräucherter Pökel-Aufschnitt sind zwei Waren: `Putenbrust: gepökelt, geräuchert, Scheiben` / `Putenbrust: gepökelt, Scheiben`; ebenso Hähnchenbrust. Ausnahme vom „kein Doppelzustand“ (F1) nur für gepökelt + geräuchert.
- S8 Gegarte Ware ist Fertigware (WG 13), auch nur mit Salz. Rohe marinierte Ware bleibt Rohware (WG 04/05). ERSETZT 823-teil-3 R4 „gegart UND gewürzt“ und N-G5-Lesart. Hersteller ohne Garangabe: Prüfliste (kein üblicher Wert).
### Georg (Folgerung aus Q1/O9/G-Prinzipien)
- S9 Fantasiename ohne belegte Marke: Klammer trägt nur den Fantasienamen `/ (Crema Piccante)`, `marke_offen` bleibt gesetzt. Abgekürzte oder falsch geschriebene Fantasienamen: Schreibweise des Etiketts/Artikels, Abkürzung nur auflösen, wenn Produktpass den vollen Namen nennt.
- S10 Linie vs. Werbewort: Fantasiename ist ein Name, der ein bestimmtes Produkt bezeichnet (Weiße Mäuse, Smacks, Gran Duro, Klassik bei Dr. Oetker Puddingpulver). Werbewörter, die viele Produkte quer schmücken (Signature, Delikatess, Deluxe, Premium, Original allein, Extra), sind kein Fantasiename. Zweifel: Prüfliste. Kundenlinie (52 R7: Kundenname wie Broich, Borussia) ist kein Fantasiename.
- S11 Käse/Quark/Frischkäse: nackte % = Fett i. Tr. (an Kurator vorab).
- S12 `mariniert` nur mit Beleg. Gewürzte Antipasti in WG 13 tragen die Würzung als Sorte vorn: `Zucchini: Kräuter, gegrillt, konserviert / (Marke)`; Sorte = führende Würzzutat aus der Zutatenliste (Kräuter, Knoblauch, Chili). Spur „natürliches Aroma“ allein macht keine Rezepturware; Gewürze/Kräuter/Knoblauch in der Zutatenliste schon.
- S13 Mischsorten mit üblicher Zweitierart (Landjäger, Leberkäse, Fleischwurst, Käsekrakauer, Blutwurst): keine Angabe „Schwein und Rind“; 821-teil-2 R3 nur, wo der Name eine Tierart behauptet oder die Mischung im Namen steht.
- S14 Kalb ist eigene Tierart im Namen (`Kalbs…`), nie `Rinder…`; Ernährungs-/Religions-Tag Rind = true.
- S15 Salzaufguss ungelisteter Gemüse: gegart in Wasser/Salz (Artischockenherz, Palmherz, Schwarzwurzel, Spinat) = `natur`; mit Essig = `in Lake`/Essig wie belegt. Größenwörter: „mittelfein“ → `fein`, „extra klein“ → `klein`, „zart“ streichen, „grob“ bei Röschen → `groß`.
- S16 Zuschnitt-Liste erweitern: Blattsalate geschnitten → `Streifen`, Staudensellerie → `Scheiben` oder `Stücke` wie belegt; ungelistet bleibt offen.
- S17 Untergruppen: grün geerntete Hülsenfrüchte (Edamame, Flageolets) und Algen → 01.5; Obst-Sortimente → 02.1 (Frischobst); Krupuk ungebacken → 12.4; Trockeneis → 16.3.
- S18 Derivat-Saft kollidiert mit gekaufter Ware gleichen Namens: Derivat trägt `selbst gepresst`: `Limettensaft: selbst gepresst` (gekaufte Kühlware `Limettensaft: frisch`).
- S19 Püree aus mehreren Früchten ohne Zucker/Geliermittel: `Fruchtpüree: Waldfrüchte, TK / (Boiron)` (Mischpüree), nicht Fruchtaufstrich. Smoothie-Mix mit Gemüse: `Smoothie-Mix: Ananas, Banane, Mango, Spinat, TK`, WG 02.
- S20 Ernährungs-Merkmale: einfache pflanzliche Rohware ohne Zutatenliste (Obst, Gemüse, Getreide, Hülsenfrüchte, Reis) = vegan/vegetarisch true angenommen. Fleisch/Fisch im Namen zählt als Beleg (vegetarisch false).
- S21 Kräutermischung mit festem Namen: `Frankfurter Kräuter` (Grüne Soße) erlaubt, wie Kaisergemüse; Zutatenfolge egal.
- S22 Lachs: Filet mit Haut ab 900 g (ganze Seite) = `Lachsseite`; Portionen `Lachsfilet`. Loin = `…rückenfilet` für alle Fische; Thunfisch-Saku = `Thunfischrückenfilet: Saku, …` (Zuschnitt). Ausgelöstes Krebstierfleisch: `geschält` (Flusskrebs, Hummer, Languste, Krabbe). Austernklasse „II“ = Nr. 2. Kaviar/Rogen ohne Lagerdaten: üblicher Wert `konserviert` bei pasteurisiert, sonst `frisch`.
- S23 Riserva/Stagionato in Reifewort-Liste aufnehmen (trennt). „ungesüßt“/„gesüßt“ gilt für alle Molkerei-Zubereitungen, wenn belegt. Joghurtpulver: Einzelstoff ohne Marke, wenn nur Joghurt (+ Trägerstoff), sonst Rezepturware mit Marke. „Griechischer Joghurt“: `Joghurt: griechisch, …` (Herkunft belegt) getrennt von `Joghurt: griechische Art` (S3).
- S24 Mehrere Rohstoffe: alle mit Bindestrich in Mengenfolge (`Mais-Reis-Hirse`). Gnocchi/Spätzle: belegtes `(Vegan)` darf trennen. Name als Beleg für Fleisch/Fisch (S20).
- S25 Mayonnaise mit Geschmack: kein angenommener Fettwert (P2 nur ohne Geschmack). Samen-Gewürze: `Fenchelsamen`, `Selleriesamen`, `Senfsaat`, `Bockshornkleesamen` (Blatt: `Bockshornkleeblatt`), Chilifäden = `Chili: Fäden`. Gewürzsalz nur, wenn Artikel „Salz“ im Namen nennt. Raucharoma/Flüssigrauch → 10.2. Non-Food-Eigenschaft (Holzart) → Feld `flavor` ok.
- S26 Basisöl aus der Zutatenliste zählt. Zwei Basisöle: Einwortname des Aromas (`Ingweröl`, `Zitronenöl`).
- S27 Gelatine: Tierart trennt, vorn: `Schweinegelatine: Blatt`, `Rindergelatine: Blatt, (Halal)`. Fiber-IceCream: Stabilisator-Gattung mit Marke. Hefewürfel: Küchenpäckchen ohne Stückgewicht (`Hefe: Würfel, frisch`). Fruchtzubereitung: `Fruchtzubereitung: Erdbeere, …` (eigene Gattung, Rezepturware 10.6).
- S28 Klar/cremig: bei Suppen trennt „klar“ vs. „gebunden“ (Ochsenschwanzsuppe), bei Brühen streichen. Imitat-Füllung (Soja-/Erbsenprotein) bei Gerichten: Gericht bleibt WG 13, Sorte `vegetarisch` + `(Vegan)` wenn belegt. Fingerfood 13.7: Stücke bis ~50 g zum Essen aus der Hand (Börek-Taschen, Yakitori, Chicken Sticks, Achenbach-Kleinteile im Glas/Rollen). Vegan-Klammer: gleiche Marke ohne Beleg → offen + Produktpass-Abgleich (Kurator).
- S29 Dressing aus der Zutatenliste zählt als Beleg; Salatcreme und Sahne sind Dressingarten. Vorläufiger Unterscheider bei Allergen-Paaren: belegte Hauptzutat als Sorte (`Coleslaw: Sahne, frisch`).
- S30 ml-Becher: ml trennt bei hergestellter Stückware (wie Stückgewicht, S1) – 831-teil-2 R10 entsprechend ändern. Dessertsaucen: `flüssig`/`Pulver` bleiben wie bei warmen Saucen. Mini-Schreibweise: durchkoppeln `Mini-Bao-Bun`. Achenbach-Gattungen (Delice, Lolly, Savarin, Dolci, Bubble): als eigene Namen zulassen, Liste in 838.
- S31 Ersatzprodukte X-Liste ergänzen: Hähnchen (Chunks/Fingers → `Hähnchen-Alternative: Stücke`), Hähnchen-Patty → `Patty-Alternative`, Hot-Dog-Wurst → `Wiener-Alternative`, Rostbratwurst → `Bratwurst-Alternative`, Gouda, Sour Cream, Schmand, Kaviar.
- S32 Bier: R1 (Anhängen ans Gattungs-GP) nur, wenn Gattungs-GP keinen Fantasienamen trägt und Artikel der Sorte nicht widerspricht; Radler zählt nicht. Stilzusatz hinter den Doppelpunkt `IPA: New England, …`. Fantasiename mit Gattungswort: Gattung als Name, Rest in Klammer, nur wenn Gattung eindeutig (`Tripel / (Brauerei, d'Anvers)`); Ur-Pilsener → `Pils / (Brauerei, Ur-Pilsener)`. Brauerei aus Stammdaten zulässig. Synonyme: Bruin/Braun/Brune/Brown sind ein Stil, führend `Bruin` (belgisch); Dubbelbock = Doppelbock; Quadruple = Quadrupel; White = Wit = `Witbier`. Kaffee: Herkunft als Sorte, Forte/Leggero als Fantasiename in Klammer. Mineralwasser ohne Sorte: üblicher Wert `still` nicht annehmen → offen; aromatisiertes Wasser `Mineralwasser: Citrus-Minze / (Gerolsteiner)`. Tippfehler: Etikettschreibweise.
- S33 Non-Food: µm und Rollenmaß beide (`Alufolie: 11 µm, 30 cm x 150 m`); Farbe nach Material vor Größe; „gr“ bei Papier = `g/m²` nur wenn belegt, sonst Prüfliste.

## T. Prüfliste Bestellartikel Broich (14.11.2026 spät) + Nachträge zu S
### Dominique
- T1 Beleg ist nur der Lieferanten-Artikel (Bezeichnung, Zutatenliste, Produktpass/Datenblatt). Der Necta-Produktname zählt NICHT, auch nicht als „angenommen“. (Antwort: „Wir müssen nach den Lieferanten-Artikeln gehen, nicht nach GP.“)
- T2 Wurst-Snacks (Kabanos-Knabberwürstchen, SNAKS) = Snack 09.6 mit Marke: `Wurstsnack: Hähnchen, 70 g / (SNAKS)`; Zustand nur wenn belegt.
- T3 Lunchpakete und Sets = eigenes GP Fertigware WG 13 mit Marke: `Lunchpaket: Brötchen, Twix, Apfel, Wasser / (Heisters)`. Kein Rezeptbaustein.
- T4 Fingerfood-Kleinteile ohne Gattung tragen einen eigenen Namen aus dem Artikel: `Karottenpraline: TK, 15 g pro Stück`, `Erbsenmousse: Minze, TK, 15 g pro Stück`; ohne Form im Artikel Hauptzutat als Name und Beizutat dahinter (`Rote Bete: Sesam, TK, 15 g pro Stück`). Heimat 13.7.
- T5 Gegarter Aufschnitt ohne Pökelung (Roastbeef gegart, Pulled Turkey) = WG 13 wie jede gegarte Ware (S8). Nur Pökelware/Wurst/Schinken bleibt WG 04.
### Georg
- T6 Lieferanten-Kürzel, die sich nicht auflösen lassen (Chefs „Castell.“, „TK Pom.“, CGC „P/Ro“, PdC, W.B., JG, Chefs „KV“): nie raten. GP ohne die Angabe, Kennzeichen offen, Kürzel in eine Kürzel-Liste für den Einkauf (Kurator). Aufgelöste Kürzel kommen als Liste ins Regelwerk.
- T7 Allergen-Abweichung ohne Namensmerkmal: die allergenauslösende Zutat trennt als Sorte: `Gewürzgurke: Senfsaat, Scheiben, konserviert` vs. `Gewürzgurke: Scheiben, konserviert`; Sulfit: `Kartoffel: geschwefelt, gegart, …`. Nie zwei GPs mit verschiedenen Allergenen unter einem Namen.
- T8 Getränkegas (CO2/N2-Füllung) = WG 16 Betriebsmittel: `Getränkegas: CO2/N2 70/30, 50 l`; Mischung nur wenn belegt, sonst Fantasiename in Klammer.
- T9 Garnelenarten: Art am Namen wie Black Tiger (F12): `Garnele Vannamei`, `Garnele Argentinisch rot`, `Garnele Eismeer` (Pandalus); keine belegte Art: `Garnele` + Prüfliste nur wenn Kaliber auch fehlt.
- T10 Jamón Ibérico: `Rohschinken Iberico: luftgetrocknet` (Rasse auf Liste), Jamón/Pata Negra/Bellota als Synonym; Bellota/Cebo nur wenn belegt als Qualitätsstufe.
- T11 Zustand nicht belegt bei Händler-Frischware (Tapenade, Brühe, Saucen, Brot frisch/TK): kein üblicher Wert, offen (91). Ausnahme: Artikel nennt Kühlung/„frisch“.
- T12 Light/zuckerreduziert: `zuckerreduziert` als Sorte (Konfitüre, Getränke) wenn belegt; „Light“ allein = Werbewort.
- T13 Händler-Produktnamen ohne Marke (Hanos „Schokoladenmousse“ = Debic laut Zutaten): gleiche Zutaten sind kein Markenbeleg (52 R7 bleibt); eigenes GP marke_offen.
- T14 Fehlende Zutatenliste bei Mischungen (Mixsalat, Gemüsemischung „Spieltag“): `Salatmischung`/`Gemüsemischung` ohne Bestandteile, Fantasiename in Klammer (S9), offen.
- T15 Gattungsfragen einzeln: Golden Syrup = eigenes GP `Golden Syrup` (≠ Invertzuckersirup, ≠ Rübenkraut); Senfkorn-Kaviar = `Senfsaat: eingelegt, konserviert`; Duxelles = `Duxelles: Champignon, Steinpilz` (WG 13); Kimchi geschnitten = `Kimchi: geschnitten` (Allergen Fisch trennt nach T7); Chipotle in Adobo = `Chipotle: in Adobo, konserviert`; „geflammt“ = `gegrillt`; Kakaopulver ungesüßt 12.4 ohne Marke, Kakaogetränkepulver gesüßt WG 15 mit Marke, unbelegt offen; Mochi-Eis: Gramm statt ml zulässig, wenn nur Gramm belegt; Dumplings = `Dumpling: Sorte` (Gattung aufnehmen); Krokette = `Krokette: Sorte`; Schellfisch ohne Teilstück = `Schellfischfilet` nur wenn belegt, sonst offen; Krustenbraten = `Schweineschulter: mit Schwarte` (Krustenbraten Synonym).
- T16 Nachträge zu S (Georg): Halal nie in Klammer (G16), `Rindergelatine: Blatt, trocken` + Merkmal halal. Syntax geht vor Registerbeispiel: `Putenbrust: Scheiben, gepökelt, geräuchert`. Obst-Sortimente → 02.7 Mischungen (nicht 02.1 Kernobst). Ungefüllte Pasta bleibt ohne Marke, also ohne Klammer; „Gran Duro“ nur Synonym. Gegartes Gemüse/Kartoffeln bleiben WG 01 (S8 gilt für Fleisch, Geflügel, Fisch); gekochte Garnelen/Krabben bleiben WG 05. Blanche = Witbier, Kaffee-Herkunft wie im Artikel – bestätigt.
- T17 (Georg): Obst-Sortiment → neue Untergruppe 02.8 Obstsortiment (02.7 ist Obstpüree; Kurator legt an). Eismeergarnele = immer `Kaltwassergarnele`, nie `Garnele Eismeer`. `Kartoffelkrokette` bleibt fester Name. Necta-Marke im Tool artikel.MARKE widerspricht T1 → Code beim Kurator.
- T18 (Georg, nach Kurator): Marken-Feld `necta_brand` am Lieferantenartikel = Artikel-Stammdaten = Beleg (T1 schließt nur den Necta-Produktnamen/Katalogtext aus). Kein eigenes Code-Typfeld für abrieb nötig; Einwortnamen reichen.

## U. Lücken aus dem S-Durchgang (14.11.2026 nachts)
### Dominique
- U1 Wurst-Snack: das Format entscheidet. Kleine Knabberstücke im Beutel/Stick zum Snacken (Pfefferbeißer 20 x 50 g, Knobies, Kabanos-Sticks, SNAKS) = 09.6 mit Marke. Landjäger einzeln und andere Wurst am Stück/Strang = 04.7 ohne Marke.
- U2 Heißgeräucherter Fisch (Stremellachs, Räucherforelle, Makrele) bleibt Fisch 05.2 ohne Marke; gegarte Weichtiere und Meeresfrüchte (Oktopus, Frutti di Mare blanchiert) bleiben WG 05. S8 gilt nur für gegartes Fleisch/Geflügel und gegarten Fisch, der nicht geräuchert ist (z. B. Schellfisch gegart).
- U3 Trimm trennt auch bei Fisch (wie S6): `Lachsfilet: Trim C, …` / `Trim D`, „ohne Bauchlappen“. ERSETZT 824 R5.
- U4 Portionsbeutel bei Gerichten trennen: `Coq au Vin: TK, 250 g pro Portion`; Großgebinde (ab ~1 kg) ohne Gewicht im Namen.
### Georg
- U5 Magerstufen: nacktes % unter 10 % bei Quark/Frischkäse/Joghurt = Absolutfett (`Magerquark: 0,1 % Fett`); ab 10 % gilt S11 (i. Tr.). Labneh = Frischkäse.
- U6 Stückgewicht aus Packungsdaten (S1) gilt für alle hergestellte Stückware nach N-G1, also auch Wurst am Strang/Stück (200 g Zwiebelmett), Käse-Einzelstücke (Mozzarella 125 g, Camembert, Harzer) und Getränke-/Milchmischflaschen. Nur wenn die Bestelleinheit eindeutig ein Stück ist; Beutel/Kartons mit Gesamtgewicht ohne Stückzahl bleiben offen.
- U7 Kochpökelware: „gegart“ entfällt (steckt im Pökeln/Kochen); `gegrillt` trennt als Verarbeitung.
- U8 Käse-Sets bleiben Sortiment 06.5 (Käse), T3 gilt nur für Sets aus verschiedenen Warengattungen.
- U9 „Delikatess“ bei Bohnen = Sortierung `fein`. „grob“ bei ganzen Pilzen → `groß`. Staudensellerie nur „geschnitten“: offen (kein üblicher Wert).
- U10 Schellack/Bienenwachs an Zitrus: Bienenwachs = nicht vegan, Schellack = nicht vegan; vegetarisch bleibt true.
- U11 Acai Berry/Pink Pitaya = Fruchtangabe (Sorte), kein Fantasiename. Süße gewürzte Obstkonserve = Rezepturware 13.2, Würzung als Sorte (wie S12).
- U12 Gegarter Aufschnitt (T5) → 13.2 (kalte Küche/Feinkost).
- U13 „klar“ trennt bei Suppen (S28): `Ochsenschwanzsuppe: klar` bleibt. Bestätigt.
- U14 Händler-Kürzel aus der Liste in 510-teil-3 (Kn., Oet., Ma., BC, Göt., Naarm.) gelten als aufgelöst; nur Kürzel außerhalb der Liste fallen unter T6. EPOS-Kürzel (DAV, CTZ, AZF): offen bis Tabelle vorliegt.
- U15 Obst ohne Zusatz geschnitten/gemischt (Obstsalat ohne Saft, TK-Fruchtmix) → 02.8; mit Saft, Zucker, Sirup → 13.2.
- U16 Patty-Alternative: imitierte Tierart steht als Sorte: `Patty-Alternative: Hähnchen-Art, Soja, TK / (Marke)`; gilt für alle Imitate mit Tierart-Bezug.
- U17 Bier: Gattung nach Stil, nicht nach Etikettwort: belgisches Weizen (Hoegaarden, Affligem White, IJwit) = `Witbier`; deutsches Weizen = `Weißbier`. Fantasiename mit Gattungswort ohne Brauerei: ganzer Produktname in Klammer `/ (Blanche de Namur)`. Lentebock = Synonym Maibock; Herfstbock = `Bock: dunkel`; IJbok = `Bock / (Brouwerij 't IJ, IJbok)`. „Extra“/„Original“ als Linie: bei Getränken keine Ausnahme von S10 (Werbewort) – außer der Artikel kennt sonst keinen anderen Namen: dann `/ (Vedett, Extra)`.
- U18 Kalb setzt tag Rind = true (S14). Käse im Namen (Grana Padano) = vegan false; vegetarisch nur false, wenn tierisches Lab belegt (Grana/Parmigiano: ja).
- U19 Herzhaft gefüllte TK-Kleinteile ≤ ~50 g = 13.7 Fingerfood; größer (Börekstangen 100–160 g) = 09.2 gefüllte Backware. Achenbach-Weckglas mit Meeresfrucht = 13.7. Delice mit Curry = Curry-Regel S4 hat Vorrang vor Achenbach-Gattung. Pralinen: Einwort ohne Bindestrich (`Kalbshaxenpraline`).
- U20 Mayonnaise mit Stilwort/fremder Rezeptur (Kewpie) = kein angenommener Fettwert. Gomasio = Gewürzsalz/Würzmittel 10 (nicht 09.6).
- U21 S26 bei zwei Aromen: das nach Menge führende bildet den Einwortnamen; zweites Aroma als Sorte.
- U22 G2 gilt nie für die Tierart (wegen halal/Schwein-Merkmalen). Fantasiename mit Anwendungswort („Pro Crema 100 kalt“) exakt in der Klammer.
- U23 Sahnekapseln (N2O) = WG 16 wie Getränkegas. Allergen-Abweichung ohne erkennbare Zutat: Prüfliste, Doppelname nicht erlaubt, Kurator prüft Produktpass.
- U24 Non-Food: Farbe vor Größenblock, µm gehört zum Größenblock; `für <Gerät>` als letzte Angabe. Bier ohne Gattung (Hanos „Gerste AAP“): Zuordnungsfehler, Prüfliste.

## V. Nachfragen zum U-Durchgang (14.11.2026 nachts)
- V0 (Georg) Joghurt: Fettangabe immer absolut (`Joghurt: griechische Art, 10 % Fett`), auch ≥ 10 %. i. Tr. nur Käse/Quark/Frischkäse ab 10 %. Schränkt U5/S11 ein.
- V1 (Georg) Flaschen: Stückgewicht/-volumen nur bei Getränken (75 R7); Saucen, Kochwein, Pflanzendrinks = Gebinde.
- V2 (Georg) Gläser/Dosen = Gebinde, außer Portionsware (G15).
- V3 (Georg) Schinken/Speck am Stück, Leberkäse in Schale/Tray: „ca.“-Gewicht oder ab 1 kg bleibt am Artikel; nur exaktes Stückgewicht < 1 kg trennt.
- V4 (Dominique) Glasur trennt: `Pangasiusfilet: TK, 20 % Glasur`. (Georg) „rund“ = Trimm, trennt (U3).
- V5 (Georg) Pulled Pork/Chicken/Eisbein = gegarte Fertigkomponente 13.1; 13.2 nur Aufschnitt in Scheiben.
- V6 (Georg) 02.8 umfasst TK-Smoothie-Portionen und Obstmischungen; einzelne geschnittene Frucht bleibt bei der Frucht (`Ananas: Stücke, TK`); Obstspieß 02.8 ohne Marke, mit Stückgewicht.
- V7 (Georg) Bier: Herkunft der Brauerei = Stilbeleg. Klammer exakt; nur wenn der Produktname bloß die Gattung ist, kein Fantasiename.
- V8 (Georg) Worcestersauce: Marke bleibt (Würzsauce, 832); allergenauslösende Zutat zusätzlich als Sorte (T7).

## W. Kürzel und Nachfragen V-Durchgang (14.11.2026 nachts)
- W1 (Dominique) Kürzel → Marke. Chefs Culinar: Kn. Knorr, BC Base Culinar, Oet. Dr. Oetker, Wib. Wiberg, Devel. Develey, Hom. Homann, SC Star Culinar, TVB The Vegetarian Butcher, Gran. Granini, GG Garden Gourmet. Handelshof (Kürzel am Ende): KN Knorr, MA Maggi, OE Dr. Oetker, LUK Lukull, DEV Develey, HENG Hengstenberg, ALP Alpro, FRI Frosta, KL Kühne. Offen: Opti., FG, v.Nah., GrnMtn, ML, CL, EFS. Nur diese Tabelle gilt als aufgelöst.
- W2 (Georg) Produktlinie bei offener Marke allein in Klammer (S9); „Klassik“ allein = Werbewort.
- W3 (Georg) Weckglas-Desserts = hergestellte Stückware, Gewicht trennt; C4 bleibt.
- W4 (Georg) NL-Weizen = Witbier. Stilzusatz nicht im Produktnamen → hinter Doppelpunkt.
- W5 (Georg) Kalter Aufschnitt am Stück: gepökelt 04.7, gegart ungepökelt 13.2.
- W6 (Georg) „%“ ohne Wort Glasur = kein Beleg; „0 % Glasur“ = `ohne Glasur`, trennt.
- W7 (Georg) Inaktiver Lieferant bleibt Markenbeleg; aktiver Beleg geht vor.
- W8 (Georg) Zustand aus der Gattung selbstverständlich (Cornflakes, Popcorn, Puddingpulver = trocken) = angenommen.
- W9 (Georg) „gegart“ bei Kochpökelware streichen.
- W10 Makkaroni-Check an Kurator: 4 Eier-Makkaroni ohne GP an 10460; Kürzel am Ende bei Handelshof im Code.
- W1a Ergänzung (laut Kurator von Dominique direkt bestätigt): Chefs Ma. = Maggi, Göt. = Göttinger, Naarm. = Naarmann. „Opti.“ nicht aufgelöst (alter Eintrag Optimahl entfernt). Handelshof HENG = Hengstenberg (nicht Henglein). artikel.MARKE wertet das letzte Wort bereits aus.
- W1b (Dominique 14.11.): Chefs Opti. = Optimahl. Ersetzt „Opti. offen“ aus W1/W1a.
- W1c (Dominique 14.11.): Handelshof FRI = Frischli (nicht Frosta, laut Kurator von Dominique bestätigt), MIL = Milram, WIB = Wiberg, HOM = Homann, KUE = Kühne. Chefs Luk. = Lukull. Offen: MAI, CUL, MERL, BRUE, EFS. „SC HT“ → `/ (Hi Taste)` (Hi Taste ist selbst die Marke). Go-Tan → `/ (Go-Tan)`, Konzern Kühne nicht in die Klammer.
- W11 (Georg) „Classic“/„Classico“ = Werbewort wie „Klassik“, außer es ist der einzige Produktname (W2).
- W12 (Georg) „sous-vide“ bei Pökelware entfällt wie „gegart“ (W9); bei ungepökelter Ware ist es Garverfahren → WG 13 (S8), kein Namenswort.
- W13 (Georg) Bier-Stilbeleg: Sitz der Brauerei aus allgemeinem Wissen zählt (feste Tatsache, keine Produktannahme); im Zweifel Prüfliste.
- W14 (Georg, Korrektur V8): Worcestersauce steht in der geschlossenen Liste „Würzmittel ohne Marke“ (832 R2) → keine Marke; Allergen-Zutat als Sorte (`Worcestersauce: Sardelle, konserviert`). V8 „Marke bleibt“ war falsch.
- W15 (Georg): `gegart` entfällt nur bei Kochpökel-Aufschnitt; gegarte gepökelte Stücke für die warme Küche (Eisbein) behalten `gegart` (sonst gleich der Rohware). Pulled Turkey → 13.1 (V5 geht vor T5). 13.2 = Aufschnitt in Scheiben und kalt am Stück (W5).
- W16 (Dominique, über Kurator): Bier, Wein, Sekt, Spirituose ohne Material = `Glasflasche` (angenommen). Softdrinks und Wasser bleiben offen. Regeltext: 91-teil-2 Liste (v5). Reihenfolge: Einzelregel 71a (genau ein GP mit belegtem Material) vor üblichem Wert.

## X. Nach Lauf X (15.11.2026, Georg)
- X1 Jede Pflichtangabe für sich: fehlen Material UND vol-%/Füllmenge, wird `Glasflasche` trotzdem angenommen, die anderen Angaben bleiben „offen“.
- X2 Cider/Obstwein = wie Wein → `Glasflasche` angenommen. Glühwein: kein üblicher Wert (1 l und 10 l kommen in Glas, Tetra Pak, Bag-in-Box), „offen“.
- X3 Gleiche Ware desselben Herstellers mit anderem Bindemittel: das Bindemittel trennt als Sorte (wie T7, Allergen/Ernährung): `Götterspeise: Waldmeister, Gelatine, trocken / (Dr. Oetker)` vs. `…, Carrageen, …`. Tierart der Gelatine nur wenn belegt (U22).
- X4 „sous-vide“ entfällt ersatzlos bei Gerichten, Cremes, Pürees; bei ungepökeltem Fleisch/Fisch → `gegart` (WG 13); bei Pökelware entfällt es (W12).
- X5 Brauereisitz unbekannt → Prüfliste (W13), bestätigt.
- X6 (Georg): Fertigmischgetränke (RTD: Spirituose + Limonade/Saft) = kein üblicher Wert für Material, offen; keine Spirituose im Sinn von 91-teil-2.

## Y. Regelfragen RF-01 bis RF-19 (15.11.2026)
### Dominique
- Y4 (RF-04) Garnitur nicht genannt = ohne Garnitur: Was nicht in der Bezeichnung steht, ist nicht drauf. Garnitur kein Pflichtfeld mehr ohne Beleg; Name ohne Garniturwort.
- Y18 (RF-18) Handelshof-Kürzel: HZ Heinz, LEI Leimer, KO Kotányi, MAI Maille, BRUE Brüggen, EF Efko, KR Krüger, MIY Miyako. Offen: HAM, DH, CUL, MERL, EFS.
- Y19 (RF-19) „10 mm“ ohne Schnittwort bei Gemüse(mischungen) = `Würfel 10 mm`, „angenommen“. ERSETZT 833-teil-2 R9 insoweit.
### Georg
- Y1 (RF-01, Dominique ohne Präferenz) Kiste + Flasche (KI/FL) bei Softdrinks, Wasser, Saft: Füllmenge bis 0,33 l und 0,75 l = `Glasflasche` angenommen (Gastro-Glas); 0,5 l, 1 l, 1,5 l aus der Kiste bleiben offen (PET-Mehrweg möglich). Einzelflasche ohne Kiste: offen.
- Y2 (RF-02) DS ist nie Dose (Hanos „doos“ = Karton); kein Materialbeleg.
- Y3 (RF-03) Gebindeeinheit „TETRAPACK“ = `Tetra Pak` belegt; „PK“/Packung belegt nichts.
- Y5 (RF-05) „nicht zum Rohverzehr geeignet / vor Verzehr durcherhitzen“ = Bratwurst `roh`.
- Y6/Y7 (RF-06/07) Käse je kg vom Affineur und ganzer Käse mit Stückgewicht + Bestelleinheit ST = `am Stück`.
- Y8 (RF-08) Büffelmozzarella ohne Formwort = `Kugel` angenommen.
- Y9 (RF-09) Fett ist bei Käse Pflichtangabe (Fettstufe trennt), kein üblicher Wert → offen (91-teil-2). 825 R11 entsprechend klarstellen.
- Y10 (RF-10) Nährwert-Fett (je 100 g) belegt den absoluten Fettwert (Quark/Frischkäse < 10 %, Joghurt, Kokosmilch, Sahne); nie für „i. Tr.“.
- Y11 (RF-11) Gebinde Dose = Zustand `konserviert` bei Lebensmitteln (nicht Getränke).
- Y12 (RF-12) Butter mit Milchsäurekulturen/„zuursel“ = `Sauerrahmbutter`; Milchsäurekonzentrat = `mildgesäuert`; nichts davon = offen. Ändert 826-teil-3 R4.
- Y13 (RF-13) Kartoffel-Kochtyp aus Sortenname nur nach fester Liste: festkochend Annabelle, Linda, Nicola, Sieglinde, Belana, Cilena; vorwiegend festkochend Agria, Gala, Laura, Marabel, Solara; mehligkochend Adretta, Bintje, Afra. Andere Sorten: offen.
- Y14 (RF-14) Krupuk: Nährwert-Fett ≥ 20 g/100 g = gebacken (09.6), ≤ 5 g = `ungebacken` (12.4), dazwischen offen.
- Y15 (RF-15) Kakaoanteil = Summe der Kakaobestandteile laut Zutatenliste (Kakaomasse, Kakaobutter, Kakaopulver).
- Y16 (RF-16) Bezeichnung geht vor widersprüchlichem Zutatenfeld; Widerspruch auf Prüfliste.
- Y17 (RF-17) Kürzel gelten nur beim Lieferanten der Tabelle; eine ausgeschriebene Marke im Artikel gilt bei jedem Lieferanten. Chefs-Kürzel (SC/BC) an fremdem Lieferanten: marke_offen, eigenes GP – bestätigt.
- Y1a (Dominique 15.11.): bestätigt Y1 – „bei PET gibt es nur 0,5 und 1 l“. Kistenflaschen 0,2/0,25/0,33/0,75 l = Glasflasche angenommen; 0,5 und 1 l offen.
- Y1b (Dominique 15.11.): PET gibt es auch in 1,5 und 2 l (Coca-Cola). Offen bleiben also 0,5 / 1 / 1,5 / 2 l; Glasflasche angenommen nur 0,2 / 0,25 / 0,33 / 0,75 l aus der Kiste.
- Y1c (Dominique 15.11., über Kurator): Coca-Cola-Marken (Coca-Cola, Fanta, Sprite) 0,5 l und 1 l aus der Kiste = PET-Flasche angenommen; andere Marken offen. Bio-Cola Einzelflasche 0,25/0,33 l = Glasflasche angenommen. Regeltext 91-teil-4 v4.

## Z. Übliche Werte für offene GPs (15.11.2026, Fragedialog Dominique)
- Z1 Getränke-Material: Saft und Wasser 0,7–0,75 l = Glasflasche; Active O2 / Iso-Sportgetränke = PET-Flasche; „MW“ im Artikel ohne PET = Glasflasche. Alles „angenommen“.
- Z2 Käseform: Halloumi = Block; Feta in Dose/Lake = Block; Camembert = ganz (Laib). Andere kleine Käse NICHT als ganzer Laib annehmen („irreführend, wenn kein Camembert“) → offen.
- Z3 Wurst: Merguez, Salsiccia = roh; Krakauer, Käsekrakauer, Currywurst = gebrüht; Bratwurst/Grillwurst ohne Angabe = gebrüht (ersetzt 91-teil-2 „gebrüht oder roh bei Brat- und Grillwurst: kein üblicher Wert“).
- Z4 Garnelen: mit Kopf, mit Schale, easy peel = roh; Cocktail-Shrimps Kaliber 100/200 und kleiner = gekocht. Geschälte größere bleiben offen.
- Z5 TK angenommen: Delta-Fingerfood, Mochi-Eis, CGC-Grothe Schiacciata.
- Z6 Kräuter getrocknet (Streudose) = gerebelt; Block Menü Fleisch = gegart; Espresso 1 kg Gastro = ganze Bohne; Kebab-Patty = gewürzt.
- Z7 Spirituosen-vol-%: fester Herstellerwert darf nachgeschlagen werden (offizielle Herstellerseite, Quelle im angabe_grund), „angenommen“. Ausnahme zu T1 nur für vol-%.
- Z8 (Georg, Dominique ohne Präferenz) Gemüse mit Maß ohne Schnittform: Staudensellerie = Scheiben; Mangold, Stielmus, Grünkohl = Streifen; „angenommen“.
- Z9 (Dominique 15.11.): Grillgemüse konserviert ohne Aufguss (Aubergine, Zucchini, Paprika, Champignon) = `in Öl`, angenommen. Kartoffel La Ratte, Roseval, Trüffelkartoffel = festkochend; Big Griller = mehligkochend. Z8 Gemüse-Schnitt: Dominique erneut ohne Präferenz → bleibt Georg-Regel, nur mit belegtem Maß (Grünkohl „geschnitten“ ohne Maß bleibt offen).
- Z10 (Dominique 15.11.): Gemüse „geschnitten“ (mit Maß, wenn belegt) ist eine vollständige Angabe, nicht offen; keine Form annehmen. ERSETZT Z8 (Staudensellerie → Scheiben, Mangold/Stielmus/Grünkohl → Streifen) und die Form-Annahme für „geschnitten 10 mm“ in 833-teil-3 R5 (Y19 gilt nur noch für bloßes „10 mm“ ohne Wort). Listen in 833-teil-2 R8 (Porree → Ringe, Kohl/Blattsalat → Streifen) bleiben.
- Z11 (Georg, nach Lauf teil-6 v3): Käseform-Wörter nach Formliste 825 R7: Halloumi/Feta „Block“ = `am Stück` (Block ist Synonym); Camembert „ganz“ = `am Stück` (ganzer Laib, 825 teil-4 R2). teil-6 entsprechend lesen. Grillkäse „Typ Halloumi“ wie Halloumi. Stielmus 7423/7424: nur wenn Artikel „Streifen“ nennt, sonst `geschnitten X mm`. Spirituose 20 ml (Flügel): Glasflasche bleibt angenommen (Regel Spirituose). Delta ohne „Fingerfood“: kein TK – richtig. Block-Menü-Patties gegart → WG 13 (S8) anwenden. Bratwurst: belegt roh (Nürnberger, Geflügel) bleibt roh, nur ohne Angabe gebrüht.
- Z12 (Dominique 15.11.): Allergene nur aus der Lieferantenangabe, nie aus dem GP-Namen ableiten (z. B. Kluth-Gemüsemischung mit Sellerie bleibt „unbekannt“). Datenlücke Kluth: keine Allergendeklaration → beim Einkauf anfordern.
- Z13 (Georg, nach Block-Menü-Lieferprogramm 2026 von Dominique): „Block Menü = gegart“ gestrichen. Beleg ist das Lieferprogramm als Herstellerunterlage (Burger, Steaks, Spieße, Geschnetzeltes roh; Hauptgerichte, gegarte Komponenten gegart). Nicht gelistet: offen.
- Z14 (Dominique 15.11.): „Angus“ = `Black Angus` (Rassenliste 822 R6), „Angus“ ins Synonymfeld.
- Z15 (Georg): Herstellerunterlage mit Legende (fehlendes TK-Symbol + Nummernmuster) belegt „frisch“. Widerspricht der Lieferanten-Artikel der Herstellerunterlage, geht der Artikel vor, Widerspruch auf Prüfliste (wie RF-16). „mit Sauce“ nie im Namen (838 R1): `Rinderschmorbraten: Sauce, gegart, TK / (Block Menü)`.
- Z16 (Dominique 15.11.): Block-Menü-Gänsekeule (GP 9357, „Gänsekeulen ca 330g“) ist gegart → WG 13, „angenommen“ (Grund: Auskunft Dominique).
- Z17 (Georg, Kurator-Vorschlag): Block-Menü-Artikelnummer 2… = TK, 1… = frisch (Legende Lieferprogramm), angenommen, auch außerhalb des Lieferprogramms. Gänsekeule 9357 damit: gegart, TK.
- Z18 (Dominique 15.11.): Für Markenartikel ohne passendes GP (Kühne Balsamicocreme, Valrhona Kuvertüre weiß 35 %, Efko/Cock Currypaste gelb, Monin-Sirupe, Wasabi-Mayonnaise) dürfen neue Marken-GPs angelegt werden (Ausnahme zu „nur an bestehende GPs“). Sorbet = TK aus der Gattung (W8).
- Z19 (Dominique 15.11.): Dubletten zusammenlegen: Rettich = Rettich weiß (führend `Rettich weiß`, schwarzer Rettich eigenes GP); Schalotte = Schalotte lang (ein GP `Schalotte`, „lang/Banane“ Synonym); Zucker = Zucker Raffinade (ein GP `Zucker: weiß, trocken`, Raffinade Synonym). (Georg) Porree/Porree ganz: zusammen, „ganz“ nur mit Schnitt-Geschwister (67 R7); Rote Bete Würfel 10 mm 15184/11304: zusammen, wenn beide roh und Allergene gleich.
- Z20 (Dominique 15.11.): Offizielle Herstellerseite/Hersteller-Datenblatt belegt JEDE Pflichtangabe (nicht nur vol-%); Händlertexte, Shops, Necta nicht. Quelle im Grund, Status belegt; Lieferanten-Artikel geht bei Widerspruch vor. Regeltext 91-teil-5 R7.
- Z21 (Dominique 15.11.): Stückgewicht bei Steaks, Schnitzeln, Medaillons ist keine Pflichtangabe mehr: steht nur, wenn belegt; ohne Gewicht gilt `Hüftsteak: frisch` als vollständig (nicht offen). Ändert 822 R8 und 91-teil-2 („Stückgewicht bei Fleisch und Fisch“).
- Z22 (Dominique 15.11.): Kein üblicher Wert für Getränke 0,5/1 l außerhalb Coca-Cola-Marken (offen, Herstellerrecherche R7); kein üblicher Zustand für Gerichte von Frischelieferanten („Bergischländer liefert auch TK“) → offen; Käse-Fettwert bleibt Pflicht, Herstellerrecherche/Datenblatt (Armel Laas).
- Z23 (Dominique 15.11.): Z21 gilt NUR für Steaks, Schnitzel, Medaillons – nicht für Geflügelbrust (Ente, Maishähnchen), Würste, Patties, Frikadellen (dort Gewicht weiter Pflicht/offen).

## AA. Tranchen neue GPs (15.11.2026)
### Dominique
- AA1 Branntweinessig und Tafelessig sind zwei Waren.
- AA2 Balsamico: Alter trennt (`Aceto Balsamico di Modena: 8 Jahre / (Marke)`, Riserva ebenso).
- AA3 Eigene Sorten: Cannellini (eigene Bohne, nicht `Bohnen weiß`); Bulgur hell/dunkel; Polenta bianca/rossa.
- AA4 Frittieröl ohne Konsistenz = flüssig, Frittierfett ohne Konsistenz = fest, angenommen. ERSETZT 830-teil-2 R9 („Frittierfett ohne Konsistenz offen“).
- AA5 Delta-Einheiten/Chefs ohne „TK“: Dominique kann es nicht sicher sagen → KEIN Merkmal. Diese LAs nur nach G2 (genau ein GP der Ware mit belegtem Zustand → angenommen), sonst unverknüpft/Prüfliste.
### Georg
- AA6 Kräuter-/Estragonessig: Basisessig in der Zutatenliste zählt als genannt (wie S26 Basisöl) → `Weißweinessig: Estragon`.
- AA7 Ganze Körner: `Hafer: ganz, trocken`, `Roggen: ganz, trocken`, `Weizen: ganz, trocken`, `Emmer: ganz, trocken`, `Freekeh: trocken`, `Kamut: ganz, trocken` (Synonym Khorasan-Weizen).
- AA8 Lingots = `Bohnen weiß` (Synonym); Chana Dal = `Kichererbsen: geschält, halbiert, trocken` (Synonym Chana Dal).
- AA9 Öl ohne Güte neben genau einem GP mit belegter Güte: zusammenführen nach G2, wenn die Artikel des Bestands-GP keine andere Güte nennen und Allergene gleich.
- AA10 Balsam-Apfelessig = eigene Ware `Apfel-Balsamessig` (kein Aceto Balsamico).
- AA11 (Dominique 15.11.): Kürzel Chefs Bürg. = Bürger, BonP. = Bon Pastaio, Feldmü. = Amberger Feldmühle; Handelshof RUF = Ruf. Gelatine Silber und Gold trennen (`Gelatine: Blatt, Silber, trocken`).
- AA12 (Georg): Pasta-Liste 835-3 um Spaghettini, Bavette (Pasta; nicht das Fleisch-Teilstück), Tortiglioni, Tagliolini, Paccheri erweitern. Gefüllte Pasta: `Ravioli: Ricotta, Spinat, frisch / (Marke)` bestätigt. Rezepturware ohne belegte Marke: GP mit marke_offen (52 R4). Marzipanrohmasse und Fondant: Rezepturware mit Marke (12.4). Natron, Hirschhornsalz: Einzelstoff ohne Marke. Frischhefe im Block: `Hefe: Block, frisch` (Würfel 42 g: S27). Halbvollkorn trennt als Sorte. Pasta aus Hülsenfrüchten: Rohstoff als Sorte (`Fusilli: Edamame, trocken`). Glasnudeln: Rohstoff (Mungbohne, Süßkartoffel) trennt nur wenn belegt, ohne Beleg vollständig ohne Rohstoff. Kakao gesüßt/ungesüßt ohne Beleg: offen.
- AA13 (Georg, Korrektur): Gefüllte Pasta bleibt nach T4/G11/N-G4/835 R10: `Ravioli Ricotta-Spinat: frisch / (Marke)` – meine Bestätigung in AA12 war falsch. Pasta aus Hülsenfrüchten: zurück zur Regelklärung 14.11. (835-teil-3 R6, Rohstoff hinten: `Fusilli: trocken, Edamame`), AA12-Teil dazu zurückgenommen, um Bestand nicht umzubenennen.
- AA14 (Dominique 15.11.): Speiseöl im Großgebinde ohne Güte: KEIN üblicher Wert „raffiniert“ → offen (Sonnenblumenöl 7191 bleibt).
- AA15 (Dominique 15.11.): Kürzel Hilc. = Hilcona, KOT = Kotányi, BAR = Barilla, Tressini = Tressini, Caterl. = Caterline, DC = Debic, DIA = Diamant, OST = Osterland (Lieferant je Kurator-Fund).
- AA16 (Georg): „trocken aus der Gattung“ (W8) gilt auch bei Delta/Chefs (92 R9 betrifft nur frisch/TK). Rollfondant eigener Name `Rollfondant`, Farbe als Sorte wenn belegt (`Rollfondant: weiß`). Gleichnamige marke_offen-GPs: ein GP je Name, alle LAs dran, Marke später klären (Prüfliste). Gefüllte Pasta: Stückgewicht ist Format, kein Merkmal (835-3 R3 vor G1). Gelatine `Gelatine: Blatt, Gold, trocken` ok. Glasnudel aus mehreren Stärken: Rohstoffe hinten, Hülsenfrüchte im Plural (`Glasnudel: trocken, Erbsen, Mungobohnen`). Gefüllte Pasta mit Größenwort: `Mini-` als Vorsilbe (`Mini-Tortellini Ricotta-Spinat: frisch / (Marke)`), Farbe als erste Angabe (`Ravioli Hummer: schwarz, frisch`). Marzipanrohmasse 10507 → 12.4. Pottasche: Einzelstoff ohne Marke (12.4) wie Natron.

## AB – Allergen-Konflikte (Kurator-Fragen 15.11.2026)
### Dominique 15.11.
- AB1 **Kein Allergen und keine allergenauslösende Zutat im Namen** („das Allergen in die Namen kommen machen wir nicht!“). ERSETZT 837 R13 (`Worcestersauce: Sardelle`), 95 R8 (Senfsaat/Sulfit/Sardelle als Sorte), 838-teil-3 R8 (`Coleslaw: Sahne`), 838-teil-2 R8 Rückfall „Hauptzutat als Sorte“, 838-teil-4 Beispiel `Kimchi: Sardelle`.
- AB2 Ausnahme: Teigart `mit Ei` bei Pasta bleibt (Eierteigware ist Warenart, kein Allergen-Hinweis).
- AB3 Gleiche Ware ohne Marke, andere Allergene durch einen Zusatz (Essig mit Sulfit, Kartoffel mit E223, Backpulver mit Weizen, Gurken mit Senfsaat): nie zusammen, kein neuer Name → Prüfliste.
- AB4 Wurst gleicher Gattung, andere Gewürzrezeptur (Senf/Sellerie), ohne Marke → Prüfliste.
- AB5 Markenartikel: alte Artikelnummer mit altem Zutatenstand, neue Nummer derselben Ware aktiv → sofort stilllegen (Ausnahme von 91 R6 „erst nach Freigabe“).
- AB6 Lieferanten mit wiederkehrend falschen Allergendaten (Broscheit, Frischeteam, Ahnert, EPOS): normal behandeln, Konflikte nur Prüfliste. Kein „nur positiv“.
### Georg
- AB7 Allergen-Riegel gilt bei jeder Verknüpfung, auch Massen-Umhängen.
- AB8 (Dominique 15.11.): Bestands-GPs mit Allergen-Zutat als Sorte (z. B. `Worcestersauce: Sardelle, konserviert` neben `Worcestersauce: konserviert`) behalten ihren Namen vorerst, Prüfliste. Umbenannt wird erst, wenn Marke oder Fantasiename belegt trennt. Nur für Bestand, neue GPs nie mit Allergen im Namen.
- AB9 (Dominique 15.11.): Trockenobst `geschwefelt`/`ungeschwefelt` bleibt im Namen (Handelswort, 834 R6 gilt weiter).
- AB10 (Dominique 15.11.): Dressing als Salatart bleibt im Namen (`Kartoffelsalat: Mayonnaise`, Sahne/Joghurt, 838-teil-3 R7). Auch `Krautsalat: Sahne` / `Coleslaw: Sahne` ist erlaubt, wenn Sahne das Dressing ist (Dominique in Kurator-Session bestätigt). Verboten bleibt eine Zutat als Sorte, die nicht Dressing/Warenart ist und nur den Allergen-Unterschied macht (Sardelle, Senfsaat, Sulfit, Weizen).
### Georg
- AB11 Endzustand ohne Trennmerkmal (folgt aus AB3 „Kurator legt nichts Neues an“): Der Artikel mit abweichendem Allergen bleibt unverknüpft auf der Prüfliste, es wird KEIN zweites GP gleichen Namens angelegt. Bestehen schon zwei GPs: beide bleiben (AB8). Erst ein belegtes Trennmerkmal (Marke, Fantasiename) erlaubt ein neues GP. Texte mit „zwei GPs gleichen Namens“ werden angepasst.
- AB12 Bestand mit Hauptzutat als Sorte (`Coleslaw: Möhre` 8996 neben 14018): wie AB8, Name bleibt vorerst, Prüfliste.

## AC – Mehrwertsteuer-Klasse (16.11.2026)
- AC1 (Dominique 16.11., über Kurator): Steuerklasse regulär/ermäßigt/ohne statt Zahl; Satz in Einstellungen → Kalkulation; GP belegt vor, LA kann abweichen, Necta-Zahl nur Abgleich.
- AC2 (Georg, nach UStG Anlage 2, geprüft gesetze-im-internet.de): ermäßigt WG 01–14 außer Hummer/Langusten/Austern/Schnecken/Kaviar, Alkohol, Saft/Nektar/Smoothie, reine Zusatz-Chemikalien; ermäßigt trotz Getränk: Milch(-erzeugnisse), Milchmischgetränk ≥ 75 %, Kaffee/Tee als Ware, Speiseessig, Sirup/Getränkepulver; regulär: Wasser in Fertigpackung, Pflanzendrinks (Stand 2026 19 %), Kokoswasser, Eistee/RTD-Kaffee < 75 % Milch. „ohne“ nie vorbelegt. Abweichung Necta → Prüfliste. → regelwerk-gp-17-mwst-klasse v1.
- AC3 (Georg, nach Necta-Abgleich, Wortlaut Anlage 2 geprüft): regulär auch Süßkartoffel/Maniok/Yams/Taro roh (0714, nur Topinambur in Nr. 10), Eiklar (3502), Algen (Nr. 22 nimmt aus), Kakaobohnen/-nibs/-masse/-butter (1801–1804), Agar/JBK/Guar/Gummi arabicum/Xanthan/Gellan, Lecithin, Enzyme, Farbe, Glitzer, Lavendel/Süßholz (1211), Orangenblüten-/Rosenwasser, Verjus, Mirin mit Alkohol. Ermäßigt: Pektin, Gelatine, Kakaopulver/Schokolade/Kuvertüre, Vollei/Eigelb, Süßkartoffel zubereitet, Kaviar-Ersatz (KORREKTUR zu AC2: nur echter Kaviar regulär), Sirup, Nitritpökelsalz (Speisesalz Nr. 39). Rechnung entscheidet: Raucharoma, Backaromen, Pro Espuma/Texturas, Mirin-Würzmittel. Ausländische Sätze ignorieren. → 17 v2 (3903), 17-teil-2 v1 (3100).
- AC4 (Georg, Restliste 71): regulär Hummerkarkasse, Natron/Hirschhornsalz/Pottasche/Zitronensäure, Tonkabohne, Holunderblüte getr., Maca. Ermäßigt Hefe, Maltodextrin/Glukose/Dextrose (Nr. 29; Korrektur zur Kurator-Annahme), Dinkel, Rote-Bete-Granulat, Pfeilwurzstärke, Meersalz farbig, Waldmeistersirup. Rechnung (deutscher Lieferant 19 % → regulär): Zitronengras frisch, Sahne-Alternative Soja/Hafer, Aromen (Edna). Steht Ware in R1/R2, gilt Regel gegen Rechnung, LA Prüfliste. → 17-teil-2 v2 (3861).

## AD – Nährwerte auf Ausbeute, Medium (17.11.2026)
- AD1 (Dominique 17.11., über Kurator): Nährwerte je 100 g auf Ausbeute; Medium zählt nur anteilig; Kosten voll.
- AD2 (Dominique 17.11.): Frittieren über Garverlust an der Medium-Zeile (Rest = aufgenommen).
- AD3 (Dominique 17.11.): Wasseraufnahme (Pasta, Reis, Hülsenfrüchte) NICHT über Gewichtszunahme/Derivat am Artikel („macht keinen Sinn, ist eigentlich Wasser“), sondern über das Kochwasser als Medium; KI schlägt den Garverlust vor (Quelle ki, violett, überschreibbar). Salz im Kochwasser = gleicher Prozentsatz wie Wasser.
- AD4 (Georg): Medium ohne Vorschlag/Angabe = 100 % verworfen. Fond: Teil des Produkts = normale Zeile mit Einkochverlust, weggegossen = Medium, teils = Zeile teilen.
→ regelwerk-basisrezepte-6a-naehrwerte-ausbeute-medium v2 (3700, Entwurf inaktiv; Aktivieren Dominique).

## AE – Kürzel-Korrektur, gp_key (20.11.2026)
- AE1 (Dominique 20.11.): AA15 korrigiert. Handelshof OST (am Ende) = Ostmann (Gewürze, Beleg „BASILIKUM GEREBELT OST“); DC: Handelshof = Duni, Chefs Culinar (vorn) = Dinner Champion (Beleg „DC Deckel für Beilagenschale“). Debic und Osterland sind keine Kürzel (ausgeschrieben). → 510-teil-6 v4 (3917).
- AE2 (Georg, Auftrag Dominique an Kurator/Georg, PR #887): unvollständiger gp_key (alle Merkmal-Slots leer) bekommt genau ein unterscheidendes Merkmal; neuer Schlüssel beginnt mit altem; alter = Alias, Mehrdeutigkeit → GP-Name; vollständige unverändert; Kollision → nichts schreiben, Prüfliste. → regelwerk-gp-gp-key-unvollstaendiger-schluessel v1 (2644, Entwurf inaktiv).
- AE3 (Georg): 828 R1 um Satz „Außerhalb WG 15 trennt die Pflichtangabe nicht (Ausnahme ab Deploy: gp_key-Dossier)“ ergänzt → 828 v5 (4000, aktiv; Satz gilt ab Deploy). gp_key-Dossier verweist auf 828 → v2 (2877, inaktiv).

- **AE4 (20.11.2026):** Bestandsprüfung nach Deploy (Kurator, lesend): 6× „/ (Debic)“, alle echte Debic-Ware; „/ (Osterland)“ 0×. Aus DC-/OST-Kürzeln nichts falsch entstanden, keine Korrektur.
