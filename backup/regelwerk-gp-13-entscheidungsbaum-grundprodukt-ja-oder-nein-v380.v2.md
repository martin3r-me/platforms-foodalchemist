---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Entscheidungsbaum Grundprodukt ja oder nein
zweck: Fuehrt in vier Schritten zur Entscheidung, ob etwas ein GP, ein Derivat, ein Basisrezept oder nur ein Rezeptschritt ist.
---
# Regelwerk GP §13 — Entscheidungsbaum: Grundprodukt ja oder nein? (v3.8.0)

> **Regelt:** Ob ein Begriff als Grundprodukt angelegt wird, als Derivat, als Basisrezept oder gar nicht.

## §13 Entscheidungsbaum: Grundprodukt — ja oder nein?

```
Ist es ein einzelner, kaufbarer Rohstoff?
├── JA → Grundprodukt
│   └── Hat es einen Markennamen?
│       ├── JA → §5 prüfen (Marke nur als Ausnahme; sonst §8.19)
│       │       ├── Rezepturware (mehrere Zutaten: WG 13, Salat, belegt, Bäckerei, Fleischersatz, Feinkost/Saucen, Würzmischung/Brühe)? → Marke/Hersteller als Klammer-Zusatz (§5 Ausnahme 3); Händler ohne Marke → ohne Klammer, `marke_offen`
│       │       ├── Getränk (WG 15)? → Gattung + Hersteller: Marke in die Klammer; Markenprodukt ohne Gattungsnamen: Marke bleibt Name (§5 Ausnahme 1)
│       │       ├── keine vergleichbare messbare Spezifikation (begründen) sowie Süßwaren/Eis-Markenartikel, §5 → Marke ins GP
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

---

## Verwandte Regeln
- `regelwerk-gp-510-markenregel-4-punkt-tiebreaker-v380` — §5+§10 Markenregel (Marke nur als Ausnahme)
- `regelwerk-gp-819-messbare-qualitaetsmerkmale` — §8.19 Messbare Qualitätsmerkmale
- `regelwerk-gp-111-derivate-konservierungs-derivate` — §11.1 Konservierungs-Derivate
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Nebenprodukt-Derivate
- `regelwerk-gp-12-anti-patterns-v380` — §12 Anti-Patterns