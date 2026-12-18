---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.5a — Fertigungstiefe im Rezeptnamen sichtbar machen (FF/HF)
zweck: Legt fest, dass zugekaufte Fertig- und Halbfertigprodukte am Namen erkennbar sein müssen und wie der Marker aufgebaut ist.
tags: [regelwerk, basisrezepte, naming, convenience, fertigungstiefe, ff, hf]
---
# Regelwerk Basisrezepte — §1.5a Convenience-Kennzeichnung FF/HF

> **Regelt:** Dass die Fertigungstiefe eines Rezepts als letzter Klammer-Zusatz im Namen steht und dem Feld `recipes.fertigungstiefe` folgt.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

### §1.5a Convenience-Kennzeichnung (Fertigungstiefe im Namen)

**Neu 2026-07-01 (User-Freigabe).** Ist ein Rezept ein zugekauftes Fertig- oder Halbfertigprodukt, MUSS das am **Namen** erkennbar sein — sonst verschwimmt es mit einer From-Scratch-Zubereitung gleichen Namens (z.B. echter `Fond: Gemüsebrühe hell klar` aus Gemüse/Karkassen vs. aus Pulver). Der Marker steht als **letzter Klammer-Zusatz** (nach evtl. Version/Diät-Varianten) und **folgt immer dem Feld `recipes.fertigungstiefe`** — Name und Flag sind stets konsistent.

| `fertigungstiefe` | Marker | Bedeutung |
|---|---|---|
| `convenience` | `(FF)` | fix und fertig — Kern ist ein Fertig-GP (WG 13.x), nur erwärmen/anrichten |
| `teilfertig` | `(HF)` | halbfertig — Fertig-Komponente + eigene Ergänzung |
| `from_scratch` | *(kein Marker)* | komplette Eigenleistung (Default) |

**Optionale Basis-Form:** Wenn die Convenience-Basis nicht offensichtlich ist, wird sie **im selben Klammer-Zusatz nach Komma** ergänzt. Kontrolliertes Vokabular: `Pulver · Paste · Konzentrat · TK · Konserve`. (FF/HF = Aufwand, Basis-Form = Herkunft der Basis — unabhängig: ein Pulver kann FF *oder* HF sein.)

| Fall | Name |
|---|---|
| Bayrisch Creme aus Pulver, aufgeschlagen | `Mousse: Bayrisch Creme (HF, Pulver)` |
| Gemüsebrühe nur mit Wasser angerührt | `Fond: Gemüsebrühe hell klar (FF, Pulver)` |
| Hollandaise-Konserve, nur erwärmt | `Sauce: Hollandaise (FF, Konserve)` |
| Sauce aus Fond-Konzentrat + eigene Reduktion | `Sauce: … (HF, Konzentrat)` |

- **Position:** ganz am Namensende, nach anderen Varianten — z.B. `Püree: Erbse (Fein) (HF, Pulver)`.
- **Präzedenz:** „FF“ ist in den Broich-Necta-Namen bereits etabliert (z.B. „Sellerie Püree geröstet FF“, „Kalb Jus FF“) → wird auf das kontrollierte `(FF)`-Format normalisiert.
- **Gesetzt** bei Kennzeichnung/Anreicherung gemeinsam mit `fertigungstiefe`. Trigger: wertgebende Zutat ist Fertig-/Convenience-GP aus WG 13.x → `convenience`; Fertig-Komponente + eigene Ergänzung → `teilfertig`.
- **Abgrenzung Ersatz-Logik:** Der Marker kennzeichnet das *einzelne* Rezept. Die Verknüpfung „Fertig ↔ Selbst“ (make/buy) ist separat (FoodAlchemist-Äquivalenz `component_equivalents`).

## Verwandte Regeln
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.1 Slot-Reihenfolge, Fertigungs-Marker zuletzt
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5 Variante/Diskriminator vor dem Marker
- `regelwerk-basisrezepte-2-verarbeitungs-reduktion-brunoise-roh-form` — §2 F2.1 Convenience-Zukauf-Kriterium
