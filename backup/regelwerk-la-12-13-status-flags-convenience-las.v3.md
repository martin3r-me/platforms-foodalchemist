---
typ: regelwerk.la
thema: LA (Lieferantenartikel-Mapping)
sub_thema: Zulässige match_method-Werte und die Behandlung von Convenience-LAs
zweck: Legt das vollständige match_method-Vokabular samt Folge-Aktion fest und regelt, wie Convenience-Lieferantenartikel behandelt werden.
tags: [regelwerk, regel, la, lieferantenartikel, match_method, status_flags, convenience, audit_query]
---
# Regelwerk LA §12–§13 — Status-Flags & Convenience-LAs

> **Regelt:** Welche `match_method`-Werte zulässig sind, welche Aktion jeder auslöst und wie Convenience-LAs behandelt werden.

## §12 Status-Flags & `match_method`-Werte

Vollständige Liste der zulässigen `wawi_gp_la.match_method`-Werte. **Wenn ein neuer Wert in der DB auftaucht, ist die Tabelle hier zu erweitern (Pflicht-Update).**

| `match_method` | Bedeutung | Einleitende Stufe (§3) | Aktion |
|---|---|---|---|
| `artno+supplier` | Sauber gemappt via Primär-Tupel | §3.1 | keine |
| `ean_packaging` | Via Verpackungs-EAN gemappt | §3.2 | regelmässig EAN-Duplikate prüfen |
| `ean_ordering` | Via Bestell-EAN gemappt | §3.3 | bei nächster Audit-Welle Plausibilität checken |
| `auto_eindeutig_v1` | Skript-Auto-Match nach §5 | §3.4 + §5 | Sample-Audit alle 30 Tage |
| `manual` | User-Override | §3.5 | sticky, nie überschreiben (siehe §14) |
| `no_artno` | LA ohne ArtNr, Fallback gemappt | §3.4 | Lieferant kontaktieren, ArtNr-Pflege einfordern |
| `artno_only_ambiguous(N)` | Mehrdeutig, N Kandidaten | §6 | Disambiguierung-Filterkette anwenden |
| `artno_only_unique` | ArtNr eindeutig, kein Lieferant-Match nötig | §3.1 | keine |
| `needs_manual_review` | Skript hat keine sichere Entscheidung | §6.5 | Reviewer-Queue, Frist 14 Tage |
| `no_match` | Bewusst unzugeordnet | §3.6 | Begründung in `original_artikelbeschreibung` Pflicht |
| `convenience_pending_v2` | Convenience-LA, ausgeklammert | §13 | kein Mapping auf Roh-GPs (§13) |

**Audit-Query** (gehört in den Quartals-Review):

```sql
SELECT match_method, COUNT(*) AS n
FROM wawi_gp_la
GROUP BY match_method
ORDER BY n DESC;
```

Jeder Wert in der Ergebnis-Spalte `match_method` MUSS in der obigen Tabelle stehen. Sonst: Regelwerk-Update Pflicht.

---

## §13 Convenience-LAs — Platzhalter v1

Convenience-LAs sind zubereitete Necta-Artikel ohne klares Roh-GP-Äquivalent (z.B. "Spaghetti Pesto Garnelen", "Nuss-Nougat-Pfannkuchen", "Lasagne Bolognese 350 g portioniert"). Sie machen einen substanziellen Anteil der heute 256.953 ungemappten LAs aus.

**Behandlung in v1:**

- Marker-basierte Erkennung (siehe §11 "Convenience-Tarnung")
- `match_method = 'convenience_pending_v2'`
- `original_artikelbeschreibung` enthält den vollen Designation-Text für späteres Re-Mapping
- KEIN Mapping auf Roh-GPs, auch nicht "weichen" Match auf Hauptkomponente

Convenience-LAs stehen damit auf "Park" — sie blockieren die Pipeline nicht.

## Verwandte Regeln
- `regelwerk-la-3-4-match-schlussel-hierarchie-necta-quellfelder--3-match-schluessel-hierarchie` — §3 die Stufen hinter den Flags
- `regelwerk-la-5-6-auto-match-schwellen-disambiguierung` — §5 `auto_eindeutig_v1`, §6 Filterkette
- `regelwerk-la-10-11-allergen-aggregation-anti-patterns` — §11 Convenience-Tarnung als Anti-Pattern
- `regelwerk-la-14-15-re-mapping-regeln-governance` — §14 welche Flags re-mapbar sind
- `regelwerk-gp-313-convenience-klasse-detail-wg-13` — GP-Seite: Convenience-Klasse WG 13
- `regelwerk-basisrezepte-15a-convenience-kennzeichnung-ffhf` — Convenience-Kennzeichnung FF/HF
