---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Entscheidungsbaum Grundprodukt ja oder nein
zweck: Fuehrt in vier Schritten zur Entscheidung, ob etwas ein GP, ein Derivat, ein Basisrezept oder nur ein Rezeptschritt ist.
---
# Regelwerk GP §13 — Entscheidungsbaum: Grundprodukt ja oder nein?

> **Regelt:** Ob ein Begriff als Grundprodukt angelegt wird, als Derivat, als Basisrezept oder gar nicht.

## §13 Entscheidungsbaum: Grundprodukt — ja oder nein?

```
Ist es ein Lebensmittel oder Getränk (wird gegessen/getrunken oder ist Hilfsstoff der Speise)?
├── NEIN → Non-Food: WG 16, Naming §6.5, keine Allergen-/Nährwert-Pflicht
└── JA   → weiter wie bisher:

Ist es ein einzelner, kaufbarer Rohstoff?
├── JA → Grundprodukt
│   └── Hat es einen Markennamen?
│       ├── JA → §5 prüfen (Marke nur als Ausnahme; sonst §8.19)
│       │       ├── keine vergleichbare messbare Spezifikation (begründen) sowie Getränke (WG 15) und Süßwaren/Eis-Markenartikel, §5 → Marke ins GP
│       │       └── sonst → generisches GP mit messbarem Merkmal (§8.19), Marke nur am Lieferantenartikel
│       └── NEIN → direkt als generisches GP
│
├── NEIN, es ist verarbeitet (z. B. karamellisiert, mariniert in Sauce)
│   └── Verändert Säure/Salz/Fermentation den Charakter? (§11)
│       ├── JA → eigener GP (Derivat)
│       └── NEIN → Basisrezept mit GP-Zutaten
│
└── NEIN, es ist eine Zubereitungsanweisung
    └── gehört ins Rezept, NICHT als GP
```

> §5 Markenregel → Dossier „§5+§10 Markenregel", messbare Merkmale → Dossier „§8.19". §11 Derivate → Dossiers „§11.1" und „§11.2".

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker` — §5+§10 Markenregel (Marke nur als Ausnahme)
- `regelwerk-gp-819-messbare-qualitaetsmerkmale` — §8.19 Messbare Qualitätsmerkmale
- `regelwerk-gp-111-derivate-konservierungs-derivate` — §11.1 Konservierungs-Derivate
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate
- `regelwerk-gp-12-anti-patterns` — §12 Anti-Patterns
