---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §5 — welcher GP gilt, wenn eine Zutat nur generisch benannt ist
zweck: Legt die Direct-Override-Tabelle generischer Zutaten auf ihren Standard-GP fest und die Grundsätze Restaurant-Default statt Bio oder Convenience.
tags: [regelwerk, basisrezepte, matching, default_gp, generische_zutat, override]
---
# Regelwerk Basisrezepte — §5 Default-GPs für generische Zutaten

> **Regelt:** Auf welchen GP eine generisch genannte Zutat („Salz", „Mehl", „Sahne") verbindlich gematcht wird und welche Qualitätsstufe dabei als Default gilt.

## Direct-Override-Tabelle

| Zutat (lowercase) | gp_v2_id | GP-Name | Begründung |
|---|---|---|---|
| `sahne`, `geschlagene sahne` | 3243 | Sahne: konserviert, 30 % Fett | User · `schlagsahne` seit 29.10.2026 kein Alias mehr (F5.8) |
| `petersilie` (auch „1 Bund Petersilie“) | — | Petersilie glatt: frisch, ganz | Dominique 29.10.2026 (F5.7): gehackt nur, wenn der Text es sagt |
| `ei`, `eier` | 840 | Eier: frisch, Größe L, Bodenhaltung | M nicht verfügbar, L als Default |
| `eiweiß`, `eiweiss` | 2576 | Hühnereiweiß: flüssig, pasteurisiert | User: „flüssig", kein Bio |
| `weißwein`, `weisswein` | 6277 | Weißwein: konserviert, zum Kochen | User |
| `weißer pfeffer`, `pfeffer weiß` | 4899 | Pfeffer weiß: trocken, gemahlen | User |
| `pfeffer`, `schwarzer pfeffer` | 4895 | Pfeffer schwarz: trocken, gemahlen | Restaurant-Default |
| `salz` | 5470 | Salz / Kochsalz: trocken, unjodiert, Raffinade | User: unjodiert (Profi-Standard) |
| `mehl` | 6267 | Weizenmehl: trocken, Type 405 | Back-Default |
| `milch` | TBD | Milch: frisch, 3,5 % | User 2026-05-22 (218× pur) |
| `zucker` | TBD | Zucker: trocken, Raffinade weiß (`zucker_raffinade`) | Kristall = Raffinade, NICHT der Bio-GP (607× pur) |
| `honig` | TBD | Honig: konserviert, neutral/Blütenhonig | User 2026-09-14: definierte Sorte statt Herkunftsangabe |
| `sojasauce` | TBD | Sojasauce: konserviert, **glutenfrei** (Tamari-Stil) | User 2026-09-14, siehe F5.5 |
| `gelatine` | TBD | **fertigungstiefe-abhängig** — Blatt oder kaltlöslich | User 2026-09-14, siehe F5.6 |
| `olivenöl`, `olivenoel` | TBD | **anwendungsabhängig** — nativ extra oder raffiniert | User 2026-09-14, siehe F5.2 |

Die gesetzten Einzelentscheidungen F5.2–F5.8 stehen in `regelwerk-basisrezepte-5-default-gps-fur-generische-zutaten--keine-offenen-fragen-mehr-in-5`.

> **Offen:** Die mit TBD markierten Einträge sind als Regel gesetzt, aber nie auf eine `gp_v2_id` verdrahtet. Der Matcher löst sie über den Namen auf — solange das so ist, entscheidet der GP-Bestand mit. Die IDs gehören nachgetragen.

> **Offen:** `crème fraîche` ist bewusst NICHT als Override gesetzt: der Akzent bricht die ASCII-Namensauflösung, ein Alias ist damit nicht setzbar. Generische Nennungen laufen bis auf Weiteres über den normalen Match.

> **NICHT als Direct-Override gesetzt** (User 2026-05-22): Butter (zu viele Sub-Typen: geklärt, braun, Nussbutter, Trüffel, Kakao, Butterschmalz → Gemini soll wählen). Knoblauch/Zwiebeln laufen über `vocab_stk_default` (§6.3) plus Gemini.

## Grundsätze

- **Kein Bio als Default** — Standard-Variante wählen, außer das Rezept verlangt explizit Bio.
- Restaurant-Default = frisch / unjodiert / Standard, nicht Convenience/Bio/TK.

## Verwandte Regeln

- `regelwerk-basisrezepte-5-default-gps-fur-generische-zutaten--keine-offenen-fragen-mehr-in-5` — F5.2–F5.6, Auflösung im Matcher, Roh-Ei- und Gelatine-Logik
- `regelwerk-basisrezepte-15a-convenience-kennzeichnung-ffhf` — §1.5a Fertigungstiefe
- `regelwerk-basisrezepte-2-verarbeitungs-reduktion-brunoise-roh-form` — §2 F2.3 Pfeffer-Default
- `regelwerk-basisrezepte-6-mengen-einheiten-yield` — §6.3 `vocab_stk_default`