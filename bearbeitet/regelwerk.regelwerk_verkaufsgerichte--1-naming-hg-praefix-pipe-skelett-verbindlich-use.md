---
typ: regelwerk.vk
thema: VK (Verkaufsgerichte)
sub_thema: Namens-Skelett aus HG-Kürzel und Pipe-getrennten Bausteinen
zweck: Legt die verbindliche Namens-Struktur eines Verkaufsgerichts fest und was aus dem Namen ersatzlos herausfällt.
gilt_fuer: VK-Verkaufsgerichte (recipes.is_sales_recipe=1), Menü-/Foodbook-Gerichte
tags: [regelwerk, regel, vk, verkaufsgerichte, naming, hg_praefix, pipe_skelett, verbote]
---
# Regelwerk VK §1–§1.2 — HG-Präfix, Pipe-Skelett & Verbote

> **Regelt:** Wie ein Verkaufsgericht heisst — HG-Kürzel, Pipe-getrennte Bausteine — und was im Namen nichts zu suchen hat.

> **Abgrenzung — WICHTIG.** [[Regelwerk_Basisrezepte]] §1 (`Typ: Bezeichnung`, z.B. `Sorbet: Birne`) gilt **ausschließlich für Basisrezepte/Komponenten** (`recipe_hauptgruppen`: Fonds, Saucen, Pürees …), **NICHT** für Verkaufsgerichte. Ein Verkaufsgericht ist ein fertig komponiertes, kundenseitiges Menü-Gericht und wird über die **Speisen-Hauptgruppen** (`dish_main_groups`) klassifiziert, nicht über die Komponenten-Taxonomie.

---

## §1 Naming — HG-Präfix + Pipe-Skelett (VERBINDLICH, User-Entscheid 2026-07-06)

**Grundprinzip:** Der VK-Name ist ein **generisches Bausteine-Skelett**, kein Marketing-Satz. Der **Verkaufs-/Marketingname entsteht später im Concepter-Tonalitäten-Layer** — nicht am Gericht. So bleibt das Gericht kontext- und kundenneutral.

```text
[HG] Leitkomponente | Baustein 2 | Baustein 3 [| Baustein 4 (| 5)]
```

```text
[HG]  Rinderfilet | Portwein-Jus | Selleriepüree | Brokkoli-Spargel
[DES] Panna Cotta | Mango-Aprikosen-Relish | Yuzu-Perlen
[FIN] Falafel | Perlcouscous | Hummus | Kichererbsen
```

### §1.1 Bausteine

- **Führendes HG-Kürzel** in eckigen Klammern. Stammt aus der klassifizierten Hauptgruppe (§2.1) und ändert sich mit, wenn die HG korrigiert wird. Die zulässigen Kürzel stehen in der Regel `vk.1.1.hg`.
- **Leitkomponente zuerst** = Hauptprodukt/Protein bzw. tragendes Element.
- **Kern-Bausteine** mit ` | ` getrennt: Protein · Sauce/Jus · Beilage/Püree · Hauptgemüse, nach Wichtigkeit. Die zulässige Anzahl steht in der Regel `vk.1.1.bausteine` — weniger ist kein Gericht, mehr ist eine Zutatenliste.
- Bausteine **spezifisch statt über-generisch**: `Gerstensalat` statt `Salat`, `Heidelbeeren` statt `Beeren`.
- **Keine Dubletten** (nicht `Pulled Beef | … | Rindernacken`).
- Zubereitungs-Adjektiv nur wenn **definierend** (`Pulled`, `Geschmort`, `Gebraten`).

### §1.2 Was NICHT in den Namen gehört

| Element | Beispiel | Wohin |
|---|---|---|
| **Deko / Nebenzutaten** | Microgreens, Einzelgewürze, Öle, Garnitur | ersatzlos raus (stehen in der Rezeptur) |
| **Fantasie-/Marketingname** | `Mahalo`, `Waikiki Beach` | `recipe_customer_names.marketing_name` (Seed für Concepter) |
| **Marker-/Katalog-Codes** | `CC:`, `SB`, `STF:`, `(SG)`, `[FC]` | ersatzlos gestrichen (Broich-Alt-Artefakte) |
| **Gramm-/Größenangaben** | `(65g)`, `(5x6cm)` | Datenfeld (Grammatur/Stückgewicht) |
| **Gefäß/Darreichung** | `im Glas`, `im Weckglas`, `auf Schiefer` | Darreichung (Feld `recipe_darreichung`) |
| **Diät-Tag** | `(vegan)` | Diät = Klasse (§2.2), Pill in der UI — Regel `vk.1.2.diaet` |
| **Herkunft/Urheber** | `Broich`, `nach Paul` | Herkunft-Feld |
| **Verbindungswörter** | `mit`, `auf` | nicht verwenden — reine Bausteinliste; Regel `vk.1.2.fuellwoerter` |

Welche Kürzel, Anzahlen, Diät-Tags und Füllwörter genau geprüft werden, steht **nur in den Regeln** (Pflegeseite *Regeln*). Die übrigen Zeilen brauchen Urteil und werden nicht automatisch erkannt.

## Verwandte Regeln
- `regelwerk.regelwerk_verkaufsgerichte--1-2a-form-portions-qualifier-definierend-bleibt` — §1.2a definierende Qualifier, §1.3 Original-Roh-Name
- `regelwerk.regelwerk_verkaufsgerichte--2-klassifikation-modell-a-hg-ist-die-kategorie-a` — §2.1 woher das HG-Kürzel kommt

## Changelog
- 2026-10-13: HG-Kürzel-Liste, Bausteinzahl, Diät-Tags und Füllwörter auf Regeln `vk.1.1.*`/`vk.1.2.*` verwiesen (Spec 81 E); Beispiele gekürzt.
