<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Support\PostenAufloesung;

/** Einheitliche Personenzeit für Produktion und Angebotskalkulation. */
class ProductionTimeService
{
    /**
     * Spec 83 B3/B5 (Entscheid Dominique 14.10.2026): Anrichten am Gericht = Zahl der Teller-Komponenten × 5–10 s je Portion.
     * Startwert 5 s = unteres Ende der Spannweite: 4–7 Komponenten ergeben 0,33–0,58 min je Portion, das trifft den B3-Richtwert
     * 0,3–0,6 min. Quelle: Spec 83 B5, ungeprüft, Abgleich mit dem Küchenchef offen.
     */
    public const ANRICHTEN_SEKUNDEN_JE_KOMPONENTE = 5.0;

    /**
     * Spec 83 B3d (Entscheid Dominique 14.10.2026): Regenerieren = Personenzeit je Regenerier-Behälter (Bestücken und
     * Entnehmen), Startwert 30 s je GN-Behälter. Quelle: Spec 83, ungeprüft, Abgleich mit dem Küchenchef offen.
     */
    public const REGENERIEREN_SEKUNDEN_JE_BEHAELTER = 30.0;

    /**
     * Spec 83 B3i/B3k (Entscheide Dominique 14.10.2026): Das Anrichte-Maß hängt an der DARREICHUNGSFORM (serving_forms.code).
     * portion = Sekunden je Portion (Startwert Komponenten × 5 s) · stueck = Sekunden je Stück · behaelter = Minuten je Platte bzw.
     * Ausgabe-Behälter (Zahl aus dem Behälter-Bedarf, Zweck „ausgabe“) · vor_ort = Anrichten an der Live-Station, kein Küchen-Lohn.
     * Unbekannte/unbestimmte Form → wie portion, mit Warnung.
     */
    public const ANRICHTEN_FORMEN = [
        'teller' => 'portion', 'box' => 'portion', 'theke' => 'portion', 'foodtruck' => 'portion',
        'flying' => 'stueck', 'fingerfood' => 'stueck',
        'buffet' => 'behaelter', 'pause' => 'behaelter', 'sharing' => 'behaelter',
        'station' => 'vor_ort',
    ];

    /** Startwert Flying/Fingerfood: Sekunden je Stück. Quelle: Spec 83 B3k, ungeprüft. */
    public const ANRICHTEN_SEKUNDEN_JE_STUECK = 5.0;

    /** Startwert Buffet/Pause/Sharing: Minuten je Platte bzw. Ausgabe-Behälter. Quelle: Spec 83 B3k, ungeprüft. */
    public const ANRICHTEN_MINUTEN_JE_PLATTE = 2.0;

    /** Startwert Pauschale je Auftragszeile und Darreichung (Rüsten am Pass): 0 bis Dominique einen Wert nennt (Spec 83 B3l). */
    public const ANRICHTEN_PAUSCHALE_MIN = 0.0;

    /** @return array{einheit:string, masseinheit:?string, label:string} Einheit des Anrichte-Werts einer Servierform. */
    public static function anrichteEinheit(?string $formCode): array
    {
        $einheit = self::ANRICHTEN_FORMEN[$formCode ?? ''] ?? 'portion';

        return match ($einheit) {
            'stueck' => ['einheit' => 'stueck', 'masseinheit' => 's', 'label' => 'je Stück (s)'],
            'behaelter' => ['einheit' => 'behaelter', 'masseinheit' => 'min', 'label' => 'je Platte (min)'],
            'vor_ort' => ['einheit' => 'vor_ort', 'masseinheit' => null, 'label' => 'vor Ort (kein Küchen-Lohn)'],
            default => ['einheit' => 'portion', 'masseinheit' => 's', 'label' => 'je Teller (s)'],
        };
    }

    public function __construct(private \Platform\FoodAlchemist\Services\TeamSettingsService $settings) {}

    /** @return array<string,mixed> */
    public function calculateForBatches(
        Team $team,
        FoodAlchemistRecipe $recipe,
        float $rawBatches,
        ?FoodAlchemistProductionStation $station = null,
        ?array $formen = null,
    ): array {
        $isPieces = $recipe->istStueckErtrag();
        $batches = max(0.0, $rawBatches);
        $yieldKg = (float) ($recipe->yield_kg_manual ?? $recipe->yield_kg ?? 0);
        $yieldPieces = (float) ($recipe->yield_pieces ?? 0);
        // Spec 83 B3 / 98 · 3.5-6a B: am Gericht gilt 1 Ansatz = 1 Portion (Portionszahl fest 1); ein Basisrezept hat keine
        // Portions-Menge (vorher las es sales_unit_count, das Spiegelfeld fällt in 6c weg).
        $portionsPerBatch = $recipe->is_sales_recipe ? 1.0 : 0.0;
        $quantities = [
            'kg' => $yieldKg > 0 ? $batches * $yieldKg : null,
            'piece' => $yieldPieces > 0 ? $batches * $yieldPieces : null,
            'portion' => $portionsPerBatch > 0 ? $batches * $portionsPerBatch : null,
        ];
        $basis = $isPieces ? 'piece' : 'kg';
        $quantity = (float) ($quantities[$basis] ?? 0);
        $variableBasis = $this->zeitJeMenge($recipe, $basis)['basis'];

        return $this->calculate(
            $team,
            $recipe,
            $quantity,
            $basis,
            $station,
            $rawBatches,
            $quantities[$variableBasis] ?? null,
            $formen,
        );
    }

    /** @return array<string,mixed> */
    public function calculate(
        Team $team,
        FoodAlchemistRecipe $recipe,
        float $totalQuantity,
        string $quantityBasis,
        ?FoodAlchemistProductionStation $station = null,
        ?float $rawBatches = null,
        ?float $variableQuantityOverride = null,
        ?array $formen = null,
    ): array {
        $basis = in_array($quantityBasis, ['kg', 'piece', 'portion'], true) ? $quantityBasis : 'kg';
        $isPieces = $basis === 'piece';
        // Spec Geräte/Ansatz §7: Basisrezepte auf kg-Basis wählen Gerät und Durchgänge aus dem Teamprofil; der Team-Standard
        // (default_topf_deckel_kg) zählt nicht mehr (E10). Stück-Rezepte und Gerichte bleiben unverändert.
        $geraet = null;
        $schritte = null;
        if (! $recipe->is_sales_recipe && ! $isPieces) {
            $geraet = app(GeraeteAnsatzService::class)->waehle($team, $recipe, max(0.0, $totalQuantity), $station);
            $schritte = $recipe->zeiten_quelle !== 'manuell' ? app(RezeptZeitenService::class)->summen($recipe) : null;
        }
        $recipeCap = $isPieces ? $recipe->batch_max_pieces : $recipe->batch_max_kg;
        $stationCap = $isPieces ? $station?->batch_max_pieces : $station?->batch_max_kg;
        $teamCap = $isPieces ? $this->settings->defaultTopfDeckelStueck($team) : null;
        $caps = array_values(array_filter([
            ['value' => $recipeCap, 'source' => 'recipe'],
            ['value' => $stationCap, 'source' => 'station'],
            ['value' => $teamCap, 'source' => 'team_default'],
        ], fn (array $cap) => $cap['value'] !== null && (float) $cap['value'] > 0));
        usort($caps, fn (array $a, array $b) => (float) $a['value'] <=> (float) $b['value']);
        $effective = $caps[0] ?? null;

        if ($recipe->is_sales_recipe) {
            // Spec 83 B3j (Entscheid Dominique 14.10.2026, ersetzt B3b): am Gericht gibt es kein „Pass einrichten“ mehr —
            // work_time_min zählt dort NICHT (Daten bleiben stehen). Ein Vorgang, keine Topf-Deckel-Rechnung.
            $operations = 1;
            $effective = ['value' => null, 'source' => 'gericht'];
        } elseif ($geraet !== null) {
            $effective = ['value' => $geraet['ansatz_kg'], 'source' => match ($geraet['quelle']) {
                'geraet' => 'geraet', 'deckel' => $geraet['deckel']['quelle'] ?? 'recipe', 'ohne_geraet' => 'ohne_geraet', 'zukauf' => 'zukauf', default => null,
            }];
            $operations = $totalQuantity > 0 && $geraet['ansatz_kg'] !== null
                ? (int) $geraet['durchgaenge']
                : max(1, (int) ceil((float) ($rawBatches ?? 1) - 1e-9));
            if ($geraet['ansatz_kg'] !== null && $geraet['deckel'] !== null && $geraet['quelle'] === 'geraet') {
                $effective['source'] = $geraet['deckel']['quelle'];
            }
        } elseif ($totalQuantity > 0 && $effective !== null) {
            $operations = max(1, (int) ceil($totalQuantity / (float) $effective['value'] - 1e-9));
        } else {
            $operations = max(1, (int) ceil((float) ($rawBatches ?? 1) - 1e-9));
        }

        $zeitJeMenge = $this->zeitJeMenge($recipe, $basis);
        $variableBasis = $zeitJeMenge['basis'];
        $variableQuantity = $variableBasis === $basis
            ? max(0.0, $totalQuantity)
            : max(0.0, (float) ($variableQuantityOverride ?? 0));
        $warnings = [];
        if ($zeitJeMenge['min'] > 0
            && $variableBasis !== $basis
            && $variableQuantityOverride === null) {
            $warnings[] = "Variable Zeit auf {$variableBasis} kann aus {$basis} ohne Umrechnung nicht belastbar berechnet werden.";
        }

        // Entscheid 2026-09-04: Ruestzeit ist eine Herstellungs-Groesse und gilt nur am
        // Basisrezept. Am Gericht wird sie ignoriert — sonst rechneten Alt-Werte, die die
        // UI nicht mehr zeigt, still weiter in die Personenminuten.
        $setup = $recipe->is_sales_recipe ? 0.0 : max(0.0, (float) ($schritte['setup'] ?? $recipe->setup_time_min ?? 0));
        $jeDurchgang = max(0.0, (float) ($schritte['je_durchgang'] ?? $recipe->work_time_min ?? 0));
        $zuschlag = (float) ($geraet['zuschlag_je_durchgang_min'] ?? 0);
        $batch = $recipe->is_sales_recipe ? 0.0 : ($jeDurchgang + $zuschlag) * $operations;
        $variable = $zeitJeMenge['min'] * $variableQuantity;
        $standzeit = max(0.0, (float) ($schritte['passiv'] ?? $recipe->standzeit_min ?? 0));
        // §7: Durchlauf = Lohnzeit + passive Zeit. Entscheid Dominique 19.12.2026: je Durchgang nur, was das Gerät belegt (Schmoren im
        // Kipper); Kühlen, Ziehen, Ruhen laufen parallel und zählen einmal je Lauf. Ohne Schrittzeiten: Standzeit je Durchgang (wie bisher).
        $passive = $geraet === null ? $standzeit
            : ($schritte !== null ? (float) $schritte['passiv_geraet'] * $operations + (float) $schritte['passiv_frei'] : $standzeit * $operations);
        // Gerät-Hinweise (Gerät fehlt, Behälter fehlt, Dichte fehlt) stehen in `geraet.hinweise` — nicht in den Auftrags-Warnungen,
        // sonst trüge jeder Auftrag mit nicht angereicherten Rezepten eine Zeile je Rezept (die Lücke meldet REIFE).

        // Spec 83 B3c/B3j: am Gericht zwei getrennte Blöcke — Regenerieren und Anrichten (Pass einrichten entfällt).
        $bloecke = null;
        $regen = 0.0;
        $vorOrt = 0.0;
        $quelle = $zeitJeMenge['quelle'];
        if ($recipe->is_sales_recipe) {
            // B3i/B3l: Anrichten je Darreichungsform (Pauschale + Zeit je Einheit × Menge) ersetzt die Rechnung pro Menge
            $a = $this->anrichten($team, $recipe, $formen, $rawBatches, $zeitJeMenge);
            $variable = $a['minuten'];
            $vorOrt = (float) ($a['vor_ort_minuten'] ?? 0);
            $quelle = $a['quelle'];
            $warnings = array_merge($warnings, $a['warnungen']);
            unset($a['warnungen'], $a['minuten'], $a['quelle']);
            $r = $this->regenerieren($team, $recipe, $rawBatches);
            $regen = $r['minuten'];
            $passive += $r['geraete_min'];                   // Gerätezeit: passiv, kein Lohn, nur Durchlaufzeit
            $warnings = array_merge($warnings, $r['warnungen']);
            unset($r['warnungen']);
            // B3h: beide Blöcke anteilig nach Komponenten auf die beteiligten Posten (Sammel-Pass trägt nichts)
            $anteile = $this->postenAnteile($recipe, $team);
            // Dominique 19.12.2026: Abfüllen (Schraubglas & Co.) ist Küchenarbeit in der Produktion, nicht Anrichten am Einsatztag —
            // es bleibt am Gericht und im Lohn, steht aber als eigener Block.
            // Packen bis zur Rampe (Dominique 01.01.2027) ebenso: direkte Produktionskosten am Gericht, eigener Block.
            $posten = collect($a['formen'] ?? [])->flatMap(fn ($f) => $f['posten'] ?? [])->filter(fn ($p) => ($p['ort'] ?? null) === 'kueche');
            $minuten = fn (string $art) => (float) $posten->where('use_case', $art)->sum('minuten');
            // Lohn nach Küchenrolle: Minuten je Rolle des Darreichungs-Zeitpostens (rolle_id leer = Rückfall-Kette am Posten)
            $rollen = fn (string $art) => $posten->filter(fn ($p) => ($p['use_case'] ?? null) === $art && (float) ($p['minuten'] ?? 0) > 0)
                ->groupBy(fn ($p) => (string) ($p['rolle_id'] ?? ''))
                ->map(fn ($g, $rid) => ['rolle_id' => $rid === '' ? null : (int) $rid, 'minuten' => (float) $g->sum('minuten')])->values()->all();
            $abfuellen = min($minuten('abfuellen'), $variable);
            $packen = min($minuten('packen'), $variable - $abfuellen);
            $anrichten = $variable - $abfuellen - $packen;
            $bloecke = [
                'regenerieren' => ['minuten' => round($regen, 3)] + $r + ['aufteilung' => $this->verteile($anteile, $regen)],
                'abfuellen' => ['minuten' => round($abfuellen, 3), 'rollen' => $rollen('abfuellen'), 'aufteilung' => $this->verteile($anteile, $abfuellen)],
                'packen' => ['minuten' => round($packen, 3), 'rollen' => $rollen('packen'), 'aufteilung' => $this->verteile($anteile, $packen)],
                'anrichten' => ['minuten' => round($anrichten, 3), 'quelle' => $quelle,
                    'komponenten' => $zeitJeMenge['komponenten'] ?? $this->tellerKomponenten($recipe)] + $a
                    + ['aufteilung' => $this->verteile($anteile, $anrichten)],
            ];
        }
        // Lohn nach Küchenrolle (19.12.2026): Lohn-Teile je Rolle; Personen je Schritt vervielfachen die Personenminuten, nicht die Uhrzeit.
        $teile = $this->lohnTeile($recipe, $schritte !== null, $geraet, $operations, $variableQuantity, $setup, $jeDurchgang, $zuschlag, $variable, $regen);
        $uhr = $setup + $batch + $regen + $variable;
        $active = array_sum(array_map(fn ($t) => $t['art'] === 'aufsicht' ? 0.0 : $t['minuten'], $teile));
        $aufsicht = array_sum(array_map(fn ($t) => $t['art'] === 'aufsicht' ? $t['minuten'] : 0.0, $teile));

        return [
            'operations' => $operations,
            'batch_limit' => $effective !== null && $effective['value'] !== null ? (float) $effective['value'] : null,
            'batch_limit_source' => $effective['source'] ?? null,
            'quantity' => max(0.0, $totalQuantity),
            'quantity_basis' => $basis,
            'setup_minutes' => round($setup, 3),
            'batch_minutes' => round($batch, 3),
            'variable_minutes' => round($variable, 3),
            'variable_quantity' => round($variableQuantity, 3),
            'variable_quantity_basis' => $variableBasis,
            'variable_time_per_unit' => round($zeitJeMenge['min'], 4),
            'variable_time_source' => $quelle,                         // gepflegt | komponenten | darreichung | startwert | vor_ort | gemischt | null
            'anrichten_komponenten' => $zeitJeMenge['komponenten'],    // nur bei abgeleiteter Anrichte-Zeit
            'active_person_minutes' => round($active, 3),
            'vor_ort_minutes' => round($vorOrt, 3),
            'time_complete' => ! collect($bloecke['anrichten']['formen'] ?? [])->contains(fn ($f) => ($f['vollstaendig'] ?? true) === false),
            'passive_minutes' => round($passive, 3),
            'elapsed_minutes' => round($uhr + $passive, 3),
            'aufsicht_minutes' => round($aufsicht, 3),               // Lohn, aber keine Arbeitszeit (Anteil der passiven Zeit)
            'lohn_teile' => $teile,                                  // für LohnRollenService::bewerten
            'regenerieren_minutes' => round($regen, 3),
            'bloecke' => $bloecke,                                      // nur am Gericht, sonst null
            // Spec Geräte/Ansatz §7: Gerät, Variante, Ansatz, Durchgänge und Minuten je Art (nur Basisrezepte auf kg-Basis)
            'geraet' => $geraet,
            'minuten_je_art' => $geraet !== null ? [
                'einmal' => round($setup + ($schritte !== null ? $schritte['je_kg_einmal'] * $variableQuantity : $variable), 3),
                'je_durchgang' => round($batch + ($schritte !== null ? $schritte['je_kg_durchgang'] * $variableQuantity : 0.0), 3),
                'passiv' => round($passive, 3),
            ] : null,
            'zeiten_quelle' => $recipe->is_sales_recipe ? null : ($schritte !== null ? 'schritte' : ($recipe->zeiten_quelle === 'manuell' ? 'manuell' : 'felder')),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /**
     * Lohn nach Küchenrolle je Arbeitsschritt: zerlegt die Personenzeit in Teile mit Rolle. Mit Schrittzeiten je Produktionsschritt
     * (einmal: fest + je kg × Menge · je Durchgang: fest × Durchgänge + je kg × Menge · jeweils × Personen) plus Aufsicht bei passiven
     * Schritten (Anteil der passiven Zeit, wie sie in den Durchlauf eingeht) und Gerätezuschlag (Rolle am Gerätetyp). Ohne Schrittzeiten
     * (Felder, manuell, Gericht) ein Teil ohne Rolle — dann greift die Rückfall-Kette (Posten → Team).
     *
     * @return list<array{rolle_id:?int, minuten:float, art:string}>
     */
    private function lohnTeile(FoodAlchemistRecipe $recipe, bool $ausSchritten, ?array $geraet, int $operations, float $menge,
        float $setup, float $jeDurchgang, float $zuschlag, float $variable, float $regen): array
    {
        $teile = [];
        $zuschlagRolle = null;
        if ($zuschlag > 0 && ($geraet['geraet_id'] ?? null) !== null) {
            $zuschlagRolle = \Illuminate\Support\Facades\DB::table('foodalchemist_vocab_kitchen_equipment')->where('id', $geraet['geraet_id'])->value('zuschlag_rolle_id');
        }
        if (! $ausSchritten || $recipe->is_sales_recipe) {
            $teile[] = ['rolle_id' => null, 'minuten' => $setup + ($recipe->is_sales_recipe ? 0.0 : $jeDurchgang * $operations) + $variable + $regen, 'art' => 'arbeit'];
        } else {
            $steps = \Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::where('recipe_id', $recipe->id)
                ->ebene(\Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::EBENE_PRODUKTION)->whereNotNull('zeit_art')->orderBy('position')->get();
            foreach ($steps as $st) {
                $fix = max(0.0, (float) ($st->zeit_fix_min ?? 0));
                $kg = max(0.0, (float) ($st->zeit_je_kg_min ?? 0));
                $personen = $st->personen !== null && (float) $st->personen > 0 ? (float) $st->personen : 1.0;
                $rolle = $st->rolle_id !== null ? (int) $st->rolle_id : null;
                if ($st->zeit_art === \Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::ZEIT_EINMAL) {
                    $teile[] = ['rolle_id' => $rolle, 'minuten' => ($fix + $kg * $menge) * $personen, 'art' => 'arbeit'];
                } elseif ($st->zeit_art === \Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::ZEIT_JE_DURCHGANG) {
                    $teile[] = ['rolle_id' => $rolle, 'minuten' => ($fix * $operations + $kg * $menge) * $personen, 'art' => 'arbeit'];
                } elseif ($st->zeit_art === \Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::ZEIT_PASSIV && (int) ($st->aufsicht_pct ?? 0) > 0) {
                    $passiv = $fix * ($geraet !== null && $st->belegtGeraet() ? $operations : 1);
                    $teile[] = ['rolle_id' => $st->aufsicht_rolle_id !== null ? (int) $st->aufsicht_rolle_id : null,
                        'minuten' => $passiv * min(100, (int) $st->aufsicht_pct) / 100, 'art' => 'aufsicht'];
                }
            }
        }
        if ($zuschlag > 0 && ! $recipe->is_sales_recipe) {
            $teile[] = ['rolle_id' => $zuschlagRolle !== null ? (int) $zuschlagRolle : null, 'minuten' => $zuschlag * $operations, 'art' => 'zuschlag'];
        }

        return $teile;
    }

    /**
     * Spec Geräte/Ansatz E11: ein Produktionslauf bündelt mehrere Aufträge desselben Basisrezepts. Gerechnet wird EINMAL
     * über die Summe (Gerät, Durchgänge, Lohnzeit), dann nach kg-Anteil auf die Aufträge verteilt; der Rundungsrest geht
     * an den größten Anteil. `sicht` = vor (Vorkalkulation, jeder Auftrag allein gerechnet ergäbe mehr) | nach
     * (Nachkalkulation des tatsächlichen Laufs). Gerichte rechnen nicht über Läufe.
     *
     * @param  array<int|string, float>  $mengenKg  Schlüssel = Auftrag/Ziel, Wert = kg
     * @return array{gesamt: array<string, mixed>, menge_kg: float, sicht: string, anteile: array<int|string, array{menge_kg: float, anteil: float, lohnzeit_min: float, durchlauf_min: float}>}
     */
    public function lauf(Team $team, FoodAlchemistRecipe $recipe, array $mengenKg, ?FoodAlchemistProductionStation $station = null, string $sicht = 'nach'): array
    {
        $mengen = array_map(fn ($m) => max(0.0, (float) $m), $mengenKg);
        $summe = array_sum($mengen);
        $gesamt = $this->calculate($team, $recipe, $summe, 'kg', $station);
        $lohn = (float) $gesamt['active_person_minutes'];
        $durch = (float) $gesamt['elapsed_minutes'];

        $anteile = [];
        foreach ($mengen as $k => $m) {
            $q = $summe > 0 ? $m / $summe : (count($mengen) > 0 ? 1 / count($mengen) : 0.0);
            $anteile[$k] = ['menge_kg' => round($m, 3), 'anteil' => round($q, 6),
                'lohnzeit_min' => round($lohn * $q, 1), 'durchlauf_min' => round($durch, 1)];
        }
        if ($anteile !== []) {
            $groesster = array_keys($mengen, max($mengen))[0];
            $rest = round($lohn - array_sum(array_column($anteile, 'lohnzeit_min')), 1);
            $anteile[$groesster]['lohnzeit_min'] = round($anteile[$groesster]['lohnzeit_min'] + $rest, 1);
        }

        return ['gesamt' => $gesamt, 'menge_kg' => round($summe, 3), 'sicht' => in_array($sicht, ['vor', 'nach'], true) ? $sicht : 'nach', 'anteile' => $anteile];
    }

    /**
     * Spec 83 B3i/B3l: Anrichte-Zeit eines Gerichts über seine bestellten Darreichungen. Je Form: Pauschale (einmal je Zeile)
     * + Zeit je Einheit × Menge; Einheit aus {@see ANRICHTEN_FORMEN}. Wert je Einheit: an der Darreichung gepflegt > am Gericht
     * gepflegt (`variable_work_time_min`, nur Teller-Formen) > Startwert. Ohne Formen (z. B. Produktionsauftrag, Schritt 1) gilt
     * die Standard-Darreichung für alle Portionen — mit Warnung, wenn das Gericht mehrere Darreichungen hat.
     *
     * @param  list<array{darreichung_id?:?int, dar?:mixed, portionen:float}>|null  $formen
     * @param  array{min:float, basis:string, quelle:?string, komponenten:?int}  $zeitJeMenge
     * @return array{minuten:float, quelle:?string, formen:list<array<string,mixed>>, warnungen:list<string>}
     */
    public function anrichten(Team $team, FoodAlchemistRecipe $gericht, ?array $formen, ?float $ansaetze, array $zeitJeMenge): array
    {
        $ppb = 1.0;   // 98 · 3.5-6a B: Gericht = eine Portion je Ansatz (vorher sales_unit_count)
        $warnungen = [];
        $alle = $gericht->exists ? $gericht->presentations()->with('servingForm')->get() : collect();
        if ($formen === null) {
            $standard = $alle->firstWhere('is_standard', true) ?? $alle->first();
            $formen = [['dar' => $standard, 'portionen' => max(0.0, (float) ($ansaetze ?? 0)) * $ppb]];
            if ($alle->count() > 1) {
                $warnungen[] = sprintf('Anrichten „%s“: bestellte Darreichungen unbekannt — gerechnet mit der Standard-Darreichung.', $gericht->name);
            }
        }
        $komponenten = $this->tellerKomponenten($gericht);
        $summe = 0.0;
        $vorOrt = 0.0;
        $raus = [];
        foreach ($formen as $f) {
            $dar = $f['dar'] ?? (isset($f['darreichung_id']) && $f['darreichung_id'] !== null ? $alle->firstWhere('id', (int) $f['darreichung_id']) : null);
            $portionen = max(0.0, (float) ($f['portionen'] ?? 0));
            if ($portionen <= 0) {
                continue;
            }
            if ($dar !== null && $dar->arbeitszeiten !== null) {
                $neu = app(\Platform\FoodAlchemist\Services\Rezept\DarreichungsZeitService::class)->berechnen($team, $gericht, $dar, $portionen);
                $summe += $neu['minuten'];
                $vorOrt += $neu['vor_ort_minuten'];
                $warnungen = array_merge($warnungen, $neu['warnungen']);
                $raus[] = ['darreichung_id' => $dar->id, 'form' => $dar->servingForm?->code,
                    'einheit' => 'arbeitsschritte', 'masseinheit' => 'min', 'portionen' => $portionen,
                    'menge' => $portionen, 'je_einheit' => null, 'pauschal_min' => 0.0,
                    'quelle' => 'darreichung', 'minuten' => round($neu['minuten'], 3),
                    'vor_ort_minuten' => round($neu['vor_ort_minuten'], 3),
                    'posten' => $neu['posten'], 'vollstaendig' => $neu['vollstaendig']];
                continue;
            }
            $code = $dar?->servingForm?->code;
            $einheit = self::anrichteEinheit($code);
            if ($dar !== null && ($code === null || ! array_key_exists($code, self::ANRICHTEN_FORMEN))) {
                $warnungen[] = sprintf('Anrichten „%s“: Servierform „%s“ unbestimmt — gerechnet wie Teller.', $gericht->name, $dar->servingForm?->label ?? '?');
            }
            $gepflegt = $dar?->anrichten_wert !== null ? (float) $dar->anrichten_wert : null;
            $pauschale = $einheit['einheit'] === 'vor_ort' ? 0.0 : (float) ($dar?->anrichten_pauschal_min ?? self::ANRICHTEN_PAUSCHALE_MIN);
            $menge = $portionen;
            $wert = null;
            $minuten = 0.0;
            switch ($einheit['einheit']) {
                case 'vor_ort':
                    $quelle = 'vor_ort';
                    break;
                case 'stueck':
                    $menge = $portionen * (float) ($dar?->unit_count ?: 1);
                    $wert = $gepflegt ?? self::ANRICHTEN_SEKUNDEN_JE_STUECK;
                    $quelle = $gepflegt !== null ? 'darreichung' : 'startwert';
                    $minuten = $wert * $menge / 60;
                    break;
                case 'behaelter':
                    $b = app(BehaelterBedarfService::class)->behaelterFuerGericht($team, $gericht, $portionen / $ppb, 'ausgabe');
                    $menge = (float) $b['anzahl'];
                    $wert = $gepflegt ?? self::ANRICHTEN_MINUTEN_JE_PLATTE;
                    $quelle = $gepflegt !== null ? 'darreichung' : 'startwert';
                    $minuten = $wert * $menge;
                    if ($b['anzahl'] <= 0) {
                        $warnungen[] = sprintf('Anrichten „%s“ (%s): keine Ausgabe-Behälter hinterlegt — Platten-Zeit fehlt.', $gericht->name, $dar?->servingForm?->label ?? 'Platte');
                    }
                    break;
                default:   // portion
                    if ($gepflegt !== null) {
                        [$wert, $quelle, $minuten] = [$gepflegt, 'darreichung', $gepflegt * $portionen / 60];
                    } elseif ($zeitJeMenge['quelle'] === 'gepflegt' && $zeitJeMenge['basis'] === 'portion') {
                        [$wert, $quelle, $minuten] = [$zeitJeMenge['min'] * 60, 'gepflegt', $zeitJeMenge['min'] * $portionen];
                    } elseif ($zeitJeMenge['quelle'] === 'gepflegt') {
                        // Altwert am Gericht je kg bzw. Stück (B3 Entscheid 1: Gepflegtes gewinnt) — Menge der Portionen dieser Form
                        $gramm = $dar !== null ? (float) (app(\Platform\FoodAlchemist\Services\Rezept\DarreichungService::class)->grammJeEinheit($dar, $gericht) ?? 0) * (float) ($dar->unit_count ?: 1)
                            : (float) ($gericht->yield_kg_manual ?? $gericht->yield_kg ?? 0) * 1000 / $ppb;
                        $basisMenge = $zeitJeMenge['basis'] === 'kg' ? $portionen * $gramm / 1000 : $portionen * (float) ($dar?->unit_count ?: 1);
                        [$wert, $quelle, $minuten] = [null, 'gepflegt', $zeitJeMenge['min'] * $basisMenge];
                    } else {
                        $wert = $komponenten * self::ANRICHTEN_SEKUNDEN_JE_KOMPONENTE;
                        $quelle = $komponenten > 0 ? 'komponenten' : null;
                        $minuten = $wert * $portionen / 60;
                    }
            }
            $minuten += $pauschale;
            $summe += $minuten;
            $raus[] = ['darreichung_id' => $dar?->id, 'form' => $code, 'einheit' => $einheit['einheit'], 'masseinheit' => $einheit['masseinheit'],
                'portionen' => round($portionen, 3), 'menge' => round($menge, 3), 'je_einheit' => $wert !== null ? round($wert, 3) : null,
                'pauschal_min' => round($pauschale, 3), 'quelle' => $quelle, 'minuten' => round($minuten, 3),
                'vollstaendig' => ! ($einheit['einheit'] === 'behaelter' && $menge <= 0)];
        }
        $quellen = array_values(array_unique(array_filter(array_column($raus, 'quelle'))));

        return ['minuten' => $summe, 'vor_ort_minuten' => round($vorOrt, 3), 'quelle' => count($quellen) > 1 ? 'gemischt' : ($quellen[0] ?? null),
            'formen' => $raus, 'warnungen' => $warnungen]
            + $this->anrichteAufteilung($team, $gericht, $raus, $alle);
    }

    /** Ein expliziter Ausgabe-Posten ersetzt nur die Anrichte-Verteilung dieser Variante. */
    private function anrichteAufteilung(Team $team, FoodAlchemistRecipe $gericht, array $formen, $darreichungen): array
    {
        $overrides = $darreichungen->filter(fn ($d) => $d->ausgabe_station_id !== null)->pluck('ausgabe_station_id', 'id');
        if ($overrides->isEmpty()) {
            return [];
        }
        $sichtbar = FoodAlchemistProductionStation::visibleToTeam($team)->whereIn('id', $overrides->values())->pluck('id');
        $aufteilung = [];
        foreach ($formen as $form) {
            $id = $overrides->get($form['darreichung_id']);
            $anteile = $id !== null && $sichtbar->contains($id)
                ? [['station_id' => (int) $id, 'komponenten' => 0, 'anteil' => 1.0]]
                : $this->postenAnteile($gericht, $team);
            array_push($aufteilung, ...$this->verteile($anteile, (float) $form['minuten']));
        }
        return ['aufteilung' => $aufteilung];
    }

    /**
     * Regenerier-Block eines Gerichts für eine Zahl Ansätze (= Portionen, s. calculateForBatches):
     * Personenzeit = Regenerier-Behälter ({@see BehaelterBedarfService::regenerierBehaelter}) × 30 s;
     * Gerätezeit = längstes Programm aus der Regenerations-Kaskade (Spec 51), getrennt und passiv.
     *
     * @return array{minuten: float, behaelter: ?int, sekunden_je_behaelter: float, geraete_min: float, quelle: ?string, warnungen: list<string>}
     */
    public function regenerieren(Team $team, FoodAlchemistRecipe $gericht, ?float $ansaetze): array
    {
        $kaskade = app(RegenerationCascadeService::class)->fuerRezept($gericht);
        $geraete = collect([...$kaskade['gesamt'], ...$kaskade['komponenten']])
            ->pluck('duration_min')->filter(fn ($v) => $v !== null)->map(fn ($v) => (float) $v)->max() ?? 0.0;
        $leer = ['minuten' => 0.0, 'behaelter' => null, 'sekunden_je_behaelter' => self::REGENERIEREN_SEKUNDEN_JE_BEHAELTER,
            'geraete_min' => (float) $geraete, 'quelle' => null, 'warnungen' => []];
        if ($ansaetze === null || ! $gericht->exists) {
            return $leer;
        }
        $b = app(BehaelterBedarfService::class)->regenerierBehaelter($team, $gericht, $ansaetze);
        $warnungen = $b['nicht_berechenbar'] === [] ? [] : [sprintf('Regenerier-Behälter nicht berechenbar für %s.', implode(', ', $b['nicht_berechenbar']))];
        if ($b['anzahl'] <= 0) {
            return ['warnungen' => $warnungen] + $leer;
        }

        return ['minuten' => $b['anzahl'] * self::REGENERIEREN_SEKUNDEN_JE_BEHAELTER / 60.0, 'behaelter' => $b['anzahl'],
            'sekunden_je_behaelter' => self::REGENERIEREN_SEKUNDEN_JE_BEHAELTER, 'geraete_min' => (float) $geraete,
            'quelle' => 'behaelter', 'warnungen' => $warnungen];
    }

    /**
     * Zeit pro Menge eines Rezepts. Gepflegt (`variable_work_time_min` > 0, egal welche Basis) gewinnt immer. Sonst am Gericht
     * die abgeleitete Anrichte-Zeit je Portion: Teller-Komponenten × {@see ANRICHTEN_SEKUNDEN_JE_KOMPONENTE} (Spec 83 B3).
     *
     * @return array{min: float, basis: string, quelle: ?string, komponenten: ?int}
     */
    public function zeitJeMenge(FoodAlchemistRecipe $recipe, string $fallbackBasis = 'kg'): array
    {
        // Spec Geräte/Ansatz §5.5: am Basisrezept mit Schrittzeiten gilt die exakte Summe je kg aus den Schritten (außer bei Override).
        if (! $recipe->is_sales_recipe && $recipe->zeiten_quelle !== 'manuell') {
            $s = app(RezeptZeitenService::class)->summen($recipe);
            if ($s !== null) {
                return ['min' => $s['je_kg'], 'basis' => 'kg', 'quelle' => $s['je_kg'] > 0 ? 'schritte' : null, 'komponenten' => null];
            }
        }
        $gepflegt = max(0.0, (float) ($recipe->variable_work_time_min ?? 0));
        if ($gepflegt > 0 || ! $recipe->is_sales_recipe) {
            return ['min' => $gepflegt, 'basis' => $recipe->variable_work_time_basis ?: $fallbackBasis,
                'quelle' => $gepflegt > 0 ? 'gepflegt' : null, 'komponenten' => null];
        }
        $n = $this->tellerKomponenten($recipe);

        return ['min' => $n * self::ANRICHTEN_SEKUNDEN_JE_KOMPONENTE / 60.0, 'basis' => 'portion',
            'quelle' => $n > 0 ? 'komponenten' : null, 'komponenten' => $n];
    }

    /**
     * Teller-Komponenten eines Gerichts = seine Zutatenzeilen (je Zeile ein Bestandteil, der auf den Teller kommt: Sub-Rezept
     * wie Jus/Püree oder GP wie Garnitur). Nicht gezählt: optionale Zeilen und „qs“ (Salz, Pfeffer nach Geschmack) — die werden
     * nicht einzeln angerichtet.
     */
    public function tellerKomponenten(FoodAlchemistRecipe $recipe): int
    {
        return count($this->tellerKomponentenZeilen($recipe));
    }

    /** @return list<\Platform\FoodAlchemist\Models\FoodAlchemistRecipeIngredient> */
    private function tellerKomponentenZeilen(FoodAlchemistRecipe $recipe): array
    {
        if (! $recipe->exists) {
            return [];
        }
        $zeilen = $recipe->relationLoaded('ingredients') ? $recipe->ingredients : $recipe->ingredients()->with('unit')->get();

        return $zeilen->filter(fn ($z) => ! $z->is_optional && $z->unit?->slug !== 'qs')->values()->all();
    }

    /**
     * Spec 83 B3g/B3h (Entscheide Dominique 14.10.2026): Der Pass ist ein Sammelposten ohne eigenes Personal. Regenerieren und
     * Anrichten eines Gerichts belasten die BETEILIGTEN Posten anteilig nach ihren Komponenten.
     *
     * Welcher Posten für das Gericht und für jedes Sub-Rezept gilt, entscheidet dieselbe Regel wie bei den Auftragszeilen
     * ({@see PostenAufloesung::fuerRezepte}: Rezept-Posten sichtbar/aktiv > Paket-Kopie des Master-Postens > beim Gericht die
     * Team-Vorgabe „Posten für Gerichte"). Komponenten ohne nutzbaren Posten (z. B. GP-Garnitur) gehen an den Posten des Gerichts,
     * wenn der kein Sammelposten ist; sonst als eigene Position „nicht zugeteilt" (station_id null). Geraten wird nichts.
     *
     * @return list<array{station_id:?int, komponenten:int, anteil:float}>
     */
    public function postenAnteile(FoodAlchemistRecipe $gericht, Team $team): array
    {
        $zeilen = $this->tellerKomponentenZeilen($gericht);
        $subIds = array_values(array_unique(array_filter(array_map(fn ($z) => $z->referenced_recipe_id, $zeilen))));
        $rezepte = FoodAlchemistRecipe::whereIn('id', [...$subIds, (int) $gericht->id])->get(['id', 'name', 'default_station_id', 'is_sales_recipe']);
        if (! $rezepte->contains('id', $gericht->id)) {
            $rezepte->push($gericht);                       // ungespeichertes/gefiltertes Gericht: trotzdem Vorgabe prüfen
        }
        $aufloesung = app(PostenAufloesung::class);
        [$posten] = $aufloesung->fuerRezepte($team, $rezepte);
        $sammel = $aufloesung->sammelposten(array_values($posten));
        $traegt = fn (?int $id) => $id !== null && ! ($sammel[$id] ?? false);   // aufgelöst und kein Sammelposten

        $gerichtPosten = $posten[(int) $gericht->id] ?? null;
        $gerichtPosten = $traegt($gerichtPosten) ? $gerichtPosten : null;
        if ($zeilen === []) {
            return [['station_id' => $gerichtPosten, 'komponenten' => 0, 'anteil' => 1.0]];
        }
        $je = [];
        foreach ($zeilen as $z) {
            $p = $z->referenced_recipe_id !== null ? ($posten[(int) $z->referenced_recipe_id] ?? null) : null;
            $p = $traegt($p) ? $p : $gerichtPosten;
            $je[$p ?? 0] = ($je[$p ?? 0] ?? 0) + 1;
        }
        $n = count($zeilen);
        $raus = [];
        foreach ($je as $key => $anzahl) {
            $raus[] = ['station_id' => $key === 0 ? null : (int) $key, 'komponenten' => $anzahl, 'anteil' => round($anzahl / $n, 4)];
        }

        return $raus;
    }

    /**
     * @param  list<array{station_id:?int, komponenten:int, anteil:float}>  $anteile
     * @return list<array{station_id:?int, komponenten:int, anteil:float, minuten:float}>
     */
    private function verteile(array $anteile, float $minuten): array
    {
        if ($minuten <= 0) {
            return [];
        }
        $summe = array_sum(array_column($anteile, 'komponenten')) ?: 1;

        return array_map(fn ($a) => $a + ['minuten' => round($minuten * ($a['komponenten'] ?: $summe) / $summe, 3)], $anteile);
    }
}
