---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §4 — Sub-Rezepte als Stub anlegen, Default-Zuordnung generischer Fonds, Rekursionstiefe
zweck: Legt fest, wie fehlende Sub-Rezepte angelegt werden, welches Sub-Rezept eine generische Brühe/Jus meint und wie tief verschachtelt werden darf.
tags: [regelwerk, basisrezepte, sub_rezept, stub, fond, rekursion, versionierung, garnitur, teller_rolle]
---
# Regelwerk Basisrezepte — §4 Sub-Rezept-Hierarchie & Stubs

> **Regelt:** Wie fehlende Sub-Rezepte als Stub entstehen, auf welches Sub-Rezept eine generisch benannte Brühe oder Jus zeigt und wo die Rekursionstiefe endet.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

## §4 Sub-Rezept-Hierarchie + Stubs

**GESETZT:**
- Sub-Rezept-Stubs werden mit `status='stub'` angelegt — `name`, `kategorie`, Rest NULL.
- User-Stubs aus Recipe_Corrections.md: BRAUNER LAMMFOND, GEMÜSEBRÜHE, GEKLÄRTE BUTTER (Basis Butter 250g).
- Split-Operation Zeile 624: HELLER GEFLÜGELFOND + HELLER KALBSFOND.
- **Default-Sub-Rezept-Regeln:**
  - `geflügelbrühe`/`hühnerbrühe`/`brühe` (generisch) → HELLER GEFLÜGELFOND
  - `rinderbrühe`/`fleischbrühe` → HELLER KALBSFOND
  - `kalbsjus`/`backenschmorjus` → BRAUNER KALBSFOND
  - `lammjus` → BRAUNER LAMMFOND (Stub)
  - `geflügeljus` → DUNKLER GEFLÜGELFOND
  - `gemüsebrühe` → GEMÜSEBRÜHE (Stub)
  - `mayonnaise` (ohne Modifikator) → STANDARD MAYONNAISE
  - `balsamico-dressing` → VR HAUSDRESSING

**GESETZT (User 2026-05-22 Runde 2):**
- **F4.1 → Auto-Stub + status='draft'.** Skript legt fehlende Sub-Rezepte automatisch als Stub an (`status='stub'`, nur name + kategorie). Eltern-Rezept bekommt `status='draft'` und landet in der Review-Queue.
- **F4.4 → GEKLÄRTE BUTTER ist Sub-Rezept** (aus Butter 250g hergestellt), nicht GP. Gleiche Behandlung wie NUSSBUTTER (kommt 4× im Kochbuch in Komposit-Rezepten vor, hat selbst kein Standalone-Rezept).

**GESETZT (User 2026-05-22 Runde 4):**
- **F4.2 → Versionierung über separate Rezepte mit Klammer-Suffix.** Entspricht bestehender Kochbuch-Praxis: `ERBSENPÜREE (GRUND)` vs `ERBSENPÜREE (FEIN)`, `SPINATCREME` vs `SPINATCREME (FEIN)`, `KICHERERBSENPÜREE` vs `KICHERERBSENPÜREE (KLASSISCH)`. Jeder Suffix = eigenes Rezept mit eigener Allergen-/Kosten-Aggregation. Marker-Vokabular im Kochbuch: `(GRUND)`, `(FEIN)`, `(KLASSISCH)`, `GRUNDREZEPT`, `BASIS`. Echte Leicht/Voll-Versionen kommen im Kochbuch nicht vor.
- **F4.3 → Max. 3 Ebenen Rekursion erlaubt.** Eltern → Sub → Sub-Sub → Roh-GP. Topo-Sort im Aggregator (205) mit Visited-Set für Zyklus-Schutz. Beispiel: KARTOFFEL-NUSSBUTTER-ESPUMA → Nussbutter + Espuma-Basis → Roh.

**GESETZT (User 2026-09-17, Spec 53; Teller-Rollen 2026-10-11):**
- **F4.5 → Jede Komponente eines Gerichts ist ein Basisrezept.** Eine Gericht-Zeile, die nicht auf ein bestehendes Basisrezept zeigt, wird für JEDE Teller-Rolle (Regel `gericht.teller_rolle`) als Sub-Rezept geplant — nicht der Lieferantenartikel-Wahl überlassen. Begründung: Rüstzeit, Arbeitsschritte und Kalkulation hängen am Basisrezept; eine Kaufware-Zuordnung war „ein falscher Gedanke" (Dominique). Beispiele: Petersilienöl (`aroma`), Steinpilzreduktion (`sauce`), Gruyère-Haselnuss-Crunch (`crunch`) → Basisrezept `geplant`. Ausnahme: Kleinstmengen (Regel `gericht.kleinstmengen`: Butter, Öl, Salz, Pfeffer, Zitrone, Finish-Kräuter) stehen direkt als Grundprodukt. Alte Rollen `komponente`/`aroma_treiber` sind ungültig.

## Verwandte Regeln
- `regelwerk-basisrezepte-13-15-bezeichnung-slot-grossschreibung-variantediskriminator--1-5-variante-diskriminator-klammer` — §1.5 Klammer-Vokabular der Varianten
- `regelwerk-basisrezepte-16-19-herkunft-feld-slug-dubletten-diskriminator-splits` — §1.9 Split des Geflügel-/Kalbsfonds
- `regelwerk-basisrezepte-3-purees-marks-coulis` — §3 Gemüse-Pürees als Sub-Rezept-Stub
- `regelwerk-basisrezepte-7-allergen-zusatzstoff-vererbung--7-allergen-zusatzstoff-vererbung` — §7 F7.3 Stub-Allergene sind `unbekannt`
