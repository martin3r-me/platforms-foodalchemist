<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Facades\DB;
use Platform\Core\Models\User;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment;
use Platform\FoodAlchemist\Support\Text;

/**
 * Spec 82 §6 — Standardausstattung im Equipment-Vokabular setzen (Dominique 13.10.: 15 Einträge). Eine Logik für Befehl und MCP.
 *
 * Idempotent: setzt genau diese Liste auf `is_standard = 1` und alle anderen Einträge auf 0. Gematcht wird nach Name
 * (Groß-/Kleinschreibung, Umlaute und Sonderzeichen egal), über alle Teams des Vokabulars. Der echte Lauf geht über die Modelle (damit das
 * activity-log die Änderungen sieht) und schreibt zusätzlich einen Klartext-Eintrag. Bewusst kein Migrationsschritt: ein Deploy ändert keine Daten.
 */
class EquipmentStandardService
{
    use \Platform\FoodAlchemist\Services\Plattform\PlattformAdminPruefung;

    /**
     * Standardausstattung: gilt in jeder Küche als vorhanden, solange ein Team sie nicht ausdrücklich als fehlend markiert.
     * 19.12.2026 (Dominique): + Handwerkzeug, das jede Küche hat; Pürierstab (inaktiv, Dublette zu Stabmixer) und Induktionsplatte raus.
     * Nur Gerätetypen: die Größen-Varianten (Topf 20 l, Planetenrührwerk 30 l …) werden nie automatisch vorhanden.
     */
    public const STANDARD = [
        // Grundgeräte (13.10.2026)
        'Topf', 'Kasserolle', 'Pfanne', 'Chinois / Passiersieb', 'Backblech', 'Bräter', 'Spritzbeutel', 'Kuchenform',
        'Stabmixer', 'Mixer', 'Küchenmaschine / Planetenrührwerk', 'Mörser', 'Mandoline / Hobel',
        // Messer und Schneiden
        'Kochmesser', 'Brotmesser', 'Filetiermesser', 'Sparschäler', 'Schneidebrett', 'Reibe',
        // Rühren und Schöpfen
        'Schneebesen', 'Teigschaber / Spatel', 'Kelle / Schöpflöffel', 'Grillzange / Wender', 'Winkelpalette / Streichmesser',
        // Messen
        'Küchenwaage', 'Messbecher', 'Kerntemperaturfühler / Einstichthermometer',
        // Sieben und Behälter
        'Sieb / Durchschlag', 'Schüssel', 'Gastronorm-Behälter', 'Lagerbehälter mit Deckel',
        // Backen und Ausgabe
        'Backpinsel', 'Nudelholz', 'Dosierflasche / Quetschflasche',
    ];

    public const MODI = ['ersetzen', 'hinzufuegen', 'entfernen'];

    public function __construct(private readonly \Platform\FoodAlchemist\Services\Plattform\PlattformProtokoll $protokoll) {}

    /** Für lesende Aufrufer (MCP): wirft FaRechtFehltException, wenn nicht Plattform-Admin. */
    public function nurPlattformAdminOeffentlich(?User $user, string $wofuer): User
    {
        return $this->nurPlattformAdmin($user, $wofuer);
    }

    /**
     * Abgleich (Trockenlauf) oder Schreiben.
     *
     * @return array{trockenlauf:bool, namen:int, neu:list<array{id:int,name:string}>, schon:list<array{id:int,name:string}>, zurueck:list<array{id:int,name:string}>, nicht_gefunden:list<string>}
     */
    /**
     * @param  list<int|string>|null  $liste  IDs oder Namen; NULL = die Liste {@see STANDARD}
     * @param  string  $modus  ersetzen (die Liste IST die Standardausstattung) | hinzufuegen | entfernen
     */
    public function setzen(bool $trockenlauf, ?array $liste = null, string $modus = 'ersetzen'): array
    {
        if (! in_array($modus, self::MODI, true)) {
            throw new \RuntimeException('modus: '.implode(' | ', self::MODI).'.');
        }
        // nur Typen, keine Größen-Varianten
        $zeilen = DB::table('foodalchemist_vocab_kitchen_equipment')->whereNull('deleted_at')->whereNull('parent_id')
            ->get(['id', 'name', 'is_standard', 'is_inactive']);
        $liste = array_values(array_filter($liste ?? self::STANDARD, fn ($x) => is_int($x) || (is_string($x) && trim($x) !== '')));
        $nachId = $zeilen->keyBy('id');
        $soll = [];            // norm-Name → Anzeige
        $ids = [];
        $nichtGefunden = [];
        foreach ($liste as $x) {
            if (is_int($x) || ctype_digit((string) $x)) {
                $z = $nachId->get((int) $x);
                $z !== null ? $ids[(int) $x] = true : $nichtGefunden[] = '#'.$x;
            } else {
                $soll[$this->norm($x)] = $x;
            }
        }

        $neu = $schon = $zurueck = $inaktiv = [];
        $gefunden = [];
        foreach ($zeilen as $z) {
            $key = $this->norm((string) $z->name);
            $eintrag = ['id' => (int) $z->id, 'name' => (string) $z->name];
            $treffer = isset($ids[(int) $z->id]) || isset($soll[$key]);
            if ($treffer) {
                $gefunden[$key] = true;
            }
            $standard = (bool) $z->is_standard;
            // Inaktive Einträge (Dubletten) sind nie Standard.
            if ((bool) $z->is_inactive) {
                if ($treffer) {
                    $inaktiv[] = $eintrag;
                }
                $standard && $modus !== 'hinzufuegen' ? $zurueck[] = $eintrag : null;

                continue;
            }
            $sollStandard = match ($modus) {
                'ersetzen' => $treffer,
                'hinzufuegen' => $treffer || $standard,
                'entfernen' => $standard && ! $treffer,
            };
            if ($sollStandard) {
                $standard ? $schon[] = $eintrag : $neu[] = $eintrag;
            } elseif ($standard) {
                $zurueck[] = $eintrag;
            }
        }
        foreach ($soll as $k => $n) {
            if (! isset($gefunden[$k])) {
                $nichtGefunden[] = $n;
            }
        }

        return ['trockenlauf' => $trockenlauf, 'modus' => $modus, 'namen' => count($liste), 'neu' => $neu, 'schon' => $schon,
            'zurueck' => $zurueck, 'inaktiv_uebersprungen' => $inaktiv, 'nicht_gefunden' => $nichtGefunden,
            'standard_danach' => count($neu) + count($schon)];
    }

    /** Wie {@see setzen}, schreibt aber wirklich. Nur Plattform-Admin (ohne Benutzer oder mit anderer Rolle: FaRechtFehltException). */
    public function schreiben(?User $user, ?array $liste = null, string $modus = 'ersetzen'): array
    {
        return $this->schreibe($this->nurPlattformAdmin($user, 'Standardausstattung setzen'), $liste, $modus);
    }

    /** Für den Konsolenbefehl (wer die Konsole hat, hat den Server): keine Benutzerprüfung. */
    public function schreibenAlsKonsole(): array
    {
        return $this->schreibe(null);
    }

    private function schreibe(?User $admin, ?array $liste = null, string $modus = 'ersetzen'): array
    {
        $ergebnis = $this->setzen(false, $liste, $modus);

        $erstes = null;
        DB::transaction(function () use ($ergebnis, &$erstes) {
            foreach ([[$ergebnis['neu'], true], [$ergebnis['zurueck'], false]] as [$liste, $wert]) {
                foreach ($liste as $e) {
                    $modell = FoodAlchemistVocabKochequipment::find($e['id']);
                    $modell?->update(['is_standard' => $wert]);
                    $erstes ??= $modell;
                }
            }
        });
        if ($erstes !== null) {
            $this->protokoll->schreibe('equipment_standard_gesetzt', ['neu' => array_column($ergebnis['neu'], 'name'), 'zurueck' => array_column($ergebnis['zurueck'], 'name')], $admin, $erstes);
        }

        return $ergebnis;
    }

    private function norm(string $s): string
    {
        return Text::falte($s, Text::KOMPAKT);
    }
}
