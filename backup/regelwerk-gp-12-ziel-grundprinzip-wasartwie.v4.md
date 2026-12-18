---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Ziel, Geltungsbereich & Grundprinzip WAS/ART/WIE
zweck: Sagt, wofuer das GP-Regelwerk gilt und nach welchem Grundprinzip Grundprodukte eingeordnet werden.
---
# Regelwerk GP §1+§2 — Ziel & Grundprinzip (WAS/ART/WIE)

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
| **Warengruppe** | WAS | `01 Gemuese & Blattsalat` |
| **Produkttyp** (= Warenklasse) | ART | `Gemüsepüree` |
| **Attribute** | WIE liegt es vor | `tiefgekühlt, Püree` |

> Warenklasse = Produkttyp (synonym)
> Struktur bleibt stabil – Attribute machen die Differenz.

## Verwandte Regeln
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen` — §3 Strukturbaum WG 01–08
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-2` — §3 Strukturbaum WG 09–15
- `regelwerk-gp-49-attribute-klassen-pflicht-vokabular` — §4+§9 Attribute & Pflicht-Vokabular
- `regelwerk-gp-13-entscheidungsbaum-grundprodukt-ja-oder-nein` — §13 Grundprodukt ja oder nein
- `regelwerk-gp-1820-governance-merksaetze` — §20 Merksätze
