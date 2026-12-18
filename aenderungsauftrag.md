# Änderungsauftrag: bestehende Regeltexte an die Entscheide vom 13.11.2026 anpassen

Du änderst bestehende Regelwerk-Dossiers im Wissensmodul von foodalchemist.io (Team 1, BHG.DIGITAL). Entscheider ist Dominique (Küchenchef). Er hat das Schreiben freigegeben. Du änderst NUR Regelwerk-Texte der dir zugeteilten Slugs. Keine GP-, Artikel- oder Rezeptdaten, keine anderen Dossiers.

## Ordner (alles absolut unter)
`/Users/dbeutin/Library/Application Support/Claude/scratch-workspaces/88d5905c-4e39-4698-8faa-f3cd86edaba7/cf12cf4b-600c-488f-b5b6-ae9f8897155b/scratch-2026-11-12-7ee13a/`
- `entscheidregister.md` – ALLE Entscheide (maßgeblich). Zuerst ganz lesen.
- `entwuerfe/<slug>.md` – die 34 NEUEN Dossiers (heute hochgeladen, gleiche Slugs im Wissensmodul). Sie sind die neue Quelle der Wahrheit für ihr Thema. Lies die, die dein Thema berühren.
- `wiederhergestellt/1112_1307_a61d9c.md` – Prüfbericht GP alt ↔ v380 mit allen Fundstellen (Abschnitte 2c, 3, 4 sind deine Arbeitsliste). `wiederhergestellt/1112_1307_acadae.md` – Prüfbericht Basisrezepte.
- `backup/<slug>.v<N>.md` – Sicherung des aktuellen Inhalts jedes Dossiers (N = Version). Das ist deine Ausgangsbasis.
- `bearbeitet/` – hier legst du deine geänderte Fassung ab (`bearbeitet/<slug>.md`).

## Werkzeuge
ToolSearch: `select:mcp__904875c8-590d-4455-a764-7aca6bfa6bc8__core__context__GET,mcp__904875c8-590d-4455-a764-7aca6bfa6bc8__core__team__switch,mcp__904875c8-590d-4455-a764-7aca6bfa6bc8__execute`
- Lesen: execute tool=`foodalchemist.knowledge.GET`, arguments `{"slug":"…","max_chars":8000}` (oder `max_chars":100` nur für Version/char_count).
- Schreiben: execute tool=`foodalchemist.knowledge.PUT` (bestehend) bzw. `foodalchemist.knowledge.POST` (neu).
- PFLICHT: vor dem ersten Schreiben und danach vor jedem dritten Schreiben `core__context__GET` (include_modules=false, include_metadata=false). Ist team.id nicht 1: `core__team__switch` team_id=1, erneut prüfen. Nie in ein anderes Team schreiben.

## Ablauf je Dossier
1. `knowledge.GET` mit max_chars 100: Version und char_count mit `backup/<slug>.v<N>.md` vergleichen (Länge per `python3 -c "print(len(open(...).read()))"`). Stimmt beides: Backup ist die Basis. Weicht etwas ab: vollen Inhalt per GET holen und als neue Basis nach `backup/<slug>.v<neueVersion>.md` schreiben.
2. Basis nach `bearbeitet/<slug>.md` kopieren (cp) und dort mit Edit gezielt ändern. Nur ändern, was die Entscheide, der Prüfbericht oder dieser Auftrag verlangen. Alles andere bleibt wortgleich.
3. `python3 mkput.py <slug>` (im Arbeitsordner): Zeile 1 = Zeichenzahl (muss ≤ 4000 sein, Ziel ≤ 3900), Zeile 2 = fertiges JSON. Mit genau diesem JSON `knowledge.PUT` aufrufen. Der Titel wird aus der H1-Zeile übernommen.
4. Prüfen: GET max_chars 100 → char_count = Zeichenzahl aus Schritt 3, Version = alte + 1. Sonst einmal korrigieren, dann melden.
5. Neues Dossier (nur wenn im Auftrag genannt oder ein Text sonst über 4000 Zeichen käme): Datei `bearbeitet/<neuer-slug>.md` anlegen (Format wie die Entwürfe), `python3 mkput.py <neuer-slug> --post "alias1,alias2"` und `knowledge.POST`.
Dossiers ohne nötige Änderung: nicht anfassen, im Bericht als „unverändert“ nennen.

## Schreibregeln
- Feste GP-Namenssyntax (so rendert der Code): `Hauptzutat: [Geschmack], [Verarbeitung], [Zuschnitt/Form], Zustand, [x g|ml pro Stück], [Pflichtangabe] / (Marke) / (Land) / (Bio) / (MSC) / (Vegan) / (Glutenfrei) / (Laktosefrei)`. Zustandswörter: frisch, TK, trocken, konserviert, gepökelt, geräuchert, luftgetrocknet. TK + Behandlung: Feld Zustand = Behandlung, TK steht dahinter (`Forellenfilet: geräuchert, TK`). Ohne Zustandswort: Getränke, Öle, Essig, Sirupe, Honig.
- Jedes Beispiel in deinen Dossiers muss nach den neuen Regeln gültig sein (Reihenfolge, Singular außer den vier Sammelware-Gruppen aus §6.1 – Eier, Hülsenfrüchte, Nüsse & Kerne, Beeren bleiben Plural: `Eier`, `Kichererbsen`, `Mandeln`, `Erdnüsse`, `Himbeeren` –, `TK` statt „tiefgekühlt“, `trocken` statt „getrocknet“ als Zustand, einzelne Klammern statt Sammelklammern, Marke nur in der Klammer). Ist für eine Ware die Schreibweise in keinem neuen Dossier geklärt: Beispiel durch ein geklärtes ersetzen oder streichen, nicht raten.
- Wo ein neues Dossier das Thema jetzt regelt: alten Detailtext kürzen und mit Slug dorthin verweisen, statt die Regel doppelt zu führen. Bei Widerspruch gewinnt das neue Dossier bzw. das Entscheidregister.
- Agententauglich: klare Regel, Beispiel, Gegenbeispiel (falsch → richtig). Keine teaminternen Kürzel voraussetzen. Echte Umlaute und ß (auch im Frontmatter-`zweck`).
- Kopfzeile ergänzen/aktualisieren: direkt unter der H1 eine Zeile `> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). <ein Satz, was geändert wurde>`. In Titel/H1 `(v3.8.0)`/`(v3.8.2)` durch `(v3.10.0)` ersetzen. Slugs bleiben unverändert.
- Verweise: nur auf Slugs, die bleiben. NIE auf die 20 alten Fassungen (werden deaktiviert). Zuordnung alt → neu:
  - `…3-strukturbaum-15-warengruppen` → `regelwerk-gp-3-strukturbaum-15-warengruppen--3-strukturbaum-15-warengruppen-v380` (WG 01–08); `…-warengruppen-2` → `…--3-strukturbaum-15-warengruppen-2-v380` (WG 09–15)
  - `49-attribute-klassen-pflicht-vokabular` → `-v380` (§4), `-v380-teil-2` (§9 Zustands-Vokabular), `-v380-teil-3` (Form-Liste)
  - `510-markenregel-4-punkt-tiebreaker` → `-v380` (+ `-teil-2`, `-teil-3`, `-teil-4`)
  - `6-benennungsschema-doppelnamen-fremdwoerter` → `-v380` (Schema), `-v380-teil-2` (§6.2 ff.)
  - `61-singular-pflicht-produktnamen` → `-v380-teil-2` (Regel), `-v380-teil-3`
  - `66-geschmackszutat` → `-v380`; `72-74-toleranzen-keine-gp-merkmale` → `-v380`, §7.4a in `-v380-teil-2`
  - `78-grammatur-regeln-produktspezifische-pflichtangaben` → `-v380` (§7), `-v380-teil-2` (§8.x)
  - `813-814-…`, `815-816-…`, `817-…`, `112-…--spezialregeln`, `12-anti-patterns`, `13-entscheidungsbaum-…` → jeweils `-v380`
  - `1820-governance-merksaetze` → `-v380` (§18), `-v380-teil-2` (§20)
  - `19-13-…-01-05` → `-v380` (+`-teil-2`); `19-23-…-06-11` → `-v380` (+`-teil-2`); `19-33-…-12-15` → `-v380`; `19-43-…-14-15` → `-v380`
  (alle mit Präfix `regelwerk-gp-`). Neue Slugs: Tabelle in `schreibauftrag.md` ab Zeile 66; `regelwerk-gp-316-heimat-tabelle` heißt im Titel „§3a“.
- Nichts erfinden. Was die Entscheide nicht klären, bleibt wie es ist und kommt in deinen Bericht („offen“).

## Abschlussbericht
Tabelle: Slug | Version alt → neu | Zeichen | was geändert (ein Satz). Dann: neu angelegte Slugs; unveränderte Slugs; offene Punkte/Widersprüche, die du nicht auflösen konntest; alles Auffällige (Team, Fehler).
