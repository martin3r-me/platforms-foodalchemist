---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Dateiname-Konvention & deterministisches Ordner-Mapping
zweck: Legt fest, wie aus dem Necta-Namen Dateiname und Vault-Pfad eines GP entstehen.
---
# Regelwerk GP §15 — Dateiname-Konvention & Ordner-Mapping

> **Regelt:** Wie der Dateiname eines GP aus seinem Necta-Namen abgeleitet wird und in welchem Vault-Ordner die Datei liegen muss.

## §15 Dateiname-Konvention

Dateiname wird aus dem Necta-Namen abgeleitet:

```
Necta-Name:  Möhren: frisch, Streifen 3mm
Dateiname:   Moehren_frisch_Streifen_3mm.md

Necta-Name:  Rinderfilets: frisch, Argentinien, Mittelstück, 300g / (Dry Aged 28 Tage)
Dateiname:   Rinderfilets_frisch_Argentinien_Mittelstueck_300g.md

Necta-Name:  Xanthan: trocken, pulverförmig / (20g pro 1l, vegan, Bio)
Dateiname:   Xanthan_trocken_pulverfoermig.md
```

**Regeln:**
- **Pflichtfelder mit Unterstrichen** verbinden, optionale Klammer-Infos NICHT im Dateinamen.
- **Umlaute aufgelöst** im Dateinamen (`ae`/`oe`/`ue`/`ss`) — Markdown-Body darf Umlaute behalten für Lesbarkeit.
- **Nur für Dateinamen und Slugs:** Die Umlaut-Auflösung (`ae`/`oe`/`ue`/`ss`) gilt ausschließlich hier. Der GP-Name selbst steht mit echten Umlauten und ß (siehe Dossier „§6 Benennungsschema“, §6.4).
- **Erster Buchstabe des Produktnamens groß**, Eigenschaften klein (Ausnahme: Abkürzungen wie `TK`).
- **Doppelpunkt** durch Unterstrich ersetzen.

### §15.1 Selbsterklärend

Der GP-Name allein muss das Produkt identifizieren — kein Wissen über Familie oder YAML nötig.

```
Schlecht:  Filet_classic.md                    ← welche Tierart? welcher Schnitt?
Gut:       Rinderfilet_frisch_Mittelstueck.md  ← alles klar
```

### §15.2 Ordner-Mapping aus YAML

Der vollständige Datei-Pfad eines GP ergibt sich deterministisch aus `warengruppe` + `produkttyp`:

```
03_KUECHE/03.01_Grundprodukte/<warengruppe-slug>/<produkttyp-slug>/<dateiname>.md
```

| YAML-Feld | Beispiel | Ordner-Slug |
|-----------|----------|-------------|
| `warengruppe: "01 Gemuese & Blattsalat"` | → | `01_Gemuese_Blattsalat/` |
| `produkttyp: "Gemuese"` | → | `Gemuese/` |
| `name: "Möhren: frisch, ganz"` | → | `Moehren_frisch_ganz.md` |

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
- `regelwerk-gp-6-benennungsschema-doppelnamen-fremdwoerter` — §6 Benennungsschema
- `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen` — §3 Warengruppen als Ordner
- `regelwerk-gp-1820-governance-merksaetze` — §18 `vault_audit_sync` & Status-Werte
