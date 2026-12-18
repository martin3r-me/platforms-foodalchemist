---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Nebenprodukt-Derivate - Datenfelder & derivat_typ-Vokabular
zweck: Legt fest, mit welchen Feldern und welchem Typ-Vokabular Zerlegungs- und Verarbeitungsreste als eigene GPs modelliert werden.
---
# Regelwerk GP §11.2 — Nebenprodukt-Derivate: Datenfelder & derivat_typ-Vokabular

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Derivate heißen ein Wort wie in der Küche: `Zitronensaft: frisch`, nicht `Zitrone: Saft, frisch`. Zeste und Abrieb sind zwei Waren. Namensgleichheit mit gekaufter Ware: Regelklärung 14.11.2026.

> **Regelt:** Datenfelder und zulässige `derivat_typ`-Werte von Nebenprodukt-Derivat-GPs.

## §11 Derivate

> „Derivat“ hat im GP-Regelwerk **zwei Bedeutungen**, je nach Entstehungsart. Dieses Dossier behandelt §11.2; §11.1 (Konservierungs-Derivate) ist ein eigenes Dossier.

### §11.2 Nebenprodukt-Derivate (Zerlegungs- / Verarbeitungs-Reste)

> **Reststoffe und Nebenprodukte, die beim Zerlegen oder Verarbeiten eines Mutter-GPs entstehen, bekommen eigene GPs mit Verweis auf die Mutter (`is_derivat = 1`).**

Die Verarbeitung verändert den Charakter NICHT fundamental — es ist ein Teil des Mutter-Produkts. Im Rezept werden sie als eigene Zutat referenziert („20 g Gurkenschale“, „1600 g Kalbsparüren“, „Saft von 1 Limette“). Der GP-Name ist ein Wort wie in der Küche (`Limettensaft: frisch`); Regeln zum Namen: `regelwerk-gp-112-derivate-nebenprodukt-derivate--spezialregeln-v380`.

**Namensgleichheit:** Trägt gekaufte Ware schon den Derivat-Namen, steht beim selbst gepressten Saft `selbst gepresst` statt des Zustands: Derivat `Limettensaft: selbst gepresst`, gekaufte Kühlware `Limettensaft: frisch`. Falsch: Derivat und gekaufte Ware beide `Limettensaft: frisch`.

#### Datenfelder

| Feld | Bedeutung |
|---|---|
| `is_derivat` | 1 = Derivat |
| `derivat_von_gp_id` | FK zum Mutter-GP |
| `derivat_typ` | Vokabular siehe unten |
| `requires_la` | Derivate: 0 |
| `derivat_art` (v3.9.0) | `nebenprodukt` \| `zweck`; leer = aus der Form abgeleitet |
| `derivat_ausbeute_wert` + `_basis` (v3.9.0) | Zahl + `g_je_stueck` \| `prozent` |
| `derivat_ausbeute_quelle` (v3.9.0) | `manual` \| `ki` \| `regelwerk`; manuell gewinnt |

Art und Ausbeute: Dossier `regelwerk-gp-112-derivate-art-ausbeute-v390`.

#### Kontrolliertes Vokabular `derivat_typ`

| derivat_typ | Beschreibung | Beispiele |
|---|---|---|
| `schale` | Ganze Schale inkl. Albedo | Gurkenschale, Orangenschale (Öl), Kürbisschale |
| `zeste` | Feine Streifen der äußeren Schale | Zitronenzeste, Orangenzeste, Yuzu-Zeste |
| `abrieb` | Fein geriebene äußere Schale (≠ `zeste`) | Zitronenabrieb, Orangenabrieb, Mandarinenabrieb |
| `karkasse` | Skelett mit Restfleisch | Geflügel-, Fisch-, Krustentier-Karkasse |
| `knochen` | Reine Knochen | Kalbsknochen, Wildknochen, Markknochen |
| `paruere` | Fleisch-Putzabschnitte | Kalbsparüren, Rinderparüren, Lammparüren |
| `abschnitt` | Allgemeine Verarbeitungsreste | Gemüseabschnitte, Fleischabschnitte |
| `stiel` | Kraut-/Pflanzenstiele | Petersilien-, Basilikumstiele |
| `strunk` | Pflanzen-Strunk | Blumenkohlstrunk |
| `gruen` | Kraut-Grün | Karottengrün, Selleriegrün |
| `saft` | Selbstgepresst | Zitronensaft, Limettensaft, Orangensaft |
| `fett` | Ausgelassen aus Tier/Produkt | Hühnerfett, Speckfett, Parmesanfett |
| `haut` | Tierische Haut | Hühnerhaut, Fischhaut |
| `innerer_kern` | Innenliegender Pflanzenteil | Zitronengras-Innerer Kern |

## Verwandte Regeln
- `regelwerk-gp-112-derivate-art-ausbeute-v390` — §11.2 Derivat-Art & Ausbeute
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--spezialregeln-v380` — §11.2 Eigenschaften & Spezialregeln
- `regelwerk-gp-111-derivate-konservierungs-derivate` — §11.1 Konservierungs-Derivate
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergen-Vererbung
- `regelwerk-gp-17-necta-export-mapping--derivat-gp-felder-vault-only-nicht-in-necta` — §17 Derivat-Felder
