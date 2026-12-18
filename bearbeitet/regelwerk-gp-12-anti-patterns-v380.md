---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Verbotene GP-Namensmuster
zweck: Listet die verbotenen GP-Namensmuster mit Problem und korrekter Schreibweise.
---
# Regelwerk GP §12 — Anti-Patterns (v3.10.0)

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Hier Name und Syntax, alles Weitere in `regelwerk-gp-12-anti-patterns-v380-teil-2`. 14.11.: Derivate heißen ein Wort.

> **Regelt:** Welche GP-Namensmuster verboten sind und wie der Name stattdessen zu lauten hat.

**Warum:** Ein GP-Name beschreibt das Produkt, das gekauft wird — nicht, was die Küche damit tut. Verwendungszweck, Verarbeitung, Abkürzungen und Marken machen aus einem Produkt viele Schein-GPs, die nicht mehr zusammengeführt werden können.

## §12 Anti-Patterns (so NICHT) — Name und Syntax

| Falsch | Problem | Richtig |
|--------|---------|---------|
| `Kartoffel: TK, roh, Würfel 10 mm` | Zustand vor Verarbeitung/Zuschnitt | `Kartoffel: roh, Würfel 10 mm, TK` |
| `Zwiebel: frisch, Würfel 5 mm` | Zuschnitt hinter dem Zustand | `Zwiebel: Würfel 5 mm, frisch` |
| `Brötchen: 70 g pro Stück` | Stückgewicht ohne Zustand | `Brötchen: frisch, 70 g pro Stück` |
| `Zwiebel: Wuerfel 5 mm, frisch`, `Broetchen` | Umschreibung `ae/oe/ue/ss` im GP-Namen (gilt nur für Dateinamen) | echte Umlaute und ß: `Würfel`, `Brötchen` |
| `Möhre: ganz, frisch / Bund` bzw. Pflichtangabe `Bund` | Formwort in Pflichtangabe | `Möhre: ganz, Bund, frisch` (Feld `form`) |
| `Zwiebel_fein_gewuerfelt` | Zuschnitt im Namen statt in Attributen | `Zwiebel: Würfel 5 mm, frisch` |
| `Kurkumapulver_zum_Abschmecken` | Verwendungszweck im Namen; „-pulver“ im Namen | `Kurkuma: gemahlen, trocken` |
| `frisches_Lachsfilet` | Adjektiv statt Zustand | `Lachsfilet: frisch` |
| `Saft_von_3_Zitronen` | Verarbeitungsanweisung | `Zitronensaft: frisch` mit `is_derivat=1`, `derivat_von_gp_id` → Zitrone (§11.2) |
| `Zitrone: Saft, frisch`, `Orange: Abrieb, TK` | Derivat als Frucht + Teil | ein Wort wie in der Küche: `Zitronensaft: frisch`, `Orangenabrieb: TK` |
| `getr._Aprikosen` | Abkürzung + Plural | `Aprikose: trocken` |
| `Aprikose: getrocknet`, `Möhre: Würfel 10 mm, tiefgekühlt` | „getrocknet“/„tiefgekühlt“ statt `trocken`/`TK` (`regelwerk-gp-93-wortliste-zuschnitt-verarbeitung`) | `Aprikose: trocken`, `Möhre: Würfel 10 mm, TK` |
| `Zweige_Rosmarin` | Verpackungsform im Namen | `Rosmarin: frisch` |
| `Alter_Balsamico` | Unspezifisch | fester Name `Balsamico`, `Balsamico bianco` oder `Balsamico Tradizionale`, ohne „flüssig“ (`regelwerk-gp-830-essig-oel`) |
| `Möhre-Karotte: frisch` | Doppelname (`regelwerk-gp-62-ein-name-je-ware`) | `Möhre: frisch`, „Karotte“ ins Synonymfeld |
| `Orangensaft: konserviert, Tetra Pak 1 l / (Happy Day)` | Zustandswort bei trinkfertigem Getränk (`regelwerk-gp-828-getraenke-namen`) | `Orangensaft: Tetra Pak 1 l / (Happy Day)` |
| `Ei`, `Kichererbse: trocken` | Singular; Eier und Hülsenfrüchte stehen in der Mehrzahl (`regelwerk-gp-835-reis-mehl-teigwaren`) | `Eier: frisch, Größe M`, `Kichererbsen: trocken` |

## Mechanisch geprüft

Die Regel `gp.12.antipattern` (Pflegeseite *Regeln*) prüft den GP-Namen auf die Muster, die sich eindeutig erkennen lassen — Unterstrich, Abkürzung, Verwendungszweck, Mengenangabe aus einer Verarbeitungsanweisung. Welche Muster genau, steht **nur in der Regel**.

Die übrigen Zeilen (Adjektiv statt Zustand, Doppelname, Mehrzahl, unspezifisch und alle Zeilen aus Teil 2) brauchen Urteil: Sie bleiben verboten, werden aber nicht automatisch erkannt — beim Anlegen und im Audit (§18) prüfen.

## Verwandte Regeln
- `regelwerk-gp-12-anti-patterns-v380-teil-2` — §12 Teil 2: Marke, Gewicht, Non-Food
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Benennungsschema
- `regelwerk-gp-61-singular-pflicht-produktnamen-v380-teil-2` — §6.1 Singular-Pflicht
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate
- `regelwerk-gp-1820-governance-merksaetze-v380` — §18 Anti-Pattern-Check im Audit
