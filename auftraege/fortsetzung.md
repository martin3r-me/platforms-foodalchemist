# Fortsetzung eines unterbrochenen Helfers

Ein früherer Helfer hat diesen Themenblock begonnen und wurde mitten in der Arbeit abgebrochen (Nutzungslimit). Er hat schon Dateien in `bearbeitet/` angelegt und vielleicht einige davon ins Wissensmodul geschrieben. Seine Notizen sind verloren.

Bevor du irgendetwas änderst, mach für jeden Slug deines Blocks (auch für schon angelegte `-teil-N`) eine Bestandsaufnahme:
1. `knowledge.GET` mit max_chars 100 → Version und char_count im Wissensmodul (bzw. NOT_FOUND).
2. Zeichenzahl von `aktuell/<slug>.md` und `bearbeitet/<slug>.md` (falls vorhanden) mit Python `len(open(...).read())` ermitteln. Hinweis: Hochgeladen wird mit genau einem abschließenden Zeilenumbruch (`mkput.py`), also `len(text.rstrip('\n'))+1` vergleichen.
3. Einordnen:
   - Modul = bearbeitet → schon geschrieben. `aktuell/` mit `bearbeitet/` überschreiben.
   - Modul = aktuell, bearbeitet weicht ab → Entwurf noch nicht geschrieben. Den Entwurf in `bearbeitet/` vollständig gegenlesen (er kann unfertig sein!) und erst dann schreiben.
   - Modul NOT_FOUND, Datei nur in `bearbeitet/` → neues Dossier, noch nicht angelegt. Gegenlesen, dann POST.
   - Modul passt zu keiner Datei → vollen Inhalt holen, nach `aktuell/` schreiben, darauf aufbauen.
Danach den Auftrag zu Ende führen. Halte dich an die Slug-Grenzen deines Blocks: Dateien in `bearbeitet/`, die zu anderen Blöcken gehören, nicht anfassen. Die Wunschdateien in `wuensche/` gibt es evtl. schon; nur anhängen.
