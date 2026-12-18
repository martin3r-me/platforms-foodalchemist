---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §1.2 — kontrolliertes Typ-Vokabular, welcher Typ-Präfix zu welcher Hauptgruppe gehört
zweck: Liefert die abschließende Liste der erlaubten Typ-Präfixe je Rezept-Hauptgruppe und benennt `lookup_recipe_typ` als Single Source of Truth.
tags: [regelwerk, basisrezepte, naming, typ_vokabular, hauptgruppe, vokabular]
---
# Regelwerk Basisrezepte — §1.2 Typ-Vokabular je Hauptgruppe

> **Stand:** 13.11.2026 (Entscheid Dominique). Neue Typen; Garmethode ist kein Typ; Hauptgruppe führt; Eigenname ist Typ.

> **Regelt:** Welcher Typ-Präfix im Rezeptnamen bei welcher Hauptgruppe zulässig ist — kontrolliertes Vokabular, keine freie Wortwahl.

### §1.2 Typ-Vokabular (kontrolliert)

Der Typ ist Pflicht (Singular) und kommt aus der Liste der Hauptgruppe des Rezepts. Typwahl nach `regelwerk-basisrezepte-16-typ-und-name` (§16, geht bei Widerspruch vor):
- Jede Kategorie hat genau einen Typ (Abgrenzungen in §16).
- Steht ein Eigenname in der Tabelle (`Hollandaise`, `Risotto` …), ist er der Typ: `Hollandaise: Klassisch`, nicht `Sauce: Hollandaise`.
- Die Hauptgruppe führt: Passt der Typ nicht, wird der Name angepasst, das Rezept nicht umgehängt.
- Passt kein Typ: nicht umbenennen, Prüfliste. Die Garmethode (`Sous-Vide`) ist kein Typ.

> **VERBINDLICH ab 2026-06-02 (User-Freigabe).** Single Source of Truth ist die DB-Tabelle **`lookup_recipe_typ`** (Hauptgruppe → Typen, Migration 216). Der Normalizer `ai_normalize_recipe_name` (Rust) erzwingt den Typ-Präfix aus der Liste der Hauptgruppe. Diese Tabelle ist ein lesbarer Spiegel — Änderungen IMMER zuerst in `lookup_recipe_typ` (dann hier nachziehen). Title Case **mit Akzenten/Umlauten** (`Crème`, `Béarnaise`, `Granité`).

| Hauptgruppe (recipe_hauptgruppen) | Erlaubte Typen |
|---|---|
| Fonds & Reduktionen | Fond, Jus, Demi-Glace, Glace, Sud, Reduktion, Essenz, Consommé, Brühe |
| Saucen | Sauce, Schaumsauce, Buttersauce, Beurre Blanc, Hollandaise, Béarnaise, Velouté, Béchamel, Mayonnaise, Curry, Steakbutter |
| Dressings | Dressing, Vinaigrette |
| Süße Saucen | Coulis, Custard, Karamellsauce, Schokoladensauce, Sirup, Glasur |
| Beizen & Marinaden | Beize, Marinade, Rub, Würzpaste, Pickle-Sud, Lake |
| Konservierungen | Chutney, Kompott, Relish, Confit, Konfitüre, Pickle, Ferment |
| Pürees & Marken | Püree, Mark, Coulis |
| Geleen & Gele | Gel, Gelee, Aspik, Sphäre, Fruchtkaviar |
| Mousses & Espumas | Mousse, Espuma, Schaum, Bavarois, Soufflé |
| Cremes & Cremaux | Crème, Cremaux, Curd, Ganache, Buttercreme, Panna Cotta, Pudding, Flan, Brûlée |
| Aufstriche & Pestos | Aufstrich, Pesto, Dip, Tapenade, Rillette |
| Suppen | Suppe, Velouté, Crème-Suppe, Consommé, Eintopf, Kaltschale |
| Charcuterie & Wurst | Wurst, Terrine, Pastete, Rillette |
| Sous-Vide & Garmethoden | Confit, Schmorgericht |
| Beilagen | Beilage, Risotto, Polenta, Gnocchi, Knödel |
| Salate | Salat |
| Teige & Backwaren | Teig, Biskuit, Brot, Focaccia, Brioche, Mürbteig, Blätterteig, Brandteig, Macaron |
| Knusprige Komponenten | Crumble, Tuile, Chip, Krokant, Streusel, Crunch, Kruste, Baiser |
| Sorbets, Eis & Granité | Sorbet, Eis, Granité, Parfait, Semifreddo |
| Pralinen & Petits Fours | Praline, Petit Four, Marshmallow, Trüffel, Bonbon, Pâte de Fruits |
| Getränke | Getränk, Sirup, Cordial, Shrub, Limonade, Cocktail, Mocktail, Smoothie |
| Aromen & Öle | Aromaöl, Öl, Aroma, Extrakt, Tinktur |
| Sonstiges | kein eigener Typ; passt keiner der Tabelle → Prüfliste |
| *Neu 13.11.2026 (Hauptgruppe offen)* | Fleisch, Fisch, Geflügel, Gemüse, Füllung, Gewürzmischung, Buttermischung, Kuchen, Gebäck, Pasta, Topping |

## Verwandte Regeln
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-naming-syntax-formalisiert` — §1.0–§1.1
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-3-bezeichnung-slot` — §1.3–§1.4
- `regelwerk-basisrezepte-110-111-anti-patterns-verbindliche-beispiele` — §1.10–§1.11
