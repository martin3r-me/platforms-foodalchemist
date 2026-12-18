---
typ: regelwerk.rezept_aufbau
thema: Rezept-Aufbau (Basisrezepte)
sub_thema: Verbindliche Struktur-Regeln für die KI
zweck: Legt fest, wie die KI ein Basisrezept strukturieren, verschachteln und abwandeln muss.
tags: [referenz, ki_engine, regelwerk, rezept_aufbau, basisrezept, generator, prozessstufen]
---
# Regelwerk Rezept-Aufbau — KI-Regeln für Basisrezepte

> **Regelt:** Nach welchen verbindlichen Regeln die KI ein Basisrezept strukturiert, verschachtelt und abwandelt.

- Basisrezepte **immer in Prozess-Stufen der Arbeitsreihenfolge** strukturieren (benannt nach dem Handgriff), Zutaten der jeweiligen Stufe zuordnen — nie als flache Liste.
- **Startpunkt = wie der Koch beginnt** (Anbraten/Basis/Rösten/Läutern); dann logisch bis Finish.
- **Aufbau ist niveau-unabhängig:** gleiches Stufen-/Verschachtelungs-Gerüst auf jedem Niveau; Niveau, Convenience-Grad und Menge ändern nur die **Füllung** (Komponentenzahl/Finesse/Technik), nicht die Struktur (→ `niveau.niveau_system`).
- **Verschachteln, nicht kopieren:** wiederkehrende Basen (Fond, Roux, Grund-Masse) als **eigenes Basisrezept** anlegen und per Referenz (`referenced_recipe_id`) einbinden.
- **Abwandlungen = eine Basis + Varianten** (Diskriminator `(Grund)`/`(Fein)`); nur Aroma tauschen/ergänzen, Basis nicht neu schreiben (§4/§11 `regelwerk.regelwerk_basisrezepte`).
- Für **Großgebinde/Event** skalieren: pro-kg-Würzung, TK-Einlage, planbare Bindung, Fond ~1:1; Benennung/Format → `regelwerk.regelwerk_basisrezepte`.
- Komponenten-Vollständigkeit → `rezept_archetypen`; Saucen/Fonds-Tiefe → `sauce_mutterstrukturen`, `bruehen_fonds`.

## Verwandte Regeln
- `regelwerk-basisrezepte-12-zutaten-komponenten-reihenfolge` — §12 Reihenfolge im Datenmodell
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 Sub-Rezept-Hierarchie beim Anlegen
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5 Varianten-Diskriminator in Klammern
- `garmethoden_modern--ki-regeln-technikwahl` — Technikwahl innerhalb der Prozess-Stufen

## Verwandte Dossiers
- `rezept_aufbau_prozessstufen--prozess-stufen-als-geruest` — das Fachwissen hinter der Stufen-Regel
- `rezept_aufbau_prozessstufen--verschachtelung-basisrezept-in-basisrezept` — die zwei Verschachtelungs-Muster
- `rezept_aufbau_prozessstufen--niveau-unabhaengig` — warum das Niveau die Struktur nicht ändert
- `rezept_aufbau_prozessstufen--aufbau-skelette-je-bereich` — ausgearbeitete Skelette als Vorlage
