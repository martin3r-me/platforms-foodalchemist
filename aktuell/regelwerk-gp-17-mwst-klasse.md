---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Mehrwertsteuer-Klasse am GP (regulär, ermäßigt, ohne)
zweck: Legt fest, welche Steuerklasse ein GP vorbelegt, welche Ausnahmen nach UStG Anlage 2 gelten und wann der Lieferanten-Artikel abweicht.
---
# Regelwerk GP §17 — Mehrwertsteuer-Klasse

> **Regelt:** Die Steuerklasse am GP. Den Satz je Klasse legt Einstellungen → Kalkulation fest (heute regulär 19 %, ermäßigt 7 %). Stand v3.10.1, 16.11.2026 (Kaviar-Ersatz korrigiert); Entscheid Dominique 16.11.2026 (Klasse statt Zahl), Ausnahmen nach UStG § 12 Abs. 2 mit Anlage 2.

## Warum
Die freie Prozentzahl war nicht wartbar. Ändert sich ein Satz, wird nur die Einstellung angepasst, nicht jedes GP.

## Regel
1. **Klasse, nie Zahl.** Jedes GP trägt `regulär`, `ermäßigt` oder `ohne`. Die Zahl aus Necta dient nur zum Abgleich.
2. **Grundsatz:** Lebensmittel (WG 01–14) = `ermäßigt`. Getränke (WG 15) und Non-Food (WG 16) = `regulär`.
3. **Ausnahmen `regulär` trotz Lebensmittel:**
   - Hummer, Langusten, Austern, Schnecken, auch zubereitet oder konserviert; echter Kaviar vom Stör (Anlage 2 Nr. 3, 28). Kaviar-Ersatz (Lachs-, Forellen-, Algenkaviar) bleibt `ermäßigt`.
   - Wein, Sekt, Bier, Spirituosen, Liköre auch als Kochzutat (Kochwein, Kochrum, Marsala).
   - Frucht- und Gemüsesaft, Nektar, Smoothie, auch in WG 10 oder 13 (Nr. 32).
   - Zusatzstoffe, Kakao-Rohware, Süßkartoffel, Algen, Eiklar und weitere: Liste in Teil 2.
4. **Ausnahmen `ermäßigt` trotz Getränk:**
   - Milch und Milcherzeugnisse zum Trinken (Milch, Buttermilch, Kefir, Trinkjoghurt, Nr. 4).
   - Milchmischgetränke mit mindestens 75 % Milch oder Milcherzeugnis im Fertigprodukt (Kakaomilch, Eiskaffee mit Milch, Nr. 35). Unter 75 % oder unbekannt: `regulär`.
   - Kaffee und Tee als Ware (Bohne, gemahlen, Kapsel, Pads, Teebeutel, Kakaopulver, Nr. 12).
   - Speiseessig, auch aus Wein (Nr. 36).
   - Sirup zum Mischen und Getränkepulver (Lebensmittelzubereitung, Nr. 33).
5. **Bleibt `regulär`:** Trinkwasser, Mineral-, Quell- und Tafelwasser in Flasche, Kiste oder Fass (Nr. 34 nimmt Fertigpackungen aus); Pflanzendrinks (Hafer, Soja, Mandel, keine Milch); Kokoswasser; Eistee und Kaffeegetränke fertig ohne 75 % Milch; Softdrinks, Energy.
6. **`ohne`** nie durch Vorbelegung. Nur von Hand für belegte Sonderfälle.
7. **Der Lieferanten-Artikel erbt die Klasse des GP.** Er weicht ab, wenn Rechnung oder Lieferantenangabe einen anderen Satz zeigt. Weicht die Necta-Zahl von der Klasse ab, kommt der Artikel auf die Prüfliste und wird nicht stillschweigend umgestellt.
8. **Unklar** (Mischware, Zusatzstoff mit Zweifel): Klasse aus der Rechnung des Lieferanten, sonst Prüfliste.

## Beispiele (richtig)
- `Butter: frisch, mildgesäuert` → ermäßigt
- `Hummer: gekocht, TK` → regulär
- `Weißwein: trocken, Glasflasche 0,75 l / (Marke)` → regulär, auch als Kochwein
- `Orangensaft: Glasflasche 1 l / (Marke)` → regulär
- `Kakaomilch: 0,5 l / (Marke)`, 90 % Milch → ermäßigt
- `Haferdrink: 1 l / (Marke)` → regulär
- `Kaffee: ganze Bohne / (Marke)` → ermäßigt
- `Weißweinessig` → ermäßigt
- `Serviette: Papier, 2-lagig, 33 x 33 cm` → regulär

## Gegenbeispiele (falsch → richtig)
- `Mineralwasser: still, Glasflasche 0,75 l` ermäßigt („Wasser ist Grundnahrung“) → regulär
- `Kokoswasser` ermäßigt (Lebensmittel-WG) → regulär
- `Austern: frisch` ermäßigt wie Fisch → regulär
- `Keta-Kaviar` regulär wie Kaviar → ermäßigt (Ersatz, nicht vom Stör)
- `Eiskaffee: Dose 0,25 l`, Milchanteil unbekannt, ermäßigt → regulär, Prüfliste
- GP-Klasse nach abweichender Necta-Zahl umgestellt → Klasse bleibt, Artikel auf Prüfliste

## Verwandte Regeln
- `regelwerk-gp-17-mwst-klasse-teil-2` — Einzelwaren, Zusatzstoffe
- `regelwerk-gp-17-necta-export-mapping--17-necta-export-mapping` — Necta-Felder
- `regelwerk-gp-16-18-non-food-allergen-audit-ausnahme` — Non-Food WG 16
- `regelwerk-gp-71a-getraenke-gebinde-im-namen` — Getränke
