---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Verbotene GP-Namensmuster
zweck: Listet die verbotenen GP-Namensmuster mit Problem und korrekter Schreibweise.
---
# Regelwerk GP §12 — Anti-Patterns

> **Regelt:** Welche GP-Namensmuster verboten sind und wie der Name stattdessen zu lauten hat.

**Warum:** Ein GP-Name beschreibt das Produkt, das gekauft wird — nicht, was die Küche damit tut. Verwendungszweck, Verarbeitung, Abkürzungen und Marken machen aus einem Produkt viele Schein-GPs, die nicht mehr zusammengeführt werden können.

## §12 Anti-Patterns (so NICHT)

| Falsch | Problem | Richtig |
|--------|---------|---------|
| `Zwiebel_fein_gewuerfelt` | Zuschnitt im Namen statt in Attributen | `Zwiebel: frisch, Würfel 5 mm` |
| `Currypulver_zum_Abschmecken` | Verwendungszweck im Namen | `Currypulver Madras: trocken, gemahlen` |
| `fetter_Fischfilet` | Adjektiv statt Zustand | `Fischfilet: frisch, fettreich, filetiert` |
| `Saft_von_3_Zitronen` | Verarbeitungsanweisung | `Zitrone: frisch, Saft` mit `is_derivat=1`, `derivat_von_gp_id` → Zitrone (§11.2) |
| `getr._Aprikosen` | Abkürzung + Plural | `Aprikose: getrocknet, ganz` |
| `Zweige_Rosmarin` | Verpackungsform im Namen | `Rosmarin: frisch, ganz` |
| `Alter_Balsamico` | Unspezifisch | `Balsamico: flüssig, gereift / (Aceto Balsamico Tradizionale)` |
| `A1_Steak_Sauce` | Markenname als Produktname (außer §5-Ausnahmen: Getränke, Süßwaren/Eis-Markenartikel) | → Lieferantenartikel, generisches GP `Steaksauce` |
| `Ei` | Singular statt Plural bei Sammelware (§6.1b) | `Eier: frisch, Größe M` |
| `Linse` | Singular statt Plural bei Sammelware (§6.1b) | `Linsen: rot, trocken` |
| `doppelter_Espresso` | Zubereitungsanweisung | gehört ins Rezept, nicht GP |
| `karamellisierte_Mandeln` | Verarbeitung = Basisrezept | `Mandeln: trocken, ganz` als GP (Sammelware §6.1b) |
| `pH-neutrales_Pulver` | Keine Produktbezeichnung | spezifischen Produktnamen verwenden |
| `Zwiebel: frisch, Wuerfel 5 mm` | Umschreibung `ae/oe/ue/ss` im GP-Namen (gilt nur für Dateinamen) | `Zwiebel: frisch, Würfel 5 mm` |
| `Broetchen: 70 g pro Stueck` | Umschreibung `ae/oe/ue/ss` im GP-Namen | `Brötchen: 70 g pro Stück` |
| `Serviette: frisch` | Non-Food als Lebensmittel-GP angelegt | WG 16: `Serviette: Papier, 2-lagig, 33 x 33 cm` (§6.5) |
| `Rinderknochen TK a 5 kg/Karton` | Lebensmittel mit Gebinde-Wort ins Non-Food gezogen; Karton ist Gebinde (§7.1) | bleibt Lebensmittel-GP |
| Non-Food-GP als Zutat in der Zutatenliste | Non-Food ist als Zutat gesperrt | Zubehör & Verpackung an der Darreichung (Basisrezepte §15) |

## Mechanisch geprüft

Die Regel `gp.12.antipattern` (Pflegeseite *Regeln*) prüft den GP-Namen auf die Muster, die sich eindeutig erkennen lassen — Unterstrich, Abkürzung, Verwendungszweck, Mengenangabe aus einer Verarbeitungsanweisung. Welche Muster genau, steht **nur in der Regel**.

Die übrigen Zeilen (Adjektiv statt Zustand, Marke, Singular bei Sammelware, unspezifisch, keine Produktbezeichnung) brauchen Urteil: Sie bleiben verboten, werden aber nicht automatisch erkannt — beim Anlegen und im Audit (§18) prüfen.

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter` — §6 Benennungsschema
- `regelwerk-gp-61-singular-pflicht-produktnamen` — §6.1 Singular-Pflicht & Sammelware
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker` — §5+§10 Markenregel
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate
- `regelwerk-gp-1820-governance-merksaetze` — §18 Anti-Pattern-Check im Audit

## Changelog
- 2026-10-13: Abschnitt „Mechanisch geprüft“ (Verweis auf `gp.12.antipattern`, Spec 81 E) und „Warum“ ergänzt; Tabelle unverändert.
- 2026-10-16: Umlaute in Beispielen/Vokabular (Dominique)
- 2026-10-16: Non-Food-Anti-Patterns ergänzt (WG 16, Dominique)
