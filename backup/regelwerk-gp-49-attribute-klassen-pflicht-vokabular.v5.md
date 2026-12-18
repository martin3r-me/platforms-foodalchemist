---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Attribute-Klassen & kontrolliertes Pflicht-Vokabular
zweck: Legt die Attribut-Klassen eines GP und die zugelassenen Werte je Klasse fest.
---
# Regelwerk GP §4+§9 — Attribute-Klassen & Pflicht-Vokabular

> **Regelt:** Welche Attribut-Klassen ein GP hat und welche Werte in jeder Klasse zugelassen sind.

## §4 Attribute (KEINE Klassen)

Attribute beschreiben den Zustand, **sie definieren keinen eigenen Produkttyp**. Sie kommen ins Benennungsschema (§6, siehe eigenes Dossier).

| Attribut-Klasse | Werte |
|-----------------|-------|
| **Zustand** | frisch, tiefgekühlt, trocken, konserviert, gepökelt, geräuchert, luftgetrocknet |
| **Verarbeitung** | roh, gegart, blanchiert, sous-vide, mariniert, fermentiert, eingelegt, pasteurisiert, konzentriert, pulverförmig, flüssig, geschnitten/Würfel/Brunoise/Streifen/Scheiben/geraspelt/gerieben/püriert/gehackt/filetiert/Mittelstück/geschält/entkernt |
| **Form (Geometrie)** | Ganz, Halbiert, Geviertelt, Filet, Portion, Püree, Pulver, Granulat |
| **Zusatz (Diaet/Religion)** | vegan, vegetarisch, halal, koscher, glutenfrei, laktosefrei |
| **Zusatz (Nachhaltigkeit/Bio)** | Bio, Demeter, Bioland, Naturland, MSC, ASC |

> Maß-Angaben (z. B. `Würfel 10 mm`, `Streifen 8 mm`, `Brunoise 2 mm`) gehören in die Verarbeitungs-Bezeichnung.

---

## §9 Pflicht-Vokabular

### Zustand
`frisch, tiefgekühlt (Kurzform: TK), trocken, konserviert, gepökelt, geräuchert, luftgetrocknet`

> **Ab v3.6 (Dominique 19.10.2026): `gepökelt`, `geräuchert`, `luftgetrocknet` sind eigene Zustandswörter** (vorher Verarbeitung). Kassler = `geräuchert`, Kochschinken = `gepökelt`, Serrano = `luftgetrocknet`.
> **Vorrang bei mehreren Behandlungen:** `luftgetrocknet` > `geräuchert` > `gepökelt`. Ist die Behandlung aus dem Artikel nicht erkennbar, bleibt er auf der Restliste — keine automatische Zuordnung.
> **TK und behandelt:** Die Behandlung ist der Zustand, `TK` steht als Zusatz im Namen (`Räucherlachs: geräuchert, TK, geschnitten`). Lagerzone: Behandlung = Kühlung, mit `TK` = Tiefkühlung. TK und Nicht-TK bleiben verschiedene GPs.
> `TK` ist die zugelassene Abkürzung für `tiefgekühlt`. Im Produktnamen kann beides verwendet werden — bevorzugt `TK` (kürzer, in Catering-Praxis etabliert).

### Verarbeitung
`roh, gegart, blanchiert, sous-vide, mariniert, fermentiert, eingelegt, pasteurisiert, konzentriert, pulverförmig, flüssig, geschnitten, Würfel <mm>, Brunoise <mm>, Streifen <mm>, Scheiben <mm>, geraspelt, gerieben, püriert, gehackt, filetiert, Mittelstück, geschält, entkernt, halbiert, geviertelt`

### Form (Geometrie)
`Ganz, Filet, Portion, Püree, Pulver, Granulat`

> `Granulat` = körniges/krosses Schüttgut: Crunch, Knusperstreusel, Streusel, Crumble, Knusperperlen, Dekor-Granulat (typisch WG 13.6 Dekokomponenten / 13.5 Dessertkomponenten). Abgrenzung: `Pulver` = fein/staubfein (Mousse-Pulver, Dekor-Pulver), `Granulat` = körnig/krosse Stückchen.
> **`Portion` ist KEIN Default für Schüttgut:** `Portion` nur für einzeln portionierte Stücke MIT Stückgrammatur (§7, siehe Dossier „§7+§8"). Lose Ware (Dosen/Eimer/Streusel) bekommt `Granulat` / `Pulver` / keine Form — nie `Portion`.

### Zusatz — Diät/Religion
`vegan, vegetarisch, halal, koscher, glutenfrei, laktosefrei`

### Zusatz — Nachhaltigkeit / Qualitätszeichen
`Bio, Demeter, Bioland, Naturland, MSC, ASC, Dry Aged <Tage>, Sashimi-Qualität, ohne Zusatzstoffe, Convenience`

> Bei neuen Begriffen, die noch nicht im Vokabular stehen → Owner (siehe Dossier „§18+§20 Governance") entscheidet über Aufnahme.

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter` — §6 Benennungsschema
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben` — §7+§8 Grammatur & Pflichtangaben
- `regelwerk-gp-313-convenience-klasse-detail-wg-13` — §3.13 Convenience-Subtypen 13.5/13.6
- `regelwerk-gp-1820-governance-merksaetze` — §18 Vokabular-Erweiterung durch den Owner
