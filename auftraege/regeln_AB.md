# Entscheide AB1–AB7 ins Regelwerk (15.11.2026)
Arbeitsweise wie `auftraege/regeln_AA.md` (Team 1 prüfen per core__context__GET, nur Regelwerk, KEINE GP-/Artikel-Daten ändern, ≤ 4000 Zeichen, char_count = len(text.rstrip('\n'))+1 nach GET prüfen, bearbeitet → aktuell, `-teil-N` per POST wenn voll, `pruefe_bestand.py`, echte Umlaute, Stand-Zeile mit „Entscheid Dominique 15.11.2026“). Entscheide: `entscheidregister.md` Abschnitt AB.

Kernentscheid (Dominique wörtlich): „das Allergen in die Namen kommen machen wir nicht!“ → Kein Allergen und keine allergenauslösende Zutat als Sorte im GP-Namen. Einzige Ausnahme: Teigart `mit Ei` bei Pasta.

Umschreiben (Regel + Beispiel + Gegenbeispiel jeweils anpassen):
1. `regelwerk-gp-837-gewuerze-wuerzmittel` R13: Ware ohne Marke mit abweichenden Allergenen (Worcestersauce mit/ohne Sardelle) → nie zusammen, gleicher Name bleibt, Prüfliste. Gegenbeispiel Worcestersauce anpassen (falsch: `Worcestersauce: Sardelle, konserviert` → richtig: Prüfliste).
2. `regelwerk-gp-95-zusammenfuehren-gestoppt` R8: statt „Zutat trennt als Sorte“ → nie zusammenführen, keine Zutat im Namen, Prüfliste. Beispiele Senfsaat/Sulfit/Sardelle anpassen. Rest von 95 (Marke/Fantasiename trennt bei Rezepturware) bleibt.
3. `regelwerk-gp-838-fertiggerichte-feinkost-teil-2` R8: Rückfall „belegte Hauptzutat als Sorte“ streichen → Prüfliste (Zusatz-Klammer und Fantasiename bleiben, sofern sie kein Allergen nennen).
4. `regelwerk-gp-838-fertiggerichte-feinkost-teil-3` R8 (`Coleslaw: Sahne`) → Prüfliste.
5. `regelwerk-gp-838-fertiggerichte-feinkost-teil-4`: Beispiel `Kimchi: Sardelle, geschnitten` entfernen/als Gegenbeispiel → Prüfliste.
6. grep in aktuell/ nach weiteren Stellen, wo eine allergenauslösende Zutat als Sorte in den Namen soll (Senf, Sellerie, Sulfit, Sesam, Erdnuss, Sardelle, Sahne als Sorte usw.) und gleich behandeln. Nicht anfassen: echte Warenarten/Geschmackssorten, die die Ware selbst sind (z. B. `Senf` als Ware, `Erdnuss` als Nuss, Fischart), und `mit Ei` bei Pasta.
7. NEU per POST: `regelwerk-gp-16-allergen-vererbung-teil-3` (Titel „Regelwerk GP §16 Teil 3 — Allergen-Konflikte“, aliases „allergen_konflikte,allergen_im_namen“). Inhalt: AB1 kein Allergen im Namen (Ausnahme mit Ei); AB3 Zusatz-Allergen bei markenloser Ware (Essig mit Sulfit, Kartoffel mit E223, Backpulver mit Weizen, Gurken mit Senfsaat) → Prüfliste; AB4 Wurst gleiche Gattung, andere Gewürzrezeptur (Senf/Sellerie) ohne Marke → Prüfliste; AB5 alte Artikelnummer eines Markenartikels mit altem Zutatenstand neben aktiver neuer Nummer → sofort stilllegen (Ausnahme zu `regelwerk-gp-91-angabe-nicht-belegt` R6); AB6 Lieferanten mit wiederkehrend falschen Allergendaten werden normal behandelt, Konflikte nur Prüfliste, kein „nur positiv“; AB7 Allergen-Riegel bei jeder Verknüpfung, auch Massen-Umhängen. Verwandte Regeln: 16, 16-teil-2, 837, 95, 838-teil-2.
8. In `regelwerk-gp-16-allergen-vererbung` (Teil 1) unter Verwandte Regeln auf Teil 3 verweisen, wenn Platz (≤ 4000).

Keine Nachrichten an andere Sessions. Bericht: Tabelle Slug | Version | Zeichen | Änderung; gefundene weitere Stellen; Widersprüche.
