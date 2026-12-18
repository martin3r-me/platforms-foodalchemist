# Regelfragen aus Durchgang 10 (offene GPs, 15.11.2026)

Grundlage: `offen_voll.jsonl` (637 GPs, alle LAs, volle Felder). Geprüft gegen `regelwerk2/` und die Entscheide von Georg (S, T, V, W, X) sowie die Nachträge vom 14./15.11. (91 teil-2 v5, 91 teil-4 v2, V0).

**Wichtig vorweg:** Im Export sind `regulated_name` (1 von 752 LAs), `marketing_name` (0), `deposit` (0) und alle `shelf_life_*` (0) **leer**. Als Beleg tragen nur Bezeichnung, Zusatztext, Zutaten, Gebinde-Einheiten und Nährwerte. Handelshof Mönchengladbach ist inaktiv (91 R5, kein Beleg; für die Marke zählt er nach W).

Jede Frage unten nennt: was zu entscheiden ist, die Zahl betroffener GPs und 3 Beispiele mit den Daten, die als Beleg dienen könnten. Ohne Entscheid bleibt alles „offen“.

---

## RF-01 Kiste + Flasche bei Softdrinks, Säften und Wasser = Glas (Mehrweg)?
71a: Material nur aus der Artikelbezeichnung, „MW“ führt nicht zu `Glasflasche`. X Nr. 7: Softdrinks, Wasser und Säfte bleiben offen. Getränkehändler führen aber `packaging_unit` KI (Kiste) + `ordering_unit` FL (Flasche). Kästen gibt es fast nur für Glas-Mehrweg, PET-Mehrweg kommt aber auch im Kasten vor.
**Betroffen: 66 GPs** (alle aktiven LAs KI/Kiste/Pfandkiste + FL). Dazu **23 GPs** mit Einzelflasche ohne Kiste (BOS „FLASCHE“, Geho KT/STK, EPOS BS/CS): dort gibt es keinen Hinweis auf das Material.
- 13552 `Coca-Cola: 0,2 l`: 391645 „Coca Cola 24 x 0,2 L“ KI/FL (Fass & Flasche), 409429 „Coca Cola 24/0,2L“ KI/FL (Bier Taxi)
- 13628 `Mineralwasser: still, 0,75 l / (Acqua Panna)`: 434502 „Acqua Panna Still 16/0,75L“ KI/FL, 16 je Kiste (Bier Taxi)
- 12777 `Bananennektar: 1 l / (Granini)`: 310001 „Gran.Bananennektar MW1,0l“ KI/FL, 6 je Kiste (Chefs)
Frage: Zählt KI + FL als Beleg für `Glasflasche`? Wenn nicht allgemein: gilt es für eine Liste (Coca-Cola 0,2 l, Granini 1 l, Gerolsteiner Gourmet 0,25 l, Acqua Panna/San Pellegrino 0,75 l …)?

## RF-02 Bestelleinheit DS = Dose? (Vorschlag: nein, bitte bestätigen)
Der Auftrag fragt, ob `ordering_unit` DS das Material Dose belegt. Die Daten sagen nein: Bei Hanos heißt DS „doos“, also Karton. Bei Chefs steht DS auch für Glasware.
**Betroffen: 7 GPs** (Material/Füllmenge offen, DS-Einheit), dazu 8323 Campari Soda.
- 12776 `Sodawasser: 0,2 l`: 481869 „SODAWASSER 20CL“, DS mit 24 Stk (Hanos), also Karton mit 24 Einheiten
- 12322 `Smoothie-Basis Fruchtsaft: 1,5 l`: 481756 „SMOOTHIE BASIS FRUCHTSAFT 1,5L“, DS mit 8 Stk (Hanos). 1,5-l-Dosen gibt es nicht.
- 11615 `Smoothie: Apfel, Banane, Traube, 0,235 l / (Froosh, Focus)`: 444865 „Froosh Smoothie Focus EW0,235l“, ordering DS (Chefs). Froosh wird in Glas abgefüllt.
Frage: Gilt DS nie als Materialbeleg (nur das Wort „Dose“/„Blik“ in der Bezeichnung)?

## RF-03 Verpackungseinheit mit Materialwort (BOS „TETRAPACK“, Hanos „PK“) als Beleg?
71a nennt als Quelle die Artikelbezeichnung. Bei BOS steht das Material aber oft nur in `packaging_unit` (TETRAPACK, PE-FLASCHE, GLAS, DOSE).
**Betroffen: 2 GPs**
- 12771 `Kokoswasser: 1 l / (Dr. Goerg) / (Bio)`: 461932 „Dr.Goerg Kokoswasser, BIO, 1 l“, packaging TETRAPACK (BOS, aktiv). Am selben GP hängen auch 2 King-Island-Artikel des inaktiven Handelshof (andere Marke, nicht Bio, 250 ml); siehe bericht.md, Prüfhinweise.
- 12780 `Litschisaft: 1 l / (Maaza)`: 481898 „MAAZA LYCHEE“, packaging/ordering PK (Hanos). PK kann „pak“ (Tetra) oder nur „Packung“ heißen.
- (zum Vergleich, kein offenes GP) 10065 Kokosnussmilch: 468149 Dr. Goerg, packaging TETRAPACK
Frage: Zählt `packaging_unit` = TETRAPACK (BOS) als Beleg für `Tetra Pak`? PK bei Hanos: nein?

## RF-04 Garnitur nicht genannt → belegte Backware „ohne Garnitur“?
831 R5 und 91 teil-2 R1 sehen keinen üblichen Wert vor. Keiner der Artikel hat Zutaten, Zusatztext oder Verkehrsbezeichnung. Die Bezeichnung nennt nur Gebäck und Belag.
**Betroffen: 91 GPs** (Freshcompany, Bäckerei Heisters, Weyers, Pesch, BÄKO, CGC)
- 13352 `Brötchen: Gouda, belegt, halbiert, frisch / (Freshcompany)`: 317838 „1/2 Brötchen Gouda“, sonst keine Daten
- 9277 `Focacciabrötchen: Tomate, Mozzarella, Pesto, belegt, frisch, rund / (Heisters)`: 432109 „Focacciabrötchen Tomate Mozzarella Pesto (Rund)“
- 10232 `Körnerbaguette: Salami, Gurke, belegt, frisch / (Freshcompany)`: 525741 „Körnerbaguette Premium Salami Gurke“. Gurke steht als Belag in der Bezeichnung, ist also keine Garnitur.
Frage: Gilt „Garnitur nicht genannt“ = `ohne Garnitur`, je Hersteller (z. B. Freshcompany-Standard) oder allgemein? Oder bleibt es offen, bis der Hersteller ein Datenblatt liefert?

## RF-05 „NICHT ZUM ROHVERZEHR GEEIGNET, VOR DEM VERZEHR DURCHERHITZEN“ = Bratwurst `roh`?
821 R5: „Frische Bratwurst“ heißt `roh`, sonst offen. Zwei Weiß-Artikel tragen den gesetzlichen Hinweis für rohe Fleischerzeugnisse.
**Betroffen: 2 GPs** (die übrigen 19 Brat-/Grillwurst-GPs haben gar keinen Hinweis und bleiben offen)
- 8794 `Bratwurst: Chili, Paprika, frisch`: 476111 „Bratwurst spezial, mit Paprika, Chili“; Zutaten „97 % Schweinefleisch, … Schweinedarm, … VOR DEM VERZEHR DURCHERHITZEN, NICHT ZUM ROHVERZEHR GEEIGNET“
- 10296 `Merguez: Lamm und Rind, frisch, 80 g pro Stück`: 474886 „Merguez, Bratwurst aus Lamm- und Rindfleisch“; gleicher Hinweis. Das Beispiel `Merguez: Lamm und Rind, roh, frisch` steht wörtlich in 821 teil-2.
- (Gegenstück ohne Hinweis) 11504 `Bratwurst: Schwein und Rind, frisch, 120 g pro Stück`: 475901 Weiß „Metzgerbratwurst“, Zutaten mit Stabilisatoren E451/E450, kein Rohverzehr-Hinweis
Frage: Belegt der Rohverzehr-Hinweis `roh`?

## RF-06 Käse je kg vom Affineur ohne Formwort = `am Stück`?
825 R8 und 825 teil-2 R1: `am Stück` nur mit Laib, Block, Rad, „ca. x kg“ oder „1 Stück“. Fromagerie Armel Laas liefert nur den Sortennamen mit Einheit kg/kg, Menge 1.
**Betroffen: 26 GPs** (Käseform offen, alle aktiven LAs „kg“). Bei 21 davon fehlt auch der Fettwert.
- 10210 `Tomme de Savoie: frisch`: 393767 „tomme de savoie“, unit kg, packaging kg (Armel Laas)
- 9586 `Gouda: alt, frisch`: 394592 „gouda alt“, kg/kg
- 10219 `Vacherin Mont d'Or: frisch`: 523456 „Vacherin Mont d'Or“, kg/kg. Ein ganzer Vacherin ist eine Schachtel, kein Anschnitt.
Frage: Belegt Verkauf je kg vom Käsehändler `am Stück` (Anschnitt vom Laib)? Oder bleibt es offen, mit Ausnahme von Sorten, die es nur ganz gibt?

## RF-07 Ganzer Käse mit festem Stückgewicht (Bestelleinheit Stück) = `am Stück`?
Das Stückgewicht steht schon im Namen (75, 825 teil-3 R7). Die Form fehlt, weil kein Formwort im Artikel steht. Die Bestelleinheit ST/Stück mit genau einem Käse entspricht sinngemäß „1 Stück“.
**Betroffen: 10 GPs** (Käseform offen, Stückgewicht gesetzt, kein Mozzarella)
- 13054 `Brie: frisch, 60 % Fett i. Tr., 1000 g pro Stück`: 300740 „Petit Brie Ma Cremiére 60% 1kg“ und 545155 „Petit Brie 60% 1kg“, ordering ST, 4 je KT (Chefs)
- 10401 `Limburger: frisch, 40 % Fett i. Tr., 500 g pro Stück`: 295100 „St.Mang Limburger 40% 500g“, ordering ST (Chefs)
- 8911 `Camembert: frisch, 45 % Fett i. Tr., 125 g pro Stück`: 300681 „Alpenstern dt.Camembert 45% 125g“, ordering PK (Chefs). Hier ist es keine Stück-Einheit.
Frage: Zählt Bestelleinheit ST (ein ganzer Käse) als „1 Stück“ und belegt `am Stück`? Oder braucht ganzer Weichkäse (Camembert, Brie, Epoisses) eine eigene Form? `am Stück` meint sonst den Anschnitt.

## RF-08 Büffelmozzarella 125/250 g ohne das Wort „Kugel“ → `Kugel`, 25 g → `Mini`?
825 R9: Mozzarella trägt `Kugel`, `Mini` oder `Perle`. Kein Artikel nennt das Wort.
**Betroffen: 3 GPs**
- 8904 `Büffelmozzarella: frisch, 52 % Fett i. Tr., 125 g pro Stück`: 300627 „Bufala Mozzarella DOP mind.52%125g“ (Chefs)
- 15239 `Büffelmozzarella: frisch, 52 % Fett i. Tr., 250 g pro Stück`: 321478 „Ital.Büffel-Mozzarella 52%DOP 250g“, ST (Chefs)
- 8903 `Büffelmozzarella: frisch, 56 % Fett i. Tr., 25 g pro Stück`: 315000 „Mozzarella Büffel 25g 56% DOP, ST (25 GR)“, 10 ST/BT (Delta)
Frage: Gilt ein Einzelstück ≥ 100 g als `Kugel` und ≤ 30 g als `Mini`, oder bleibt es offen?

## RF-09 Ist Fett bei Käse Pflicht? (Widerspruch im Regelwerk)
825 R11 sagt: „Fett ist keine Pflicht.“ 826 teil-3 R3 und 91 teil-2 („Kein üblicher Wert: … Fettwert (… Käse)“) behandeln den Käse-Fettwert aber wie eine Pflichtangabe. Die Gründe der GPs folgen der zweiten Lesart.
**Betroffen: 44 Käse-GPs** nennen Fett im Grund. Bei **5** ist Fett die **einzige** offene Angabe; sie würden bei „keine Pflicht“ sofort belegt (`angabe_status` null).
- 13052 `Gorgonzola Piccante: am Stück, frisch`: 298482 „Galb.Gorgonz.Intenso DOP ca1,5kg“. Form ist belegt, Fett fehlt (Nährwert 28 g).
- 14263 `Hartkäse: Stagionato, am Stück, frisch`: 412862/416374 „Formaggio Stagionato … ca. 18kg“. Form ist belegt, Fett fehlt.
- 12844 `Bierkäse: am Stück, frisch`: 285752 „Bierkaese ca. 1,8 kg“. Form ist belegt, Fett fehlt (Nährwert 8 g).
Frage: Welche Regel gilt? Falls Fett keine Pflicht ist: Fett aus allen Käse-Gründen streichen. Sofort belegt wären dann 12844, 13052, 10191, 14263 und 14265. 10192 Cailladou (06.4, Frischkäse) fällt unter 826 und hängt an RF-10.

## RF-10 Nährwert-Fett (g je 100 g) als Fettbeleg?
826 R2/R4 und 826 teil-3 R1: Fett „exakt wie im Artikel“, nie umrechnen. Der Nährwert steht im Produktpass. Für die absolute Angabe (`N % Fett`: Milch, Sahne, Joghurt nach V0, Quark unter 10 %) wäre er rechnerisch dasselbe. Für Käse (`i. Tr.`) taugt er nicht, das wäre eine Umrechnung.
**Betroffen: 7 GPs** außer Käse (Quark, Frischkäse, Quarkzubereitung, Milchpulver, Kokosmilch, Mayonnaise ohne Ei)
- 14259 `Quark: frisch`: 283433 „QUARK NATUR MAGER 5KG“ Fett 0,2 (Broscheit); 323398/325596 Handelshof Fett 0,3 (inaktiv). Die Werte weichen ab: 0,2 oder 0,3 %.
- 10440 `Quark: frisch / (Bio)`: 321337 „FL Bio Magerquark 5kg“ Fett 0,2 (Chefs)
- 10065 `Kokosnussmilch: konserviert / (Bio)`: 390493 Aroy-D Fett 19,0 und 468149 Dr. Goerg Fett 17,0. Zwei Werte an einem GP würden zum Teilen führen.
Frage: Belegt Nährwert-Fett die absolute Fettangabe (`0,2 % Fett`)? Gilt das nur, wenn alle aktiven LAs denselben Wert haben? „Mager“ allein ist kein Wert.

## RF-11 Gebinde „Dose“ als Beleg für den Zustand `konserviert`?
92 R5 (ungekühlt haltbar → `konserviert`, angenommen) gegen T11/92 R8 (Händlerware ohne Zustand → offen).
**Betroffen: 2 GPs** (beide nur am inaktiven Handelshof)
- 15251 `Kirschdessert / (Lukull)`: 327832 „2KG DESSERT KIRSCHEN LUK“, packaging/ordering Dose
- 15267 `Butter: Hummer`: 327371 „380G HUMMER BUTTER LB“, Dose, Fett 99. Eine Dose kann hier auch ein Kühl- oder TK-Becher sein.
- (Vergleich, kein offenes Zustands-GP) 11813 Tomatillo: BOS packaging DOSE, Zutaten „Wasser, Meersalz …“
Frage: Belegt die Verpackungseinheit „Dose“ `konserviert`?

## RF-12 „zuursel“, „Kulturen“, „Milchsäurebakterien“ = Buttersorte `Sauerrahm`?
826 teil-3 R4 (14.11.): „Kulturen allein belegt keine Sorte.“ Der Auftrag fragt trotzdem, ob „zuursel“ (NL, Säuerungskultur) Sauerrahmbutter belegt. Nach geltendem Text: nein. Darum geplant: nichts.
**Betroffen: 3 GPs**
- 8294 `Butter: frisch, Rohmilch`: 511202 „BAUERN ROHMILCHBUTTER“, Zusatztext „{melk}, zuursel“ (Hanos)
- 13085 `Butter: gesalzen, frisch`: 454195 „Beurre d'Isigny Demi Sel“, Zutaten „pasteurisierter RAHM, 2% Salz, Kulturen“; 467388 „Beurre de Baratte“, Zutaten „Pasteurisierte SAHNE, Fleur de sel …, Milchsäurebakterien (MILCH)“ (BOS)
- 8872 `Butter: frisch`: 295535 „Deutsche Markenbutter 250g“, Zutaten „Pasteurisierter MILCHRAHM, Kulturen“ (Chefs)
Frage: Bleibt R4 bestehen? Oder gilt „Rahm + Kulturen/zuursel, ohne Milchsäurekonzentrat“ als `Sauerrahm`?

## RF-13 Kartoffel-Kochtyp aus dem Sortennamen (allgemeines Wissen)?
833 R8.12: Kochtyp ist Pflicht ohne üblichen Wert. Bei Bier lässt X Nr. 4 allgemeines Wissen (Sitz der Brauerei) als Beleg zu. Gilt das auch für Kartoffelsorten?
**Betroffen: 9 GPs** mit offenem Kochtyp, davon **7** mit Sorten- oder Handelsnamen (Annabelle, Belana, La Ratte, Roseval, Trüffel, Big Griller, Griller)
- 7906 `Kartoffel Belana: frisch`: 527583 „Kartoffel Belana 12,5kg Sack“ (Kluth)
- 12825 `Kartoffel Roseval: frisch`: 492914 und 492916 „KARTOFFEL(N) ROSEVAL“, „100 % Aardappel“ (Hanos)
- 9928 `Kartoffel Annabelle: frisch / (Bio)`: 435296 „QUERFELD KARTOFFELN ANNABELLE“. In den Zutaten steht aber „Kartoffel Anouschka“, ein Widerspruch im Artikel.
Frage: Gilt eine eingetragene Sorte als Beleg für den Kochtyp der Sortenliste (z. B. Belana, Annabelle, La Ratte, Roseval = festkochend)? „Griller“, „Big Griller“ und „Trüffel“ sind Handelsnamen und blieben offen.

## RF-14 Krupuk: Backgrad aus dem Nährwert-Fett?
P5/Krupuk-Entscheid: ungebacken = WG 12, gebacken = 09.6. Kein Artikel sagt es wörtlich. Frittierte Ware hat viel Fett, rohe Chips fast keins.
**Betroffen: 10 Krupuk-GPs** (dazu 13886 Teigschale, Backgrad offen, Fett 25 g)
- 12240 `Krupuk: Nori, trocken`: 492634 „TASTY BITES ALGEN NORI“, Fett 0,4 g. Das spricht für ungebacken.
- 12251 `Krupuk: Miso, Za'atar, trocken`: 492636 „TASTY BITES MISO ZA'ATAR“, Fett 17,7 g (Sesam in den Zutaten). Das ist unklar.
- 10096 `Krupuk: trocken`: 486889 „KROEPOEK“ Fett 1,0 und 487249 „KROEPOEK ORIGINAL“ Fett 33,0 (Zutaten mit Palmöl). Zwei verschiedene Waren an einem GP.
Frage: Zählt Fett ≤ 2 g/100 g als `ungebacken` und ≥ 25 g mit Öl in den Zutaten als `gebacken`? Oder bleibt beides offen?

## RF-15 Kakaoanteil aus den Prozenten der Zutatenliste summieren?
829/831: „nichts ausrechnen“. Nur ein Artikel nennt Teilprozente.
**Betroffen: 1 GP** (von 4 mit offenem Kakaoanteil)
- 8287 `Schokoladenweihnachtsmann: Vollmilch, trocken, 75 g pro Stück`: 513465 Hanos, Zusatztext „cacaoboter 29.00%, … cacaomassa 7.00%“, Summe 36 %
- (zum Vergleich) 11468 Milka Alpenmilch: keine Prozente
- (zum Vergleich) 12725 Zartbitterschokolade Edna: keine Zutaten
Frage: Darf Kakaobutter + Kakaomasse zu `36 % Kakao` addiert werden? Vorschlag nach Regel: nein.
