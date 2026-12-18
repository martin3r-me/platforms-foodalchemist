---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Verbotene GP-Namensmuster
zweck: Listet die verbotenen GP-Namensmuster mit Problem und korrekter Schreibweise.
---
# Regelwerk GP §12 — Anti-Patterns (v3.8.0)

> **Regelt:** Welche GP-Namensmuster verboten sind und wie der Name stattdessen zu lauten hat.

**Warum:** Ein GP-Name beschreibt das Produkt, das gekauft wird — nicht, was die Küche damit tut. Verwendungszweck, Verarbeitung, Abkürzungen und Marken machen aus einem Produkt viele Schein-GPs, die nicht mehr zusammengeführt werden können.

## §12 Anti-Patterns (so NICHT)

| Falsch | Problem | Richtig |
|--------|---------|---------|
| `Kartoffel: TK, roh, Würfel 10 mm` | Zustand vor Verarbeitung/Zuschnitt (bis v3.7.x) | `Kartoffel: roh, Würfel 10 mm, TK` |
| `Möhre: ganz, frisch / Bund` bzw. Pflichtangabe `Bund` | Formwort in Pflichtangabe | `Möhre: ganz, Bund, frisch` (Feld `form`) |
| `Brot Urkruste: frisch, 750 g` | Gebinde-Gewicht im Namen (§7.1) | `Brot Urkruste: frisch, 750 g pro Stück` nur bei Stückware (`portion`), sonst Gewicht weglassen |
| `Orangensaft: konserviert / (Bio)` | Zustandswort bei trinkfertigem Getränk | `Orangensaft / (Bio)` |
| `Zwiebel_fein_gewuerfelt` | Zuschnitt im Namen statt in Attributen | `Zwiebel: Würfel 5 mm, frisch` |
| `Currypulver_zum_Abschmecken` | Verwendungszweck im Namen | `Currypulver Madras: gemahlen, trocken` |
| `fetter_Fischfilet` | Adjektiv statt Zustand | `Fischfilet: fettreich, filetiert, frisch` |
| `Saft_von_3_Zitronen` | Verarbeitungsanweisung | `Zitrone: Saft, frisch` mit `is_derivat=1`, `derivat_von_gp_id` → Zitrone (siehe §11.2) |
| `getr._Aprikosen` | Abkürzung + Plural | `Aprikose: getrocknet, ganz` |
| `Zweige_Rosmarin` | Verpackungsform im Namen | `Rosmarin: ganz, frisch` |
| `Alter_Balsamico` | Unspezifisch | `Balsamico: flüssig, gereift / (Aceto Balsamico Tradizionale)` |
| `A1_Steak_Sauce` | Markenname als Produktname (außer §5: Getränke-Markenprodukt, Süßwaren/Eis) | → Lieferantenartikel, generisches GP `Steaksauce` |
| `Happy Day Ananassaft: 1 l` | Hersteller vor der Gattung, Gebinde fehlt | `Ananassaft: Tetra Pak 1 l / (Happy Day)` |
| `Brötchen: Gouda, belegt, frisch` (Bäckerei-Rezeptur ohne Hersteller) | Rezepturware (mehrere Zutaten) ohne Marke/Hersteller (§5 Ausnahme 3) | `Brötchen: Gouda, halbiert, belegt, frisch / (Freshcompany)` |
| `Convenience-Sauce / (Chefs Culinar)` | Händlername als Marke; Händler ohne Marke → ohne Klammer, `marke_offen` (§5 Ausnahme 3) | Marke wörtlich aus dem Artikel, sonst ohne Klammer + `marke_offen` |
| `Ei` | Singular statt Plural bei Sammelware (§6.1b) | `Eier: frisch, Größe M` |
| `Linse` | Singular statt Plural bei Sammelware (§6.1b) | `Linsen: rot, trocken` |
| `doppelter_Espresso` | Zubereitungsanweisung | gehört ins Rezept, nicht GP |
| `karamellisierte_Mandeln` | Verarbeitung = Basisrezept | `Mandeln: ganz, trocken` als GP (Sammelware §6.1b) |
| `pH-neutrales_Pulver` | Keine Produktbezeichnung | spezifischen Produktnamen verwenden |

---

## Mechanisch geprüft

Die Regel `gp.12.antipattern` (Pflegeseite *Regeln*) prüft den GP-Namen auf die Muster, die sich eindeutig erkennen lassen — Unterstrich, Abkürzung, Verwendungszweck, Mengenangabe aus einer Verarbeitungsanweisung. Welche Muster genau, steht **nur in der Regel**.

Die übrigen Zeilen (Adjektiv statt Zustand, Marke, Singular bei Sammelware, unspezifisch, keine Produktbezeichnung) brauchen Urteil: Sie bleiben verboten, werden aber nicht automatisch erkannt — beim Anlegen und im Audit (§18) prüfen.

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Benennungsschema
- `regelwerk-gp-61-singular-pflicht-produktnamen-v380` — §6.1 Singular-Pflicht & Sammelware
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5+§10 Markenregel
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate
- `regelwerk-gp-1820-governance-merksaetze-v380` — §18 Anti-Pattern-Check im Audit