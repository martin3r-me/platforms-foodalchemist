---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.5a — Zukauf im Rezeptnamen kennzeichnen: nur `(Zukauf)`; halbfertig steht nur im Feld
zweck: Legt fest, dass ein fertig gekauftes Basisrezept am Namen den Marker `(Zukauf)` trägt und dass halbfertig nur im Feld Fertigungstiefe steht, nie im Namen.
tags: [regelwerk, basisrezepte, naming, convenience, fertigungstiefe, zukauf, ff, hf]
---
# Regelwerk Basisrezepte — §1.5a Convenience-Kennzeichnung FF/HF

> **Stand:** 13.11.2026 (Entscheid Dominique). Der einzige Marker im Namen ist jetzt `(Zukauf)`; `(FF)`, `(HF)` und die Basis-Form in der Klammer entfallen.

> **Regelt:** Wie ein fertig gekauftes Basisrezept am Namen erkennbar ist und wo „halbfertig“ steht. Ausführlich und bei Widerspruch maßgeblich: `regelwerk-basisrezepte-17-zukauf-dubletten-lauf` (§17).

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

### §1.5a Convenience-Kennzeichnung (nur `(Zukauf)`)

**Warum:** Ein zugekauftes Fertigprodukt darf nicht mit einer selbst hergestellten Zubereitung gleichen Namens verschwimmen. Die alten Kürzel „FF“ (fix und fertig) und „HF“ (halbfertig) kennt das System nicht; es baut `(Zukauf)`.

**Regel**
1. **Ein Marker:** Im Namen steht nur `(Zukauf)`. Er steht, wenn die Komponente fertig gekauft und nicht selbst hergestellt wird.
2. **Position:** `(Zukauf)` ist eine eigene Klammer und immer die letzte, nach allen Varianten-Klammern (§1.5).
3. **Kein `(FF)`, kein `(HF)`:** Beide gibt es nicht mehr. Aus „FF“ in Altnamen wird `(Zukauf)`.
4. **Keine Basis-Form im Namen:** `Pulver`, `Paste`, `Konzentrat`, `TK`, `Konserve` stehen nicht mehr in der Klammer.
5. **Halbfertig steht nur im Feld:** Enthält ein selbst hergestelltes Rezept mindestens eine Fertigzutat (zugekaufte, fertig zubereitete Zutat), steht im Feld Fertigungstiefe `teilfertig`. Der Name bleibt ohne Marker. Es gibt keinen Schwellenwert und keine Ausnahme: Auch Ingwerpaste, TK-Fruchtpüree, Senf und Tomatenmark zählen.
6. **Name folgt Feld:** Name und Feld `recipes.fertigungstiefe` stimmen immer überein.

| `fertigungstiefe` | Im Namen | Bedeutung |
|---|---|---|
| `convenience` | `(Zukauf)` | fertig gekauft, nur erwärmen oder anrichten |
| `teilfertig` | *(kein Marker)* | selbst hergestellt, mindestens eine Fertigzutat |
| `from_scratch` | *(kein Marker)* | komplette Eigenleistung (Standard) |

**Beispiele (richtig)**
- `Hollandaise: Klassisch (Zukauf)` — fertig gekauft
- `Hollandaise: Klassisch` — selbst hergestellt; beide dürfen nebeneinander stehen
- `Püree: Erbse (Fein) (Zukauf)` — Variante zuerst, `(Zukauf)` zuletzt
- Chutney mit 15 g Ingwerpaste auf 850 g Masse: Name ohne Marker, Feld `teilfertig`

**Gegenbeispiele (falsch → richtig)**
- `Sauce: Hollandaise (FF, Konserve)` → `Hollandaise: Klassisch (Zukauf)`
- „Kalb Jus FF“ (Altname) → `Jus: Kalb (Zukauf)`
- `Sauce: Tomate (HF, Basis)` → `Sauce: Tomate`; Feld `teilfertig`
- `Püree: Erbse (Fein) (HF, Pulver)` → `Püree: Erbse (Fein)`; Feld `teilfertig`
- `Hollandaise: Klassisch (Zukauf) (warm)` → `Hollandaise: Klassisch (warm) (Zukauf)`

**Abgrenzung Ersatz-Logik:** Der Marker kennzeichnet das *einzelne* Rezept. Die Verknüpfung „Fertig ↔ Selbst“ (make/buy) ist separat (FoodAlchemist-Äquivalenz `component_equivalents`).

## Verwandte Regeln
- `regelwerk-basisrezepte-17-zukauf-dubletten-lauf` — §17 Zukauf, Fertigungstiefe, Dubletten, Umbenennen durch den Lauf
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.1 Slot-Reihenfolge, `(Zukauf)` zuletzt
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5 Variante/Diskriminator vor dem Marker
- `regelwerk-basisrezepte-2-verarbeitungs-reduktion-brunoise-roh-form` — §2 F2.1 Convenience-Zukauf-Kriterium
