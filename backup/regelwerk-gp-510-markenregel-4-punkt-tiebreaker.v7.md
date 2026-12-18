---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Markenregel — Marke nur als Ausnahme
zweck: Entscheidet, wann eine Marke Bestandteil des GP-Namens wird und wann das GP generisch bleibt.
---
# Regelwerk GP §5+§10 — Markenregel (Marke nur als Ausnahme)

> **Regelt:** Wann eine Marke in den GP-Namen gehört und wann sie nur am Lieferantenartikel hängt.

## §5 Markenregel (neu gefasst ab v3.7.0, Entscheid Dominique 24.10.2026)

> **Qualität wird über MESSBARE MERKMALE abgebildet, nicht über den Hersteller.** Gleichwertige Hersteller landen im selben GP. Wer eine Wunschmarke will, regelt das über den **Leitartikel je Mandant** (Spec 77), nicht im GP. Die Artikelwahl je Rezeptzutat („Variante 2") entfällt.

### Schema

```text
Produktname: Zustand, Verarbeitung, Form, messbares Merkmal / (Zusatz)
```

### Grundregel

- **Standard: keine Marke im GP-Namen.** Was die Ware unterscheidet, steht als Merkmal im Namen (§8.19): Fruchtanteil %, Zucker (gezuckert/ungezuckert), Kakao %, Fett %, Sorte, Herkunft, Reifung — je nachdem, was die Ware tatsächlich trennt. Der Wert kommt **aus Artikeldaten oder Produktpass**, nie geschätzt.
- **Marke im GP-Namen nur als Ausnahme**, wenn es **keine vergleichbare messbare Spezifikation** gibt (z. B. `Dulcey` von Valrhona: eigenes Produkt, kein Standard-Vergleich). Die Ausnahme braucht eine Begründung im Entscheidungsprotokoll; Marken-Merge-Entscheide aus §7.4a bleiben gültig.
- **Kundenpräferenz** ist kein GP-Kriterium mehr, sondern Sache des Leitartikels je Mandant.
- **Ausnahme 1: Getränke (WG 15) behalten die Marke im GP-Namen** (Entscheid Dominique 25.10.2026). Bier, Wein, Spirituosen, Softdrinks und übrige Getränke werden über die Marke verkauft und bestellt; die Marke ist hier Teil der Ware (`Pils` ist nicht `Jever Pils`). Schreibweise unverändert nach §8.6/§7.1a (Gebinde + Füllmenge, Vol-%, Rebsorte/Region/Jahrgang).
- **Ausnahme 2: Markenartikel bei Süßwaren und Eis behalten die Marke** (Entscheid Dominique 25.10.2026): Ferrero, KitKat, Mars, Maoam, Langnese und vergleichbare Markenprodukte, die als Marke gekauft und verkauft werden. Gilt für den fertigen Markenartikel (Riegel, Tafel, Eis am Stiel, Fruchtgummi), nicht für Zutaten/Rohware (Schokolade, Kuvertüre, Zucker): dort bleibt es bei §5 und §8.19.

### Ehemaliger 4-Punkt-Tiebreaker (bis v3.6.1, entfällt)

Sensorik, Preis (>20 %), Kundenpräferenz und Lebensmittelchemie machten die Marke zur Pflicht. **Ersetzt:** Sensorik/Chemie werden über das messbare Merkmal im Namen (§8.19) geführt, Preis und Kundenpräferenz über Lieferantenpräferenz bzw. Leitartikel. Nur wo kein messbares Merkmal die Differenz beschreibt, greift die Marken-Ausnahme.

**Beispiele:**
```text
Passionsfruchtpüree: TK, 90 % Frucht, gezuckert  ← Boiron, Ponthier und gleichwertige Hersteller im selben GP
Milch 3,5 %: frisch, flüssig                       ← austauschbar, keine Marke
Schokolade Dulcey: trocken, 32 % Kakao             ← Marken-Ausnahme: keine vergleichbare Spezifikation (Valrhona)
Cointreau: flüssig, 40 vol-%                        ← Spirituose mit eigenem Aromaprofil, Vol.-% allein trennt nicht → Ausnahme
```

---

## §10 Entscheidungsregel (Marke vs. generisch)

```text
Austauschbar?
→ JA  → generisch (kein Marken-Eintrag im Namen)
→ NEIN → Marke wird Bestandteil des Namens (siehe §5: nur als Ausnahme, sonst messbares Merkmal §8.19)
```

## Verwandte Regeln
- `regelwerk-gp-819-messbare-qualitaetsmerkmale` — §8.19 Messbare Qualitätsmerkmale
- `regelwerk-gp-66-geschmackszutat` — §6.6 Geschmackszutat (Eigenschaft, keine Marke)
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter` — §6 Benennungsschema (Marken-Slot)
- `regelwerk-gp-13-entscheidungsbaum-grundprodukt-ja-oder-nein` — §13 Entscheidungsbaum
- `regelwerk-gp-16-allergen-vererbung` — §16 Allergene bei Markendifferenzen
- `regelwerk-gp-12-anti-patterns` — §12 Markenname als Produktname
