---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §8 — Tonfall und Länge der KI-Beschreibung, Pflicht-Vokabulare und Tag-Vergabe
zweck: Legt fest, wie die KI ein Basisrezept beschreibt, aus welchen Vokabularen Tags kommen und wie viele Pairing-Anker ein Rezept bekommt.
tags: [regelwerk, basisrezepte, beschreibung, tags, saison, pairing, vokabular]
---
# Regelwerk Basisrezepte — §8 KI-Beschreibung & Tag-Vergabe

> **Regelt:** In welchem Ton und Umfang die KI ein Basisrezept beschreibt und nach welchen Vorgaben sie Tags, Saison und Pairing-Anker vergibt.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

## §8 KI-Beschreibung + Tag-Vergabe (Phase 8)

**GESETZT:**
- Restaurant/Catering-Default-Konzept-Tags: `fine_dining`, `event_catering`.
- Vokabular-Tabellen verbindlich (vocab_aroma_profil, vocab_textur, vocab_position_im_menue, vocab_diaet, vocab_konzept, vocab_saison, vocab_funktion, vocab_temperatur).

**GESETZT (User 2026-05-22 Runde 5):**
- **F8.3 → Nüchtern-sachlich.** 3-5 Sätze: was ist das Rezept, wofür wird es verwendet, dominanter Aroma-Charakter, Textur, typische Einsatz-Anlässe (Restaurant/Catering). Interne Doku-Qualität + Basis für spätere Verkaufstexte. Kein Marketing-Floralismus.

**GESETZT (User 2026-05-22 Runde 6):**
- **F8.4 → KI-Beschreibung auch für Stubs generieren** auf Basis Name + Kategorie. Markiert als `description_status='tentative'`. Bekommt bessere Beschreibung sobald Zutaten/Zubereitung gefüllt sind. Sinnvoll für Foodbook-Verwendung schon vor Stub-Befüllung.
- **F8.5 → KI muss immer entscheiden** (kein NULL-Default), aber Bias zu `ganzjaehrig` — User-Aussage: „meiste wird ganzjährig sein“. Saison-Tag = required Field, Gemini-Prompt enthält explizit den Bias. Saisonale Rezepte (Spargel, Kürbis, Erdbeere etc.) erkennt Gemini aus Hauptzutat.

**GESETZT (User 2026-05-22 Runde 7):**
- **F8.1 → Tabelle `recipe_aromakomponenten` jetzt im Schema anlegen, leer lassen.** Vermeidet Schema-Migration-2 wenn Pairing-Engine kommt. Befüllung später durch Verbindung zum Flavor-Pairing-Skill (07_WISSEN/07.02). Kein Pflichtfeld. Spalten: `aromakomponente` (Pyrazin/Lacton/Terpen/Furan/Schwefel/Phenol/Aldehyd/Ester/Sonstiges), `intensitaet` (1-5), `quelle_zutat_id`.

**GESETZT (User 2026-05-22 Runde 7):**
- **F8.2 → Pairing-Anker adaptive (3-7 pro Rezept).** Gemini entscheidet pro Rezept anhand Komplexität. Komplexe Komposit-Rezepte (Aufstrich mit 10 Zutaten) bekommen mehr Anker, einfache (Vinaigrette) weniger. Min=3, Max=7.

## Verwandte Regeln
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 Stubs, die über F8.4 eine Beschreibung bekommen
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-2-typ-vokabular-kontrolliert` — §1.2 Typ-Vokabular
