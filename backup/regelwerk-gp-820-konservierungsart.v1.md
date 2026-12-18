---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Konservierungsart als Pflichtangabe
zweck: Legt fest, dass ein GP mit Zustand „konserviert“ sagt, WORIN bzw. WIE es haltbar gemacht ist.
---
# Regelwerk GP §8.20 — Konservierungsart bei „konserviert“

> **Regelt:** Welche Pflichtangabe ein GP mit Zustand `konserviert` (§9) im Namen trägt. Entscheid Dominique 12.11.2026.

## Warum

„konserviert“ allein sagt nicht, ob die Ware in Öl, Salz, Lake oder Essig liegt. Das ändert Verwendung (Sardellen in Öl vs. Salz-Sardellen wässern), Ausbeute (Abtropfgewicht) und Allergene/Zusatzstoffe (Essig/Sulfit, Öl-Art). Bestand 12.11.2026: 481 GPs „konserviert“, nur ~42 mit Angabe.

## Regel

- Zustand bleibt `konserviert` (§9). Dahinter steht als **Pflichtangabe** die Konservierungsart — Feld *Pflichtangabe*, also nach dem Zustand im Namen.
- Pflicht bei: Fisch & Meeresfrüchte, Gemüse, Pilze, Obst, Hülsenfrüchte, Oliven/Kapern.
- Vokabular (genau diese Schreibweise):
  - `in Öl` — `in Salz` — `in Lake` — `in Essig` — `in Sirup` — `im eigenen Saft` — `natur` (in Wasser/ohne Aufguss)
- Wert **nur aus Artikeldaten/Produktpass** (Bezeichnung, Zutatenliste), nie geschätzt. Nicht belegt → `needs_review`, Grund `konservierungsart_pflicht`.
- „gezuckert“ bei Obst ist kein Ersatz: Obst in Sirup = `in Sirup`.
- Unterschiedliche Konservierungsart = **eigenes GP**.

## Beispiele

- `Sardellenfilet: konserviert, in Öl`
- `Sardellenfilet: konserviert, in Salz`
- `Kapern: konserviert, in Lake`
- `Pfirsich: Hälften, konserviert, in Sirup`
- `Kichererbse: gegart, konserviert, natur`
- `Thunfisch: konserviert, im eigenen Saft`

## Nicht betroffen

- Rezepturware mit eigener Rezeptur (Saucen, Pesto, Konfitüre) — dort zählt §5 Ausnahme 3.
- Konservierungs-Derivate (Sauerkraut, Kimchi, Pickles) — §11.1.

## Verwandte Regeln
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380` — §9 Zustand
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben-v380-teil-2` — §8 Tabelle
- `regelwerk-gp-111-derivate-konservierungs-derivate` — §11.1