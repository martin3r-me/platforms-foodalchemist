<?php

namespace Platform\FoodAlchemist\Services\Preis;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistOutlet;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;

/**
 * M12 + M-K1/Doc 16: Herstellkosten als STRUKTURIERTE Zuschlagskalkulation.
 *
 *   HK1 = Wareneinsatz (ek_total_eur, GL-02-verlustkorrigiert).
 *   HK2 = HK1 + Σ benannte Kostenblöcke (Lohn · Verpackung · Schwund · Lager ·
 *         Gemeinkosten — Team-Schema, Doc 16) + ggf. Nebenkosten (Rezept).
 *   VK-Vorschlag = HK2 × (1 + Marge).
 *   Deckungsbeitrag = gesetzter VK − HK2 (Vollkosten-Sicht).
 *
 * Block-Typen: pct_we (% auf WE) · pct_hk (% auf laufende HK) · eur_pro_portion
 * (Fixbetrag) · arbeitszeit (min/60 × Stundensatz). Ersetzt den einen M12-Regler;
 * der bestehende hk2_surcharge_pct lebt als Default-Wert des Gemeinkosten-Blocks weiter.
 */
class KalkulationService
{
    public function __construct(
        private \Platform\FoodAlchemist\Services\TeamSettingsService $settings,
        private \Platform\FoodAlchemist\Services\Concepter\ConceptService $concepts,
        private \Platform\FoodAlchemist\Services\Concepter\ConcepterAggregateService $aggregat,
        private \Platform\FoodAlchemist\Services\Produktion\FixkostenService $fixkosten,
        private \Platform\FoodAlchemist\Services\Rezept\DarreichungResolver $resolver,
    ) {
    }

    /**
     * Kern: MEHRSTUFIGE Zuschlagskalkulation (D-K8, produzierendes Gewerbe).
     *
     *   MEK = Wareneinsatz · FEK = Σ Lohn (arbeitszeit) · direkt = Σ eur_pro_portion + Nebenkosten
     *   MGK = Σ pct_mek × MEK · FGK = Σ pct_fek × FEK
     *   HK (Herstellkosten) = MEK + FEK + direkt + MGK + FGK
     *   HKGK = Σ pct_hk × HK  (Verwaltung/Vertrieb, Logistik)
     *   HK2 (Selbstkosten) = HK + HKGK · VK-Vorschlag = HK2 × (1 + Marge)
     *
     * @return array{bloecke: list<array{key:string,label:string,typ:string,betrag:float}>,
     *               hk2: float, hk: float, mek: float, fek: float, marge_pct: float, vk_vorschlag: float}
     */
    public function berechne(Team $team, float $we, float $arbeitszeitMin = 0.0, float $nebenkosten = 0.0, ?FoodAlchemistOutlet $outlet = null, ?float $lohnEur = null): array
    {
        // $lohnEur: fertig bewerteter Lohn (Stundensätze je Posten + LNK, z. B. Gericht aus dem Produktionsblatt) statt Minuten × Satz
        $lohnOffen = $lohnEur !== null ? max(0.0, $lohnEur) : null;   // geht ganz an den ersten Lohn-Block
        $stundensatz = $this->settings->stundensatz($team, $outlet);
        // M-K6: Schema mit aus Fixkosten abgeleiteten %-Sätzen (abgeleitete Blöcke).
        $schema = $this->fixkosten->aufgeloestesSchema($team, $outlet);
        $aktiv = array_values(array_filter($schema, fn ($b) => $b['active']));

        // #379+: Lohnnebenkosten-Zuschlag (AG-Anteil) → effektiver Lohnsatz statt Brutto.
        $lnkFaktor = 1 + $this->settings->lohnnebenkostenPct($team, $outlet) / 100;
        $rate = fn (array $b) => ($b['value'] > 0 ? $b['value'] : $stundensatz) * $lnkFaktor;

        // ── Stufe A: Basisgrößen (reihenfolge-unabhängig) ───────────────────
        $mek = max(0.0, $we);
        $fek = 0.0;
        $direkt = abs($nebenkosten) > 1e-9 ? $nebenkosten : 0.0;
        foreach ($aktiv as $b) {
            if ($b['type'] === 'arbeitszeit') {
                $fek += $lohnEur !== null ? 0.0 : $arbeitszeitMin / 60 * $rate($b);
            } elseif ($b['type'] === 'eur_pro_portion') {
                $direkt += (float) $b['value'];
            }
        }
        $hatLohnBlock = collect($aktiv)->contains(fn ($b) => $b['type'] === 'arbeitszeit');
        if ($lohnEur !== null && $hatLohnBlock) {
            $fek += max(0.0, $lohnEur);
        }
        $mgkTotal = 0.0;
        $fgkTotal = 0.0;
        foreach ($aktiv as $b) {
            if ($b['type'] === 'pct_mek') {
                $mgkTotal += $mek * ($b['value'] / 100);
            } elseif ($b['type'] === 'pct_fek') {
                $fgkTotal += $fek * ($b['value'] / 100);
            }
        }
        $hk = $mek + $fek + $direkt + $mgkTotal + $fgkTotal;   // Herstellkosten

        // ── Stufe B: Wasserfall-Blöcke in Sort-Reihenfolge (Anzeige) ────────
        $bloecke = [['key' => 'we', 'label' => 'Wareneinsatz (MEK)', 'type' => 'basis', 'betrag' => round($mek, 4)]];
        $hkgkTotal = 0.0;
        foreach ($aktiv as $b) {
            $betrag = match ($b['type']) {
                'arbeitszeit' => $lohnOffen !== null ? $this->nimm($lohnOffen) : $arbeitszeitMin / 60 * $rate($b),
                'eur_pro_portion' => (float) $b['value'],
                'pct_mek' => $mek * ($b['value'] / 100),
                'pct_fek' => $fek * ($b['value'] / 100),
                'pct_hk' => $hk * ($b['value'] / 100),
                default => 0.0,
            };
            if ($b['type'] === 'pct_hk') {
                $hkgkTotal += $betrag;
            }
            $bloecke[] = ['key' => $b['key'], 'label' => $b['label'], 'type' => $b['type'], 'betrag' => round($betrag, 4)];
        }
        if (abs($nebenkosten) > 1e-9) {
            $bloecke[] = ['key' => 'nebenkosten', 'label' => 'Nebenkosten (Rezept)', 'type' => 'eur_pro_portion', 'betrag' => round($nebenkosten, 4)];
        }

        $hk2 = round($hk + $hkgkTotal, 4);   // Selbstkosten
        $marge = $this->settings->margePct($team, $outlet);

        return [
            'bloecke' => $bloecke,
            'hk2' => $hk2,
            'hk' => round($hk, 4),
            'mek' => round($mek, 4),
            'fek' => round($fek, 4),
            'marge_pct' => $marge,
            'vk_vorschlag' => round($hk2 * (1 + $marge / 100), 2),
        ];
    }

    /** Gibt den Restbetrag einmal heraus und setzt ihn auf 0 (fertiger Lohn nur am ersten Lohn-Block). */
    private function nimm(float &$rest): float
    {
        [$betrag, $rest] = [$rest, 0.0];

        return $betrag;
    }

    /** Kompatibilitäts-Helfer (M12): HK2 aus HK1 (+ optionale Nebenkosten), via Schema. */
    public function hk2(Team $team, float $hk1, float $nebenkosten = 0.0, ?FoodAlchemistOutlet $outlet = null): float
    {
        return $this->berechne($team, $hk1, 0.0, $nebenkosten, $outlet)['hk2'];
    }

    /**
     * Gericht-Kalkulation pro Portion (Block-Wasserfall + Vollkosten-Marge gegen VK netto).
     *
     * @return array{hk1_total: float, hk2_total: float, hk1_pro_portion: float, hk2_pro_portion: float,
     *               zuschlag_pct: float, nebenkosten: float, anzahl_portionen: int, sales_net: ?float,
     *               db_eur: ?float, db_pct: ?float, wareneinsatz_pct: ?float,
     *               bloecke: list<array>, marge_pct: float, vk_vorschlag: float, ek_vollstaendig: bool, vk_vorschlag_vorlaeufig: bool}
     */
    public function recipeHk(Team $team, FoodAlchemistRecipe $recipe, ?FoodAlchemistOutlet $outlet = null): array
    {
        $anzahl = $this->resolver->portionenJeAnsatz($recipe);   // 98 · 3.5 6a: Teiler an einer Stelle
        // Spec 82 Stufe 3b: EK aus Sicht des Teams (Besitzer = Rezept-Spalte, sonst Team-Cache; Fassung nie Master-EK).
        // Auflage 4: eine Teilsumme ist kein Preis → Wareneinsatz/DB entfallen, der VK-Vorschlag ist nur vorläufig.
        $kosten = app(\Platform\FoodAlchemist\Services\Rezept\KostenCacheService::class)->fuer($recipe, $team);
        $ekVoll = $kosten['vollstaendig'] && $kosten['ek_summe'] !== null;
        $hk1Total = (float) ($kosten['ek_summe'] ?? 0);
        $nebenTotal = (float) ($recipe->additional_costs_eur ?? 0);
        // Dominique 19.12.2026 (ersetzt Weg-B vom 12.10.): der Lohn des Gerichts fließt in die Herstellkosten — gerechnet wie im
        // Konzept bei einer Bezugsmenge ({@see self::LOHN_BEZUG_PORTIONEN}); der VK an der Darreichung bleibt unverändert.
        $lohn = $recipe->is_sales_recipe ? $this->gerichtLohn($team, $recipe, $outlet) : null;

        // Pro Portion rechnen (Wasserfall), dann auf Total skalieren.
        $r = $this->berechne($team, $hk1Total / $anzahl, 0.0, $nebenTotal / $anzahl, $outlet, $lohn['eur_je_portion'] ?? null);
        $hk1Pp = round($hk1Total / $anzahl, 4);
        $hk2Pp = $r['hk2'];
        // M2 / Spec 85 D-1: VK-Wahrheit liegt an der Standard-Darreichung — die Preisleiter liest sie (ein Ort).
        $vk = $this->resolver->vkNetto($recipe);
        if ($recipe->ist_fassung) {   // Spec 82 §12 C: Abo-Fassung — VK = Team-EK × Kalkulationsfaktor DES TEAMS
            $vk = app(\Platform\FoodAlchemist\Services\Rezept\TeamVkService::class)->fuer($recipe, $team, $outlet)['vk'];
        }

        // VK-Vorschlag auf Vollkosten (20.12.2026): dieselbe Zahl wie das Preis-Cockpit vor der Rundung — gerechnet an der
        // Standard-Darreichung (EK der Darreichung, Einweg separat, Klassenfaktor). Basissatz-Teams: wie bisher HK2 × (1 + Marge).
        $vkVorschlag = $r['vk_vorschlag'];
        $vkVollkosten = null;
        $dbVoll = null;
        $std = $recipe->is_sales_recipe ? app(\Platform\FoodAlchemist\Services\Rezept\DarreichungResolver::class)->standardFuer($recipe) : null;
        if ($std !== null) {
            // Gewinn nach Vollkosten (20.12.2026): wie am Gericht — vorher zog der DB hier auch den Service-Lohn ab, der ohne
            // „Service inklusive“ gar nicht im VK steckt (#347: −0,19 € statt +0,33 €).
            $voll = app(CatalogPricingService::class)->catalogPrice($team, $std, $outlet, null, 'vollkosten')['vollkosten'];
            $dbVoll = GewinnVollkosten::rechne($vk !== null ? (float) $vk : null, $voll, $this->settings->zielDbPct($team), $this->settings->dbRotUnterPct($team));
        }
        if ($std !== null && $this->settings->vkMethode($team) === 'vollkosten') {
            $cat = app(CatalogPricingService::class)->catalogPrice($team, $std, $outlet);
            if ($cat['vollkosten']['moeglich'] ?? false) {
                $vkVorschlag = round((float) $cat['calculated_sales_net_unrounded'], 2);
                $vkVollkosten = ['darreichung_id' => (int) $std->id, 'vor_rundung' => $cat['calculated_sales_net_unrounded'],
                    'gerundet' => $cat['calculated_sales_net'], 'formel' => VollkostenFormel::text($cat['vollkosten'], $cat['calculated_sales_net'])];
            }
        }

        return [
            'hk1_total' => round($hk1Total, 4),
            'hk2_total' => round($hk2Pp * $anzahl, 4),
            'hk1_pro_portion' => $hk1Pp,
            'hk2_pro_portion' => $hk2Pp,
            'zuschlag_pct' => $this->settings->hk2Zuschlag($team, $outlet),
            'nebenkosten' => round($nebenTotal, 4),
            'anzahl_portionen' => $anzahl,
            'sales_net' => $vk,
            // db_eur/db_pct: Gewinn nach Vollkosten, wenn berechenbar (Namen bleiben für bestehende Leser); Details in gewinn_vollkosten
            'db_eur' => ($dbVoll['moeglich'] ?? false) ? $dbVoll['gewinn_eur'] : ($ekVoll && $vk !== null ? round($vk - $hk2Pp, 2) : null),
            'db_pct' => ($dbVoll['moeglich'] ?? false) ? $dbVoll['gewinn_pct'] : ($ekVoll && $vk !== null && $vk > 0 ? round(($vk - $hk2Pp) / $vk * 100, 1) : null),
            'gewinn_vollkosten' => $dbVoll,
            'wareneinsatz_pct' => $ekVoll ? MargeService::wareneinsatzPct($hk1Pp, $vk) : null,
            'bloecke' => $r['bloecke'],
            'marge_pct' => $r['marge_pct'],
            'vk_vorschlag' => $vkVorschlag,
            'vk_vollkosten' => $vkVollkosten,
            'ek_vollstaendig' => $ekVoll,
            'vk_vorschlag_vorlaeufig' => ! $ekVoll,   // aus einer EK-Teilsumme gerechnet — nie als VK übernehmen
            'lohn' => $lohn,
        ];
    }

    /** Bezugsmenge für den Lohn je Portion am einzelnen Gericht (Rüstzeit und Durchgänge verteilen sich auf diese Menge). */
    public const LOHN_BEZUG_PORTIONEN = 100;

    /**
     * Lohn je Portion eines Gerichts bei {@see self::LOHN_BEZUG_PORTIONEN} Portionen — dieselbe Rechnung wie das Konzept
     * ({@see \Platform\FoodAlchemist\Services\Bestellung\OrderCostingService::lohnFuerGericht}), 10 min gecacht
     * (Detailansicht rendert oft). null bei Fehler — die Kalkulation fällt dann auf Lohn 0 zurück und sagt das nicht falsch an.
     *
     * @return array{portionen:int, eur_je_portion:float, minuten_je_portion:float, teile_je_portion:array<string,float>, warnungen:list<string>}|null
     */
    public function gerichtLohn(Team $team, FoodAlchemistRecipe $gericht, ?FoodAlchemistOutlet $outlet = null, ?int $presentationId = null): ?array
    {
        if (! $gericht->is_sales_recipe || ! $gericht->exists) {
            return null;
        }
        // Schlüssel mit Stand der Darreichungen (Testbericht 20.12.2026): neue Darreichungszeiten wirkten sonst erst nach 10 Minuten, und der
        // Preis, der beim Speichern neu rechnet, blieb auf dem alten Rückfall stehen.
        $darStand = \Illuminate\Support\Facades\DB::table('foodalchemist_recipe_presentations')->where('recipe_id', $gericht->id)->max('updated_at');
        $key = sprintf('fa:gericht-lohn:v3:%d:%d:%d:%d:%s:%s', $team->id, $gericht->id, $outlet?->id ?? 0, $presentationId ?? 0,
            optional($gericht->updated_at)->timestamp ?? 0, md5((string) $darStand));

        try {
            return \Illuminate\Support\Facades\Cache::remember($key, 600, fn () => app(\Platform\FoodAlchemist\Services\Bestellung\OrderCostingService::class)
                ->lohnFuerGericht($team, $gericht, self::LOHN_BEZUG_PORTIONEN, $outlet, $presentationId));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Spec Geräte/Ansatz §8 (E9): Produktionslohn bei EINEM Standardansatz — Lohnzeit ÷ 60 × Stundensatz × (1 + LNK),
     * je kg und je Portion. Nur Anzeige (RecipeModal, recipes.GET): recipeHk und der VK bleiben unverändert. Der echte
     * Lohn eines Auftrags kommt aus dem Produktionslauf ({@see \Platform\FoodAlchemist\Services\Produktion\ProductionTimeService::lauf}).
     * null = Gericht, Stück-Rezept oder kein Standardgerät/kein Ansatz.
     *
     * @return array{geraet:string, ansatz_kg:float, quelle:string, lohnzeit_min:float, lohn_eur:float, lohn_je_kg:float,
     *               lohn_je_portion:?float, stundensatz:float, lnk_pct:float, text:string}|null
     */
    public function standardLohn(Team $team, FoodAlchemistRecipe $recipe, ?FoodAlchemistOutlet $outlet = null): ?array
    {
        if ($recipe->is_sales_recipe || ($recipe->yield_pieces !== null && (float) $recipe->yield_pieces > 0 && ! ((float) ($recipe->yield_kg ?? 0) > 0))) {
            return null;
        }
        $std = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->standard($team, $recipe);
        if ($std === null || ! ((float) ($std['ansatz_kg'] ?? 0) > 0)) {
            return null;
        }
        $kg = (float) $std['ansatz_kg'];
        $zeit = app(\Platform\FoodAlchemist\Services\Produktion\ProductionTimeService::class)->calculate($team, $recipe, $kg, 'kg');
        $min = (float) $zeit['active_person_minutes'];
        $lnk = $this->settings->lohnnebenkostenPct($team, $outlet);
        // 19.12.2026: gleicher Grundsatz wie Vorschau und Kalkulation (Posten-Besetzung, sonst Team), dann je Rolle bewertet
        $lr = app(\Platform\FoodAlchemist\Services\Produktion\LohnRollenService::class);
        $grund = $lr->grundsatz($team, $recipe, null, $outlet);
        $satz = $grund['satz'];
        $bewertung = $lr->bewerten($team, $zeit['lohn_teile'] ?? [], $grund['posten'], $satz, 1 + $lnk / 100, $outlet,
            $grund['quelle'] === 'posten' ? 'posten_besetzung' : 'team');
        $eur = $bewertung['eur'];
        $jeKg = $eur / $kg;
        $anzahl = $this->resolver->portionenJeAnsatz($recipe);
        $yield = (float) ($recipe->yield_kg_manual ?? $recipe->yield_kg ?? 0);
        $jePortion = $anzahl > 0 && $yield > 0 ? $jeKg * $yield / $anzahl : null;
        $kgText = rtrim(rtrim(number_format($kg, 1, ',', ''), '0'), ',');

        return [
            'geraet' => (string) $std['variante'],
            'ansatz_kg' => round($kg, 2),
            'quelle' => (string) $std['quelle'],
            'lohnzeit_min' => round($min, 1),
            'lohn_eur' => round($eur, 2),
            'lohn_je_kg' => round($jeKg, 2),
            'lohn_je_portion' => $jePortion !== null ? round($jePortion, 3) : null,
            'stundensatz' => $satz,
            'lnk_pct' => $lnk,
            'stundensatz_quelle' => $grund['quelle'],
            'posten' => $grund['posten_name'],
            'aufsicht_min' => $bewertung['aufsicht_min'],
            'lohn_je_rolle' => $bewertung['lohn_je_rolle'],
            'text' => 'Produktionslohn bei Standardansatz ('.$std['variante'].', '.$kgText.' kg): '
                .number_format($jeKg, 2, ',', '.').' €/kg',
        ];
    }

    /**
     * Concept-Kalkulation pro Person: HK1 = Σ Wareneinsatz/Person (preisCockpit), Lohn
     * aus dem Arbeitszeit-Rollup/Person (M-K2), Vollkosten-Marge gegen den Concept-€/Person.
     *
     * @return array{hk1_pro_person: float, hk2_pro_person: float, vk_pro_person: float,
     *               db_eur: ?float, db_pct: ?float, bloecke: list<array>, marge_pct: float, vk_vorschlag: float}
     */
    public function conceptHk(Team $team, FoodAlchemistConcept $concept, ?FoodAlchemistOutlet $outlet = null): array
    {
        $cockpit = $this->concepts->preisCockpit($concept, null, $team);
        $hk1 = (float) $cockpit['ek_per_person'];
        $r = $this->berechne($team, $hk1, 0.0, 0.0, $outlet);
        $vk = (float) $cockpit['price_per_person'];

        return [
            'hk1_pro_person' => round($hk1, 4),
            'hk2_pro_person' => $r['hk2'],
            'vk_pro_person' => $vk,
            'vk_luecke' => (bool) ($cockpit['hat_vk_luecke'] ?? false),   // CQ 2.6: VK zählt nur bekannte Positionen → DB zu niedrig
            'db_eur' => $vk > 0 ? round($vk - $r['hk2'], 2) : null,
            'db_pct' => $vk > 0 ? round(($vk - $r['hk2']) / $vk * 100, 1) : null,
            'bloecke' => $r['bloecke'],
            'marge_pct' => $r['marge_pct'],
            'vk_vorschlag' => $r['vk_vorschlag'],
        ];
    }
}
