<?php

namespace Platform\FoodAlchemist\Services\Bestellung;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;

/** Pax-abhängige Vollkostenprüfung. Nutzt die Bedarfsexplosion des Produktionsblatts. */
class OrderCostingService
{
    public function __construct(
        private \Platform\FoodAlchemist\Services\Planung\PlanungsblattService $planning,
        private \Platform\FoodAlchemist\Services\Produktion\ProductionTimeService $times,
        private \Platform\FoodAlchemist\Services\Produktion\StationLaborRateService $laborRates,
        private \Platform\FoodAlchemist\Services\TeamSettingsService $settings,
        private \Platform\FoodAlchemist\Services\Produktion\FixkostenService $fixkosten,
        private \Platform\FoodAlchemist\Services\Concepter\ConceptService $concepts,
    ) {
    }

    /**
     * Spec Geräte/Ansatz E11 — Nachkalkulation eines Produktionsauftrags: jede Basisrezept-Zeile ist EIN Lauf über alle Ziele
     * (gebündelt, Gerät und Durchgänge aus der Summe). Ihr Lohn wird nach kg-Anteil auf die Ziele verteilt, der Rundungsrest
     * geht an den größten Anteil. Der kg-Anteil eines Ziels kommt aus seiner eigenen Explosion (dasselbe Produktionsblatt).
     *
     * @return array{sicht:string, order_id:int, ziele: list<array{source_ref:?string, label:?string, lohnzeit_min:float, lohn_eur:float}>,
     *               zeilen: list<array{recipe_id:int, recipe:string, menge_kg:float, lohnzeit_min:float, durchgaenge:?int, anteile:array<string,float>}>}
     */
    public function nachkalkulation(Team $team, \Platform\FoodAlchemist\Models\FoodAlchemistProductionOrder $order, ?\Platform\FoodAlchemist\Models\FoodAlchemistOutlet $outlet = null): array
    {
        $ziele = array_values(collect($order->targets ?? [])->all());
        $kgJeZiel = [];   // [ref][recipe_id] = kg
        foreach ($ziele as $i => $z) {
            $ref = (string) ($z['source_ref'] ?? 'ziel-'.$i);
            $blatt = $this->planning->produktionsblattFuerZiele($team, [\Illuminate\Support\Arr::except($z, ['source_ref', 'label'])]);
            foreach ($blatt['rezepte'] as $r) {
                $kgJeZiel[$ref][(int) $r['recipe_id']] = (float) ($r['produzierte_menge_kg'] ?? 0);
            }
        }
        $lnk = 1 + $this->settings->lohnnebenkostenPct($team, $outlet) / 100;
        $summe = [];
        $zeilen = [];
        foreach ($order->lines()->where('origin', 'computed')->where('is_basisrezept', true)->with('recipe')->get() as $line) {
            $rid = (int) $line->recipe_id;
            $mengen = [];
            foreach ($kgJeZiel as $ref => $je) {
                if (($je[$rid] ?? 0) > 0) {
                    $mengen[$ref] = $je[$rid];
                }
            }
            $lohn = (float) ($line->arbeitszeit_min ?? 0);
            $gesamt = array_sum($mengen);
            $anteile = [];
            foreach ($mengen as $ref => $kg) {
                $anteile[$ref] = $gesamt > 0 ? round($lohn * $kg / $gesamt, 1) : 0.0;
            }
            if ($anteile !== []) {
                $gross = array_keys($mengen, max($mengen))[0];
                $anteile[$gross] = round($anteile[$gross] + $lohn - array_sum($anteile), 1);
            }
            $station = $line->station_id !== null ? FoodAlchemistProductionStation::find($line->station_id) : null;
            $satz = (float) $this->laborRates->rate($team, $station, $outlet)['hourly_rate'] * $lnk;
            foreach ($anteile as $ref => $min) {
                $summe[$ref] ??= ['min' => 0.0, 'eur' => 0.0];
                $summe[$ref]['min'] += $min;
                $summe[$ref]['eur'] += $min / 60 * $satz;
            }
            $zeilen[] = ['recipe_id' => $rid, 'recipe' => (string) $line->recipe?->name, 'menge_kg' => round((float) $line->produzierte_menge_kg, 3),
                'lohnzeit_min' => round($lohn, 1), 'anteile' => $anteile];
        }
        $labels = collect($ziele)->mapWithKeys(fn ($z, $i) => [(string) ($z['source_ref'] ?? 'ziel-'.$i) => $z['label'] ?? null]);

        return [
            'sicht' => 'nach',
            'order_id' => (int) $order->id,
            'ziele' => collect($summe)->map(fn ($v, $ref) => ['source_ref' => (string) $ref, 'label' => $labels[$ref] ?? null,
                'lohnzeit_min' => round($v['min'], 1), 'lohn_eur' => round($v['eur'], 2)])->values()->all(),
            'zeilen' => $zeilen,
        ];
    }

    /** @return array<string,mixed> */
    public function costConcept(Team $team, FoodAlchemistConcept $concept, int $pax, ?\Platform\FoodAlchemist\Models\FoodAlchemistOutlet $outlet = null, ?float $serviceEinsatzStd = null): array
    {
        $pax = max(0, $pax);
        $sheet = $this->planning->produktionsblatt($team, ['concept_id' => $concept->id, 'persons' => max(1, $pax), 'ohne_optionale' => true]);

        return $this->rechne($team, $sheet, $this->concepts->preisCockpit($concept, $outlet, $team), $pax, $outlet, $serviceEinsatzStd);
    }

    /**
     * Frei zusammengestellte Auswahl (Baukasten im Link): mehrere Ziele zusammen gerechnet, gemeinsame Basisrezepte und Gebinde
     * zählen einmal. Den Verkaufspreis kennt der Aufrufer; die Katalog-Prüfung entfällt.
     *
     * @param  list<array<string, mixed>>  $ziele  wie PlanungsblattService::produktionsblattFuerZiele
     * @return array<string,mixed>
     */
    public function costAuswahl(Team $team, array $ziele, int $pax, ?\Platform\FoodAlchemist\Models\FoodAlchemistOutlet $outlet = null): array
    {
        return $this->rechne($team, $this->planning->produktionsblattFuerZiele($team, $ziele), ['ek_per_person' => 0.0, 'price_per_person' => 0.0], max(1, $pax), $outlet, null);
    }

    /** @return array<string,mixed> */
    private function rechne(Team $team, array $sheet, array $catalogCockpit, int $pax, ?\Platform\FoodAlchemist\Models\FoodAlchemistOutlet $outlet, ?float $serviceEinsatzStd): array
    {
        $explodedMek = collect($sheet['gp_bedarf'])->sum(fn (array $gp) => (float) ($gp['ek_eur'] ?? 0));
        $mekComplete = collect($sheet['gp_bedarf'])->every(fn (array $gp) => (bool) ($gp['ek_bekannt'] ?? false));
        $warnings = $sheet['warnungen'];
        $ohnePreis = collect($sheet['gp_bedarf'])->reject(fn (array $gp) => (bool) ($gp['ek_bekannt'] ?? false))->map(fn (array $gp) => $gp['name'] ?? $gp['gp'] ?? '#' . ($gp['gp_id'] ?? '?'))->unique()->values();
        if ($ohnePreis->isNotEmpty()) {   // sonst hieß es nur „unvollständig“, ohne zu sagen warum
            $warnings[] = 'Einkaufspreis fehlt: ' . $ohnePreis->implode('; ') . '.';
        }
        // Katalog und Auftrag müssen dieselbe Positionsbasis enthalten. Mindestmengen und
        // volle Zukauf-Gebinde können den realen Bedarf erhöhen, aber niemals unter den bereits je
        // Darreichung ausgewiesenen Katalog-MEK drücken. Der Floor verhindert, dass
        // eine unvollständige Explosion eine scheinbar profitable Empfehlung erzeugt.
        $catalogMekPerPerson = (float) ($catalogCockpit['ek_per_person'] ?? 0);
        $catalogMekTotal = $catalogMekPerPerson * $pax;
        $mek = max($explodedMek, $catalogMekTotal);
        $catalogMekGap = max(0.0, $catalogMekTotal - $explodedMek);
        $catalogMekMismatch = $catalogMekGap > max(0.01, $catalogMekTotal * 0.005);
        if ($catalogMekMismatch) {
            $warnings[] = sprintf(
                'Auftragsexplosion unvollständig: %.2f € Materialbedarf liegen unter %.2f € Katalog-MEK. Für HK2 wurde der Katalog-MEK angesetzt.',
                $explodedMek,
                $catalogMekTotal,
            );
        }

        // Wareneinsatz nach Bedarf (19.12.2026): Mehrmenge entsteht nur aus Mindestmenge bzw. vollen Zukauf-Gebinden
        $ueber = collect($sheet['rezepte'])->filter(fn ($r) => (float) ($r['ueberproduktion_kg'] ?? 0) > 0)
            ->map(fn ($r) => ['recipe_id' => $r['recipe_id'], 'name' => $r['name'], 'bedarf_kg' => $r['bedarf_kg'] ?? null,
                'produziert_kg' => $r['produzierte_menge_kg'] ?? null, 'ueberproduktion_kg' => (float) $r['ueberproduktion_kg'],
                'ueberproduktion_eur' => (float) ($r['ueberproduktion_eur'] ?? 0), 'grund' => ($r['mindestmenge']['volle_gebinde'] ?? false)
                    ? 'volle Gebinde (Zukauf)' : 'Mindestmenge', 'quelle' => $r['mindestmenge']['quelle'] ?? null])
            ->values()->all();

        $z = $this->lohnAusBlatt($team, $sheet, $outlet);
        [$activeMinutes, $serviceMinutes, $timeQuantitiesComplete, $fek, $fekTeile, $direct, $stationLoad, $recipesWithoutActiveTime, $timeBreakdown]
            = [$z['activeMinutes'], $z['serviceMinutes'], $z['timeQuantitiesComplete'], $z['fek'], $z['fekTeile'], $z['direct'], $z['stationLoad'], $z['recipesWithoutActiveTime'], $z['timeBreakdown']];
        $warnings = array_merge($warnings, $z['warnings']);

        // Arbeitgeberanteile genau einmal auf die aufgelösten Rollen-/Teamsätze anwenden.
        // Ebene 2: Lohnnebenkosten + Gemeinkosten-Schema folgen dem Betrieb (wie im Kalkulations-Cockpit).
        $lnk = 1 + $this->settings->lohnnebenkostenPct($team, $outlet) / 100;
        $fek *= $lnk;
        $fekTeile = array_map(fn ($v) => $v * $lnk, $fekTeile);
        $schema = array_values(array_filter($this->fixkosten->aufgeloestesSchema($team, $outlet), fn ($b) => $b['active']));

        // Preisklasse JE GERICHT (Dominique 20.12.2026): Die Gerichte sind die Basis, jedes mit eigener Klasse (Darreichung, sonst
        // Team-Standard) und eigenem VK; das Konzept stellt nur zusammen. Service-Lohn eines Gerichts mit Klasse ohne service_inkludiert
        // steht NICHT in den Speisen-Vollkosten und nicht im Zielpreis, sondern in „Service separat“; mit service_inkludiert bleibt er drin.
        $gkFek = array_sum(array_map(fn ($b) => $b['type'] === 'pct_fek' ? (float) $b['value'] / 100 : 0.0, $schema));
        $gkHk = array_sum(array_map(fn ($b) => $b['type'] === 'pct_hk' ? (float) $b['value'] / 100 : 0.0, $schema));
        $gkFaktor = (1 + $gkFek) * (1 + $gkHk);
        $gerichte = $this->gerichtZeilen($team, $sheet, $outlet, $z['serviceJeRezept'], $lnk);
        $serviceLohnSeparat = array_sum(array_map(fn ($g) => $g['service_im_preis'] ? 0.0 : $g['service_eur'], $gerichte));
        $serviceMinSeparat = array_sum(array_map(fn ($g) => $g['service_im_preis'] ? 0.0 : $g['service_min'], $gerichte));
        $serviceLohnImPreis = array_sum(array_map(fn ($g) => $g['service_im_preis'] ? $g['service_eur'] : 0.0, $gerichte));
        $serviceSeparat = null;
        if ($serviceLohnSeparat > 0.0) {
            $fek -= $serviceLohnSeparat;
            $voll = $serviceLohnSeparat * $gkFaktor;
            $stunden = $serviceMinSeparat / 60;
            $klassen = collect($gerichte)->reject(fn ($g) => $g['service_im_preis'])->pluck('klasse.label')->filter()->unique()->implode(', ');
            $serviceSeparat = [
                'minuten' => round($serviceMinSeparat, 1),
                'personenstunden' => round($stunden, 2),
                'personen' => $serviceEinsatzStd !== null && $serviceEinsatzStd > 0 ? (int) ceil($stunden / $serviceEinsatzStd - 1e-9) : null,
                'einsatz_std' => $serviceEinsatzStd,
                'eur' => round($serviceLohnSeparat, 2),
                'gemeinkosten_eur' => round($voll - $serviceLohnSeparat, 2),
                'vollkosten_eur' => round($voll, 2),
                'hinweis' => sprintf('Service nicht im Speisenpreis (Preisklasse %s): als eigene Service-Position anbieten.', $klassen !== '' ? $klassen : 'Team-Standard')
                    .($serviceEinsatzStd === null ? ' Personen = Personenstunden ÷ Einsatzdauer (service_einsatz_std angeben).' : ''),
            ];
        }
        $serviceImPreis = $serviceLohnSeparat <= 0.0;
        $serviceTeilweise = $serviceLohnSeparat > 0.0 && $serviceLohnImPreis > 0.0;
        $costBreakdown = [
            ['key' => 'mek', 'label' => 'Wareneinsatz (MEK)', 'amount' => $mek, 'stage' => 'cost'],
            ['key' => 'fek', 'label' => $serviceLohnImPreis > 0.0 ? 'Lohn Küche und Service (FEK)' : 'Lohn Küche (FEK)', 'amount' => $fek, 'stage' => 'cost'],
        ];
        // „davon"-Zeilen (stage detail, NICHT aufsummieren): Lohn je Block, Summe = FEK
        foreach (['produktion' => 'davon Produktion (Basisrezepte)', 'abfuellen' => 'davon Abfüllen (Küche, Gericht)', 'packen' => 'davon Packen (Küche, Gericht)',
            'regenerieren' => 'davon Regenerieren', 'anrichten' => 'davon Anrichten'] as $k => $label) {
            if ($fekTeile[$k] > 0.0) {
                $costBreakdown[] = ['key' => 'fek_'.$k, 'label' => $label, 'amount' => $fekTeile[$k], 'stage' => 'detail', 'parent' => 'fek'];
            }
        }
        if ($serviceLohnImPreis > 0.0) {
            $costBreakdown[] = ['key' => 'fek_service', 'label' => $serviceTeilweise ? 'davon Service vor Ort (Gerichte mit Service inklusive)' : 'davon Service vor Ort',
                'amount' => $serviceLohnImPreis, 'stage' => 'detail', 'parent' => 'fek'];
        }
        if ($direct > 0.0) {
            $costBreakdown[] = ['key' => 'direct', 'label' => 'Weitere direkte Kosten', 'amount' => $direct, 'stage' => 'cost'];
        }
        foreach ($schema as $block) {
            $amount = match ($block['type']) {
                'eur_pro_portion' => (float) $block['value'] * $pax,
                'pct_mek' => $mek * (float) $block['value'] / 100,
                'pct_fek' => $fek * (float) $block['value'] / 100,
                default => 0.0,
            };
            if ($block['type'] === 'eur_pro_portion') {
                $direct += $amount;
            }
            if (in_array($block['type'], ['eur_pro_portion', 'pct_mek', 'pct_fek'], true)) {
                $costBreakdown[] = [
                    'key' => (string) $block['key'],
                    'label' => (string) $block['label'],
                    'amount' => $amount,
                    'stage' => 'surcharge',
                ];
            }
        }
        $mgk = array_sum(array_map(fn ($b) => $b['type'] === 'pct_mek' ? $mek * (float) $b['value'] / 100 : 0.0, $schema));
        $fgk = array_sum(array_map(fn ($b) => $b['type'] === 'pct_fek' ? $fek * (float) $b['value'] / 100 : 0.0, $schema));
        $hk = $mek + $fek + $direct + $mgk + $fgk;
        $costBreakdown[] = ['key' => 'hk', 'label' => 'Herstellkosten (HK)', 'amount' => $hk, 'stage' => 'subtotal'];
        $hkSurcharges = array_sum(array_map(fn ($b) => $b['type'] === 'pct_hk' ? $hk * (float) $b['value'] / 100 : 0.0, $schema));
        foreach ($schema as $block) {
            if ($block['type'] !== 'pct_hk') {
                continue;
            }
            $costBreakdown[] = [
                'key' => (string) $block['key'],
                'label' => (string) $block['label'],
                'amount' => $hk * (float) $block['value'] / 100,
                'stage' => 'surcharge',
            ];
        }
        $hk2 = $hk + $hkSurcharges;
        $costBreakdown[] = ['key' => 'hk2', 'label' => 'HK2 (Vollkosten)', 'amount' => $hk2, 'stage' => 'total'];
        if ($serviceSeparat !== null) {
            // stage „separat“: NICHT in HK2 — eigene Position im Angebot
            $costBreakdown[] = ['key' => 'service_separat', 'label' => 'Service separat (eigene Position)', 'amount' => $serviceLohnSeparat, 'stage' => 'separat'];
        }
        // Zielpreis je Gericht wie im VK-Vorschlag: Anteil Vollkosten × (1 + Marge) × Klassenfaktor, dann summiert. Die Küchen-Vollkosten
        // des Konzepts (gebündelt gerechnet, Basisrezepte geteilt) werden nach den Vollkosten der Gerichte verteilt; der Service im Preis
        // gehört dem Gericht direkt (mit Gemeinkosten darauf).
        $marge = $this->settings->margePct($team, $outlet);
        $hk2Kueche = $hk2 - $serviceLohnImPreis * $gkFaktor;
        $schluessel = array_sum(array_column($gerichte, 'schluessel'));
        $target = 0.0;
        foreach ($gerichte as $i => $g) {
            $anteil = $schluessel > 0 ? $g['schluessel'] / $schluessel : 1 / count($gerichte);
            $hk2G = $anteil * $hk2Kueche + ($g['service_im_preis'] ? $g['service_eur'] * $gkFaktor : 0.0);
            $zielG = $hk2G * (1 + $marge / 100) * (float) $g['klasse']['class_factor_pct'] / 100;
            $target += $zielG;
            $gerichte[$i] = array_merge($g, [
                'anteil_pct' => round($anteil * 100, 2),
                'hk2' => round($hk2G, 2),
                'zielpreis' => round($zielG, 2),
                'zielpreis_je_portion' => $g['portionen'] > 0 ? round($zielG / $g['portionen'], 2) : null,
                'service_eur' => round($g['service_eur'], 2),
                'service_min' => round($g['service_min'], 1),
                'schluessel' => round($g['schluessel'], 2),
            ]);
        }
        if ($gerichte === []) {
            $std = $this->klasseFuerDarreichung($team, null);
            $target = $hk2 * (1 + $marge / 100) * ($std !== null ? (float) $std['class_factor_pct'] : 100.0) / 100;
        }
        $summeGerichtVk = collect($gerichte)->every(fn ($g) => $g['vk_eur'] !== null) ? array_sum(array_column($gerichte, 'vk_eur')) : null;
        // Konzept ohne Gesamtpreis (18.12.2026): es gibt keinen Verkaufspreis je Person — die Summe aller Positionen bleibt
        // als Rechengröße stehen, wird aber ausdrücklich als solche gewarnt; kalkuliert wird je Paket.
        $einzelpreise = (bool) ($catalogCockpit['einzelpreise'] ?? false);
        $catalogPp = (float) ($catalogCockpit['price_per_person'] ?? 0);
        if ($einzelpreise) {
            $warnings[] = 'Konzept ohne Gesamtpreis (Einzelpreise): der Kunde wählt Pakete. Preis und MEK hier sind die Summe ALLER Positionen, '
                . 'kein Verkaufspreis — je Paket kalkulieren (concepts.KALKULATION mit der Paket-ID).';
        }
        $catalogTotal = $catalogPp * $pax;
        if ($recipesWithoutActiveTime !== []) {
            $warnings[] = sprintf(
                'Produktionszeit fehlt für %d benötigte(s) Rezept(e): %s.',
                count(array_unique($recipesWithoutActiveTime)),
                implode(', ', array_slice(array_unique($recipesWithoutActiveTime), 0, 5)),
            );
        }
        $timeComplete = $sheet['rezepte'] !== [] && $recipesWithoutActiveTime === [] && $timeQuantitiesComplete;

        return [
            // Spec Geräte/Ansatz E11: Vorkalkulation — dieses Konzept allein gerechnet. Im Produktionslauf gebündelt (mehrere
            // Aufträge, ein Lauf) wird der Lohn je Auftrag kleiner: {@see nachkalkulation()}.
            'sicht' => 'vor',
            'pax' => $pax,
            'catalog_price_per_person' => round($catalogPp, 2),
            'einzelpreise' => $einzelpreise,
            'ab_preis' => $catalogCockpit['ab_preis'] ?? null,
            // Nachtest #1041: optionale Positionen (Zusatz) — sichtbar mit Preis, nicht in Preis, MEK und Zeit
            'optionale_positionen' => collect($catalogCockpit['zeilen'] ?? [])->filter(fn ($z) => ($z['optional'] ?? false) === true)
                ->map(fn ($z) => ['label' => $z['label'] ?? null, 'price' => $z['price'] ?? null, 'ek' => $z['ek'] ?? null])->values()->all(),
            'catalog_price_total' => round($catalogTotal, 2),
            'catalog_mek_per_person' => round($catalogMekPerPerson, 4),
            'catalog_mek_total' => round($catalogMekTotal, 4),
            'exploded_mek' => round($explodedMek, 4),
            'mek' => round($mek, 4),
            'ueberproduktion_kg' => round(array_sum(array_column($ueber, 'ueberproduktion_kg')), 3),
            'ueberproduktion_eur' => round(array_sum(array_column($ueber, 'ueberproduktion_eur')), 2),
            'ueberproduktion' => $ueber,
            'fek' => round($fek, 4),
            'fek_teile' => array_map(fn ($v) => round($v, 4), $fekTeile),
            'direct_costs' => round($direct, 4),
            'mgk' => round($mgk, 4),
            'fgk' => round($fgk, 4),
            'hk' => round($hk, 4),
            'hk2' => round($hk2, 4),
            'minimum_price' => round($hk2, 2),
            'target_price' => round($target, 2),
            'target_price_per_person' => $pax > 0 ? round($target / $pax, 2) : null,
            'contribution_margin' => round($catalogTotal - $hk2, 2),
            'contribution_margin_pct' => $catalogTotal > 0 ? round(($catalogTotal - $hk2) / $catalogTotal * 100, 1) : null,
            'target_gap' => round($target - $catalogTotal, 2),
            'unprofitable' => $catalogTotal + 0.005 < $target,
            'active_person_minutes' => round($activeMinutes + $serviceMinutes, 2),
            'kitchen_person_minutes' => round($activeMinutes, 2),
            'service_person_minutes' => round($serviceMinutes, 2),
            'service_labor_cost' => round($fekTeile['service'] ?? 0, 4),
            // Preisklasse je Gericht (20.12.2026): Klasse, Anteil, Service, Zielpreis und Katalog-VK je Gericht/Darreichung
            'gerichte' => $gerichte,
            'preisklassen' => collect($gerichte)->groupBy(fn ($g) => $g['klasse']['code'] ?? $g['klasse']['label'])
                ->map(fn ($gs) => ['klasse' => $gs->first()['klasse']['label'], 'class_factor_pct' => $gs->first()['klasse']['class_factor_pct'],
                    'service_inkludiert' => $gs->first()['klasse']['service_inkludiert'], 'gerichte' => $gs->count(),
                    'zielpreis' => round($gs->sum('zielpreis'), 2)])->values()->all(),
            'summe_gericht_vk' => $summeGerichtVk !== null ? round($summeGerichtVk, 2) : null,
            // Paketpreis vs. Summe der Gericht-VKs (beide gesamt für pax): positiv = Paket teurer als die Gerichte einzeln
            'paket_vs_gerichte' => $summeGerichtVk !== null ? round($catalogTotal - $summeGerichtVk, 2) : null,
            'service_im_preis' => $serviceImPreis,
            'service_teilweise_im_preis' => $serviceTeilweise,
            'service_separat' => $serviceSeparat,
            'cost_breakdown' => array_map(function (array $row) {
                $row['amount'] = round((float) $row['amount'], 4);

                return $row;
            }, $costBreakdown),
            'time_breakdown' => $timeBreakdown,
            'station_load' => array_values(array_map(function (array $row) {
                $row['active_person_minutes'] = round($row['active_person_minutes'], 2);
                return $row;
            }, $stationLoad)),
            'requirements' => $sheet['rezepte'],
            'warnings' => array_values(array_unique($warnings)),
            'complete' => $mekComplete && ! $catalogMekMismatch && $timeComplete && $pax > 0,
        ];
    }

    /**
     * Gerichte des Konzepts je Darreichung mit ihrer Preisklasse, dem Service vor Ort, dem Katalog-VK und dem Verteil-Schlüssel
     * (Küchen-Vollkosten der Darreichung je Portion × Portionen, wie im VK-Vorschlag; ohne Vollkosten der EK der Darreichung).
     *
     * @param  array<int, array{eur:float, min:float}>  $serviceJeRezept  Service vor Ort je Gericht OHNE Lohnnebenkosten
     * @return list<array<string, mixed>>
     */
    private function gerichtZeilen(Team $team, array $sheet, ?\Platform\FoodAlchemist\Models\FoodAlchemistOutlet $outlet, array $serviceJeRezept, float $lnk): array
    {
        // Über die Schnittstelle (Muster K3): der Preisweg ruft selbst den Lohn dieses Services, ein direkter Bezug wäre ein Kreis
        $vollkosten = app(\Platform\FoodAlchemist\Services\Preis\VollkostenQuelle::class);
        $darreichung = \Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung::class;
        $out = [];
        foreach ($sheet['rezepte'] as $line) {
            if (($line['ist_basisrezept'] ?? true) === true) {
                continue;
            }
            $recipe = FoodAlchemistRecipe::find((int) $line['recipe_id']);
            if ($recipe === null || ! $recipe->is_sales_recipe) {
                continue;
            }
            $formen = collect($line['formen'] ?? [])->map(fn ($f) => ['id' => $f['darreichung_id'] ?? null, 'portionen' => (float) ($f['portionen_roh'] ?? $f['portionen'] ?? 0)])
                ->filter(fn ($f) => $f['portionen'] > 0)->values()->all();
            if ($formen === []) {
                $formen = [['id' => $darreichung::where('recipe_id', $recipe->id)->orderByDesc('is_standard')->orderBy('id')->value('id'),
                    'portionen' => (float) ($line['portionen'] ?? 0)]];
            }
            $summePortionen = array_sum(array_column($formen, 'portionen'));
            $service = $serviceJeRezept[(int) $recipe->id] ?? ['eur' => 0.0, 'min' => 0.0];
            foreach ($formen as $f) {
                $d = $f['id'] !== null ? $darreichung::find((int) $f['id']) : null;
                $klasse = $this->klasseFuerDarreichung($team, $d);
                $anteil = $summePortionen > 0 ? $f['portionen'] / $summePortionen : 1.0;
                $hk2Portion = null;
                if ($d !== null) {
                    $v = $vollkosten->fuer($team, $d, null, 100.0, $outlet);   // ohne Klasse = Küche ohne Service
                    $hk2Portion = $v['moeglich'] ? (float) $v['hk2'] : ($d->ek_portion !== null ? (float) $d->ek_portion : null);
                }
                // Katalog-VK der Darreichung (gespeicherter Team-VK, wie im Konzept-Cockpit ohne Betrieb)
                $vk = $d?->sales_net !== null ? (float) $d->sales_net : null;
                $out[] = [
                    'recipe_id' => (int) $recipe->id,
                    'gericht' => (string) $recipe->name,
                    'darreichung_id' => $d?->id,
                    'form' => $d?->bezeichnung() ?? 'Standard',
                    'portionen' => (int) round($f['portionen']),
                    'klasse' => $klasse ?? ['id' => null, 'code' => null, 'label' => 'ohne Klasse', 'class_factor_pct' => 100.0, 'service_inkludiert' => true, 'quelle' => null],
                    'service_im_preis' => $klasse === null || $klasse['service_inkludiert'],
                    'service_eur' => $service['eur'] * $lnk * $anteil,
                    'service_min' => $service['min'] * $anteil,
                    'schluessel' => max(0.0, (float) ($hk2Portion ?? 0)) * $f['portionen'],
                    'vk_je_portion' => $vk !== null ? round($vk, 2) : null,
                    'vk_eur' => $vk !== null ? round($vk * $f['portionen'], 2) : null,
                ];
            }
        }

        return $out;
    }

    /**
     * Preisklasse einer Darreichung wie im Preisweg ({@see \Platform\FoodAlchemist\Services\Preis\CatalogPricingService::klassenVk}): sichtbare
     * Speisen-Klasse der Darreichung, sonst aktiver Team-Standard; NULL ohne beides (dann Service im Preis, Faktor 100).
     *
     * @return array{id:int, code:?string, label:string, class_factor_pct:float, service_inkludiert:bool, quelle:string}|null
     */
    private function klasseFuerDarreichung(Team $team, ?\Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung $d): ?array
    {
        $mc = \Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass::class;
        $k = $d?->markup_class_id !== null ? $mc::visibleToTeam($team)->bereich('speisen')->whereKey((int) $d->markup_class_id)->first() : null;
        $quelle = 'darreichung';
        if ($k === null && ($std = $this->settings->defaultMarkupClassId($team)) !== null) {
            $k = $mc::visibleToTeam($team)->bereich('speisen')->whereKey($std)->where('is_inactive', false)->first();
            $quelle = 'team_standard';
        }

        return $k === null ? null : ['id' => (int) $k->id, 'code' => $k->code, 'label' => (string) ($k->label ?? $k->code),
            'class_factor_pct' => (float) ($k->class_factor_pct ?? 100), 'service_inkludiert' => (bool) $k->service_inkludiert, 'quelle' => $quelle];
    }

    /**
     * Lohn aus einem Produktionsblatt (Basisrezepte + Gerichts-Blöcke Regenerieren/Abfüllen/Anrichten), OHNE Lohnnebenkosten.
     * Eine Rechnung für Konzept ({@see costConcept}) und einzelnes Gericht ({@see lohnFuerGericht}).
     *
     * @return array<string, mixed>
     */
    private function lohnAusBlatt(Team $team, array $sheet, ?\Platform\FoodAlchemist\Models\FoodAlchemistOutlet $outlet): array
    {
        $recipeIds = collect($sheet['rezepte'])->pluck('recipe_id')->map(fn ($id) => (int) $id)->all();
        $recipes = FoodAlchemistRecipe::whereIn('id', $recipeIds)->get()->keyBy('id');
        $stationIds = $recipes->pluck('default_station_id')->filter()->unique()->all();
        $stations = FoodAlchemistProductionStation::whereIn('id', $stationIds)->get()->keyBy('id');

        $activeMinutes = 0.0;
        $serviceMinutes = 0.0;
        $timeQuantitiesComplete = true;
        $fek = 0.0;
        // Spec 83 B3c/B3j: Lohn getrennt — Produktion (Basisrezepte) und je Gerichts-Block (Regenerieren, Anrichten)
        $fekTeile = ['produktion' => 0.0, 'regenerieren' => 0.0, 'abfuellen' => 0.0, 'packen' => 0.0, 'anrichten' => 0.0];
        $direct = 0.0;
        $stationLoad = [];
        $warnings = [];
        $recipesWithoutActiveTime = [];
        $ohneZeitIds = [];
        $timeBreakdown = [];
        $serviceJeRezept = [];   // [recipe_id => ['eur', 'min']] — Service vor Ort je Gericht (Preisklasse je Gericht, 20.12.2026)

        foreach ($sheet['rezepte'] as $line) {
            $recipe = $recipes->get((int) $line['recipe_id']);
            if ($recipe === null) {
                continue;
            }
            $station = $recipe->default_station_id !== null ? $stations->get((int) $recipe->default_station_id) : null;
            // Kosten folgen dem real produzierten Bedarf. Das Produktionsblatt rundet
            // Basisrezepte auf ganze Ansätze; der fraktionale Bedarf bleibt dort nur
            // als Transparenzwert erhalten.
            $productionBatches = (float) ($line['ansaetze'] ?? $line['benoetigt_ansaetze'] ?? 0);
            // Spec 83 B3i: am Gericht die bestellten Darreichungen (Planungsblatt-Formen) fürs Anrichten je Form
            $formen = array_map(fn ($f) => ['darreichung_id' => $f['darreichung_id'] ?? null, 'portionen' => (float) ($f['portionen_roh'] ?? $f['portionen'] ?? 0)],
                $line['formen'] ?? []);
            $time = $this->times->calculateForBatches($team, $recipe, $productionBatches, $station, $formen !== [] ? $formen : null);
            // Zeit ist betriebs-unabhängig (gleiches Rezept = gleiche Minuten); nur die Rate folgt dem Betrieb.
            $rate = $this->laborRates->rate($team, $station, $outlet);
            // Am GERICHT ist „kein Posten" der Normalfall, kein Mangel (Entscheid 2026-09-04):
            // beim Fertigstellen und Anrichten kommen die Posten zusammen und sind wieder ein
            // Team — der pauschale Team-Satz ist dort die fachlich richtige Bewertung. Die
            // Warnung des Rate-Service gilt nur für Basisrezepte, die wirklich auf einem
            // Posten produziert werden.
            if ($recipe->is_sales_recipe && $station === null) {
                $rate['warnings'] = [];
                $rate['source'] = 'team_pass';
            }
            $minutes = (float) $time['active_person_minutes'];
            $service = app(\Platform\FoodAlchemist\Services\Rezept\DarreichungsZeitService::class)->serviceKosten($team, (float) ($time['vor_ort_minutes'] ?? 0), $outlet);
            $serviceMinutes += $service['minuten'];
            $timeQuantitiesComplete = $timeQuantitiesComplete && ($time['time_complete'] ?? true);
            $formen = collect($time['bloecke']['anrichten']['formen'] ?? []);
            $bewusstGepflegt = $formen->isNotEmpty() && $formen->every(fn ($f) => ($f['einheit'] ?? null) === 'arbeitsschritte' && ($f['vollstaendig'] ?? false));
            if ($minutes <= 0.0 && $service['minuten'] <= 0.0 && ! $bewusstGepflegt) {
                $recipesWithoutActiveTime[] = (string) $recipe->name;
                $ohneZeitIds[] = (int) $recipe->id;
            }
            $timeBreakdown[] = [
                'recipe_id' => (int) $recipe->id,
                'recipe' => (string) $recipe->name,
                'production_batches' => round($productionBatches, 3),
                'operations' => (int) $time['operations'],
                'setup_minutes' => (float) $time['setup_minutes'],
                'batch_minutes' => (float) $time['batch_minutes'],
                'variable_minutes' => (float) $time['variable_minutes'],
                'regenerieren_minutes' => (float) ($time['regenerieren_minutes'] ?? 0),
                'active_person_minutes' => $minutes + $service['minuten'],
                'kitchen_person_minutes' => $minutes,
                'vor_ort_minutes' => (float) ($time['vor_ort_minutes'] ?? 0),
                'batch_limit' => $time['batch_limit'],
                'batch_limit_source' => $time['batch_limit_source'],
                // Menge, die produziert wird (kg bzw. Stück) — production_batches ist die Zahl der Rezept-Ansätze, nicht die Menge
                'menge' => round((float) ($time['quantity'] ?? 0), 3),
                'menge_einheit' => ($time['quantity_basis'] ?? 'kg') === 'piece' ? 'Stück' : (($time['quantity_basis'] ?? 'kg') === 'portion' ? 'Portionen' : 'kg'),
                // Testbefund 20.12.2026: ansatz_kg ist die KAPAZITÄT je Durchgang (wie produktionszeit.PREVIEW), menge_kg/fuellmenge_kg die echte Menge
                'geraet' => isset($time['geraet']) ? ['variante' => $time['geraet']['variante'],
                    'menge_kg' => round((float) ($time['quantity'] ?? 0), 3),
                    'ansatz_kg' => $time['geraet']['ansatz_kg'],
                    'kapazitaet_je_durchgang_kg' => $time['geraet']['ansatz_kg'],
                    'fuellmenge_kg' => $time['geraet']['fuellmenge_kg'] ?? null,
                    'durchgaenge' => $time['geraet']['durchgaenge'], 'hinweise' => $time['geraet']['hinweise']] : null,
                'minuten_je_art' => $time['minuten_je_art'] ?? null,
                'bloecke' => $time['bloecke'] ?? null,
            ];
            $activeMinutes += $minutes;
            // Last je Posten: [station_id|0 => [minuten, station, rate]]. Am Gericht (B3g/B3h) verteilt die Zeitrechnung alle drei
            // Gerichts-Blöcke anteilig nach Komponenten auf die beteiligten Posten — der Sammel-Pass trägt nichts, „nicht zugeteilt" = 0.
            $lastJePosten = [];
            if (($time['bloecke'] ?? null) !== null) {
                $ohnePosten = 0;
                foreach (['regenerieren', 'abfuellen', 'packen', 'anrichten'] as $b) {
                    foreach ($time['bloecke'][$b]['aufteilung'] ?? [] as $teil) {
                        $sid = $teil['station_id'];
                        $st = $sid !== null ? ($stations->get($sid) ?? FoodAlchemistProductionStation::find($sid)) : null;
                        if ($st !== null) {
                            $stations->put($sid, $st);
                        }
                        $r = $st !== null ? $this->laborRates->rate($team, $st, $outlet)
                            : ['hourly_rate' => $this->settings->stundensatz($team, $outlet), 'source' => 'nicht_zugeteilt', 'warnings' => []];
                        $teilEur = (float) $teil['minuten'] / 60 * $r['hourly_rate'];
                        $rollen = in_array($b, ['abfuellen', 'packen'], true) ? ($time['bloecke'][$b]['rollen'] ?? []) : [];
                        $blockMin = (float) ($time['bloecke'][$b]['minuten'] ?? 0);
                        if ($rollen !== [] && $blockMin > 0 && collect($rollen)->contains(fn ($x) => $x['rolle_id'] !== null)) {
                            // Abfüllen und Packen je Rolle (z. B. Küchenhilfe), anteilig wie der Posten-Anteil an der Zeit des Blocks
                            $f = (float) $teil['minuten'] / $blockMin;
                            $teilEur = app(\Platform\FoodAlchemist\Services\Produktion\LohnRollenService::class)->bewerten($team,
                                array_map(fn ($x) => ['rolle_id' => $x['rolle_id'], 'minuten' => $x['minuten'] * $f, 'art' => 'arbeit'], $rollen),
                                $st, (float) $r['hourly_rate'], 1.0, $outlet)['eur'];
                        }
                        $fekTeile[$b] += $teilEur;
                        $warnings = array_merge($warnings, $r['warnings']);
                        $ohnePosten = $st === null ? max($ohnePosten, (int) $teil['komponenten']) : $ohnePosten;
                        $lastJePosten[$sid ?? 0] ??= ['minuten' => 0.0, 'station' => $st, 'rate' => $r, 'eur' => 0.0];
                        $lastJePosten[$sid ?? 0]['minuten'] += (float) $teil['minuten'];
                        $lastJePosten[$sid ?? 0]['eur'] += $teilEur;
                    }
                }
                if (isset($lastJePosten[0])) {
                    $warnings[] = sprintf('„%s“: %s ohne Posten — nicht zugeteilt, Team-Satz.', $recipe->name,
                        $ohnePosten > 0 ? $ohnePosten.' Komponente(n)' : 'Gericht');
                }
            } else {
                // Lohn nach Küchenrolle (19.12.2026): Schritte je Rolle bewertet, inkl. Aufsicht; ohne Rollen = Minuten × Posten-/Team-Satz
                $eur = app(\Platform\FoodAlchemist\Services\Produktion\LohnRollenService::class)
                    ->bewerten($team, $time['lohn_teile'] ?? [], $station, (float) $rate['hourly_rate'], 1.0, $outlet,
                        $rate['source'] === 'station_roles' ? 'posten_besetzung' : 'team')['eur'];
                $lastJePosten[$station?->id ?? 0] = ['minuten' => $minutes, 'station' => $station, 'rate' => $rate, 'eur' => $eur];
                $fekTeile['produktion'] += $eur;
            }
            $fek += array_sum(array_map(fn ($l) => $l['eur'] ?? $l['minuten'] / 60 * $l['rate']['hourly_rate'], $lastJePosten));
            if ($service['minuten'] > 0) {
                $fek += $service['lohn_eur'];
                $fekTeile['service'] = ($fekTeile['service'] ?? 0) + $service['lohn_eur'];
                $serviceJeRezept[(int) $recipe->id] ??= ['eur' => 0.0, 'min' => 0.0];
                $serviceJeRezept[(int) $recipe->id]['eur'] += $service['lohn_eur'];
                $serviceJeRezept[(int) $recipe->id]['min'] += $service['minuten'];
            }
            $direct += max(0.0, (float) ($recipe->additional_costs_eur ?? 0)) * max(0.0, $productionBatches);
            $warnings = array_merge($warnings, $time['warnings'], $rate['warnings']);
            foreach ($lastJePosten as $key => $l) {
                if (abs($l['minuten']) < 1e-9) {
                    continue;
                }
                $stationLoad[$key] ??= [
                    'station_id' => $l['station']?->id,
                    'station' => $l['station']?->name ?? 'Nicht zugeteilt',
                    'active_person_minutes' => 0.0,
                    'labor_source' => $l['rate']['source'],
                ];
                $stationLoad[$key]['active_person_minutes'] += $l['minuten'];
            }
        }


        return compact('activeMinutes', 'serviceMinutes', 'timeQuantitiesComplete', 'fek', 'fekTeile', 'direct', 'stationLoad',
            'recipesWithoutActiveTime', 'ohneZeitIds', 'timeBreakdown', 'warnings', 'serviceJeRezept');
    }

    /**
     * Lohn eines einzelnen Gerichts je Portion bei einer Bezugsmenge (Dominique 19.12.2026: am Gericht anzeigen und in die
     * Herstellkosten, VK bleibt). Dieselbe Rechnung wie im Konzept: Basisrezepte mit Gerät/Durchgängen, Abfüllen (z. B.
     * Schraubgläser), Regenerieren, Anrichten, Service vor Ort; Stundensätze je Posten, Lohnnebenkosten inklusive.
     *
     * `$presentationId`: Lohn für diese Darreichung (Abfüllen, Anrichten je Form), sonst die Standard-Darreichung. `ohne_zeit` = Rezepte
     * im Gericht ohne jede Arbeitszeit, ohne Zukaufware (VK-Vorschlag auf Vollkosten fällt dann auf den Basissatz zurück).
     *
     * @return array{portionen:int, eur_je_portion:float, minuten_je_portion:float, teile_je_portion:array<string,float>, warnungen:list<string>, ohne_zeit:list<string>}
     */
    public function lohnFuerGericht(Team $team, FoodAlchemistRecipe $gericht, int $portionen, ?\Platform\FoodAlchemist\Models\FoodAlchemistOutlet $outlet = null, ?int $presentationId = null): array
    {
        $portionen = max(1, $portionen);
        $sheet = $this->planning->produktionsblatt($team, array_filter(['recipe_id' => $gericht->id, 'portions' => $portionen, 'ohne_optionale' => true,
            'presentation_id' => $presentationId], fn ($v) => $v !== null));
        $z = $this->lohnAusBlatt($team, $sheet, $outlet);
        $lnk = 1 + $this->settings->lohnnebenkostenPct($team, $outlet) / 100;

        return [
            'portionen' => $portionen,
            'eur_je_portion' => round($z['fek'] * $lnk / $portionen, 4),
            'minuten_je_portion' => round(($z['activeMinutes'] + $z['serviceMinutes']) / $portionen, 3),
            'teile_je_portion' => array_map(fn ($v) => round($v * $lnk / $portionen, 4), array_filter($z['fekTeile'], fn ($v) => $v > 0)),
            'warnungen' => array_values(array_unique(array_merge($sheet['warnungen'] ?? [], $z['warnings']))),
            'ohne_zeit' => FoodAlchemistRecipe::whereIn('id', $z['ohneZeitIds'])->get()
                ->reject(fn ($r) => app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->istZukauf($r))
                ->pluck('name')->map(fn ($n) => (string) $n)->values()->all(),
        ];
    }
}
