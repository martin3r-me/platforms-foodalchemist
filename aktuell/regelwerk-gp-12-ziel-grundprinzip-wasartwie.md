---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Ziel, Geltungsbereich & Grundprinzip WAS/ART/WIE
zweck: Sagt, wofür das GP-Regelwerk gilt und nach welchem Grundprinzip Grundprodukte eingeordnet werden.
---
# Regelwerk GP §1+§2 — Ziel & Grundprinzip (WAS/ART/WIE)

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Beispiel in §2 berichtigt (Püree ist kein Attribut, `TK` statt „tiefgekühlt“, Umlaute), Verweise auf die gültigen Fassungen umgestellt.

> **Regelt:** Wofür das GP-Regelwerk gilt und nach welchem Grundprinzip Warengruppe, Produkttyp und Attribute auseinandergehalten werden.

## §1 Ziel & Geltungsbereich

Einheitliche, skalierbare und auswertbare Stammdatenstruktur für Catering. Ziel:
- einheitliche Daten über alle Caterer und Kunden
- klare Logik für Mitarbeiter (Naming, Anlage-Entscheidung)
- hohe Datenqualität (Allergen, Preis, Substitution)
- Skalierbarkeit Richtung Necta 2.0 + WaWi-Master-DB

Das Regelwerk gilt für:
- Alle GP-Anlagen unter `03_KUECHE/03.01_Grundprodukte/`
- Alle Skills, die GPs erzeugen oder umbenennen (`recipe_creator`, `briefing_parser`, `wawi_lookup`, ...)
- Alle Necta-Export-Operationen

---

## §2 Grundprinzip: WAS / ART / WIE

| Dimension | Bedeutung | Beispiel |
|-----------|-----------|----------|
| **Warengruppe** | WAS | `01 Gemüse & Blattsalat` |
| **Produkttyp** (= Warenklasse) | ART | `Wurzel- & Knollengemüse` |
| **Attribute** | WIE liegt es vor | `Würfel 10 mm, TK` |

Das Beispiel ergibt das GP `Möhre: Würfel 10 mm, TK`.

> Warenklasse = Produkttyp (synonym)
> Struktur bleibt stabil – Attribute machen die Differenz.

**Püree ist kein Attribut.** Zugekauftes Püree, Mus oder Mark ist eine eigene Hauptzutat (§8.17):
- Richtig: `Mangopüree: TK`
- Falsch → richtig: `Mango: Püree, tiefgekühlt` → `Mangopüree: TK`

## Verwandte Regeln
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-v380` — §3 Strukturbaum WG 01–08
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-2-v380` — §3 Strukturbaum WG 09–15
- `regelwerk-gp-316-heimat-tabelle` — §3a Heimat-Tabelle: welche Ware in welche Warengruppe
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380` — §4 Attribute
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular-v380-teil-2` — §9 Zustands-Vokabular
- `regelwerk-gp-817-zugekauftes-pueree-mus-mark-v380` — §8.17 Püree, Mus, Mark
- `regelwerk-gp-834-obst-kraeuter` — §8.34 Fruchtpüree
- `regelwerk-gp-13-entscheidungsbaum-grundprodukt-ja-oder-nein-v380` — §13 Grundprodukt ja oder nein
- `regelwerk-gp-1820-governance-merksaetze-v380-teil-2` — §20 Merksätze
