---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Nebenprodukt-Derivate - Art (nebenprodukt/zweck) und Ausbeute
zweck: Legt fest, wann ein Derivat 0 EUR kostet und wann EK und Bestellung ueber die Mutter laufen.
---
# Regelwerk GP §11.2 — Derivat-Art & Ausbeute (v3.9.0, Spec 96)

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique). Derivate heißen ein Wort wie in der Küche: `Zitronensaft: frisch`, nicht `Zitrone: Saft, frisch`.

> **Regelt:** Die zwei Arten von Derivat, ihre Ausbeute und was daraus für EK, Bedarf, Bestellung und Matching folgt. Entscheide Dominique 05./06.11.2026.

#### Zwei Arten (`derivat_art`)

| | `nebenprodukt` | `zweck` |
|---|---|---|
| Was | fällt beim Verarbeiten der Mutter ohnehin an | Mutter wird **gezielt** dafür gekauft |
| Beispiele | Parüren, Abschnitte, Knochen, Karkassen, Stiele, Gemüseschalen | Saft, Abrieb, Zeste; Schale bei Obst |
| EK | **0 €**, zählt als bepreist (nicht als Lücke) | Mutter-Preis ÷ Ausbeute |
| Bedarf/Bestellung | nie bestellt; Planungsblatt-Gruppe „Aus Sammelbestand“; keine Bilanz Bedarf gegen Anfall (Abschnitte werden gesammelt) | Mutter-Menge = Derivat-Menge ÷ Ausbeute, Stück aufgerundet, beim Lead-Lieferanten der Mutter |

**Standard ohne Eintrag:** Saft/Abrieb/Zeste immer `zweck`; Schale `zweck` nur bei Mutter in WG 02 (Obst); alles andere `nebenprodukt`. Von Hand überschreibbar.

#### Ausbeute

- `derivat_ausbeute_wert` + `derivat_ausbeute_basis`: `g_je_stueck` (Gramm Derivat aus einem Stück Mutter, z. B. Saft einer Limette) oder `prozent` (Anteil der Mutter-Masse, z. B. Parüren).
- `derivat_ausbeute_quelle`: `manual` | `ki` | `regelwerk`. **Manuell gewinnt**, die KI überschreibt keinen manuellen Wert.
- KI schätzt automatisch (Herkunft `ki`, sichtbar gekennzeichnet). **Ohne Wert:** Zeile bleibt unbepreist und unbestellbar, Reife-Lücke „Ausbeute fehlt“ — nie ein geratener Wert.
- Einheit Stück an einer Derivat-Zeile („Limette (Saft), 1 Stück“) = g je Stück aus der Ausbeute.

#### Matching Frucht-Teil (nur Obst, Mutter WG 02)

- „Limette (Saft)“, „Saft von 2 Limetten“, „Abrieb einer Orange“, „Limette, nur Saft“ → Derivat in einem Wort (`Limettensaft: frisch`, `Orangenabrieb: frisch`; ebenso Zeste, Schale), wenn es im Bestand ist. Nie `Limette: frisch, Saft`.
- Kompositum „Limettensaft“ ohne Mutter-Nennung: die **Leitplanke Eigenleistung** entscheidet — ohne Wahl / `from_scratch` → Derivat; `teil_convenience` / `voll_convenience` → gekaufter Saft (sofern im Bestand).
- **„frisch gepresst“ ist immer Derivat.**
- Gemüse-/Getränkesäfte (Tomatensaft, Karottensaft) sind **nie** Derivat, sondern eigene Stamm-GPs.
- Kein passendes Derivat im Bestand → normaler Matcher wie bisher.

#### Mehrere Derivate einer Mutter

Saft + Abrieb derselben Frucht im selben Bedarf: bestellt wird der **größere** Mutter-Bedarf, nicht die Summe.

#### Anlage

Derivate und fehlende Mütter (z. B. `Zitrone: frisch`) werden nur nach Ansage angelegt, Mutter LA-First aus einem Lieferantenartikel. Pflege im GP-Dialog (Bereich Derivat, Knopf „Ausbeute schätzen“) oder per MCP `gp_derivat.PUT` / `gp_derivat.ESTIMATE`.

## Verwandte Regeln
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Datenfelder & `derivat_typ`-Vokabular
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--spezialregeln-v380` — §11.2 Eigenschaften & Spezialregeln
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergene LIVE von der Mutter
