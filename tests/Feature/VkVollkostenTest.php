<?php

use Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;
use Platform\FoodAlchemist\Models\FoodAlchemistTeamSetting;
use Platform\FoodAlchemist\Services\Bestellung\OrderCostingService;
use Platform\FoodAlchemist\Services\Preis\CatalogPricingService;
use Platform\FoodAlchemist\Services\Preis\KalkulationService;
use Platform\FoodAlchemist\Services\Preis\VollkostenVorschauService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * VK-Vorschlag auf Vollkosten (Auftrag Dominique 20.12.2026): HK2 der Darreichung × (1 + Marge) × Klassenfaktor, Lohn vor Ort nur mit
 * Service inklusive, Rückfall Basissatz wenn Zeiten fehlen, hinter dem Team-Schalter vk_methode (Standard basissatz).
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->team = $this->rootTeam;
    $this->std = FoodAlchemistMarkupClass::create(['team_id' => $this->team->id, 'code' => 'STD', 'label' => 'Standard', 'class_factor_pct' => 100,
        'raw_markup_pct' => 300, 'vat_rate' => 7, 'formula_type' => 'aufschlag', 'rounding_mode' => 'next_090', 'rounding_decimals' => 2]);
    $this->res = FoodAlchemistMarkupClass::create(['team_id' => $this->team->id, 'code' => 'RES', 'label' => 'Restaurant', 'class_factor_pct' => 100,
        'service_inkludiert' => true, 'raw_markup_pct' => 300, 'vat_rate' => 7, 'formula_type' => 'aufschlag', 'rounding_mode' => 'next_090', 'rounding_decimals' => 2]);
    FoodAlchemistTeamSetting::updateOrCreate(['team_id' => $this->team->id], ['margin_pct' => 10, 'default_markup_class_id' => $this->std->id]);
    $this->gericht = $this->makeRecipe($this->team, 'HG: Linguine', ['status' => 'draft', 'is_sales_recipe' => true]);
    $this->lohn = ['portionen' => 100, 'eur_je_portion' => 1.30, 'minuten_je_portion' => 3.0,
        'teile_je_portion' => ['produktion' => 0.80, 'anrichten' => 0.26, 'service' => 0.24], 'warnungen' => [], 'ohne_zeit' => []];
    $this->mock(OrderCostingService::class, fn ($m) => $m->shouldReceive('lohnFuerGericht')->andReturnUsing(fn () => $this->lohn));
    $this->dar = function (?int $klasse = null) {
        $d = new FoodAlchemistRecipeDarreichung(['team_id' => $this->team->id, 'recipe_id' => $this->gericht->id, 'ek_portion' => 0.96, 'price_mode' => 'auto', 'markup_class_id' => $klasse]);
        $d->setRelation('recipe', $this->gericht);

        return $d;
    };
    $this->umschalten = fn (string $m) => FoodAlchemistTeamSetting::where('team_id', $this->team->id)->update(['vk_methode' => $m]);
});

it('Standard bleibt Basissatz: ohne Umschalten keine Vollkosten im Preis', function () {
    $p = app(CatalogPricingService::class)->catalogPrice($this->team, ($this->dar)());

    expect($p['vk_methode'])->toBe('basissatz')->and($p['vollkosten'])->toBeNull()->and($p['base_source'])->not->toBe('vollkosten');
});

it('Vollkosten: HK2 mit Küchen-Lohn × 1,10 × Standard 100 %, Service separat, gerundet auf ,90', function () {
    ($this->umschalten)('vollkosten');
    $p = app(CatalogPricingService::class)->catalogPrice($this->team, ($this->dar)());
    $hk2 = app(KalkulationService::class)->berechne($this->team, 0.96, 0.0, 0.0, null, 0.80 + 0.26)['hk2'];

    expect($p['base_source'])->toBe('vollkosten')
        ->and($p['calculated_sales_net_unrounded'])->toEqualWithDelta($hk2 * 1.10, 0.0001)
        ->and($p['vollkosten']['service_hinweis'])->toBe('Service separat')
        ->and(fmod(round($p['calculated_sales_net'] * 100), 100))->toBe(90.0)
        ->and($p['calculated_sales_net'])->toBeGreaterThanOrEqual($p['calculated_sales_net_unrounded']);
});

it('Restaurant (Service inklusive): Lohn vor Ort im VK', function () {
    ($this->umschalten)('vollkosten');
    $ohne = app(CatalogPricingService::class)->catalogPrice($this->team, ($this->dar)($this->std->id));
    $mit = app(CatalogPricingService::class)->catalogPrice($this->team, ($this->dar)($this->res->id));
    $hk2 = app(KalkulationService::class)->berechne($this->team, 0.96, 0.0, 0.0, null, 0.80 + 0.26 + 0.24)['hk2'];

    expect($mit['calculated_sales_net_unrounded'])->toEqualWithDelta($hk2 * 1.10, 0.0001)
        ->and($mit['calculated_sales_net_unrounded'])->toBeGreaterThan($ohne['calculated_sales_net_unrounded'])
        ->and($mit['vollkosten']['service_hinweis'])->toBe('Service inklusive');
});

it('Klassenfaktor wirkt auf die Vollkosten (Premium 115 %)', function () {
    ($this->umschalten)('vollkosten');
    $pre = FoodAlchemistMarkupClass::create(['team_id' => $this->team->id, 'code' => 'PRE', 'label' => 'Premium', 'class_factor_pct' => 115,
        'raw_markup_pct' => 300, 'vat_rate' => 7, 'formula_type' => 'aufschlag']);
    $std = app(CatalogPricingService::class)->catalogPrice($this->team, ($this->dar)($this->std->id));
    $p = app(CatalogPricingService::class)->catalogPrice($this->team, ($this->dar)($pre->id));

    expect($p['calculated_sales_net_unrounded'])->toEqualWithDelta($std['calculated_sales_net_unrounded'] * 1.15, 0.0001);
});

it('Rückfall: Basisrezept ohne Zeiten → Basissatz-Weg mit Hinweis', function () {
    ($this->umschalten)('vollkosten');
    $this->lohn['ohne_zeit'] = ['Sauce: Tomate'];
    $basis = app(CatalogPricingService::class)->catalogPrice($this->team, ($this->dar)(), null, null, 'basissatz');
    $p = app(CatalogPricingService::class)->catalogPrice($this->team, ($this->dar)());

    expect($p['base_source'])->not->toBe('vollkosten')
        ->and($p['calculated_sales_net'])->toBe($basis['calculated_sales_net'])
        ->and(implode(' ', $p['warnings']))->toContain('Rückfall Basissatz, Zeiten fehlen: Basisrezept Sauce: Tomate ohne Schrittzeiten');
});

it('kalkulation.GET und Cockpit: gleicher Wert vor der Rundung (Standard-Darreichung)', function () {
    ($this->umschalten)('vollkosten');
    $std = app(\Platform\FoodAlchemist\Services\Rezept\DarreichungService::class)->ensureStandard($this->team, (int) $this->gericht->id, 'test');
    $std->forceFill(['ek_portion' => 0.96, 'price_mode' => 'auto'])->save();
    $kalk = app(KalkulationService::class)->recipeHk($this->team, $this->gericht->fresh());
    $cat = app(CatalogPricingService::class)->catalogPrice($this->team, $std->fresh());

    expect($kalk['vk_vorschlag'])->toBe(round($cat['calculated_sales_net_unrounded'], 2))
        ->and($kalk['vk_vollkosten']['formel'])->toContain('Vollkosten')->toContain('Service separat');
});

it('Vorschau ist nur lesend und zählt die Änderung', function () {
    $std = app(\Platform\FoodAlchemist\Services\Rezept\DarreichungService::class)->ensureStandard($this->team, (int) $this->gericht->id, 'test');
    $std->forceFill(['ek_portion' => 0.96, 'price_mode' => 'auto', 'sales_net' => 2.90])->save();
    $v = app(VollkostenVorschauService::class)->vorschau($this->team, [(int) $this->gericht->id]);

    expect($v['methode_aktuell'])->toBe('basissatz')
        ->and($v['zaehler']['geprueft'])->toBe(1)
        ->and($v['alle'][0]['alt'])->toBe(2.90)
        ->and($v['alle'][0]['weg'])->toBe('vollkosten')
        ->and((float) $std->fresh()->sales_net)->toBe(2.90);
});

it('Rückfall-Grund nennt, welche Zeiten fehlen: Darreichung oder Basisrezept', function () {
    expect(\Platform\FoodAlchemist\Services\Preis\VollkostenVkService::zeitenFehlen(['[HG] Sellerie'], '[HG] Sellerie', 'Station'))
        ->toBe('Zeiten fehlen: Darreichung „Station“ ohne Anrichte-, Abfüll- oder Regenerierzeit')
        ->and(\Platform\FoodAlchemist\Services\Preis\VollkostenVkService::zeitenFehlen(['[HG] X', 'Sauce', 'Fond'], '[HG] X', 'Buffet'))
        ->toBe('Zeiten fehlen: Darreichung „Buffet“ ohne Anrichte-, Abfüll- oder Regenerierzeit; Basisrezepte Sauce, Fond ohne Schrittzeiten');
});

it('Vorschau: Rückfall-Formel mit Präfix, Klasse aus Team-Standard sichtbar', function () {
    ($this->umschalten)('vollkosten');
    $this->lohn['ohne_zeit'] = ['Sauce: Tomate'];
    $std = app(\Platform\FoodAlchemist\Services\Rezept\DarreichungService::class)->ensureStandard($this->team, (int) $this->gericht->id, 'test');
    $std->forceFill(['ek_portion' => 0.96, 'price_mode' => 'auto', 'markup_class_id' => null])->save();
    $v = app(VollkostenVorschauService::class)->vorschau($this->team, [(int) $this->gericht->id]);
    $z = $v['alle'][0];

    expect($z['weg'])->toBe('rueckfall_basissatz')
        ->and($z['formel'])->toStartWith('Rückfall Basissatz, Zeiten fehlen: Basisrezept Sauce: Tomate')
        ->and($v['rueckfall_gruende'])->toHaveKey('Zeiten fehlen');
    expect($z['klasse'])->toBe('STD')->and($z['klasse_quelle'])->not->toBeNull();
});

it('Preisprotokoll zeigt standardmäßig nur wirksame VK-Änderungen', function () {
    $std = app(\Platform\FoodAlchemist\Services\Rezept\DarreichungService::class)->ensureStandard($this->team, (int) $this->gericht->id, 'test');
    $basis = ['team_id' => $this->team->id, 'entity_type' => 'presentation', 'entity_id' => $std->id, 'price_mode' => 'fixed', 'source' => 'test'];
    \Platform\FoodAlchemist\Models\FoodAlchemistPriceChangeAudit::create($basis + ['old_calculated_net' => 4.1, 'new_calculated_net' => 3.9, 'old_effective_net' => 4.5, 'new_effective_net' => 4.5]);
    \Platform\FoodAlchemist\Models\FoodAlchemistPriceChangeAudit::create($basis + ['price_mode' => 'auto', 'old_calculated_net' => 4.9, 'new_calculated_net' => 3.9, 'old_effective_net' => 4.9, 'new_effective_net' => 3.9]);
    $svc = app(VollkostenVorschauService::class);

    expect($svc->aenderungen($this->team, null, null, null)['anzahl'])->toBe(1)
        ->and($svc->aenderungen($this->team, null, null, null)['zeilen'][0]['neu'])->toBe(3.9)
        ->and($svc->aenderungen($this->team, null, null, null, 200, false)['anzahl'])->toBe(2);
});

it('DB auf Vollkosten: VK minus Vollkosten, Ampel aus Ziel-DB und Mindestmarge', function () {
    $voll = ['moeglich' => true, 'hk2' => 2.57, 'einweg' => 0.0];
    $gruen = \Platform\FoodAlchemist\Services\Preis\DbVollkosten::rechne(2.90, $voll, 10.0, 0.0);
    expect($gruen['db_eur'])->toBe(0.33)->and($gruen['db_pct'])->toBe(11.4)->and($gruen['ampel'])->toBe('gruen')
        ->and(\Platform\FoodAlchemist\Services\Preis\DbVollkosten::rechne(2.70, $voll, 10.0, 0.0)['ampel'])->toBe('gelb')
        ->and(\Platform\FoodAlchemist\Services\Preis\DbVollkosten::rechne(2.50, $voll, 10.0, 0.0)['ampel'])->toBe('rot')
        ->and(\Platform\FoodAlchemist\Services\Preis\DbVollkosten::rechne(2.90, ['moeglich' => false, 'grund' => 'Zeiten fehlen: X'], 10.0, 0.0))
        ->toMatchArray(['moeglich' => false, 'db_eur' => null, 'text' => 'DB offen: Zeiten fehlen: X']);
});

it('Ziel-DB folgt ohne Einstellung der Marge, Rot-Grenze 0; beides einstellbar', function () {
    $ts = app(\Platform\FoodAlchemist\Services\TeamSettingsService::class);
    expect($ts->zielDbPct($this->team))->toBe(10.0)->and($ts->dbRotUnterPct($this->team))->toBe(0.0);
    FoodAlchemistTeamSetting::where('team_id', $this->team->id)->update(['ziel_db_pct' => 15, 'min_margin_pct' => 5]);
    $ts2 = new \Platform\FoodAlchemist\Services\TeamSettingsService();
    expect($ts2->zielDbPct($this->team->fresh()))->toBe(15.0)->and($ts2->dbRotUnterPct($this->team->fresh()))->toBe(5.0);
});

it('Cockpit und kalkulation.GET liefern denselben DB auf Vollkosten', function () {
    ($this->umschalten)('vollkosten');
    $std = app(\Platform\FoodAlchemist\Services\Rezept\DarreichungService::class)->ensureStandard($this->team, (int) $this->gericht->id, 'test');
    $std->forceFill(['ek_portion' => 0.96, 'price_mode' => 'fixed', 'sales_net' => 2.90])->save();
    $cockpit = app(\Platform\FoodAlchemist\Services\Rezept\SalesRecipeService::class)->cockpit($this->gericht->fresh(), $this->team);
    $kalk = app(KalkulationService::class)->recipeHk($this->team, $this->gericht->fresh());

    expect($cockpit['db']['moeglich'])->toBeTrue()
        ->and($kalk['db_vollkosten']['db_eur'])->toBe($cockpit['db']['db_eur'])
        ->and($kalk['db_eur'])->toBe($cockpit['db']['db_eur']);
});
