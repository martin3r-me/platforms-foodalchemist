---
typ: regelwerk.basisrezepte
thema: Basisrezepte
sub_thema: §3 — Frucht-Püree zukaufen, Gemüse-Püree selbst machen, Coulis getrennt führen
zweck: Entscheidet je Püree-Art, ob ein GP zugekauft oder ein eigenes Sub-Rezept angelegt wird, und grenzt Coulis vom Püree ab.
tags: [regelwerk, basisrezepte, pueree, coulis, mark, boiron, tk, sub_rezept]
---
# Regelwerk Basisrezepte — §3 Pürees, Marks & Coulis

> **Regelt:** Ob ein Püree als zugekaufter GP oder als eigenes Sub-Rezept geführt wird — und worin sich Coulis und Püree unterscheiden.

**Verbindlich.** Bei Konflikt mit Skript-Code oder Memory gewinnt dieses Regelwerk.

---

## §3 Pürees / Marks / Coulis

**GESETZT (User 2026-05-22):**
- **Frucht-Pürees** (Mango, Himbeer, Aprikose, Banane, Cassis, Passionsfrucht, Sauerkirsche, Yuzu, Kalamansi, Brombeere, Kokos, Erdbeere, Pfirsich, Birne, Ananas, Limette, Mandarine, Guave, Melone, Rhabarber, Marone, Bergamotte, Blutorange): **Boiron-TK-Variante** (`Fruchtpuerree X: TK`) ist Standard.
- **Gemüse-Pürees** (Lauch, Spinat, Sellerie, Karotten, Rote Bete, Fenchel, Brokkoli, Wirsing, Zucchini, Aubergine, Kresse, Pastinake): **Sub-Rezept-Stub**, selbst gemacht.
- **Wurzel-Pürees** (Kartoffel, Topinambur): existieren als GPs.

**GESETZT (User 2026-05-22 Runde 3):**
- **F3.1 → Tentative Boiron-Vorlage anlegen.** Fehlende Frucht-Pürees → neuer GP `Fruchtpüree X: TK` im wawi_gp_v2 als `tentative`. LA-First-Pipeline matched später den passenden Boiron-LA. Konsistent zur §3-Boiron-Default-Regel.
- **F3.3 → Coulis und Püree sind getrennt.** Püree = pur, gegart, fein passiert. Coulis = mit Zucker, Säure oder Bindung (oft Dessert-Sauce). Bestätigt durch 4 eigene COULIS-Rezepte im Kochbuch (Cranberry, Sanddorn, Passionsfrucht, Mirabellen). Eigene Kategorie `COULIS` bleibt erhalten.

**Excel-Validierung der §3-Regel:**
- 35 eigene PÜREE-Rezepte im Kochbuch sind **ausschließlich Gemüse/Hülsenfrüchte/Stärke** (Sellerie, Fenchel, Brokkoli, Quitte, Blumenkohl, Kartoffel, Kichererbsen, Mais, Topinambur, Spinat, Karotten, Petersilien, Paprika, Aubergine, Zucchini, Bohnen, Zwiebel, Kürbis, Steckrübe, Mandel, Kürbiskerne, Parmesan, Reis, Brot, Mais)
- KEINE Frucht-Pürees als Standalone-Rezepte → bestätigt Boiron-TK-Default für Früchte
- Ausnahmen mit Doppelung: Quittenmark (3× Zutat) + QUITTENPÜREE (eigenes Rezept) — beide Pfade legitim

**GESETZT (User 2026-05-22 Runde 7):**
- **F3.2 → Apfelmark bleibt als GP.** Industrieprodukt (gekauft im Glas/Tetra). Im Kochbuch 4× als Zutat referenziert, kein Standalone-Rezept. Konsistent zu „Konfitüren werden gekauft“ und Frucht-Pürees=Boiron-Default.

## Verwandte Regeln
- `regelwerk-basisrezepte-4-sub-rezept-hierarchie-stubs` — §4 Sub-Rezept-Stubs für die Gemüse-Pürees
- `regelwerk-basisrezepte-10-12-naming-grundprinzip-typ-vokabular--1-2-typ-vokabular-kontrolliert` — §1.2 Typen `Püree`, `Mark`, `Coulis`
- `regelwerk-basisrezepte-2-verarbeitungs-reduktion-brunoise-roh-form` — §2 Convenience-Zukauf vs. Frischküche
