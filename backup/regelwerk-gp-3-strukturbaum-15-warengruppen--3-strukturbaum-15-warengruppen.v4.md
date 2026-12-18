---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Strukturbaum Warengruppen 01-08
zweck: Legt die Warengruppen 01 bis 08 samt Untergruppen fest.
---
# Regelwerk GP §3 — Strukturbaum Warengruppen 01–08

> **Regelt:** Welche Untergruppen die Warengruppen 01–08 haben und welchen Status das 15er-Warengruppen-Set hat.

## §3 Strukturbaum — 15 Warengruppen + Non-Food

> **v3.4.1 (2026-06-15) — die 15 WG sind ab sofort EMPFEHLUNG (Seed), nicht mehr unveraenderlich.** User-Entscheidung „jeder Kunde ist anders": Jedes Team darf eigene Warengruppen anlegen, umbenennen und loeschen (Food-Alchemist-Modul → Einstellungen → Warengruppen). Das kanonische 15er-Set wird beim Onboarding als Startpunkt mitgegeben. Schutz laeuft nicht mehr ueber fixe Codes, sondern ueber den **GP-Referenz-Guard** (eine WG mit verknuepften GPs ist nicht loeschbar; Umbenennen haelt den Code stabil → GP-Verknuepfungen bleiben). **Custom-WG haben KEINE §8-Pflichtangaben und keine Necta-Mapping-Regel** — sie sind reine Team-Klassifikation. Die kanonischen Codes 01–15 + die §8-Regeln bleiben verbindliche Grundlage fuer GP-Naming/Export, wo sie genutzt werden.

⚠️ Der Baum enthaelt **nur fachliche Produkttypen** – keine Zustaende oder Verarbeitung.

```text
01 Gemüse & Blattsalat        (verfeinert 2026-06-02 — reine Produkttypen, kein Zustand)
   ├── 01.1 Fruchtgemüse           (Tomate, Paprika, Gurke, Zucchini, Aubergine, Kürbis, Chili)
   ├── 01.2 Wurzel- & Knollengemüse (Kartoffel, Karotte, Sellerieknolle, Rote Bete, Kohlrabi, Pastinake, Topinambur)
   ├── 01.3 Kohlgemüse             (Brokkoli, Blumenkohl, Wirsing, Rotkohl, Weißkohl, Rosenkohl)
   ├── 01.4 Zwiebelgemüse          (Zwiebel, Lauch/Porree, Knoblauch, Schalotte, Frühlingszwiebel)
   ├── 01.5 Blatt- & Stielgemüse   (Spinat, Mangold, Spargel, Fenchel, Staudensellerie, Rhabarber)
   ├── 01.6 Pilze
   ├── 01.7 Blattsalat
   ├── 01.8 Sprossen & Keimlinge
   └── 01.9 Gemüsepüree

02 Obst                       (verfeinert 2026-06-02 — reine Produkttypen, kein Zustand)
   ├── 02.1 Kernobst               (Apfel, Birne, Quitte)
   ├── 02.2 Steinobst              (Kirsche, Pflaume, Pfirsich, Aprikose, Mango, Nektarine, Dattel)
   ├── 02.3 Beerenobst             (Erdbeere, Himbeere, Heidelbeere, Brombeere, Trauben, Cranberry)
   ├── 02.4 Zitrusfrüchte          (Zitrone, Orange, Limette, Grapefruit, Mandarine, Yuzu)
   ├── 02.5 Exotische Früchte      (Ananas, Banane, Kiwi, Passionsfrucht, Papaya, Granatapfel, Feige)
   ├── 02.6 Melonen
   └── 02.7 Obstpüree

03 Kräuter
   ├── Kräuter
   └── Kräutermischungen

04 Fleisch, Geflügel & Wild   (Gliederung nach TIERART, User-Entscheidung 2026-06-02 —
                               Produkttyp/Zuschnitt → Feld verarbeitung/form, Allergen → tags)
   ├── 04.1 Rind
   ├── 04.2 Kalb
   ├── 04.3 Schwein
   ├── 04.4 Lamm
   ├── 04.5 Geflügel
   ├── 04.6 Wild
   └── 04.7 Wurstwaren             (tierübergreifend: Brüh-/Roh-/Kochwurst, Salami, Mettwurst)

05 Fisch & Meeresfrüchte
   ├── Fisch ganz
   ├── Fisch Filet
   ├── Fisch Portion
   ├── Fisch gegart
   ├── Fisch geräuchert
   └── Meeresfrüchte

06 Molkerei & Eier
   ├── Milchprodukte
   ├── Sahne & Rahm
   ├── Joghurt
   ├── Quark & Frischkäse
   ├── Käse
   ├── Butter & Fette
   ├── Eier
   └── Laktosefreie Produkte

07 Getreide & Hülsenfrüchte
   ├── Reis
   ├── Getreide
   ├── Pseudogetreide
   ├── Hülsenfrüchte trocken
   └── Hülsenfrüchte (vorgegart/Konserve)

08 Teigwaren
   ├── Teigwaren
   └── Teigwaren vorgegart
```

## Verwandte Regeln
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-2` — Warengruppen 09–15
- `regelwerk-gp-313-convenience-klasse-detail-wg-13` — §3.13 Convenience (WG 13)
- `regelwerk-gp-3-strukturbaum-wg-16-non-food` — Warengruppe 16 Non-Food
- `regelwerk-gp-12-ziel-grundprinzip-wasartwie` — §1+§2 WAS/ART/WIE
