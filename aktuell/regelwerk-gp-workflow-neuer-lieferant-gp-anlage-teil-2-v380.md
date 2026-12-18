---
typ: regelwerk.gp
thema: GP (Grundprodukte)
sub_thema: Workflow Neuer Lieferant und GP-Anlage
zweck: Beschreibt Schritt für Schritt, wie ein neuer Lieferant eingestuft und seine Artikel und GPs nach Regelwerk v3.10.0 angelegt werden.
---
# Workflow: Neuer Lieferant und GP-Anlage — Teil 2 (GP anlegen, Marke offen, Checkliste) (v1.0, Regelwerk GP v3.10.0)

> **Stand:** v3.10.0, 13.11.2026 (Entscheid Dominique). Feste Syntax; Marke nur in der Klammer, nur nach Gattungsliste §5.1; Getränke-Gebinde mit Material.

## 3. Neues GP anlegen

Der Name entsteht aus den Feldern, nie frei getippt:

`Hauptzutat: [Geschmack], [Verarbeitung], [Zuschnitt/Form], Zustand, [x g|ml pro Stück], [Pflichtangabe] / (Marke) / (Land) / (Bio) / (MSC) / (Vegan) / (Glutenfrei) / (Laktosefrei)`

- **Hauptzutat** im Singular (Möhre, Garnele). Sammelware bleibt Plural: Eier, getrocknete Hülsenfrüchte, Nüsse/Kerne/Samen, Beeren.
- **Zustand**: frisch, TK, trocken, konserviert, gepökelt, geräuchert, luftgetrocknet. Ohne Zustandswort: trinkfertige Getränke, Öle, Essig, Sirupe, Honig. Kaffee, Tee und Kakaopulver behalten „trocken“.
- **Gebinde nie** im Namen (Karton, Beutel, 5 kg). „… g pro Stück“ nur bei Stückware. Ausnahme Getränke: Einzelgebinde **mit Material** + Füllmenge (`Glasflasche 0,33 l`). `Flasche` ohne Material ist ein Befund; Mehrweg/Einweg steht nie im Namen: `regelwerk-gp-71a-getraenke-gebinde-im-namen`, `regelwerk-gp-829-getraenke-merkmale`.
- **Die Marke steht nie im Produktnamen, nur in der Klammer.** Die Klammer trägt nur Ware der Gattungsliste `regelwerk-gp-51-rezepturware-gattungsliste`, zum Beispiel Paniertes, Gemüse- und Salatmischungen, Molkerei-Zubereitungen, Süßwaren und Eis, Kuvertüre (nur die Marke, nie die Linie). Ohne Marke bleiben Rohware, Einzelzutaten (Püree, TK-Gemüse), marinierte Rohware, Gattungs-Würzmittel und Wurst. Ware ohne Listenzeile: Prüfliste.
- **Getränke** (`regelwerk-gp-828-getraenke-namen`): Gattung + Hersteller → Klammer (`Pils: 4,9 vol-%, Glasflasche 0,33 l / (Jever)`). Markenprodukt ohne Gattungsnamen: Die Marke ist der Name (`Coca-Cola: Dose 0,33 l`).
- **Quelle der Klammer** (`regelwerk-gp-52-marke-klammer-eigenmarken`): wörtlich im Lieferanten-Artikel (nie der Necta-Name) → Kurzname des Lieferanten, wenn er Hersteller der Warenart ist → eindeutiges Kürzel → sonst **Marke offen** (keine Klammer). Der reine Händlername nie; Eigenmarken mit eigenem Namen (Base Culinar) zählen. Nie aus einem alten GP-Namen, nie erfunden.
- Klammern stehen einzeln: `/ (Heisters) / (Vegan)`, nie `(Heisters, vegan)`.
- Unterscheiden sich Produkte messbar (Fettanteil, Kakao %, Sorte, Zuschnitt), steht das Merkmal im Namen, nicht die Marke.

## 4. Marke offen nacharbeiten

1. **Lieferanten → „Marke offen“** zeigt GPs ohne Marke, gruppiert nach unbekannten Kürzeln. Eindeutige Kürzel löst der Lauf selbst auf.
2. **Kürzel zuordnen**: Das GP bekommt die Klammer sofort, aber nur, wenn alle seine Artikel dieselbe Marke ergeben.
   - Hinweis „teilen“: Am GP hängen zwei Hersteller → GP je Hersteller teilen.
   - Hinweis „Fall B“: Ein Teil der Artikel hat keine Marke → stimmen Bezeichnung und Stückgewicht überein, gilt die Marke des belegten Artikels für das GP; sonst teilen, nie nur wegen des Gebindes.

## 5. KI-Planung steuern

Bei Marken-Varianten mit gleichem Treffer gewinnt der **Team-Favorit**, danach der Stamm-Lieferant. Für Hausprodukte (Senf, Ketchup, Saucen, Fonds) deshalb Favoriten setzen. Kundentexte (Rezept, Speisekarte, Etikett) zeigen den Namen ohne Marke. Bio, Vegan, Glutenfrei und Laktosefrei bleiben dort stehen.

## Kurz-Checkliste

- [ ] Lieferant eingestuft (Rolle, Kurzname bzw. Kürzel)
- [ ] Artikel per Abgleich zugeordnet, Sperren geklärt
- [ ] Neue GPs aus Feldern gebaut, Singular, kein Gebinde
- [ ] Rezepturware: Marke belegt oder „Marke offen“
- [ ] „Marke offen“-Liste und Leitstelle regelmäßig sichten
- [ ] Favoriten für Hausmarken gepflegt

Teil 1: `regelwerk-gp-workflow-neuer-lieferant-gp-anlage-teil-1-v380`
