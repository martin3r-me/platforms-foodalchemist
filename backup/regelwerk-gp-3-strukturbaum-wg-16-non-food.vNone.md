---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Strukturbaum Warengruppe 16 Non-Food
zweck: Legt die Warengruppe 16 Non-Food mit ihren Untergruppen fest und grenzt sie gegen die Lebensmittel-Warengruppen ab.
---
# Regelwerk GP §3 — Strukturbaum Warengruppe 16 Non-Food

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Verweise auf die gültigen Fassungen des Strukturbaums umgestellt. Regelklärung 14.11.2026: Getränkegas, Sahnekapseln.

> **Regelt:** Welche Untergruppen die Warengruppe 16 Non-Food hat und wie sie sich von den Lebensmittel-Warengruppen 01–15 abgrenzt.

## §3 Strukturbaum — Warengruppe 16 Non-Food

Anlass (Dominique, 2026-10-16): Reinigung, Einweg, Verpackung, Kleidung, Deko, Büro und Küchenbedarf kommen über dieselben Lieferanten wie Lebensmittel und sollen **bestellbar, lagerbar und inventierbar** sein, ohne die Lebensmittel-Regeln zu stören (Allergene, Nährwerte, Zustand, Aroma). Es gibt **eine** Warengruppe 16 mit Unterkategorien. Gekauftes **und** gemietetes Geschirr hängen am selben GP (16.6).

```text
16 Non-Food   (kein Lebensmittel; Seed wie die 15 WG, Teams dürfen anpassen, §3-Kopf v3.4.1)
   ├── 16.1 Reinigung & Hygiene          (Reiniger, Spülmittel, Desinfektion, Müllbeutel, Putztuch, Schwamm, Seife, Papierhandtuch, Toilettenpapier)
   ├── 16.2 Einweg & Verpackung          (Einwegbecher/-teller, Alufolie, Frischhaltefolie, Backpapier, Gefrierbeutel, To-go-Box, Strohhalm, Holzspieß, Etikett)
   ├── 16.3 Küchenbedarf & Kleingeräte   (Schneebesen, Thermometer, Messbecher, Backblech, GN-Behälter, Kochlöffel)
   ├── 16.4 Arbeitskleidung & Schutz     (Handschuh, Schürze, Kochjacke, Kochhose, Haarnetz, Schutzbrille)
   ├── 16.5 Deko & Tischkultur           (Serviette, Kerze, Tischdecke, Tischset, Lampion, Korb/Box als Ausstattung)
   ├── 16.6 Geschirr & Ausstattung       (Speiseteller, Tassen, Gläser, Besteck, Platten — GEKAUFT und GEMIETET am selben GP)
   └── 16.7 Büro & Sonstiges             (Kugelschreiber, Batterie, Kassenrolle, Feuerzeug)
```

- Die Unterkategorien stehen als Unterkategorien der WG 16 in der Sub-Kategorien-Tabelle (kontrolliertes Vokabular wie bei den anderen WG).
- Anlage per Kommando `foodalchemist:nonfood-einrichten` (idempotent), nicht per Migration.
- **Kein Zustand, keine Verarbeitung, keine Form (Geometrie)** — das Vokabular §9 gilt hier nicht.
- Ein Artikel gehört **entweder** in WG 1–15 **oder** in WG 16, nie in beide. Zweifelsfall: Backtrennspray ist Lebensmittel-Hilfsstoff (WG 10/12), Backpapier ist Non-Food.
- **Getränkegas** (CO2/N2-Füllung für die Zapfanlage) ist Betriebsmittel: WG 16, wie Trockeneis in 16.3. Name `Getränkegas`, dahinter Mischung und Füllmenge: `Getränkegas: CO2/N2 70/30, 50 l`. Die Mischung nur mit Beleg; sonst steht der Fantasiename in der Klammer: `Getränkegas: 50 l / (Beveragemix70)`. Falsch: Getränkegas als Zusatzstoff in WG 10 oder `Beveragemix70: 50 l`.
- **Sahnekapseln** (N2O für Sahnesiphons) sind Betriebsmittel wie Getränkegas: WG 16, nicht WG 12 (`regelwerk-gp-316-heimat-tabelle-teil-5`). Falsch: Sahnekapsel als Zusatzstoff E942 in WG 12.

## Verwandte Regeln
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-v380` — Warengruppen 01–08 & Status des 15er-Sets
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-2-v380` — Warengruppen 09–15
- `regelwerk-gp-65-non-food-benennung-pflichtangaben` — §6.5 Naming, §8.18 Pflichtangaben Non-Food
