---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §5 — gesetzte Einzelentscheidungen und die Auflösung der Generika im Matcher
zweck: Nennt die Einzelentscheidungen F5.2–F5.8, die konkreten GP-Ziele der Generika und die fertigungstiefe-abhängige Behandlung von Ei und Gelatine.
tags: [regelwerk, basisrezepte, matching, default_gp, generika, eigelb, gelatine, eigenleistung]
---
# Regelwerk Basisrezepte — §5 Gesetzte Einzelentscheidungen & Auflösung im Matcher

> **Regelt:** Welche Einzelentscheidungen zu §5 gesetzt sind (F5.2–F5.8), auf welche GPs die Generika aufgelöst werden und wie Ei und Gelatine je nach Fertigungstiefe behandelt werden.

## Gesetzte Einzelentscheidungen

- **F5.2 → Olivenöl hat zwei Defaults.** Kalte Anwendung und Finish: `nativ extra`. Braten und heiße Anwendung: `raffiniert` — natives Olivenöl extra hat einen zu niedrigen Rauchpunkt. Der GP definiert nur die Güteklasse, die Marke fällt auf LA-Ebene.
- **F5.3 → Sahne einheitlich 30 %.** Alle 304 Vorkommen im Bestand ohne Fettgehalts-Angabe. Dessert-Spezial 35 % nur als manueller Override pro Rezept.
- **F5.4 → Kein „frisch gemahlen"-Premium-GP nötig.** Die Restaurant-Pfeffermühle ist Selbstverständlichkeit; `Pfeffer schwarz: trocken, gemahlen` deckt alle Fälle ab.
- **F5.5 → Sojasauce glutenfrei (Tamari-Stil).** Das ist zugleich eine **Beschaffungsvorgabe**: der Default gilt nur, solange auch glutenfreie Ware eingekauft wird. Steht klassische, weizenhaltige Sojasauce im Regal, unterdeklariert jedes Rezept Gluten.
- **F5.6 → Gelatine nach Fertigungstiefe.** `from_scratch` → Blatt (die Rezepte rechnen in der Einheit „Bl"), Standard/Convenience → kaltlöslich. Beim Wechsel der Fertigungstiefe wird die Mengeneinheit mit umgestellt.
- **F5.7 → Petersilie ohne Angabe = glatt, frisch, ganz** (Dominique 29.10.2026), auch „1 Bund Petersilie“. Eine Form (gehackt, TK, getrocknet) gilt nur, wenn der Text sie nennt.
- **F5.8 → Schlagsahne ist nicht der Sahne-Default.** Sie trifft über den normalen Abgleich ihr eigenes GP (Dominique 29.10.2026).

## Deterministische Auflösung im GP-Matcher

Der GP-Matcher erzwingt §5 deterministisch via `default_gp_alias()` + `resolve_gp_by_name()` (Spiegel von §4, env-resilient per Namensauflösung — kein hardcodiertes `gp_v2_id`; Existenz-Guard → Fallback, wenn der GP fehlt).

**Aufgelöst werden (exakte DB-Namen):** salz → unjodiertes Kochsalz · zucker → Raffinade weiß (`zucker_raffinade`, NICHT der Bio-`zucker`) · sahne → 30 % (Schlagsahne nicht, F5.8) · petersilie → glatt, frisch, ganz (F5.7) · milch → 3,5 % · mehl → Type 405 · weisswein → zum Kochen · honig → neutral/Blütenhonig · sojasauce → glutenfrei · pfeffer → schwarz bzw. weiß gemahlen · ei/eier → Größe L · gelatine und olivenöl → nach F5.6 bzw. F5.2.

Greift **NUR für die generische Einzel-Zutat (1 Token)** — „Meersalz", „Weizenmehl Type 550", „Trüffelhonig", „Brauner Zucker" bleiben unberührt.

## Fertigungstiefe-abhängige Zutaten

**Eigelb und Eiweiß** (`prefer_raw` / `from_scratch`):
- **From-Scratch** → ganzes Ei selbst trennen (`Eier: frisch, Größe L`, Einheit Stk).
- **Standard/Convenience** → pasteurisierte Flüssigware (`Eigelb: flüssig, pasteurisiert` / `Hühnereiweiß: …`), food-safe für Roh-Anwendungen.

**Gelatine** (F5.6): From-Scratch → Blatt, Standard/Convenience → kaltlöslich.

## Verwandte Regeln

- `regelwerk-basisrezepte-5-default-gps-fur-generische-zutaten--5-default-gps-fuer-generische-zutaten` — die Direct-Override-Tabelle
- `regelwerk-basisrezepte-15a-convenience-kennzeichnung-ffhf` — §1.5a Fertigungstiefe (`from_scratch` vs. Convenience)
- `regelwerk-basisrezepte-6-mengen-einheiten-yield` — §6.3 `vocab_stk_default` für Stk-Zutaten
- `regelwerk-basisrezepte-7-allergen-zusatzstoff-vererbung--7-allergen-zusatzstoff-vererbung` — §7 Allergen-Vererbung, betrifft F5.5