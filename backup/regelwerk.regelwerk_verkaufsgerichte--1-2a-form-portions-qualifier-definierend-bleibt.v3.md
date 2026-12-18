---
typ: regelwerk.vk
thema: VK (Verkaufsgerichte)
sub_thema: Wann ein Form-/Portions-Qualifier im Namen bleibt und wohin der Roh-Name gesichert wird
zweck: Legt die Ausnahme zum Namens-Verbot fest — definierende Qualifier bleiben — und regelt die Sicherung des Original-Namens.
gilt_fuer: VK-Verkaufsgerichte (recipes.is_sales_recipe=1), Menü-/Foodbook-Gerichte
tags: [regelwerk, regel, vk, verkaufsgerichte, naming, qualifier, diskriminator, marketing_name]
---
# Regelwerk VK §1.2a–§1.3 — Form-Qualifier & Original-Roh-Name

> **Regelt:** Wann ein Form- oder Portions-Qualifier im VK-Namen bleiben muss und wohin der Original-Roh-Name beim Normalisieren gesichert wird.

### §1.2a Form-/Portions-Qualifier (definierend → bleibt im Namen)

Ein Form- oder Portions-Qualifier, der das **verkaufte Produkt** verändert (anderer Umfang/Preis), gehört in den Namen — im Gegensatz zu reinen Katalog-Markern (§1.2):

- **Form:** `Halbes` / `Ganzes` Brötchen (halbe vs. ganze belegte Portion) → vor die Leitkomponente: `[SAN] Halbes Mehrkornbrötchen | …`.
- **Portion/Format als Diskriminator:** wenn zwei sonst identische Gerichte nur über Portion/Format differieren (`(17g)`/`(65g)`, `(Glas)`/`(80 ml)`), trägt der Qualifier den Unterschied — analog Basisrezepte §1.8. NUR wenn es sonst kollidiert (nicht als Steckbrief an jedem Namen).

Abgrenzung: reine Gramm-/Größen-Angabe OHNE unterscheidende Funktion bleibt draußen (§1.2, → Datenfeld). Faustregel: verändert es das Produkt/den Preis ODER unterscheidet es zwei Gleichnamige → rein; sonst → Feld.

### §1.3 Original-Roh-Name

Der Original-Roh-Name (inkl. Fantasiename) wird beim Normalisieren **nie ersatzlos gelöscht**, sondern nach `recipe_customer_names.marketing_name` gesichert (Concepter-Seed). Der `recipe_key`-Slug bleibt stabil (historische Referenz), auch wenn er nicht mehr zum neuen Namen passt.

## Verwandte Regeln
- `regelwerk.regelwerk_verkaufsgerichte--1-naming-hg-praefix-pipe-skelett-verbindlich-use` — §1.2 die Grundregel, zu der §1.2a die Ausnahme ist
- `regelwerk.regelwerk_verkaufsgerichte--2-klassifikation-modell-a-hg-ist-die-kategorie-a` — §2 Klassifikation, in die der Name eingebettet ist
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — Basisrezepte §1.8 Diskriminator-Analogie
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5 Klammer-Diskriminator auf Basisrezept-Seite
