---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Entscheidungsbaum Grundprodukt ja oder nein
zweck: Führt in vier Schritten zur Entscheidung, ob etwas ein GP, ein Derivat, ein Basisrezept oder nur ein Rezeptschritt ist.
---
# Regelwerk GP §13 — Entscheidungsbaum: Grundprodukt ja oder nein? (v3.10.0)

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Ast für Teile einer Rohware (Derivat, ein Wort) ergänzt; Non-Food-Einstieg ergänzt; Marke steht nur noch in der Klammer und nur bei Rezepturware laut Gattungsliste; Ast für nicht belegte Angaben ergänzt; Ast für Sets (Entscheid Dominique 14.11.2026).

> **Regelt:** Ob ein Begriff als Grundprodukt angelegt wird, als Derivat, als Basisrezept oder gar nicht.

## §13 Entscheidungsbaum: Grundprodukt — ja oder nein?

```
Ist es ein Lebensmittel oder Getränk (wird gegessen/getrunken oder ist Hilfsstoff der Speise)?
├── NEIN → Non-Food: WG 16, Benennung nach `regelwerk-gp-65-non-food-benennung-pflichtangaben`, keine Allergen-/Nährwert-Pflicht
└── JA   → weiter:

Ist es ein einzelner, kaufbarer Rohstoff?
├── JA → Grundprodukt
│   ├── Hat es einen Markennamen?
│   │   ├── JA → Die Marke steht nie im Namen, nur als Klammer `/ (Marke)`:
│   │   │       ├── Rezepturware? Das entscheidet allein die Gattungsliste (`regelwerk-gp-51-rezepturware-gattungsliste`; dazu zählen auch Süßwaren/Eis-Markenartikel und Kuvertüre) → Marke/Hersteller in die Klammer (`regelwerk-gp-52-marke-klammer-eigenmarken`); Händlername nie; Marke nicht belegt → ohne Klammer, `marke_offen`
│   │   │       ├── Getränk (WG 15)? → Gattung + Hersteller: Marke in die Klammer; Markenprodukt ohne Gattungsnamen (`Coca-Cola`): die Marke ist der Name (`regelwerk-gp-828-getraenke-namen`)
│   │   │       ├── Ware der Nein-Liste (Rohware, Einzelzutat, Wurst; `regelwerk-gp-51-rezepturware-gattungsliste-teil-2`) → generisches GP ohne Marke, mit messbarem Merkmal (§8.19); Marke nur am Lieferantenartikel
│   │   │       └── auf keiner Liste → Prüfliste
│   │   └── NEIN → direkt als generisches GP
│   └── Pflichtangabe oder Zustand nicht belegt?
│       └── JA → nie raten: üblicher Wert aus der Liste + Kennzeichen „angenommen“, sonst ohne Angabe + „offen“ (`regelwerk-gp-91-angabe-nicht-belegt`); Zustand nach Lagerung (`regelwerk-gp-92-zustand-nach-lagerung`)
│
├── NEIN, es ist ein Teil einer Rohware, in der Küche gewonnen (Saft, Abrieb, Parüren, Knochen)
│   └── Derivat §11.2: Name ein Wort wie in der Küche, `Zitronensaft: frisch` (nie `Zitrone: Saft, frisch`), Mutter in `derivat_von_gp_id`
│
├── NEIN, es ist verarbeitet (z. B. karamellisiert, mariniert in Sauce)
│   └── Verändert Säure/Salz/Fermentation den Charakter? (§11)
│       ├── JA → eigener GP (Derivat)
│       └── NEIN → Basisrezept mit GP-Zutaten
│
├── NEIN, es ist ein Set mehrerer Waren (Lunchpaket: Brötchen, Riegel, Apfel, Wasser)
│   └── eigenes GP, Fertigware WG 13 mit Marke (`regelwerk-gp-838-fertiggerichte-feinkost-teil-4`); kein Rezeptbaustein
│
└── NEIN, es ist eine Zubereitungsanweisung
    └── gehört ins Rezept, NICHT als GP
```

---

## Verwandte Regeln
- `regelwerk-gp-51-rezepturware-gattungsliste` — §5.1 Rezepturware: wer die Marke trägt
- `regelwerk-gp-52-marke-klammer-eigenmarken` — §5.2 Inhalt der Marken-Klammer
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5+§10 Markenregel
- `regelwerk-gp-91-angabe-nicht-belegt` — §9.1 Angabe nicht belegt
- `regelwerk-gp-65-non-food-benennung-pflichtangaben` — §6.5 Non-Food
- `regelwerk-gp-819-messbare-qualitaetsmerkmale` — §8.19 Messbare Qualitätsmerkmale
- `regelwerk-gp-111-derivate-konservierungs-derivate` — §11.1 Konservierungs-Derivate
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--spezialregeln-v380` — §11.2 Name der Derivate
- `regelwerk-gp-12-anti-patterns-v380` — §12 Anti-Patterns (Teil 2: `regelwerk-gp-12-anti-patterns-v380-teil-2`)
