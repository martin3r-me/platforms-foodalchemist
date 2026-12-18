---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Teigwaren: Untergruppe, gegart, Format, Farbe, Rohstoff, Füllungen, Pastanamen
zweck: Legt Untergruppe, Garzustand, Format, Farbe, Rohstoff, Füllungsnamen und die Pastanamen-Liste fest.
---
# Regelwerk GP §8.35 Teil 3 — Teigwaren: gegart, Format, Farbe, Füllungen, Pastanamen

> **Regelt:** Fortsetzung von `regelwerk-gp-835-reis-mehl-teigwaren` für Warengruppe 08. Stand v3.10.1, 14.11.2026 (Entscheid Dominique); R6, R8 Klärung 14.11.; Liste 15.11.2026 (Teil 5).

## Regel
**Untergruppe und Garzustand**
1. GPs mit `gegart` liegen in „Teigwaren vorgegart“ (08.2), alle anderen in 08.1; Dublettenprüfung über die ganze WG.
2. „vorgegart“, „vorgekocht“ → `gegart`. Nur mit Beleg; fehlt er: `regelwerk-gp-91-angabe-nicht-belegt` Regel 3.

**Kein Merkmal**
3. Format ist nie Merkmal: Breite in mm, Länge, GN-Maß von Lasagneplatten, Stärke-Nummer, Rigate, Mezze.
4. Linien- und Oberflächenwörter (Rustico, al bronzo) sind kein Merkmal und kein Name. Der Name ist die Pastaart; ist sie nicht erkennbar: Prüfliste.

**Farbe, Rohstoff, Ei, Vegan**
5. Die Farbe steht im Namen: `Tagliatelle grün`, `Tagliatelle schwarz`. Eine Farbmischung (Tricolore, Trio) heißt `bunt`, nie `sortiert`.
6. Ein abweichender Rohstoff steht hinten: `Dinkel`, `Emmer`, `Linsen rot`, `Kichererbsen`. Mehrere Rohstoffe: alle, mit Bindestrich, in Mengenfolge (`Mais-Reis`, `Mais-Reis-Hirse`). `(Glutenfrei)` nur mit Beleg.
7. `mit Ei` gilt für alle Teigwaren, auch Spätzle, Knöpfle, Schupfnudeln und Gnocchi. Die Zutatenliste zählt als Beleg.
8. „VG“ ist kein Vegan-Beleg (mehrdeutig). Pasta ohne Ei trägt nie `(Vegan)`. Ausnahme Ware aus Regel 11: belegtes `(Vegan)` trennt.

**Füllungen**
9. Die Füllung steht deutsch im Namen, das Original im Synonymfeld. Liste: Funghi → Pilz · Porcini → Steinpilz · Verdure → Gemüse · Formaggi → Käse · Spinaci → Spinat · Carne → Fleisch · Pomodoro → Tomate · Prosciutto → Schinken · Salmone → Lachs · Zucca → Kürbis · Tartufo → Trüffel. Eigennamen bleiben: Ricotta, Mozzarella, Gorgonzola, Pesto, Bolognese.

**Marke**
10. Ungefüllte Pasta trägt keine Marke (Ausnahme Regel 11): gleicher Name = ein GP, auch über Lieferanten hinweg. Gefüllte Pasta trägt die Marke. Gleiche Zutatenliste zweier Lieferanten belegt nicht denselben Hersteller: getrennte GPs, `marke_offen`.
11. Gnocchi, Spätzle, Knöpfle, Schupfnudeln sind geformte Rezepturware und tragen die Marke (Entscheid Dominique 14.11.2026). Keine belegt: `marke_offen`.

## Pastanamen
Führender Name ← Synonyme; weitere Namen in Teil 5; sonst Prüfliste.
- Fusilli ← Spirelli, Spiralnudel
- Makkaroni ← Maccheroni
- Lasagneplatte ← Lasagneblatt
- Risoni ← Kritharaki, Orzo
- Farfalle ← Schleifchennudel
- Conchiglie ← Muschelnudel
- Penne ← Penne Rigate, Mezze Penne, Pennette (Regel 3: Mezze ist kein Merkmal)

Verschiedene Waren, nie gleichsetzen: Spätzle/Knöpfle · Tortellini/Tortelloni · Tagliatelle/Tagliarini · Ravioli/Panzerotti/Schlutzkrapfen · Cannelloni/Maultasche · Gabelspaghetti/Sedanini.

## Beispiele (richtig)
- `Tagliatelle: trocken, mit Ei` (Artikel 4 mm und 8 mm am selben GP)
- `Penne: gegart, TK` (08.2)
- `Fusilli bunt: trocken`
- `Fusilli: trocken, Linsen rot`
- `Gnocchi: frisch / (Rana)`
- `Ravioli Steinpilz: TK / (Hilcona)`, Synonym „Ravioli Porcini“

## Gegenbeispiele (falsch → richtig)
- `Tagliatelle: trocken, 8 mm` → `Tagliatelle: trocken`
- `Penne Rustico: trocken` → `Penne: trocken`
- `Tortelloni Funghi: TK / (Hilcona)` → `Tortelloni Pilz: TK / (Hilcona)`
- `Kritharaki: trocken` → `Risoni: trocken`, Synonym „Kritharaki“
- `Gnocchi: frisch` mit Artikel „Rana Gnocchi“ → `Gnocchi: frisch / (Rana)`
- `Gnocchi: frisch / (Rana)` für vegane und andere Ware → plus `Gnocchi: frisch / (Rana) / (Vegan)`

## Verwandte Regeln
- `regelwerk-gp-835-reis-mehl-teigwaren-teil-2` — Getreide, Hülsenfrüchte
- `regelwerk-gp-75-stueckgewicht-portionspackung` — Format nie Merkmal
- `regelwerk-gp-94-zusatz-klammern` — Vegan, Glutenfrei
