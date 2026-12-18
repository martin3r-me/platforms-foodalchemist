---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.2 — kontrolliertes Typ-Vokabular, welcher Typ-Präfix zu welcher Hauptgruppe gehört
zweck: Liefert die abschließende Liste der erlaubten Typ-Präfixe je Rezept-Hauptgruppe und benennt `lookup_recipe_typ` als Single Source of Truth.
tags: [regelwerk, basisrezepte, naming, typ_vokabular, hauptgruppe, vokabular]
---
# Regelwerk Basisrezepte — §1.2 Typ-Vokabular je Hauptgruppe

> **Regelt:** Welcher Typ-Präfix im Rezeptnamen bei welcher Hauptgruppe zulässig ist — kontrolliertes Vokabular, keine freie Wortwahl.

### §1.2 Typ-Vokabular (kontrolliert)

Der Typ ist der **präziseste etablierte Standard-Begriff**, der noch als Zubereitungs-Kategorie taugt — und muss zur Hauptgruppe des Rezepts passen. Default = Hauptgruppe im Singular; feinere Standard-Typen sind erlaubt wo eindeutig (`Schaumsauce` statt `Sauce`, `Demi-Glace` statt `Fond`, `Vinaigrette` statt `Dressing`).

> **VERBINDLICH ab 2026-06-02 (User-Freigabe).** Single Source of Truth ist die DB-Tabelle **`lookup_recipe_typ`** (Hauptgruppe → erlaubte Typen, Migration 216). Der Normalizer `ai_normalize_recipe_name` (Rust) injiziert für die Hauptgruppe des Rezepts genau diese Liste in den Prompt und erzwingt den Typ-Präfix daraus. Diese Tabelle ist ein lesbarer Spiegel — Änderungen IMMER zuerst in `lookup_recipe_typ` (dann hier nachziehen). Title Case **mit Akzenten/Umlauten** (`Crème`, `Béarnaise`, `Demi-Glace`, `Granité`).

| Hauptgruppe (recipe_hauptgruppen) | Erlaubte Typen |
|---|---|
| Fonds & Reduktionen | `Fond`, `Jus`, `Demi-Glace`, `Glace`, `Sud`, `Reduktion`, `Essenz`, `Consommé`, `Brühe` |
| Saucen | `Sauce`, `Schaumsauce`, `Buttersauce`, `Beurre Blanc`, `Hollandaise`, `Béarnaise`, `Velouté`, `Béchamel`, `Mayonnaise`, `Curry`, `Steakbutter` |
| Dressings | `Dressing`, `Vinaigrette` |
| Süße Saucen | `Coulis`, `Custard`, `Karamellsauce`, `Schokoladensauce`, `Sirup`, `Glasur` |
| Beizen & Marinaden | `Beize`, `Marinade`, `Rub`, `Würzpaste`, `Pickle-Sud`, `Lake` |
| Konservierungen | `Chutney`, `Kompott`, `Relish`, `Confit`, `Konfitüre`, `Pickle`, `Ferment` |
| Pürees & Marken | `Püree`, `Mark`, `Coulis` |
| Geleen & Gele | `Gel`, `Gelee`, `Aspik`, `Sphäre`, `Fruchtkaviar` |
| Mousses & Espumas | `Mousse`, `Espuma`, `Schaum`, `Bavarois`, `Soufflé` |
| Cremes & Cremaux | `Crème`, `Cremaux`, `Curd`, `Ganache`, `Buttercreme`, `Panna Cotta`, `Pudding`, `Flan`, `Brûlée` |
| Aufstriche & Pestos | `Aufstrich`, `Pesto`, `Dip`, `Tapenade`, `Rillette` |
| Suppen | `Suppe`, `Velouté`, `Crème-Suppe`, `Consommé`, `Eintopf`, `Kaltschale` |
| Charcuterie & Wurst | `Wurst`, `Terrine`, `Pastete`, `Rillette` |
| Sous-Vide & Garmethoden | `Sous-Vide`, `Confit`, `Schmorgericht`, `Garmethode` |
| Beilagen | `Beilage`, `Risotto`, `Polenta`, `Gnocchi`, `Knödel` *(+ Eigenname-Gerichte)* |
| Salate | `Salat` |
| Teige & Backwaren | `Teig`, `Biskuit`, `Brot`, `Focaccia`, `Brioche`, `Mürbteig`, `Blätterteig`, `Brandteig`, `Macaron` |
| Knusprige Komponenten | `Crumble`, `Tuile`, `Chip`, `Krokant`, `Streusel`, `Crunch`, `Kruste`, `Baiser` |
| Sorbets, Eis & Granité | `Sorbet`, `Eis`, `Granité`, `Parfait`, `Semifreddo` |
| Pralinen & Petits Fours | `Praline`, `Petit Four`, `Marshmallow`, `Trüffel`, `Bonbon`, `Pâte de Fruits` |
| Getränke | `Getränk`, `Sirup`, `Cordial`, `Shrub`, `Limonade`, `Cocktail`, `Mocktail`, `Smoothie` |
| Aromen & Öle | `Aromaöl`, `Öl`, `Aroma`, `Extrakt`, `Tinktur` |
| Sonstiges | (kein fester Typ — Eigenname zulässig) |

## Verwandte Regeln
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.0–§1.1 Slot-Syntax
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-3-bezeichnung-slot` — §1.3–§1.4 Bezeichnung & Title Case
- `regelwerk-basisrezepte-110-111-anti-patterns-verbindliche-beispiele` — §1.10–§1.11 Anti-Patterns
