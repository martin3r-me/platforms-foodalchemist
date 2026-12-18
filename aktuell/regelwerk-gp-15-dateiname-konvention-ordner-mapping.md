---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Dateiname-Konvention & deterministisches Ordner-Mapping
zweck: Legt fest, wie aus dem Necta-Namen Dateiname und Vault-Pfad eines GP entstehen.
---
# Regelwerk GP §15 — Dateiname-Konvention & Ordner-Mapping

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Beispielnamen an die feste Namenssyntax angeglichen, Verweise umgestellt. Die Konvention selbst ist unverändert.

> **Regelt:** Wie der Dateiname eines GP aus seinem Necta-Namen abgeleitet wird und in welchem Vault-Ordner die Datei liegen muss.

## §15 Dateiname-Konvention

Dateiname wird aus dem Necta-Namen abgeleitet:

```
Necta-Name:  Möhre: Streifen 3 mm, frisch
Dateiname:   Moehre_Streifen_3_mm_frisch.md

Necta-Name:  Rinderfilet: Dry Aged 28 Tage, frisch / (Argentinien)
Dateiname:   Rinderfilet_Dry_Aged_28_Tage_frisch.md

Necta-Name:  Xanthan: trocken / (Bio)
Dateiname:   Xanthan_trocken.md
```

**Regeln:**
- **Pflichtfelder mit Unterstrichen** verbinden, optionale Klammer-Infos NICHT im Dateinamen.
- **Umlaute aufgelöst** im Dateinamen (`ae`/`oe`/`ue`/`ss`) — Markdown-Body darf Umlaute behalten für Lesbarkeit.
- **Nur für Dateinamen und Slugs:** Die Umlaut-Auflösung (`ae`/`oe`/`ue`/`ss`) gilt ausschließlich hier. Der GP-Name selbst steht mit echten Umlauten und ß (§6.4, siehe `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-2`).
- **Erster Buchstabe des Produktnamens groß**, Eigenschaften klein (Ausnahme: Abkürzungen wie `TK`).
- **Doppelpunkt** durch Unterstrich ersetzen.

Die Beispielnamen folgen der festen Namenssyntax: Singular, Zustand hinten, `Dry Aged` vor dem Zustand, Herkunft als eigene Klammer nur außerhalb der EU (`regelwerk-gp-823-fleisch-zuschnitt-herkunft-gewicht-teil-2`).
- Falsch → richtig: `Möhren: frisch, Streifen 3mm` → `Möhre: Streifen 3 mm, frisch`

### §15.1 Selbsterklärend

Der GP-Name allein muss das Produkt identifizieren — kein Wissen über Familie oder YAML nötig.

```
Schlecht:  Filet_classic.md                    ← welche Tierart? welcher Schnitt?
Gut:       Rinderfilet_pariert_frisch.md       ← alles klar
```

### §15.2 Ordner-Mapping aus YAML

Der vollständige Datei-Pfad eines GP ergibt sich deterministisch aus `warengruppe` + `produkttyp`:

```
03_KUECHE/03.01_Grundprodukte/<warengruppe-slug>/<produkttyp-slug>/<dateiname>.md
```

| YAML-Feld | Beispiel | Ordner-Slug |
|-----------|----------|-------------|
| `warengruppe: "01 Gemüse & Blattsalat"` | → | `01_Gemuese_Blattsalat/` |
| `produkttyp: "Gemüse"` | → | `Gemuese/` |
| `name: "Möhre: frisch"` | → | `Moehre_frisch.md` |

**Slug-Regeln:**
- `&` und `und` → entfernen
- Mehrfach-Spaces → einzelner Underscore
- Umlaute auflösen (`ae`/`oe`/`ue`/`ss`)
- Leerzeichen → Underscore
- Erstes Wort groß

**Validierung:** `vault_audit_sync` prüft, ob jede GP-Datei im erwarteten Pfad liegt. Falls nicht → Status `needs_review`.

**Skript-Logik (Pseudocode):**
```python
expected_path = (
    "03_KUECHE/03.01_Grundprodukte/"
    + slug(yaml.warengruppe) + "/"
    + slug(yaml.produkttyp) + "/"
    + slug(yaml.name) + ".md"
)
```

Damit kann das Verschieben/Anlegen voll automatisiert werden — sobald `warengruppe` + `produkttyp` im YAML stehen, weiß das Skript, wohin die Datei gehört.

## Verwandte Regeln
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380` — §6 Benennungsschema
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter-v380-teil-2` — §6.4 echte Umlaute und ß im GP-Namen
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-v380` — §3 Warengruppen 01–08 als Ordner
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-2-v380` — §3 Warengruppen 09–15 als Ordner
- `regelwerk-gp-1820-governance-merksaetze-v380` — §18 `vault_audit_sync` & Status-Werte
