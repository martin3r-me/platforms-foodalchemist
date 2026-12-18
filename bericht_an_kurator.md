Regelwerk GP + Basisrezepte ist geschrieben (Stand 13.11.2026, 21:00): 36 Dossiers neu, 57 geändert, 20 alte Fassungen deaktiviert – Bericht der Georg-Session an den Kurator.

Geändert wurden nur Regelwerk-Texte in Team 1 (category regelwerk). Keine GP-, Artikel- oder Rezeptdaten. Dominique hat alle Entscheide getroffen und das Schreiben freigegeben. Geprüft: Jede der 93 lokalen Fassungen stimmt in der Zeichenzahl mit dem Wissensmodul überein, kein Dossier über 4.000 Zeichen, kein Verweis mehr auf eine deaktivierte Fassung. Ein Wort-für-Wort-Vergleich gegen das Modul fand nicht statt.

## 1. Neu (36, Präfix `regelwerk-gp-` bzw. `regelwerk-basisrezepte-`)
GP Querschnitt: `51-rezepturware-gattungsliste` (+`-teil-2`), `52-marke-klammer-eigenmarken`, `62-ein-name-je-ware`, `67-sorte-fuellung-fuellwoerter`, `75-stueckgewicht-portionspackung`, `91-angabe-nicht-belegt`, `92-zustand-nach-lagerung`, `93-wortliste-zuschnitt-verarbeitung`, `94-zusatz-klammern`, `316-heimat-tabelle` (+`-teil-2`, im Titel „§3a“), `12-anti-patterns-v380-teil-2`, `6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-3`.
GP je Warengruppe: `821-wurst-schinken-zustand`, `822-fleisch-teilstueck-namen`, `823-fleisch-zuschnitt-herkunft-gewicht` (+`-teil-2`), `824-fisch-detail`, `825-kaese`, `826-milch-sahne-butter-eier` (+`-teil-2`), `827-ersatzprodukte`, `828-getraenke-namen`, `829-getraenke-merkmale`, `830-essig-oel`, `831-belegte-backwaren-eis-dessert`, `832-wuerzsaucen-mischungen`, `833-gemuese-kartoffel-zuschnitt`, `834-obst-kraeuter`, `835-reis-mehl-teigwaren`, `836-backwaren-gewuerze-nuesse`.
Basisrezepte: `16-typ-und-name` (+`-teil-2`), `17-zukauf-dubletten-lauf`, `18-zutaten-abschnitte-reihenfolge`.

## 2. Deaktiviert (20, `active:false`, Inhalt unverändert)
Alle alten Fassungen neben einer v380-Fassung: `3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen`, `…-warengruppen-2`, `49-…`, `510-…`, `6-…`, `61-…`, `66-…`, `78-…`, `72-74-…`, `813-814-…`, `815-816-…`, `817-…`, `112-…--spezialregeln`, `12-anti-patterns`, `13-entscheidungsbaum-…`, `1820-…`, `19-13-…`, `19-23-…`, `19-33-…`, `19-43-…`. Die sechs Ergänzungen (§8.17 Zucker, §12 fünf Zeilen, §13 Non-Food-Ast, §20 vier Merksätze, §19 Singular Fisch, §7 Ausnahme Getränke) sind in die v380-Fassungen übernommen.
ACHTUNG: Diese 20 Slugs trugen alle `updated_at` 08.11. 22:26. Falls das ein Vault-Import war, bitte sicherstellen, dass ein erneuter Import sie nicht wieder aktiviert und die geänderten Dossiers nicht überschreibt.

## 3. Geändert (57)
Alle v380-Dossiers (§3, §4+§9, §5+§10 Teil 1–4, §6 Teil 1–2, §6.1 Teil 1–3, §6.6, §7+§8 Teil 1–2, §7.2–7.4 Teil 1–2, §8.13–§8.17, §12, §13, §18+§20 Teil 1–2, §19 alle sechs, Workflow Teil 1–2), dazu `111`, `12-ziel`, `14`, `15`, `16-18`, `16-allergen`, `17-necta-export-mapping--17-…`, `3-strukturbaum-wg-16`, `313`, `65` (deins, jetzt v4), `71a` (v5), `819` (v6), `820` (v2). Basisrezepte §1.0–§1.11, §11, §12 (v11). VK §1–§1.2 (v5): Zeile Gefäß/Darreichung → `recipe_darreichung` ergänzt, Aliase unverändert.
Nicht angefasst: `112-derivate-art-ausbeute-v390`, `112-…--11-derivate`, `112-…--spezialregeln-v380`, `17-…--derivat-gp-felder-vault-only-nicht-in-necta`, Basisrezepte §2–§10, §11a/§11b, §14, §15, alle LA- und übrigen VK-Dossiers.

## 4. Die wichtigsten Regeländerungen für den Lauf
- Marke nie im Namen, Klammer nur nach Gattungsliste (51); was auf keiner Liste steht → Prüfliste. Händlername nie in der Klammer; als Marke zählen Star Culinar, Base Culinar, Hi Taste, Optimahl, Hanos Selektie. Einzige Abweichung: Getränke-Markenprodukt ohne Gattung (`Coca-Cola: Dose 0,33 l`).
- Pflichtangabe nicht belegt (91): Einzelregel der Warengruppe → üblicher Wert aus Startliste + Kennzeichen „angenommen“ → sonst ohne Angabe + „offen“; nie mit belegtem GP zusammenführen.
- Zustand ohne Beleg nach Lagerung (92); Essig, Öl, Getränke, Sirup, Honig ohne Zustandswort; TK + Behandlung = `…, geräuchert, TK`.
- Stückgewicht exakt, ±10 % entfällt; Portionspackung eigenes GP (75). Jeder exakte Fettwert eigenes GP, `N % Fett` hinter dem Zustand.
- Keine Doppelnamen (62), geschlossene Wortliste (93), einzelne Klammern in fester Reihenfolge `/ (Marke) / (Land) / (Bio) / (MSC) / (Vegan) / (Glutenfrei) / (Laktosefrei)` (94).
- Sammelware bleibt Plural (§6.1, Entscheid 29.05.): Eier, Hülsenfrüchte (in jedem Zustand), Nüsse & Kerne, Beeren. Im Bestand steht z. B. `Erdnuss` 11-mal in der Einzahl.
- Käse-Trio gestrichen (825); Herkunft nur `/ (Land)` bei rohen Nicht-EU-Teilstücken; Wurst-Zustand nach Warenart (821).
- Basisrezepte: im Namen nur noch `(Zukauf)`; Eigenname ist Typ (`Hollandaise: Klassisch`); die Hauptgruppe führt.
- Alle Listen in den neuen Dossiers heißen „Startliste, noch nicht einzeln bestätigt“: Was nicht draufsteht, geht auf die Prüfliste, nicht in den Namen.

## 5. Code-Bedarf
- `ohneZustandswort`: Honig und Essig (11.3) aufnehmen. Klammern `(MSC)`/`(ASC)` und Herkunft `/ (Land)` rendern. Lieferanten-Eigenschaft „reiner Bio-Händler“. Kennzeichen „angenommen“/„offen“ + Prüflisten-Gründe (820 sagt jetzt „offen“ statt `needs_review`/`konservierungsart_pflicht`).
- Untergruppen: `06.9` und `10.8` Portionsware anlegen, `06.8` und `15.9` auflösen, WG 05 neu gliedern, `04.7` umbenennen (Details `316-heimat-tabelle-teil-2`). Der Strukturbaum-Text ist NICHT umgebaut, er verweist nur darauf. Der Baum führt für WG 03, 05–12, 14, 15 keine Untergruppen-Nummern, die Heimat-Tabelle nennt welche.
- §7.2-Schwelle 10 % raus. Regeln `gp.8.4.garnelen` (nacktes Kaliber), `gp.7.1.gebinde` (Beutel, Kanister in WG 15), `gp.8.12.kartoffel` (Kochtyp nur rohe ganze Ware), `gp.8.1.fett` (keine Klassen).
- Marke: Eigenmarken-Liste in `artikel.MARKE`; Reihenfolge der Quelle (52: Kurzname des Hersteller-Lieferanten vor Kürzel, Tool: Kürzel zuerst) – eins von beiden anpassen; Vorbelegung `rezepturware` nach Warengruppe widerspricht der Gattungsliste.
- Getränke: 273 GPs Name ≠ Felder; `updateGp` rendert aus Feldern → Rückfallgefahr; eigene Felder Gebinde/Füllmenge/vol-% oder feste Reihenfolge.
- Basisrezepte: Regel `basisrezept.1.2.typ` um 11 Typen erweitern, `Sous-Vide`/`Garmethode` streichen (`ai_normalize_recipe_name`/`lookup_recipe_typ` stehen noch im Text); Prüfung „ohne Typ / Großbuchstaben“; Typ ↔ Hauptgruppe; ein Dublettenschlüssel + Zutatenvergleich; Herkunftsfeld + Originalname; Katalog-Marker auch für Basisrezepte; Feldname `teilfertig`/`fertigungstiefe` gegen `production_depth` prüfen.
- Bitte prüfen: §15 YAML-Beispielwerte und §17 Spalten-Etikett tragen jetzt Umlaute (Ordner-Slugs und Feldnamen unverändert) – falls Vault/Necta wörtlich ae führen, zurückstellen.

## 6. Offen (nicht entschieden, im Text neutral oder als Prüfliste)
Derivat-Muster `Zitrone: Saft, frisch` gegen `<Frucht>: frisch, Saft` (Matcher); `112-…-v390` „1 Stück“ gegen R18; §11.1 Trigger-Liste gegen §8.20; Antipasti in Öl; Formwort `Portion` bei Fleisch/Fisch; Räucherfisch `geschnitten` oder `Scheiben`; `heißgeräuchert, geräuchert`; Kräuterbutter als `Kräuterbutter` oder `Butter: Kräuter`; Kuvertüre: Platz von „dunkel“; Kapern/Oliven Zahl; `HANOS` = Hanos Selektie?; Kürzel `HENG.`, `OE`; Hauptgruppe der 11 neuen Basisrezept-Typen; Fertigzutat- und Standard-Zutaten-Liste. Die echten Küchenfragen stelle ich Dominique gebündelt; Ergebnis trage ich nach.
Beispielmarken in den neuen Dossiers (Ültje, Zott, Meggle, Vossko, Hilcona, Wewalka, Unox, Puppe, Kühne u. a.) sind realistisch gewählt, aber nicht gegen den Bestand geprüft.

## 7. Aus meiner Sicht
Der Lauf kann auf dieser Fassung aufsetzen, sobald der Code-Bedarf aus Punkt 5 eingeordnet ist (was vor dem Lauf nötig ist, entscheidest du). Die Audit-Daten im /tmp-Scratchpad waren zwischenzeitlich weg; die acht Prüfberichte und alle Altstände der Dossiers habe ich aus den Sitzungsprotokollen wiederhergestellt (bei mir lokal: `wiederhergestellt/`, `backup/`). Die `gp_audit/wg_XX.json`-Dateien habe ich nicht mehr.
