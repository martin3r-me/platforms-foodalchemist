<?php

namespace Platform\FoodAlchemist\Services\Preis;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;
use Platform\FoodAlchemist\Services\Produktion\BehaelterBedarfService;
use Platform\FoodAlchemist\Services\Rezept\DarreichungService;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * Preisvorschau zur Packzeit (Dominique 01.01.2027): was würde eine Packzeit an Lohn, Vollkosten und automatischem Preis der
 * Standard-Darreichung ändern? Liest nur. Gerechnet bei der Bezugsmenge des Gerichtslohns, mit dem Stundensatz des Teams.
 */
class PackzeitPreisVorschauService
{
    public function __construct(private CatalogPricingService $preise, private KalkulationService $kalkulation, private TeamSettingsService $settings,
        private BehaelterBedarfService $behaelter, private DarreichungService $darreichungen) {}

    /**
     * @param  list<int>|null  $nurIds
     * @return array{portionen:int, minuten_je_behaelter:float, sekunden_je_glas:float, geprueft:int, gesamt:int, preis_aendert_sich:int, zeilen:list<array<string,mixed>>}
     */
    public function vorschau(Team $team, float $minutenJeBehaelter, float $sekundenJeGlas, ?array $nurIds = null, int $limit = 25, int $offset = 0): array
    {
        if ($minutenJeBehaelter < 0 || $sekundenJeGlas < 0) {
            throw new \RuntimeException('Zeiten müssen ≥ 0 sein.');
        }
        $q = FoodAlchemistRecipe::visibleToTeam($team)->where('team_id', $team->id)->where('is_sales_recipe', true)
            ->when($nurIds !== null, fn ($q) => $q->whereIn('id', $nurIds))->orderBy('name')->orderBy('id');
        $gesamt = (clone $q)->count();
        $zeilen = $q->offset(max(0, $offset))->limit(max(1, $limit))->get()
            ->map(fn ($r) => $this->zeile($team, $r, $minutenJeBehaelter, $sekundenJeGlas))->values()->all();

        return [
            'portionen' => KalkulationService::LOHN_BEZUG_PORTIONEN,
            'minuten_je_behaelter' => $minutenJeBehaelter,
            'sekunden_je_glas' => $sekundenJeGlas,
            'geprueft' => count($zeilen),
            'gesamt' => $gesamt,
            'preis_aendert_sich' => count(array_filter($zeilen, fn ($z) => $z['preis_aendert_sich'] ?? false)),
            'zeilen' => $zeilen,
        ];
    }

    /** @return array<string,mixed> */
    private function zeile(Team $team, FoodAlchemistRecipe $gericht, float $minuten, float $sekunden): array
    {
        $kopf = ['id' => (int) $gericht->id, 'name' => (string) $gericht->name];
        $d = FoodAlchemistRecipeDarreichung::where('recipe_id', $gericht->id)->where('is_standard', true)->with('vessel')->first();
        if ($d === null) {
            return $kopf + ['hinweis' => 'Keine Standard-Darreichung.'];
        }
        $kopf += ['presentation_id' => (int) $d->id];
        if (collect($d->arbeitszeiten ?? [])->contains(fn ($z) => ($z['use_case'] ?? null) === 'packen')) {
            return $kopf + ['hinweis' => 'Packzeit ist schon gepflegt.'];
        }

        // Im Glas gefüllte Gerichte reisen im Glas, nicht im GN: dort je Einheit, sonst je Transportbehälter.
        $portionen = KalkulationService::LOHN_BEZUG_PORTIONEN;
        if ($d->vessel !== null && preg_match('/glas|gläs/u', mb_strtolower((string) $d->vessel->name)) === 1) {
            $basis = 'einheit';
            $menge = $portionen * (float) ($d->unit_count ?: 1);
            $min = $menge * $sekunden / 60;
        } else {
            $basis = 'transportbehaelter';
            $b = $this->behaelter->transportBehaelter($team, $gericht, $this->darreichungen->produktionsAnteil($gericht, $d, $portionen, $team)['ansaetze']);
            if ($b['nicht_berechenbar'] !== [] || $b['anzahl'] === 0) {
                return $kopf + ['basis' => $basis, 'hinweis' => $b['nicht_berechenbar'] !== []
                    ? 'Behälter fehlt oder ist nicht berechenbar: '.implode(', ', $b['nicht_berechenbar']).'.' : 'Keine Komponenten mit Behälter.'];
            }
            $menge = (float) $b['anzahl'];
            $min = $menge * $minuten;
        }
        $lohn = $min / 60 * $this->settings->stundensatz($team) * (1 + $this->settings->lohnnebenkostenPct($team) / 100) / $portionen;

        $heute = $this->preise->catalogPrice($team, $d);
        $v = $heute['vollkosten'];
        $aus = $kopf + ['basis' => $basis, 'menge' => $menge, 'packzeit_min' => round($min, 2), 'packlohn_je_portion' => round($lohn, 4),
            'preis_art' => $heute['price_mode'] === 'fixed' ? 'fest' : 'automatisch', 'preis_heute' => $heute['sales_net']];
        if (! ($v['moeglich'] ?? false)) {
            return $aus + ['preis_neu' => $heute['sales_net'], 'preis_aendert_sich' => false,
                'hinweis' => $v === null ? 'Preis rechnet nicht auf Vollkosten.' : 'Rückfall Basissatz: '.$v['grund'].'.'];
        }
        $hk2 = (float) $this->kalkulation->berechne($team, $v['ware'], 0.0, $v['nebenkosten'], null,
            $v['lohn_kueche'] + ($v['service_im_vk'] ? $v['lohn_service'] : 0.0) + $lohn)['hk2'];
        $roh = $hk2 * (1 + $v['marge_pct'] / 100) * $v['class_factor_pct'] / 100 + $v['einweg'] * (1 + $v['verpackung_zuschlag_pct'] / 100);
        $auto = $this->preise->rundePreis($roh, $heute['rounding']['decimals'], $heute['rounding']['mode']);
        $neu = $heute['price_mode'] === 'fixed' ? $heute['sales_net'] : $auto;

        return $aus + ['vollkosten_heute' => round((float) $v['hk2'], 4), 'vollkosten_neu' => round($hk2, 4), 'preis_neu' => $neu,
            'preis_aendert_sich' => $neu !== null && abs((float) $neu - (float) $heute['sales_net']) > 0.0001];
    }
}
