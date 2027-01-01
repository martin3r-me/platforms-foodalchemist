---
title: Produktion
order: 8
---

# 🍲 Produktion

Die Produktion beantwortet die Frage, die nach dem Angebot kommt: **was muss die Küche wann und wo
wirklich kochen?** Aus dem, was verkauft ist — ein Foodbook-Kapitel, ein Angebot, ein Concept, ein
einzelnes Gericht — wird ein Produktionsauftrag: eine Liste aus Rezepten, Ansätzen und Arbeitszeit,
verteilt auf Posten und Tage, abhakbar in der Küche.

---

## Vom Ziel zum Zettel

Ein Auftrag beginnt mit **Zielen** — nicht mit Rezepten. Du sagst „Kapitel *Buffet Herbst* für 120
Personen" oder „Brauner Fond, 6 kg", das Modul rechnet den Rest:

```
Ziele  →  Explosion  →  Zeilen  →  Zuteilung  →  Küche hakt ab
```

Die **Explosion** löst jedes Ziel bis auf seine Basisrezepte auf und fasst zusammen: Braucht dein
Kapitel dreimal dieselbe Sauce, entsteht **eine** Zeile mit dem Gesamtbedarf, nicht drei. Aus dem
Bedarf werden **ganze Ansätze** — eine halbe Ansatzmenge Fond kocht niemand.

> **Warum jede Änderung alles neu rechnet:** Weil aufgerundete Ansätze sich nicht addieren lassen
> (2× „ein halber Ansatz" ist ein Ansatz, nicht zwei), muss das Modul bei jeder Ziel-Änderung die
> ganze Rechnung neu aufstellen. Was du an den Zeilen von Hand gepflegt hast, überlebt das
> trotzdem — siehe unten.

## Produktionszeit

Arbeitszeit ist immer aktive Personenzeit und setzt sich unabhängig von der Rezeptart zusammen:

```text
aktive Personenminuten
= Rüstzeit je Produktionslauf
+ Vorgangszeit × Produktionsvorgänge
+ variable Zeit × Gesamtmenge
```

Die variable Zeit bezieht sich auf `kg`, `piece` oder `portion`. Durch Nullwerte entstehen reine
Batch-, lineare, hybride oder rüstlastige Modelle. Passive Standzeit ist nur Durchlaufzeit: Sie
erzeugt keine Lohnkosten und belastet keine Personalkapazität.

Die Zahl der Vorgänge folgt der kleinsten positiven physischen Grenze aus Rezept, Posten und
Team-Standard. Der System-Fallback beträgt 20 kg beziehungsweise 200 Stück. Diese Grenze wirkt
nur in Produktion und Auftrag, nie im Katalogpreis. Ein Produktionslauf entspricht einer Zeile
an einem Datum und Posten; beim Aufteilen fällt die Rüstzeit je Teilzeile erneut an.

Der Eigenschaften-Assistent darf Zeitwerte vorschlagen. Topf-, Geräte- und Postengrenzen werden
nicht durch KI geraten. Im Editor werden Vorschläge vor dem Speichern sichtbar übernommen.

Im **Ziele**-Tab stehen Katalog und Ziel-Korb nebeneinander. Du kannst zwischen Konzept, Gericht,
Basisrezept, Kapitel und Angebot wechseln. Gerichte und Basisrezepte lassen sich nach Hauptgruppe,
Kategorie und Niveau filtern. Mit `+` parkst du einen Treffer, trägst die Menge ein und übernimmst
ihn in den Korb; Kennzahlen und Vorschau werden danach sofort neu berechnet.

**Puffer:** Über die Überproduktions-Prozente skalierst du alles auf einmal — mehr Ansätze *und*
mehr Einkauf. 10 % Puffer sind der Unterschied zwischen „reicht genau" und „reicht".

---

### Zeiten nachtragen und messen

**Lücken finden:** Produktion → „Zeiten nachtragen“ zählt über alle eigenen Rezepte, wo Schrittzeiten, Regeneration, Behälter oder Packzeit fehlen, und führt zum Rezept. Die Seite ändert nichts. Per MCP: `zeiten_luecken.GET`, auch nur für ein Konzept.

**Messen:** Am Schritt unter „Zeit messen“ Menge, gestoppte Minuten und Personen eintragen. Eine Messung ändert das Rezept nicht. Ab drei Messungen derselben Einheit erscheint der Median als Vorschlag, den du übernimmst oder stehen lässt. Per MCP: `zeitmessungen.GET`, `.POST`, `.DELETE`. Packen, Abfüllen und Anrichten werden am Gericht gemessen, derzeit nur per MCP.

**Herkunft:** `ki` = geschätzt, `manual` = von Hand, `gemessen` = mit der Uhr. Automatische KI-Läufe überschreiben `manual` und `gemessen` nie und ersetzen auch keine Schrittliste, die solche Zeiten trägt. Ersetzt du die Schritte im Editor selbst durch einen KI-Vorschlag oder Import, beginnen die Zeiten neu.

**Durchlaufzeit** aus Aufträgen (Start bis fertig) enthält Pausen und ist keine Arbeitszeit. Sie wird nur angezeigt.

**Gerät und Reihenfolge:** Je Schritt lassen sich Gerät, „nur mit diesem Gerät“ und der vorher nötige Schritt hinterlegen (`recipe_steps.PUT`, Feld `zeiten`). Die Planung rechnet damit noch nicht.

## Die Zeilen sind dein Arbeitsdokument

Jede Zeile ist anfassbar, solange der Auftrag **geplant** ist:

| Was | Wozu |
|---|---|
| **Ansätze überschreiben** | „Wir machen 2, nicht 3 — von gestern ist noch was da." Der berechnete Wert bleibt daneben stehen (*„berechnet wären 3 · zurücksetzen"*). |
| **Zeile streichen** | Fällt aus allen Summen und vom Zettel, bleibt aber sichtbar und wiederherstellbar. Gestrichen ≠ gelöscht: die Explosion würde sie sonst beim nächsten Rechnen sofort zurückbringen. |
| **Freie Position** | Was kein Rezept hat, aber trotzdem jemand tun muss: „Brot abholen", „Eismaschine vorkühlen". Steht neben der Rechnung und wird von ihr nie angefasst. |
| **Notiz** | Die Küchen-Notiz an der Zeile — landet auf dem Produktionszettel. |

> **Der Ansätze-Override ist eine Küchen-Korrektur, kein Bedarfs-Eingriff.** Er ändert den Einkauf
> **nicht**. Wer wirklich mehr Ware braucht, legt ein **Ziel** an — sonst bestellt niemand nach.

---

## Posten, Verantwortliche, Vorproduktion

**Posten** sind Arbeitsplätze: Patisserie, Garde-Manger, Heiße Küche. Du legst sie einmal unter
**Einstellungen → Posten & Kapazität** an und gibst ihnen — wenn du magst — eine **Kapazität in
Minuten pro Tag**, wahlweise je Wochentag abweichend.

Jede Zeile kann einem Posten zugeteilt werden, einen **Verantwortlichen** (freier Name) bekommen und
einen **Vorlauf in Tagen** vor dem Liefertag. Der Vorlauf ist ein Abstand, kein Datum: Verschiebt
sich das Event von Freitag auf Samstag, wandert der ganze Vorproduktions-Plan automatisch mit.

Der **Tagesplan** (Produktion → Tagesplan) zeigt über *alle* Aufträge hinweg, was an welchem Tag an
welchem Posten ansteht — nach Posten filterbar, mit Auslastungsbalken je Tag.

> **Die Auslastung ist opt-in.** Ein Posten ohne hinterlegte Kapazität warnt nie. Wo Kapazität
> gepflegt ist, zeigt der Balken bis 85 % grün, bis 100 % eng, darüber Überlast — als Hinweis, nicht
> als Sperre.

> **Die Zahlen sind nur so gut wie die Zeitbestandteile an den Rezepten.** Fehlen sie, sagt das Modul das
> dazu („340 min · 6 Zeilen ohne Arbeitszeit") statt eine halbe Datenlage als Wahrheit zu verkaufen.
> Unverplante Arbeit erscheint als eigener Block „Nicht zugeteilt" — sie zählt gegen keine Kapazität,
> verschwindet aber auch nicht.

**Was hier bewusst nicht passiert:** kein Schichtplan, keine Verfügbarkeiten, keine
Personalstammdaten. Geplant werden Posten, nicht Menschen. Der Verantwortliche ist ein Etikett.

---

## Der Lebenszyklus

| Status | Was geht |
|---|---|
| **Geplant** | Alles: Ziele, Zeilen, Overrides, Streichen, Zuteilung. Löschen ist möglich. |
| **In Arbeit** | Die Rechnung ist eingefroren. Zuteilung bleibt änderbar (die Realität besetzt um), und **jetzt** wird abgehakt. |
| **Fertig** / **Storniert** | Nur noch lesen. |

**Abhaken** heißt genau das: ein Haken an der Zeile, ein Zeitstempel, fertig. Bewusst **keine
Ist-Mengen** — ein halb gepflegtes Zahlenfeld, dem später niemand traut, ist schlechter als keins.
Ein zweiter Klick nimmt den Haken zurück.
Das gilt für die Produktionszeilen. Was für eine Veranstaltung wirklich eingepackt wurde, steht auf der
Packliste, dort mit Menge und Grund einer Fehlmenge.

Der Fortschritt („7/12 erledigt") wird jedes Mal frisch aus den Zeilen gerechnet. Der
**Auftragsstatus springt nie von allein weiter**: „Fertig melden" bleibt deine Entscheidung. Meldest
du fertig, während noch Zeilen offen sind, fragt das Modul nach — und lässt die offenen Zeilen offen
stehen, statt sie stillschweigend abzuhaken.

---

## Packliste je Veranstaltung

Unter **Produktion → Packlisten** legst du aus Konzept und Personenzahl die Liste einer Veranstaltung an. Sie ändert
weder Produktionsaufträge noch Bestand oder Preis.

**Was darauf steht:** In der Küche abgefüllte Gerichte als Stück, ihre Komponenten nur darunter. Alles andere je Komponente in kg,
über alle Gerichte zusammen und als Bedarf, nicht als aufgerundete Produktion. Vorprodukte wie Fonds stehen nicht darauf.
Eine Menge ohne Gewicht ist eine Lücke, keine Null. Ganze Stücke (halber Laib) trägst du von Hand ein, der Verbrauch in kg bleibt sichtbar.

| Status | Was geht |
|---|---|
| **Geplant** | Mengen, Zonen, Lieferart ändern, Geräte und Material ergänzen |
| **Freigegeben** | Mengen sind fest. Abhaken, Fehlmenge mit Grund, Temperatur. Mehr Gäste werden ein Nachtrag. |
| **Gepackt** | Alles gepackt oder begründet, nichts gesperrt |
| **Verladen**, **Übergeben**, **Zurück** | Weg zur Veranstaltung, am Ende der Rücklauf geliehener Gefäße |

**Lieferart** (heiß oder kalt) hat keinen Standard. Ohne Wahl gibt es keine Freigabe; einzelne Komponenten dürfen abweichen.
Daraus und aus der Lagerart am Rezept folgt die Zone. Fehlt die Lagerart, bleibt die Zone offen und du wählst sie.

**Temperatur:** Geprüft wird gegen die Hygieneregeln Heißhalten und Kühlkette deines Teams. Liegt ein Wert daneben, ist die Position
gesperrt. Auch eine gute zweite Messung hebt das nicht auf: Ein Mensch gibt frei oder verwirft, mit Name und Grund, nur in der
Oberfläche. Für Tiefgekühltes gibt es noch keine Regel, der Wert wird nur notiert. Die Regeln für Packen und Transport sind noch
nicht freigegeben, deshalb ersetzt die Liste **noch keinen Hygienenachweis**.

**Arbeitszeit:** Die zusätzliche Packzeit belegt den Posten in der Auslastung. Trage dort nur ein, was nicht schon als Packzeit am
Gericht steht, sonst zählt es doppelt.

Per MCP: `kommissionen.GET/.POST/.PUT`, `kommission_positionen.POST/.PUT`, `kommission_temperaturen.POST`.

---

## Was rausgeht

- **Dokument** — ein gemeinsamer Einstieg mit den Profilen Kurzblatt, Produktion, Einkauf und
  Komplett. Inhalte wie Rezepte, Zutaten, Anleitung, Bilder, Darreichung und Notizen lassen sich
  ein- oder ausblenden.
- **Posten-Ausgabe** — filtert die Produktionszeilen auf einen tatsächlich belegten Posten oder
  auf „Nicht zugeteilt". Der Einkaufsbedarf bleibt dabei vollständig, weil er zum ganzen Auftrag
  gehört.
- **Einkaufsprofil** — beginnt direkt mit der Lieferantenübersicht, ohne vorgeschaltete
  Rezeptseiten.
- **PDF und Druck** — verwenden dieselbe gewählte Dokumentzusammenstellung.
- **Übergabe an den Einkauf** — der Bedarf wandert in Bestellschienen je Lieferant. Änderst du den
  Auftrag danach, sagt dir das Panel, dass die Übergabe veraltet ist.

---

> **Kein Lager, keine Bestände.** Die Produktion rechnet Bedarf, sie verwaltet keinen Bestand.
> „Wir haben noch 3 kg im Kühlhaus" gehört in den Ansätze-Override oder in ein gestrichenes Ziel —
> nicht in eine Bestandsführung, die es hier bewusst nicht gibt.
