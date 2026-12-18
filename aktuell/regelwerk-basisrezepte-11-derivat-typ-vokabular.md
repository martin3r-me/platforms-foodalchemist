---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §11 — Derivate im Zutatentext erkennen (Vokabular des Feldes `derivat_typ`); Quelle ist das GP-Regelwerk §11.2
zweck: Hilft, Derivate (Saft, Abrieb, Schale, Knochen und Ähnliches) im Zutatentext zu erkennen, und verweist für alles Weitere auf das GP-Regelwerk §11.2.
tags: [regelwerk, basisrezepte, derivat, vokabular, derivat_typ, schale, zeste, abrieb, karkasse]
---
# Regelwerk Basisrezepte — §11 Derivat-Typ-Vokabular

> **Stand:** v3.10.1, 14.11.2026 (Entscheid Dominique: Zeste und Abrieb sind zwei Waren). Quelle für Derivate ist das GP-Regelwerk §11.2; dieses Dossier dient nur noch der Erkennung im Zutatentext.

> **Regelt:** Woran eine Zutatenzeile als Derivat (Teil einer Rohware, z. B. Saft, Abrieb, Schale, Knochen) erkannt wird und welcher `derivat_typ` dazu gehört.

## Regel
1. **Quelle ist das GP-Regelwerk §11.2**, nicht dieses Dossier: `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` (Felder und maßgebliches `derivat_typ`-Vokabular) und `regelwerk-gp-112-derivate-art-ausbeute-v390` (Art, Ausbeute, Preis, Anlage; wann Saft ein Derivat ist). Bei Widerspruch gilt die GP-Regel. Auch die Benennung steht dort.
2. Derivat-Zeilen stehen in g oder ml, nie in Stück.
3. Saft und Abrieb derselben Frucht in einem Rezept: Die Frucht zählt einmal.
4. **Zeste und Abrieb sind zwei Waren**, nie gleichsetzen oder zusammenführen: `Zitronenzeste: frisch` und `Zitronenabrieb: frisch` (ebenso gekauft: `Zitronenzeste: TK`, `Zitronenabrieb: TK`).

**Beispiel:** Limette mit `30 ml` Saft und `2 g` Abrieb → gezählt wird 1 Limette. **Falsch:** Saft `1 Stück` und Abrieb `1 Stück` (zählt 2 Limetten).

### Erkennungshilfe: Vokabular `derivat_typ` (Spiegel der GP-Regel)

| derivat_typ | Beschreibung | Beispiele |
|---|---|---|
| `schale` | Ganze Schale inkl. Albedo | Gurkenschale, Orangenschale (für Öl), Kürbisschale |
| `zeste` | Feine Streifen der äußeren Schale (Zestenreißer) | Zitronenzeste, Orangenzeste, Yuzu-Zeste |
| `abrieb` | Fein geriebene äußere Schale | Zitronenabrieb, Orangenabrieb, Mandarinenabrieb |
| `karkasse` | Ganzes Skelett mit Restfleisch | Geflügel-, Fisch-, Krustentier-, Hummer-Karkasse |
| `knochen` | Reine Knochen | Kalbsknochen, Wildknochen, Markknochen |
| `paruere` | Fleisch-Putzabschnitte (Sehnen, Fett, Knorpel) | Kalbsparüren, Rinderparüren, Lammparüren |
| `abschnitt` | Allgemeine Verarbeitungsreste | Gemüseabschnitte, Fleischabschnitte, Leberabschnitte |
| `stiel` | Kraut-/Pflanzenstiele | Petersilien-, Basilikum-, Brunnenkresse-, Majoranstiele |
| `strunk` | Pflanzen-Strunk | Blumenkohlstrunk |
| `gruen` | Kraut-Grün | Karottengrün, Selleriegrün |
| `saft` | Selbstgepresst (Default-Frisch) | Zitronensaft, Orangensaft, Mangosaft |
| `fett` | Ausgelassen aus Tier/Produkt | Hühnerfett, Speckfett, Schweinefett, Parmesanfett |
| `haut` | Tierische Haut | Hühnerhaut, Fischhaut |
| `innerer_kern` | Innenliegender Pflanzenteil | Zitronengras-Innerer Kern |

## Verwandte Regeln
- `regelwerk-basisrezepte-11a-derivat-gps-grundregeln-schema-vokabular` — §11a Grundregeln & Schema-Erweiterung
- `regelwerk-basisrezepte-11b-derivat-gps-match-logik-spezialregeln-migration` — §11b Marker-Erkennung im Zutatentext
- `regelwerk-basisrezepte-18-zutaten-abschnitte-reihenfolge` — §18 Zutatenzeilen: Derivate in g/ml, die Frucht zählt einmal
