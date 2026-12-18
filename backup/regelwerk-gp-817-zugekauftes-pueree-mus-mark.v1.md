---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Zugekauftes Püree, Mus und Mark als eigene Hauptzutat
zweck: Legt fest, dass ein gekauftes Püree, Mus oder Mark ein eigenes Produkt ist und nie als Form der Rohware erscheint.
---
# Regelwerk GP §8.17 — Zugekauftes Püree, Mus & Mark

> **Regelt:** Wie ein zugekauftes Püree, Mus oder Mark benannt wird — als eigene Hauptzutat, nicht als Form der Rohware.

## §8.17 (ab v3.6, entschieden 19.10.2026)

- **Ein zugekauftes Püree, Mus oder Mark ist ein eigenes Produkt: die Hauptzutat trägt die Produktart** (`Karottenpüree`, `Apfelmus`, `Mangomark`), nie die Rohware mit `Püree` als Form oder Verarbeitung.

```text
Karottenpüree: frisch          ← richtig
Karottenpüree: TK              ← richtig (Zustand nach der Ware, §9)
Karotte: frisch, Püree         ← falsch
```

- Gilt für Frucht-, Gemüse- und Wurzel-Pürees gleichermaßen, wenn der Artikel als Püree/Mus/Mark **gekauft** wird. Selbst hergestelltes Püree ist ein Sub-Rezept (Basisrezepte §3), kein GP.
- Raw-GPs (`Karotte: …`) führen nie `Püree` in Verarbeitung oder Form; Bestands-GPs mit dieser Form sind Umbenennungs-/Umhängungs-Kandidaten (Review).
- Zucker ist hier ein GP-Merkmal: `gezuckert` / `ungezuckert` (§7.4).
- Konsistent zu Basisrezepte §3 und GP §6.2.

**Mechanisch geprüft:** Regel `gp.8.17.pueree` blockiert `Püree`/`Mus`/`Mark` hinter dem Doppelpunkt; Knochen-Derivate (`Rinderknochen: frisch, Mark`, §11.2) sind ausgenommen.

## Verwandte Regeln
- `regelwerk-gp-78-grammatur-regeln-produktspezifische-pflichtangaben` — §8 Pflichtangaben
- `regelwerk-gp-112-derivate-nebenprodukt-derivate--11-derivate` — §11.2 Knochenmark
