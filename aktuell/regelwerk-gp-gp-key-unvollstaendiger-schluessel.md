---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: gp_key – Ausnahme für den unvollständigen Schlüssel
zweck: Legt fest, wann ein GP-Schlüssel ein unterscheidendes Merkmal angehängt bekommt und wie der alte Schlüssel im Paket-Import weiter gilt.
---
# Regelwerk GP — gp_key: unvollständiger Schlüssel

> **Regelt:** Ausnahme zur gp_key-Bildung (`regelwerk-gp-828-getraenke-namen` R1: außerhalb WG 15 trennt die Pflichtangabe nicht; PR #887). Stand v3.10.1, 20.11.2026; Auftrag Dominique 20.11.2026 an Kurator/Georg. Gilt ab dem Sammel-Deploy.

## Warum
Zustand, Pflichtangaben und Bio fließen nicht in den Schlüssel. Fehlen auch Verarbeitung, Form und Geschmack, bleibt nur die Hauptzutat (`tomate||`). Verschiedene GPs bekommen dann denselben Schlüssel (z. B. GP 14051 und 14493), und der Paket-Import kann sie nicht auseinanderhalten.

## Regel
1. **Vollständiger Schlüssel** (mindestens ein Merkmal-Slot gefüllt: Verarbeitung, Form oder Geschmack): bleibt unverändert.
2. **Unvollständiger Schlüssel** (alle Merkmal-Slots leer): Es wird genau EIN unterscheidendes Merkmal des GP angehängt (merkmalSlot), nie mehr.
3. **Der neue Schlüssel beginnt immer mit dem alten.** Nichts am alten Teil wird umgeschrieben.
4. **Alter Schlüssel als Alias.** Im Paket-Import gilt der alte Schlüssel weiter. Passt er auf mehr als ein GP, entscheidet der GP-Name.
5. **Nichts zu unterscheiden:** Hat das GP kein Merkmal, das es von gleichnamigen GPs trennt, bleibt der Schlüssel unvollständig. Das ist kein Fehler.
6. **Nie zwei GPs mit gleichem Schlüssel.** Ergibt das Anhängen eine Kollision, wird nichts geschrieben; das GP kommt auf die Prüfliste.
7. Der Schlüssel ist eine technische Kennung. Er ändert weder Namen noch Merkmale des GP.

## Probelauf (io, 20.11.2026)
736 unvollständige Schlüssel: 675 ergänzt, 61 bleiben (Regel 5), 0 Kollisionen.

## Beispiele (richtig)
- Zwei GPs mit Schlüssel `tomate||`: jedes bekommt sein trennendes Merkmal angehängt; beide neuen Schlüssel beginnen mit `tomate||`.
- Schlüssel mit gefüllter Form (z. B. Würfel): bleibt, auch wenn der Zustand fehlt.
- Paket mit altem Schlüssel `tomate||` und GP-Name `Tomate: frisch` → Zuordnung über den Namen.

## Gegenbeispiele (falsch → richtig)
- Vollständiger Schlüssel um ein Merkmal ergänzt → bleibt unverändert (Regel 1)
- Zwei Merkmale angehängt → genau eines (Regel 2)
- Alter Teil des Schlüssels umgestellt → neuer Schlüssel beginnt mit dem alten (Regel 3)
- Kollision in Kauf genommen → nichts schreiben, Prüfliste (Regel 6)

## Verwandte Regeln
- `regelwerk-gp-828-getraenke-namen` — R1: Schlüssel bei Getränken (WG 15); außerhalb WG 15 trennt die Pflichtangabe nicht, außer nach diesem Dossier
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter` — Name und Merkmale
- `regelwerk-la-3-4-match-schlussel-hierarchie-necta-quellfelder--3-match-schluessel-hierarchie` — Match-Schlüssel
