---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Benennungsschema, Doppelnamen & Fremdwoerter
zweck: Legt die vollstaendige Syntax eines GP-Namens fest, inklusive Doppelnamen und Fremdwort-Behandlung.
---
# Regelwerk GP §6 — Benennungsschema, Doppelnamen & Fremdwörter

> **Regelt:** Aus welchen Slots ein GP-Name besteht, welche Trennzeichen gelten und wie Doppelnamen und Fremdwörter geschrieben werden.

## §6 Benennungsschema

### Vollständige Syntax

```text
[Produktname [Marke]]: [Eigenschaft], [Herkunft], [Zustand/Zuschnitt], [Grammatur] / ([Dosierung], [Zusatz], [Bio])
```

> **Kein Untergruppen-Präfix.** Der Produkttyp aus §3 (siehe Dossier „§3 Strukturbaum") ist die Ordner-Zuordnung im Vault (`03.01_Grundprodukte/01_Gemuese_Blattsalat/`) und das `produkttyp`-Feld im YAML — er steht NICHT vor dem Produktnamen.

| Feld | Pflicht? | Beschreibung | Beispiel |
|------|----------|-------------|----------|
| Produktname | Pflicht | Grundbezeichnung im Singular / Lemma-Form (siehe Dossier „§6.1 Singular-Pflicht") | `Möhre`, `Rinderfilet` |
| Marke | Bedingt | Nur als Ausnahme nach §5 (keine vergleichbare Spezifikation sowie Getränke (WG 15) und Süßwaren/Eis-Markenartikel) | `Valrhona Dulcey` |
| Eigenschaft | Pflicht | Zustand aus §4 | `frisch`, `tiefgekuehlt` |
| Herkunft | Optional | Region/Land | `regional`, `Argentinien`, `Nordsee` |
| Zustand/Zuschnitt | Pflicht | Verarbeitung aus §4 | `ganz`, `Würfel 10 mm`, `filetiert` |
| Grammatur | Bedingt | Pflicht bei Portion (§7, siehe Dossier „§7+§8") | `200 g`, `180 g pro Stück` |
| Dosierung | Optional | In Klammern, Einsatzmenge | `20 g pro 1 l`, `30 ml pro 1 l Wasser` |
| Zusatz | Optional | Diät/Religion + Nachhaltigkeit | `vegan`, `glutenfrei`, `Bio`, `MSC` |

**Trennzeichen:**
- Doppelpunkt `:` — trennt Name Untergruppe, Produktname und Eigenschaften
- Komma `,` — trennt Eigenschaften
- Schrägstrich `/` — leitet Klammer-Block ein
- Runde Klammern `()` — umschließen Dosierung, Zusatz, Bio

### §6.2 Doppelnamen

Wenn ein Produkt zwei gleichwertige gängige Namen hat → beide durch `/` getrennt, gängigerer zuerst:
```text
Garnelen / Shrimps: TK, geschält, 16/20
Auberginen / Melanzani: frisch, ganz / (vegan)
Sahne / Rahm: frisch, 30 % / (vegetarisch)
```

Maximal 2 Namen — weitere Synonyme ins YAML-Feld `synonyme` (siehe Dossier „§14 Synonyme-Logik").

### §6.3 Fremdwörter

Fachbegriff bleibt, deutsche Übersetzung in Klammern:
```text
Brunoise (Feinwürfel) 2 mm
Julienne (Streifen) 3 mm
Concassée (Tomatenwürfel)
Mirepoix (Suppengemüse)
```

### §6.4 Schreibweise: echte Umlaute und ß

Im GP-Namen stehen echte Umlaute und ß (`Stück`, `Gemüse`, `Würfel`, `flüssig`, `Brötchen`, `weiß`), nicht `ae/oe/ue/ss`. Das gilt für alle Felder, die in den Namen wandern (Hauptzutat, Zustand, Verarbeitung, Form, Pflichtangabe wie `660 g pro Stück`, Zusatz) und für `sub_category`.

**Ausnahme:** Eigenname, Marke oder Fremdwort, wo `ae/oe/ue/ss` stehen (`Hoegaarden`, `Feuer`, `Quelle`, `Mousse`, `Baguette`). Im Zweifel entscheidet der Owner (§18).

„Umlaute auflösen“ (`ae/oe/ue/ss`) gilt **nur für Dateinamen und Slugs** (§15), nie für den GP-Namen.

**Lesen ist tolerant:** Matcher, Dublettenprüfung und Parser erkennen beide Schreibweisen als gleich; Bestandsnamen bleiben gültig.

## Verwandte Regeln
- `regelwerk-gp-61-singular-pflicht-produktnamen` — §6.1 Singular-Pflicht
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker` — §5+§10 Markenregel (Marke nur als Ausnahme)
- `regelwerk-gp-66-geschmackszutat` — §6.6 Geschmackszutat als erste Eigenschaft
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular` — §4+§9 Attribute & Pflicht-Vokabular
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben` — §7+§8 Grammatur & Pflichtangaben
- `regelwerk-gp-14-synonyme-logik` — §14 Synonyme-Logik
- `regelwerk-gp-65-non-food-benennung-pflichtangaben` — §6.5 Non-Food-Syntax (WG 16)
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen` — §3 Strukturbaum
