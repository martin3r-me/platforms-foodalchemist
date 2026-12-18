---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Teigwaren, Teil 5 – weitere Pastanamen, Pasta aus Hülsenfrüchten, Glasnudel, gefüllte Pasta, Marke bei Rezepturware
zweck: Erweitert die Pastanamen-Liste und legt fest, wie Pasta aus Hülsenfrüchten und Glasnudeln heißen.
---
# Regelwerk GP §8.35 Teil 5 — Teigwaren: weitere Pastanamen, Hülsenfrucht-Pasta, Glasnudel

> **Regelt:** Fortsetzung von `regelwerk-gp-835-reis-mehl-teigwaren-teil-3` für Warengruppe 08. Stand v3.10.1, 15.11.2026 (Entscheide Georg, Tranchen neuer GPs; Regeln 4a, 6–8: 15.11.2026).

## Warum
Die neuen GPs brachten Pastaarten, die nicht in der Liste standen, Pasta aus Edamame und Linsen sowie Glasnudeln aus verschiedenen Stärken.

## Regel
**Pastanamen (Ergänzung zur Liste in Teil 3)**
1. Eigene Pastaarten, je ein Name: `Spaghettini`, `Bavette`, `Tortiglioni`, `Tagliolini`, `Paccheri`.
2. `Bavette` ist hier die Pasta. Das Rinder-Teilstück gleichen Namens ist eine andere Ware (Warengruppe 04); nie zusammenführen.

**Pasta aus Hülsenfrüchten**
3. Besteht die Pasta aus einer Hülsenfrucht, steht der Rohstoff hinten wie jeder abweichende Rohstoff (Teil 3 Regel 6): `Fusilli: trocken, Edamame`, `Fusilli: trocken, Linsen rot`.

**Glasnudel**
4. Der Rohstoff (Mungobohne, Synonym Mungbohne; Süßkartoffel) trennt nur, wenn der Artikel ihn belegt: `Glasnudel: Mungobohne, trocken`. Ohne Beleg ist `Glasnudel: trocken` vollständig, nicht „offen“.
4a. Mehrere belegte Rohstoffe stehen ebenso vorne, je in der Einzahl: `Glasnudel: Erbse, Mungobohne, trocken`.

**Marke**
5. Rezepturware (gefüllte Pasta, Gnocchi, Spätzle) ohne belegte Marke: GP mit `marke_offen` (`regelwerk-gp-52-marke-klammer-eigenmarken` Regel 4). Ungefüllte Pasta bleibt ohne Marke (Teil 3 Regel 10).

**Gefüllte Pasta**
6. Das Stückgewicht ist Format (Teil 3 Regel 3), kein Merkmal: nicht im Namen, trennt nicht. Das geht `regelwerk-gp-75-stueckgewicht-portionspackung` Regel 3 vor.
7. Ein Größenwort steht als Vorsilbe `Mini-` vor dem Namen: `Mini-Tortellini Ricotta-Spinat: frisch / (Marke)`.
8. Eine Farbe steht als erste Angabe hinter dem Doppelpunkt: `Ravioli Hummer: schwarz, frisch`.

## Beispiele (richtig)
- `Spaghettini: trocken` · `Paccheri: trocken` · `Tortiglioni: trocken`
- `Tagliolini: trocken, mit Ei`
- `Bavette: trocken` (Pasta, WG 08)
- `Fusilli: trocken, Edamame`
- `Penne: trocken, Kichererbsen`
- `Glasnudel: Süßkartoffel, trocken` · `Glasnudel: Erbse, Mungobohne, trocken` (belegt) · `Glasnudel: trocken`
- `Mini-Tortellini Ricotta-Spinat: frisch / (Marke)` · `Ravioli Hummer: schwarz, frisch / (Marke)`

## Gegenbeispiele (falsch → richtig)
- `Spaghettini` als Synonym an `Spaghetti: trocken` → eigenes GP `Spaghettini: trocken`
- `Bavette: trocken` an einem Rinder-GP `Bavette` gehängt → zwei Waren
- `Fusilli: Edamame, trocken` → `Fusilli: trocken, Edamame`
- `Edamame-Fusilli: trocken` → `Fusilli: trocken, Edamame`
- `Glasnudel: trocken`, „offen“ (Rohstoff fehlt) → `Glasnudel: trocken`, vollständig
- `Glasnudel: Mungobohne, trocken` ohne Beleg im Artikel → `Glasnudel: trocken`
- `Ravioli Ricotta-Spinat: frisch` ohne belegte Marke → GP anlegen, `marke_offen`
- `Glasnudel: trocken, Erbsen, Mungobohnen` · `Glasnudel: Erbse-Mungobohne, trocken` → `Glasnudel: Erbse, Mungobohne, trocken`
- `Tortelloni Käse: frisch, 12 g pro Stück / (Marke)` und `…, 15 g pro Stück / (Marke)` → ein GP `Tortelloni Käse: frisch / (Marke)`
- `Tortellini Ricotta-Spinat: Mini, frisch` → `Mini-Tortellini Ricotta-Spinat: frisch`
- `Ravioli Hummer schwarz: frisch` → `Ravioli Hummer: schwarz, frisch`

## Nicht belegt / Sonderfälle
- Tagliolini und Tagliarini: ob gleich, ist nicht entschieden; Prüfliste.
- Pasta aus Hülsenfrucht und Getreide gemischt: Prüfliste.

## Verwandte Regeln
- `regelwerk-gp-835-reis-mehl-teigwaren-teil-3` — Teigwaren, Pastanamen
- `regelwerk-gp-835-reis-mehl-teigwaren-teil-4` — Hülsenfrüchte, Sorten
- `regelwerk-gp-822-fleisch-teilstueck-namen-teil-2` — Fleisch-Teilstücke
