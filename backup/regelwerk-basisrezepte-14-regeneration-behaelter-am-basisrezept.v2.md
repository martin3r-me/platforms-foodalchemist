## §14 Regeneration & Behälter am Basisrezept (Spec 51, User-Entscheid 2026-09-04)

Spiegelt Regelwerk Verkaufsgerichte §3.2a und §3.4/§3.4e — hier steht, was das **Basisrezept** dafür trägt.

**Der Grundsatz:** wie eine Komponente auf Temperatur kommt und worin sie steckt, ist eine Eigenschaft **der Komponente**, nicht des Tellers, auf dem sie landet. Das Basisrezept pflegt es **einmal**; jedes Gericht erbt es und weicht nur ab, wo es das bewusst will.

### §14.1 Die eigene Regenerationszeile („das bin ich")

Eine Zeile in `recipe_regenerations` mit `ingredient_id IS NULL`: Gerät, °C, Minuten, Kerntemperatur, Hinweis. Sie ist der Default für jedes Gericht, das diese Komponente enthält.

- **Kein Gerät = kalt servieren.** Das ist eine Entscheidung, keine fehlende Angabe.
- **Keine Zeile = fehlt.** Die Kaskade zählt das als Lücke und zeigt sie am Gericht an.
- Alles leer speichern **löscht** die Zeile — sonst wäre „keine Angabe" von „kalt servieren" nicht zu unterscheiden.

### §14.2 Behälter je Zweck

Je Rezept **eine** Zeile pro Zweck (`abfuellen` · `regenerieren` · `ausgabe` · `transport`) mit:

| Feld | Bedeutung |
|---|---|
| Behälter | der Vorzugs-Typ aus dem Katalog, gefiltert auf die für diesen Zweck freigegebenen |
| **Referenz-Füllmenge** | „so viel passt in GENAU diesen Behälter" — die ganze Stammdatenpflege in einer Zahl |
| Skalierung | `tiefer_fuellbar` · `hoehe_gebunden` · `lagenware` |
| Stück je Behälter | nur bei Lagenware |

Dazu **eine** `dichteklasse` am Rezept (nicht je Zweck: Abfüllen und Regenerieren desselben Produkts haben dieselbe Dichte; zwei Felder würden driften).

**Pflege-Regel:** die Referenz am **größten praktikablen** Behälter angeben. Nach unten skaliert es sauberer als nach oben.

**Der häufigste gute Fall ist eine Zeile weniger:** zeigt `regenerieren` auf denselben Behälter wie `abfuellen` (GN mit Deckel, das aus dem Kühlhaus direkt in den Ofen geht), zählt die Produktion ihn **einmal** — „durchgängig, kein Umfüllen".

### §14.3 Was das Basisrezept NICHT trägt

- **Keine Anzahl.** Die rechnet die Produktion aus der produzierten Menge. Eine Zahl am Rezept kennt die Menge nicht und wäre bei jedem anderen Auftrag falsch.
- **Keine Servier-Vehikel.** Die sieht der Gast; sie gehören ans Gericht (VK §3.4).
- **Kein Kochgefäß.** Kipper, Kessel und Topf sind Geräte und begrenzen über `batch_max_kg` die Ansatzgröße — nicht die Abfüllung.

### §14.4 Was die KI darf

Sie darf die **Dichteklasse** und das **Skalierungs-Kennzeichen** vorschlagen: das sind Produkteigenschaften. Sie darf **nie** die Anzahl Behälter vorschlagen — das ist eine Rechnung, und die Datenbank kennt die Kilogramm exakt.
