# Offene Punkte aus den Entwürfen (für Rückfrage an Dominique bzw. Prüfung gegen Code)

## Basisrezepte §16–§18 (4 Dateien, je < 3.800 Zeichen)
Im Entwurf aufgelöst, zu bestätigen:
1. R10 gegen R19: Abweichung vom Typ-Standard setzt den Geschmacks-Marker immer (`Kompott: Dattel (würzig)`), sonst Schwester-Regel.
2. R4 gegen R5: „eine Kategorie = ein Typ“, Ausnahme nur Eigennamen-Typen.
3. R4 gegen R10: `Klassisch` ist Bezeichnung bei Eigennamen-Typen (`Hollandaise: Klassisch`) und zugleich Versions-Marker. Vorschlag: `(Klassisch)` als Klammer bei Eigennamen-Typen verbieten; `Hollandaise: Klassisch (Grund)` zulassen.
4. Feldwert „teilfertig“ (so im Entwurf) gegen „halbfertig“: gegen Code prüfen (production_depth).
Lücken:
- Tabelle Kategorie → Typ fehlt (R5). Vollständiges Typ-Vokabular lag nicht vor (Vinaigrette, Sud, Mousse, Saft, Wasser?). `Crème` mit Akzent.
- Startlisten (unbestätigt): süß/herzhaft je Typ, tierisch/pflanzlich/gemischt, Eigennamen.
- Diät-Marker: tierische Zutat in pflanzlichem Typ (`Pesto: Beef Jerky`) ohne Marker-Wort; „gemischt“.
- Klammern Farbe/Bindung/Technik/Zustand: ohne Schwester erlaubt? Wertliste Technik/Basis fehlt. Klammer-Form (Komma in einer Klammer, `(Zukauf)` eigene letzte Klammer) gegen Parser prüfen.
- Altklammer `(FF, Konserve)`: was wird aus „Konserve“?
- R2: „Fertigzutat“ nicht definiert (Butter, Sahne, Essig, Sojasauce, Brühpulver?) → sonst fast alles teilfertig. Liste nötig.
- R7: „gleiche Zutaten“ (mit Mengen? Toleranz?). R8: Status review/archived.
- R16: Standard-Zutaten-Liste von Dominique fehlt; bis dahin Prüfliste (Vorschlag).
- R17: Kochmedien bis zur Code-Freigabe. R18: `Abrieb` oder `Zeste`. R20: Mischfälle warm/kalt.
- Vorschlag `Saft`/`Wasser` statt `Fond` für kalt Gewonnenes: nur als Vorschlag im Entwurf.

## Gemüse/Obst/Trockenware §8.33–§8.36 (4 Dateien)
- 833: Rohe ganze Kartoffel ohne Kochtyp-Beleg bleibt ohne Kochtyp (P2 A) – bestätigen. `ganz` Pflicht oder erlaubt (Abgleich Dossier 67). Zwei ungleiche Maße (`Würfel 15x20 mm`) nicht entschieden (Vorschlag Spanne `15-20 mm`). Größenwörter: abschließende Liste? Gemüse-Namensliste doppelt mit Dossier 62 → abgleichen.
- 834: Püree-Reihenfolge `TK, 85 % Frucht, gezuckert`. Püree ohne Zuckerangabe. Kressen-Handelsnamen → Pflanze (Zuordnung fehlt). Sprossen Einzahl/Mehrzahl. Kresse im Tray (P8 gegen P10). Amtliche Namen 10.1/03.1.
- 835: `Vollkorn` bei Reis hinten. Hülsenfrucht/Frischgemüse-Grenzfälle, Farbnamen (`Linsen rot`?). Gefüllte Pasta: gleiche Füllung in anderer Reihenfolge = Dublette (Vorschlag: gleiche Marke + gleiche Füllteile = ein GP). Übliche Mehltype unbelegt.
- 836: Kürzel SG, BB ungeprüft (nur FF gelistet). Laibgewicht nicht belegt. Salz-Einordnung. Nusspaste: Konservierungsart? gezuckert = Rezepturware? Macis/Muskatblüte. Nüsse: Form Pflicht (Kurator 8) gegen `Erdnuss: geröstet, gesalzen, trocken`; `ungesalzen`. Beispielmarken Hilcona, Ültje sind erfunden-realistisch.

## Getränke/Öl/Convenience §8.28–§8.32 (5 Dateien; 828 und 832 nur ~10 Zeichen unter Limit)
- G6: Fragetext sagte „Hanos Selektie fällt raus“, Dominique hat im Dialog aber alle vier gewählt → zählt als Marke (Register gilt).
- 828/829: Kochgetränk – woran erkennt der Lauf Kochware vs. Marken-GP (Vorschlag: nur ausdrückliche Kochware + bestehende Sammel-GPs). vol-% bei Kochwein (Vorschlag: Pflicht nur Koch-Spirituosen). Vergällte Kochware: Namensform fehlt. Bier ohne Gattung/Fantasiename: `Warsteiner: alkoholfrei, 0,33 l`. „Bockbier“ als Synonym von Bock ergänzen. Saft-Farbe Position (`Traubensaft rot`). Jahrgangsware Position. Kaffee/Tee: Zustand `trocken`, kein Gebinde (abgeleitet); Linien (Nescafé Classic/Gold). `Grenadinesirup` zusammengeschrieben. Capri / Capri-Sun.
- 830: Olivenöl ohne Güte – üblicher Wert? `nativ` vs `kaltgepresst` ein Leitwort? Frittierfett ohne Konsistenz. Untergruppe Schmalz/feste Fette (Nummer/Name). Crema: `Balsamicocreme: konserviert / (Ponti)`, Untergruppe WG 10. Aromatisierte Öle ohne Marke.
- 831/832: Garnitur nicht belegt (üblicher Wert?). Reihenfolge Beläge/Zutaten (Vorschlag: nach Anteil, bei Gleichstand alphabetisch; Dublettenrisiko). Mini Milk Beispiel (Sorte angenommen). Weckglas-Beispiele (Marke/Zustand gewählt). C7 Untergruppe in WG 10. C9: Standardmischungen als Einwort-Name MIT Marke. C10: Erkennung „tischfertig gewürzt“ + Unterscheidungswort. C6-Beispiel ersetzt (Erbsensuppe/Unox erfunden-realistisch). C8 als geschlossene Liste.

## Fleisch/Fisch/Molkerei/Ersatz §8.21–§8.27 (9 Dateien; neu: 823-teil-2, 826-teil-2 → Verweise anderer Dossiers auf Herkunft/Dry Aged/Marinade/paniert bzw. Eier/Zubereitungen auf Teil 2)
Widersprüche: (1) „geschnitten“ (Syntax-Beispiel Lachs) gegen ein Wort `Scheiben` (F10/G13) → Wortliste 93 entscheidet; in 824 ggf. 3 Namen anpassen. (2) F10 Maß-Pflicht: gilt sie auch für Aufschnitt-Scheiben? (Entwurf: nein, nur Gulasch/Geschnetzeltes/Würfel/Streifen.) (3) „kein Doppelzustand“ vs TK+Behandlung (TK als einzige Ausnahme). (4) M4 Butter `N % Fett` vs M14 (Fett bei Butter keine Pflicht).
Annahmen: führende Teilstück-Namen (Semerrolle, Roastbeef, Nierenzapfen, Lammkrone, Schweinerücken, Hähnchenkeule, Bürgermeisterstück, Schaufelstück); Rotbarsch führt; Rasse hinter Teilstück (`Entenbrust Barbarie`), `Mais-` vorn; `Dry Aged 28 Tage` vor Zustand; belegter Geschmack ersetzt „mariniert“; `heißgeräuchert, geräuchert` doppelt; gebeizt → nur Zustand gepökelt; Reifestufe Käse als erste Angabe; Buttersorte hinter Zustand; Burrata Gramm statt Größenform; Flüssigei immer `pasteurisiert`; H-Milch Synonym; `(Vegan)` entfällt bei Tofu/Pflanzendrinks.
Lücken: Butterschmalz/Ghee Zustand; Tierart-Vorsilbe Pflicht? (`Roastbeef` vs `Rinderroastbeef`); Wurst = Schwein → `Bratwurst` oder `Schweinebratwurst`; Marke bei Schinken/Speck; „am Stück“ bei Teilstücken; Ochsenschwanz; „ca.“ bei Gewichten; paniert roh/vorgebraten schreiben?; Hack ohne Würz-Hinweis; Kaltwassergarnele Wortform; roh/gekocht unbelegt; Position `Rohmilch`; Form-Pflicht bei streichfähigem Käse; Fett i. Tr. Pflicht bei Käse ohne Angabe?; übliche Werte Fett/Buttersorte/Eiergröße; Fett bei Zubereitungen; Name veganer Burger; Kürzel SFF. Erfundene Beispielmarken: Meica, Wiesenhof, Zott, Ehrmann, Meggle.

## Querschnitt §5.1, §5.2, §6.2, §6.7, §7.5, §9.1–§9.4, §3.16 (12 Dateien; geteilt: 51-teil-2 Nein-Liste, 316-teil-2 Untergruppen)
Kollisionen (Einzelantwort angewendet): „flüssig“ bleibt bei Fonds/Brühen/Saucen (C3), entfällt bei Essig/Öl/Eiprodukten, Pflicht bei Honig – für Öl bestätigen. G3-Startregel vs F8/C9: Listenzeile geht vor. „geschnitten → Scheiben“ nur für Wurst-/Käse-Aufschnitt; gilt `Scheiben` auch für Räucherfisch? Würfel eine Kantenlänge nur Gemüse (Fleisch `20x20 mm`?). gerieben/gehobelt: Feld klären. §9.1: nicht auf Liste → ohne Angabe + offen (nicht Prüfliste).
Lücken: Obazda/Dips nach WG 13 (M6 entschied nur Marke) – bleiben Fruchtjoghurt/Kräuterquark/Sour Cream in WG 06? Kalte Würzsaucen Untergruppe (Vorschlag 10.2). Lagerung nicht ermittelbar (Vorschlag Prüfliste). Brot ungekühlt = `frisch` (bestätigen). Übergang bis Code-Freigabe (MSC/ASC, Herkunft, neue Untergruppen). Doppelnamen-Ausnahmeliste leer. Parmesan nur Suchsynonym? §9.1 Regel 4 „unbelegter Wert wird aus dem Namen entfernt“ (verallgemeinert aus P2/M1) – bestätigen. Wurst ohne Marke: auch Schinken/Speck? Erfundene Beispielmarken: Vossko, Ültje, Develey, Harry, Dr. Oetker, Mövenpick, Hilcona, Wewalka, Wiltmann, Boiron, Oatly; `Croissant … / (Edna)` widerspricht T7 → prüfen.

## Aus der Bestandsänderung 13.11. abends – Block Strukturbaum/Querverweise (9 Dossiers geändert)
- Zurückzuprüfen (Kurator/Code): §15 YAML-Beispielwerte jetzt mit Umlaut (`01 Gemüse & Blattsalat`, `Gemüse`); §17 Spalten-Etikett „Nährwerte“ (Feld `naehrwerte` unverändert). Falls Vault/Necta wörtlich ae führen → zurück.
- Nicht erledigt: Prüfbericht 2c Nr. 14 (`derivat_anteil_pct` vs. v3.9.0-Felder) in `regelwerk-gp-17-necta-export-mapping--derivat-gp-felder-vault-only-nicht-in-necta`.
- Offen fachlich: Kapern Singular/Plural; §11.1 Trigger-Liste (Sardellenfilet, Kapern, Olive) vs. §8.20; Antipasti in Öl (WG 01 oder Rezepturware WG 13?); Strukturbaum ohne Untergruppen-Nummern für WG 03, 05–12, 14, 15 (Heimat-Tabelle nennt 03.1, 06.6, 07.2, 09.5, 09.6, 10.1, 10.2, 10.6, 10.7, 12.1, 12.2); §3.13 Untergruppen heißen „(fertig)“; §17 `warengruppe` „01-15“ (WG 16 fehlt), `marke` „nur als Ausnahme nach §5“.

## Korrektur 13.11. abends: Sammelware bleibt Plural
Nüsse & Kerne und Beeren standen in den Entwürfen 836, 834, 51 fälschlich in der Einzahl. Es gilt weiter §6.1 (Entscheid 29.05.2026): Eier, Hülsenfrüchte, Nüsse & Kerne, Beeren Plural. Korrigiert und neu geschrieben: 836 v2, 834 v2, 51 v2, 51-teil-2 v2, 1820-v380-teil-2 v4, 12-anti-patterns-v380-teil-2 v2. Helfer Marke, Benennung, Mengen, §19 informiert. Im Bestand steht `Erdnuss` 11-mal in der Einzahl → der Lauf muss das umstellen.

## Block Anti-Patterns/Merksätze (5 Dossiers, davon 1 neu: 12-anti-patterns-v380-teil-2)
- Offen: Derivat-Muster `Zitrone: Saft, frisch` vs. `<Frucht>: frisch, Saft` (Matcher-Regel, Kurator). §13 `zweck` nennt „vier Schritte“.
- Angenommen, nicht belegt: `(A1)`, `(Happy Day)`, Zustand `konserviert` bei Steaksauce.
- §12 und §20 sind voll; weitere Zeilen brauchen Teil 3. Weggelassen: Tabasco-Zeile, Sojasauce mit Marke, WG-Zeile Rosmarin.

## Block §19 Beispiele (6 Dossiers neu geschrieben)
- Ohne Beispiel, weil Schreibweise ungeklärt: WG 01 Blattsalat/Spinat („geputzt“, „gehackt“ nicht in Wortliste), Tomate, Pilze, Trüffel; WG 02 frische/TK-Beeren, Apfel mit Sorte, Zitrus; WG 03 TK-Kräuter; WG 04 Kalb, gemischtes Hack, Form „Portion“; WG 05 Muscheln, Tintenfisch, Kaviar; WG 06 Crème fraîche, Mascarpone, Margarine, Portionsware; WG 07 Linsen (Farbe), Couscous, Bulgur; WG 08 Gnocchi; WG 09 Kuvertüre, Tortenboden, Salzgebäck; WG 10 Würzmischungen, Senf, Zimt, Vanille; WG 11 Trüffelöl, Sortenöl, Schmalz; WG 12 Gelatine, Stärke, Paniermehl, Nusspaste; WG 13 Gratin, Dessertkomponenten, Deko; WG 14 veganer Burger, Tempeh; WG 15 generisches Wasser, Wein mit Herkunft.
- Wörter außerhalb der Wortliste §9.3: `Hälften` (Pfirsich, §8.20), `gehackt` (Walnüsse, §8.36) → Wortliste ergänzen.
- WG nicht entschieden: Fruchtjoghurt (jetzt WG 06), Gemüse-/Salatmischungen, Pudding, Dessert im Glas (WG 13), Nusspaste.
- Klammern `(Land)`/`(MSC)` stehen als Beispiele drin, gelten aber erst ab Code-Freigabe.
- WG 16: `Kassenrolle: Thermo, 80 mm` → `8 cm` (wegen §6.5).

## Block Grammatur/Toleranzen/Warengruppen-Detail (9 Dossiers geändert)
- P1-Abbildung in 820 wörtlich aus dem Entscheid: „in Balsamico“/„süß-sauer“ → `in Essig`, „in Saft“ → `im eigenen Saft`; ausgenommen Sauerkraut, Gewürzgurke, Mixed Pickles.
- 820 „nicht belegt“: statt `needs_review`/`konservierungsart_pflicht` jetzt ohne Angabe + „offen“ (Code prüfen).
- 78-teil-2 führt die 25 Detail-Slugs ohne Präfix (Platz).
- WG-Grenze in 813-814/815-816 umgedreht: natur gegart bleibt Rohwaren-WG, paniert → WG 13 mit Marke.
- Offen fachlich: Formwort `Portion` bei Fleisch/Fisch; Kaliber-Zahl bei Obst/Gemüse; Zuschnitt-Toleranz ±0,5 mm (§7.3) vs. Lieferantenspanne; Fisch-Synonympaare (Anchovis/Sardellenfilet, Hamachi, Frutti di Mare) ohne führenden Namen; Kuvertüre: wo steht „dunkel“/„blond“; Kapern/Oliven Singular; `natur` zugleich Streichwort (67) und Konservierungsart (820/835); Parmaschinken „14 Monate“; Basisrezepte §3 nennt `Fruchtpüree X: TK` (gegen P5).
- Code-Bedarf: `gp.8.4.garnelen` (nacktes Kaliber), `gp.7.1.gebinde` (Beutel, Kanister in WG 15), `gp.8.12.kartoffel` (Kochtyp nur rohe ganze Ware), `gp.8.1.fett` (`N % Fett` hinter Zustand, keine Klassen).
- `Pfirsich: Hälften` → `halbiert` (Wortliste); §19 nutzt noch `Hälften` → angleichen.

## Block Marke (9 Dossiers geändert; 510 Teil 1–4 und 819 je zwei Versionssprünge)
- Einzige Abweichung von „Marke nie im Namen“: Getränke-Markenprodukt ohne Gattung (`Coca-Cola: Dose 0,33 l`, aus 828 Regel 2).
- Zu bestätigen (Dominique): Kräuterbutter heißt `Kräuterbutter: frisch / (Meggle)` (826-teil-2) statt `Butter: Kräuter` (§6.6 alt); `Knoblauchöl` nach 830.
- Offen: `HANOS` im Artikel = `Hanos Selektie`?; Kürzel `HENG.`, `OE` (Handelshof) unbekannt → `marke_offen` + Prüfliste; Käse ohne belegte Sorte (`Käse: Chili, Scheiben …`); `Baguette: Knoblauch …` ohne Marke nur als `marke_offen`; „Marken-Merge-Entscheide aus §7.4a bleiben gültig“ nach M2 noch richtig?; Kluth: Marke (Nüsse) und Lieferant Frischeteam Kluth (Mischungen).
- Code-Bedarf: Reihenfolge der Markenquelle (52: Kurzname des Hersteller-Lieferanten vor Kürzel; Tool `artikel.MARKE`: Kürzel zuerst) → Code oder 52 anpassen; Feld `rezepturware`-Vorbelegung nach WG (WG 06, 15 = false) widerspricht Gattungsliste.

## Block Benennung/Vokabular (10 Dossiers geändert, 1 neu: 6-…-v380-teil-3)
- Wortliste 93 lokal ergänzt (noch zu schreiben): geraspelt, gehackt, püriert, filetiert, geschnitten (Brot, Räucherfisch), Mittelstück – standen im alten §4-Vokabular bzw. in neuen Beispielen.
- Zu bestätigen: §6.3 Fremdwörter umgeschrieben (keine Übersetzung in Klammern; `Concassée`, `Mirepoix` → Prüfliste); Brunoise ohne Maß.
- Offen: Dosierungs-Zeile `20 g pro 1 l` in §6-Feldtabelle; Satz „Doppelpunkt trennt Name Untergruppe …“ vs. „kein Untergruppen-Präfix“; Zusatz-Vokabular koscher/Demeter/Bioland/Naturland/Sashimi-Qualität (94 regelt sie nicht); `Walnüsse`/`Walnusskerne` zwei Namen; Erbse/Bohne frisch oder TK: Hülsenfrucht oder Frischgemüse.
- `65-non-food-…` meldet `created_via: kurator` (Dossier des Kurators, jetzt v4).

## Block Basisrezepte + VK (10 Dossiers geändert)
- VK §1–§1.2: Zeile Gefäß/Darreichung ergänzt (v5); dafür ein doppelter Satz im Grundprinzip gestrichen. Aliase unverändert.
- §1.5a neu: nur `(Zukauf)`. Titel trägt noch „FF/HF“; Aliase `ff_hf_marker_rezeptname`, `basis_form_pulver_konserve` prüfen.
- Offen fachlich: Hauptgruppe der 11 neuen Typen (Fleisch, Fisch, Geflügel, Gemüse, Füllung, Gewürzmischung, Buttermischung, Kuchen, Gebäck, Pasta, Topping) + Tabelle Kategorie → Typ; Modifikator-Slot leer; wohin die Basis-Form (Pulver, Konserve); `(Klassisch)` doppelt belegt; Klammern ohne Schwester; Diät-Startliste; §1.9 Splits.
- Nicht angefasst, widersprüchlich: `regelwerk-gp-112-derivate-art-ausbeute-v390` („1 Stück“ an Derivat-Zeile) gegen R18; Basisrezepte §11a/§11b gegen GP v3.9.0; Basisrezepte §3 (`Fruchtpüree X: TK`).
- Code (Kurator): `ai_normalize_recipe_name`/`lookup_recipe_typ` gibt es nicht mehr (Quelle: Regel `basisrezept.1.2.typ`); 11 neue Typen + Streichen `Sous-Vide`/`Garmethode` in die Regel; Typ `Matte` fehlt im Dossier; `(vegan)`-Abgleich; Herkunftsfeld/Originalname; Dublettenschlüssel; Feld `teilfertig`/`fertigungstiefe` vs. `production_depth`; Katalog-Kürzel VK ≠ Basisrezepte.

## Fragen an Dominique aus dem Lückenlauf 14.11. (gesammelt, noch nicht gestellt)
Block Gemüse/Obst/Getreide/Teigwaren (Empfehlung zuerst):
1. Gnocchi, Spätzle, Knöpfle, Schupfnudeln: ohne Marke (wie Pasta) | mit Marke (geformt).
2. Getrocknete Tomate: `Tomate: getrocknet, konserviert, in Öl` / `Tomate: halbgetrocknet, TK` | fester Name `Tomate getrocknet: …`.
3. Passionsfrucht (Synonym Maracuja) | Maracuja.
4. Zwetschge und Pflaume getrennt (live so in 834-teil-2) | ein GP.
5. Riesenbohnen und Butterbohnen getrennt | ein GP.
6. Polenta (Synonym Maisgrieß) | Maisgrieß.
Block Molkerei/Ersatz/Gewürze/Trocken:
7. Margarine mit Marke | ohne.
8. Pflanzliches Streichfett: `Margarine … / (Flora)` in 06.6 (Butter-Alternative nur bei „vegane Butter“) | `Butter-Alternative` in WG 14.
9. „Kulturen“ in der Zutatenliste belegt `Sauerrahm`? nein | ja.
10. Milch-/Joghurt-/Mascarponepulver, Albumin: WG 06 | 12.4.
11. Fruchtpulver, Kokoscremepulver, Maca, Hefeflocken: 12.4 | WG der Rohware.
12. Mischlake Wasser+Essig+Salz: `in Essig`, sobald Essig drin | `in Lake`. (Achtung: 820-teil-2 legt schon „erste Zutat nach Wasser“ fest → abgleichen.)
Block Fleisch/Fisch:
13. Entrecôte (Synonym Rib Eye) | Rib Eye.
14. Ausgelöste Brust: `Hähnchenbrustfilet` (Hähnchenbrust nur mit Knochen) | `Hähnchenbrust: ohne Knochen, ohne Haut`.
15. Pasteten/Terrinen/Sülzen/Rillettes: kochwurstartige (Leberpastete, Sülze, Rillettes) 04.7 ohne Marke, Terrinen/Pasteten im Teig WG 13 mit Marke | alles 04.7 | alles WG 13.
16. Jerky: 09.6 Snack mit Marke, `konserviert` | 04.7 ohne Marke, `luftgetrocknet`.
Dazu bestätigen: Steakhüfte = Rinderhüfte (Startliste 822-teil-2). ERLEDIGT: Kikok ist eigene Rasse/Linie (Dominique 14.11.), steht wie Barbarie hinter dem Teilstück. Krupuk-Heimat offen.

## Datenlücken Lieferanten (15.11.2026)
- Kluth (Frischeteam): keine Allergendeklaration an Gemüsemischungen (z. B. GP 9536, enthält Sellerie) → Allergenliste beim Einkauf anfordern.
- Einkauf anfordern (Herstellerdaten nicht erreichbar, Stand 15.11.): Haaner (6 GPs), Bruichladdich, Filliers, Gin 1689, Planteray, Springbank, Boomsma, Kunzmann, Develey, Actimel, Berthaut, Cavi-Art, Risso; Armel-Laas-Käseliste (Fettwert); Datenblätter Händlerware ohne Hersteller.
