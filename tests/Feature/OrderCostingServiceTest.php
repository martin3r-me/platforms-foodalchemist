<?php

use Platform\FoodAlchemist\Models\FoodAlchemistPrice;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistOutlet;
use Platform\FoodAlchemist\Models\FoodAlchemistServierform;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplier;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItem;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItemStructure;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabEinheit;
use Platform\FoodAlchemist\Services\Concepter\ConceptService;
use Platform\FoodAlchemist\Services\Rezept\DarreichungService;
use Platform\FoodAlchemist\Services\Bestellung\OrderCostingService;
use Platform\FoodAlchemist\Services\Plattform\OutletSettingsService;
use Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService;
use Platform\FoodAlchemist\Services\TeamSettingsService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

beforeEach(function () {
    $this->seedTeamHierarchy();
    app(TeamSettingsService::class)->update($this->rootTeam, [
        'target_food_cost_pct' => 30,
        'stundensatz_eur' => 60,
        'margin_pct' => 15,
        'default_batch_max_kg' => 20,
    ]);

    $g = FoodAlchemistVocabEinheit::create([
        'team_id' => $this->rootTeam->id, 'slug' => 'g', 'display_de' => 'Gramm',
        'dimension' => 'mass', 'default_in_g' => 1,
    ]);
    $portion = FoodAlchemistVocabEinheit::create([
        'team_id' => $this->rootTeam->id, 'slug' => 'portion', 'display_de' => 'Portion',
        'dimension' => 'count',
    ]);
    $supplier = FoodAlchemistSupplier::create(['team_id' => $this->rootTeam->id, 'name' => 'Testlieferant']);
    $gp = $this->makeGp($this->rootTeam, 'Kartoffel');
    $item = FoodAlchemistSupplierItem::create([
        'team_id' => $this->rootTeam->id, 'supplier_id' => $supplier->id,
        'designation' => 'Kartoffel 1 kg', 'article_number' => 'K-1', 'qty' => 1, 'unit_code' => 'kg',
    ]);
    FoodAlchemistSupplierItemStructure::create([
        'team_id' => $this->rootTeam->id, 'supplier_item_id' => $item->id, 'gp_id' => $gp->id,
    ]);
    FoodAlchemistPrice::create([
        'team_id' => $this->rootTeam->id, 'supplier_item_id' => $item->id, 'price' => 2, 'status' => '0',
    ]);
    $gp->update(['lead_la_supplier_item_id' => $item->id]);

    $this->recipe = FoodAlchemistRecipe::create([
        'team_id' => $this->rootTeam->id, 'recipe_key' => 'order-cost-v2', 'name' => 'Kartoffelgericht',
        'status' => 'approved', 'is_sales_recipe' => true, 'sales_unit_count' => 10,
        'setup_time_min' => 30, 'work_time_min' => 60,
        'variable_work_time_min' => 1, 'variable_work_time_basis' => 'kg',
    ]);
    $this->recipe->ingredients()->create([
        'team_id' => $this->rootTeam->id, 'position' => 0, 'gp_id' => $gp->id,
        'raw_text' => 'Kartoffel', 'quantity' => 1000, 'unit_vocab_id' => $g->id,
    ]);
    app(RecipeRecomputeService::class)->recomputePipeline($this->recipe->id);

    $form = FoodAlchemistServierform::create([
        'team_id' => $this->rootTeam->id, 'code' => 'portion', 'label' => 'Portion',
    ]);
    $presentation = app(DarreichungService::class)->anlegen($this->rootTeam, $this->recipe->id, $form->id, [
        'unit_count' => 1, 'price_mode' => 'auto',
    ]);
    $presentation = $this->grammaturAltbestand($presentation, 100, 1);   // Plan 98 B: Grammatur als Altbestand-Fixture (freie Grammatur ist über den Service gesperrt)
    app(DarreichungService::class)->recomputePreise($presentation);

    $concepts = app(ConceptService::class);
    $this->concept = $concepts->create($this->rootTeam, ['name' => 'Menü']);
    $slot = $concepts->addSlot($this->rootTeam, $this->concept->id, ['role' => 'Hauptgang']);
    $slot = $concepts->fillSlot($this->rootTeam, $slot->id, ['recipe_id' => $this->recipe->id]);
    $slot->update(['quantity' => 1, 'unit_vocab_id' => $portion->id]);
    $concepts->recomputeCache($this->concept->refresh());
});

it('CQ 2.6: Cockpit — Gericht ohne VK ist eine Lücke (Zeile offen, hat_vk_luecke), Summe zählt nur bekannte Preise', function () {
    $concepts = app(ConceptService::class);
    $mitVk = $concepts->preisCockpit($this->concept->refresh());
    expect($mitVk['hat_vk_luecke'])->toBeFalse()->and($mitVk['price_per_person'])->toBeGreaterThan(0);

    $ohneVk = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'ohne-vk', 'name' => 'Ohne VK',
        'status' => 'approved', 'is_sales_recipe' => true, 'sales_unit_count' => 1]);
    $slot = $concepts->fillSlot($this->rootTeam, $concepts->addSlot($this->rootTeam, $this->concept->id, ['role' => 'Dessert'])->id, ['recipe_id' => $ohneVk->id]);
    $c = $concepts->preisCockpit($this->concept->refresh());
    $zeile = collect($c['zeilen'])->firstWhere('slot_id', $slot->id);

    expect($zeile['price'])->toBeNull()
        ->and($zeile['vk_fehlt'])->toBeTrue()
        ->and($c['hat_vk_luecke'])->toBeTrue()
        ->and($c['summe_pro_person'])->toBe($mitVk['summe_pro_person'])
        ->and(app(\Platform\FoodAlchemist\Services\Preis\KalkulationService::class)->conceptHk($this->rootTeam, $this->concept->refresh())['vk_luecke'])->toBeTrue();
});

it('kalkuliert Vor-Ort-Arbeit mit dem Team-Satz als eigenen Serviceblock ohne Küchenlast', function () {
    app(TeamSettingsService::class)->update($this->rootTeam, ['labor_overhead_pct' => 20]);
    $dar = $this->recipe->standardPresentation()->firstOrFail();
    app(DarreichungService::class)->aktualisieren($this->rootTeam, $dar->id, ['arbeitszeiten' => [
        ['use_case' => 'anrichten_teller', 'basis' => 'portion', 'ort' => 'vor_ort', 'wert' => 30],
    ]]);
    $r = app(OrderCostingService::class)->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    expect($r['service_person_minutes'])->toBe(50.0)
        ->and($r['kitchen_person_minutes'])->toBe(0.0)
        ->and($r['active_person_minutes'])->toBe(50.0)
        ->and($r['service_labor_cost'])->toBe(60.0)
        ->and($r['fek'])->toBe(60.0)
        ->and($r['station_load'])->toBe([])
        ->and($r['complete'])->toBeTrue()
        ->and(collect($r['cost_breakdown'])->firstWhere('key', 'fek_service')['amount'])->toBe(60.0);
});

it('Preisklasse je Gericht: ohne service_inkludiert Service separat, mit RES am Gericht wie bisher × Klassenfaktor', function () {
    app(TeamSettingsService::class)->update($this->rootTeam, ['labor_overhead_pct' => 20]);
    $dar = $this->recipe->standardPresentation()->firstOrFail();
    app(DarreichungService::class)->aktualisieren($this->rootTeam, $dar->id, ['arbeitszeiten' => [
        ['use_case' => 'anrichten_teller', 'basis' => 'portion', 'ort' => 'vor_ort', 'wert' => 30],
    ]]);
    $mk = fn (string $code, float $faktor, bool $service) => \Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass::create([
        'team_id' => $this->rootTeam->id, 'code' => $code, 'label' => $code, 'class_factor_pct' => $faktor, 'service_inkludiert' => $service,
        'raw_markup_pct' => 300, 'vat_rate' => 7, 'formula_type' => 'aufschlag', 'rounding_mode' => 'next_090', 'rounding_decimals' => 2]);
    $std = $mk('STD', 100, false);
    $res = $mk('RES', 110, true);
    $svc = app(OrderCostingService::class);
    $heute = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);   // keine Klasse → Service im Preis, Faktor 100

    // Gericht ohne Klasse → Team-Standard STD
    app(TeamSettingsService::class)->update($this->rootTeam, ['default_markup_class_id' => $std->id]);
    $s = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100, null, 4);
    expect($s['gerichte'])->toHaveCount(1)
        ->and($s['gerichte'][0]['klasse']['code'])->toBe('STD')->and($s['gerichte'][0]['klasse']['quelle'])->toBe('team_standard')
        ->and($s['gerichte'][0]['portionen'])->toBe(100)
        ->and($s['gerichte'][0]['anteil_pct'])->toBe(100.0)
        ->and($s['service_im_preis'])->toBeFalse()
        ->and($s['fek'])->toBe(0.0)
        ->and($s['service_separat']['eur'])->toBe(60.0)
        ->and($s['service_separat']['minuten'])->toBe(50.0)
        ->and($s['service_separat']['personenstunden'])->toBe(0.83)
        ->and($s['service_separat']['personen'])->toBe(1)
        ->and(round($heute['hk2'] - $s['hk2'], 2))->toBe($s['service_separat']['vollkosten_eur'])
        ->and($s['target_price'])->toBe(round($s['hk2'] * 1.15, 2))
        ->and($s['summe_gericht_vk'])->toBe($s['gerichte'][0]['vk_eur'])
        ->and(collect($s['cost_breakdown'])->firstWhere('key', 'fek_service'))->toBeNull()
        ->and(collect($s['cost_breakdown'])->firstWhere('key', 'service_separat')['stage'])->toBe('separat');

    // Klasse am Gericht (Darreichung) RES: Service im Preis wie heute, Zielpreis × 110 %
    $dar->forceFill(['markup_class_id' => $res->id])->save();
    $r = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    expect($r['gerichte'][0]['klasse']['quelle'])->toBe('darreichung')->and($r['service_im_preis'])->toBeTrue()
        ->and($r['service_separat'])->toBeNull()
        ->and($r['hk2'])->toBe($heute['hk2'])->and($r['fek'])->toBe($heute['fek'])
        ->and($r['target_price'])->toBe(round($heute['hk2'] * 1.15 * 1.10, 2));
});

it('Preisklasse je Gericht gemischt: PRE hebt nur den Anteil seines Gerichts, RES nimmt nur seinen Service in den Preis', function () {
    app(TeamSettingsService::class)->update($this->rootTeam, ['labor_overhead_pct' => 20]);
    $mk = fn (string $code, float $faktor, bool $service) => \Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass::create([
        'team_id' => $this->rootTeam->id, 'code' => $code, 'label' => $code, 'class_factor_pct' => $faktor, 'service_inkludiert' => $service,
        'raw_markup_pct' => 300, 'vat_rate' => 7, 'formula_type' => 'aufschlag', 'rounding_mode' => 'next_090', 'rounding_decimals' => 2]);
    $std = $mk('STD', 100, false);
    $pre = $mk('PRE', 115, false);
    $res = $mk('RES', 100, true);
    app(TeamSettingsService::class)->update($this->rootTeam, ['default_markup_class_id' => $std->id]);

    // zweites Gericht wie das erste
    $zwei = $this->recipe->replicate(['ek_per_kg_eur', 'uuid'])->fill(['recipe_key' => 'order-cost-v2-b', 'name' => 'Kartoffelgericht B']);
    $zwei->save();
    foreach ($this->recipe->ingredients as $z) {
        $zwei->ingredients()->create(\Illuminate\Support\Arr::except($z->getAttributes(), ['id', 'recipe_id', 'uuid', 'created_at', 'updated_at']));
    }
    app(RecipeRecomputeService::class)->recomputePipeline($zwei->id);
    $dar1 = $this->recipe->standardPresentation()->firstOrFail();
    $dar2 = $dar1->replicate(['uuid']);
    $dar2->recipe_id = $zwei->id;
    $dar2->save();
    app(DarreichungService::class)->recomputePreise($dar2);
    foreach ([$dar1, $dar2] as $d) {
        app(DarreichungService::class)->aktualisieren($this->rootTeam, $d->id, ['arbeitszeiten' => [
            ['use_case' => 'anrichten_teller', 'basis' => 'portion', 'ort' => 'vor_ort', 'wert' => 30],
        ]]);
    }
    $concepts = app(ConceptService::class);
    $slot = $concepts->fillSlot($this->rootTeam, $concepts->addSlot($this->rootTeam, $this->concept->id, ['role' => 'Beilage'])->id, ['recipe_id' => $zwei->id]);
    $slot->update(['quantity' => 1, 'unit_vocab_id' => $this->concept->slots()->first()->unit_vocab_id]);
    $svc = app(OrderCostingService::class);

    $basis = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    $g = fn ($r, $id) => collect($r['gerichte'])->firstWhere('recipe_id', $id);
    expect($basis['gerichte'])->toHaveCount(2)
        ->and($basis['service_separat']['eur'])->toBe(120.0)
        ->and(round($g($basis, $this->recipe->id)['zielpreis'] + $g($basis, $zwei->id)['zielpreis'], 2))->toEqualWithDelta($basis['target_price'], 0.02);

    // Gericht B auf PRE: nur sein Anteil × 1,15
    $dar2->forceFill(['markup_class_id' => $pre->id])->save();
    $p = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    expect($g($p, $this->recipe->id)['zielpreis'])->toBe($g($basis, $this->recipe->id)['zielpreis'])
        ->and($g($p, $zwei->id)['zielpreis'])->toEqualWithDelta(round($g($basis, $zwei->id)['zielpreis'] * 1.15, 2), 0.02)
        ->and($p['hk2'])->toBe($basis['hk2']);

    // Gericht B auf RES: nur sein Service wandert in den Preis, der von A bleibt separat
    $dar2->forceFill(['markup_class_id' => $res->id])->save();
    $r = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    expect($r['service_separat']['eur'])->toBe(60.0)
        ->and($r['service_teilweise_im_preis'])->toBeTrue()
        ->and(collect($r['cost_breakdown'])->firstWhere('key', 'fek_service')['amount'])->toBe(60.0)
        ->and(round($r['hk2'] - $basis['hk2'], 2))->toEqualWithDelta($basis['service_separat']['vollkosten_eur'] - $r['service_separat']['vollkosten_eur'], 0.01)
        ->and($g($r, $this->recipe->id)['service_im_preis'])->toBeFalse()
        ->and($g($r, $zwei->id)['service_im_preis'])->toBeTrue();
});

it('Konzept hat keine eigene Preisklasse mehr: markup_class_id wird nicht geschrieben', function () {
    app(ConceptService::class)->update($this->rootTeam, $this->concept->id, ['markup_class_id' => 999999, 'name' => 'Menü neu']);
    expect($this->concept->refresh()->markup_class_id)->toBeNull()->and($this->concept->name)->toBe('Menü neu');
});

it('schätzt fehlende Ausgabeplatten über den Team-Standard und sagt es (vorher: unvollständig)', function () {
    $dar = $this->recipe->standardPresentation()->firstOrFail();
    app(DarreichungService::class)->aktualisieren($this->rootTeam, $dar->id, ['arbeitszeiten' => [
        ['use_case' => 'anrichten_teller', 'basis' => 'portion', 'ort' => 'vor_ort', 'wert' => 30],
        ['use_case' => 'portionieren_platte', 'basis' => 'behaelter', 'ort' => 'kueche', 'wert' => 2],
    ]]);
    $r = app(OrderCostingService::class)->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    expect($r['active_person_minutes'])->toBeGreaterThan(0)->and($r['complete'])->toBeTrue()
        ->and(implode(' ', $r['warnings']))->toContain('Portionen je Platte');
});

it('hält den Katalogpreis pax-unabhängig und skaliert den realen Auftrags-HK2', function () {
    $service = app(OrderCostingService::class);

    $small = $service->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    $large = $service->costConcept($this->rootTeam, $this->concept->refresh(), 5000);

    expect($small['catalog_price_per_person'])->toBe($large['catalog_price_per_person'])
        ->and($small['catalog_price_total'])->toBe(round($small['catalog_price_per_person'] * 100, 2))
        ->and($large['catalog_price_total'])->toBe(round($large['catalog_price_per_person'] * 5000, 2))
        ->and($large['active_person_minutes'])->toBeGreaterThan($small['active_person_minutes'])
        ->and($large['hk2'])->toBeGreaterThan($small['hk2'])
        ->and($small['target_price'])->toBeGreaterThanOrEqual($small['minimum_price'])
        ->and($large['target_price'])->toBeGreaterThanOrEqual($large['minimum_price'])
        ->and(collect($small['cost_breakdown'])->pluck('key')->all())->toContain('mek', 'fek', 'hk', 'hk2')
        ->and(collect($small['cost_breakdown'])->firstWhere('key', 'hk2')['amount'])->toBe($small['hk2']);
});

it('weist Batchzeit nach physischer Grenze aus — ohne Rüstzeit am Gericht', function () {
    $service = app(OrderCostingService::class);

    $small = $service->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    $large = $service->costConcept($this->rootTeam, $this->concept->refresh(), 5000);

    // Das Rezept dieser Fixture ist ein VERKAUFSGERICHT und trägt `setup_time_min = 30`
    // aus der Zeit, als das Feld dort noch angezeigt wurde. Seit dem Entscheid vom
    // 2026-09-04 (Regelwerk Verkaufsgerichte §3.4a) ist Rüstzeit eine Herstellungs-Größe
    // und gilt nur am Basisrezept — sonst rechneten Alt-Werte still weiter, die die
    // Oberfläche nicht mehr zeigt. Die 30 Minuten fallen hier also bewusst weg.
    //
    // Spec 83 B3j (Entscheid Dominique 14.10.2026): work_time_min am Gericht zählt nicht mehr (vorher je 20-kg-Topf-Deckel,
    // 5.000 Pax: 25 × 60 + 500 = 2.000). Es bleibt die gepflegte Zeit pro Menge (1 min/kg).
    // 100 Pax = 10 kg: 10 variabel.
    expect($small['active_person_minutes'])->toBe(10.0)
        // 5.000 Pax = 500 kg: 500 variabel.
        ->and($large['active_person_minutes'])->toBe(500.0);
});

it('weist den Fertigungslohn aus und markiert fehlende Produktionszeiten als unvollständig', function () {
    $service = app(OrderCostingService::class);

    $result = $service->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    expect($result['fek'])->toBeGreaterThan(0)
        ->and($result['complete'])->toBeTrue();

    $this->recipe->update([
        'setup_time_min' => 0,
        'work_time_min' => 0,
        'variable_work_time_min' => 0,
    ]);
    // Spec 83 B3: ohne gepflegte Zeit leitet das Gericht seine Anrichte-Zeit aus den Teller-Komponenten ab
    // (1 Komponente × 5 s × 100 Portionen = 8,3 min) — das ist eine Zeit, kein „fehlt“.
    $abgeleitet = $service->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    expect($abgeleitet['active_person_minutes'])->toBe(8.33)->and($abgeleitet['fek'])->toBeGreaterThan(0);

    // Fehlt wirklich, wenn auch keine Komponente zählt (hier: einzige Zutat optional)
    $this->recipe->ingredients()->update(['is_optional' => true]);
    $withoutTime = $service->costConcept($this->rootTeam, $this->concept->refresh(), 100);

    expect($withoutTime['fek'])->toBe(0.0)
        ->and($withoutTime['complete'])->toBeFalse()
        ->and(implode(' ', $withoutTime['warnings']))->toContain('Produktionszeit fehlt');
});

it('löst eingebettete Paket-Concepts in den Auftragsbedarf auf', function () {
    $concepts = app(ConceptService::class);
    $package = $concepts->createPaket($this->rootTeam, ['name' => 'Kartoffel-Paket']);
    $packageSlot = $concepts->addSlot($this->rootTeam, $package->id, ['role' => 'Hauptgang']);
    $concepts->fillSlot($this->rootTeam, $packageSlot->id, [
        'recipe_id' => $this->recipe->id,
        'quantity' => 1,
    ]);
    $packageSlot->update(['unit_vocab_id' => FoodAlchemistVocabEinheit::where('slug', 'portion')->value('id')]);
    $concepts->recomputeCache($package->refresh());

    $concept = $concepts->create($this->rootTeam, ['name' => 'Menü mit Paket']);
    $slot = $concepts->addSlot($this->rootTeam, $concept->id, ['role' => 'Paket']);
    $concepts->fillSlot($this->rootTeam, $slot->id, ['embedded_concept_id' => $package->id]);
    $concepts->recomputeCache($concept->refresh());

    $result = app(OrderCostingService::class)->costConcept($this->rootTeam, $concept->refresh(), 100);

    expect($result['requirements'])->not->toBeEmpty()
        ->and($result['exploded_mek'])->toBe(20.0)
        ->and($result['mek'])->toBeGreaterThanOrEqual($result['catalog_mek_total'])
        ->and($result['hk2'])->toBeGreaterThanOrEqual($result['mek'])
        ->and($result['complete'])->toBeTrue();
});

it('Ebene 2: die Kostenseite folgt dem Betrieb — EK + Zeit bleiben, Rate/Marge ziehen den HK2/Target', function () {
    $service = app(OrderCostingService::class);
    // Betrieb Nord: doppelter Stundensatz (120 statt 60) + höhere Marge (40 statt 15).
    $betrieb = FoodAlchemistOutlet::create(['team_id' => $this->rootTeam->id, 'name' => 'Betrieb Nord']);
    app(OutletSettingsService::class)->update($this->rootTeam, $betrieb, ['stundensatz_eur' => 120, 'margin_pct' => 40]);

    $ohne = $service->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    $mit = $service->costConcept($this->rootTeam, $this->concept->refresh(), 100, $betrieb);

    // EK (MEK) und Produktionszeit sind betriebs-unabhängig — nur die Kostenseite bewegt sich.
    expect($mit['mek'])->toBe($ohne['mek'])
        ->and($mit['active_person_minutes'])->toBe($ohne['active_person_minutes'])
        // Rate 120 statt 60 (Lohnnebenkosten 0) ⇒ FEK exakt verdoppelt.
        ->and(round($mit['fek'] / $ohne['fek'], 1))->toBe(2.0)
        ->and($mit['hk2'])->toBeGreaterThan($ohne['hk2'])
        // Höherer HK2 UND höhere Marge ⇒ Target klar höher.
        ->and($mit['target_price'])->toBeGreaterThan($ohne['target_price']);
});

it('rechnet feste Vorbereitung bei doppeltem Gericht einmal je Darreichung für die gemeinsame Produktion', function () {
    $svc = app(DarreichungService::class);
    $dar = $this->recipe->standardPresentation()->firstOrFail();
    $zeiten = [
        ['use_case' => 'abfuellen', 'basis' => 'einheit', 'ort' => 'kueche', 'wert' => 20],
        ['use_case' => 'pauschale', 'basis' => 'auftragszeile', 'ort' => 'kueche', 'wert' => 5],
    ];
    $svc->aktualisieren($this->rootTeam, $dar->id, ['arbeitszeiten' => $zeiten]);
    $concepts = app(ConceptService::class);
    $slot = $concepts->addSlot($this->rootTeam, $this->concept->id, ['role' => 'Zusatz']);
    $slot = $concepts->fillSlot($this->rootTeam, $slot->id, ['recipe_id' => $this->recipe->id]);
    $slot->update(['quantity' => .5, 'unit_vocab_id' => FoodAlchemistVocabEinheit::where('slug', 'portion')->value('id')]);
    $concepts->recomputeCache($this->concept->refresh());
    $r = app(OrderCostingService::class)->costConcept($this->rootTeam, $this->concept->fresh(), 100);
    // 100 + 50 Portionen: 150 × 20 s + einmal 5 min.
    expect($r['active_person_minutes'])->toBe(55.0);

    $zweite = $svc->anlegen($this->rootTeam, $this->recipe->id, $dar->serving_form_id);
    $svc->aktualisieren($this->rootTeam, $zweite->id, ['arbeitszeiten' => $zeiten]);
    $slot->update(['presentation_id' => $zweite->id]);
    $concepts->recomputeCache($this->concept->refresh());
    $r = app(OrderCostingService::class)->costConcept($this->rootTeam, $this->concept->fresh(), 100);
    // Andere Darreichung: eigene Vorbereitung, trotz gleicher Servierform.
    expect($r['active_person_minutes'])->toBe(60.0);
});

it('CQ 2.3f: eingebettetes Paket (kind=paket-Concept) kostet wie dasselbe Gericht direkt im Concept', function () {
    $concepts = app(ConceptService::class);
    $direkt = app(OrderCostingService::class)->costConcept($this->rootTeam, $this->concept->refresh(), 100);

    $paket = $concepts->createPaket($this->rootTeam, ['name' => 'Kartoffel-Station']);
    $ps = $concepts->addSlot($this->rootTeam, $paket->id, ['role' => 'Hauptgang']);
    $concepts->fillSlot($this->rootTeam, $ps->id, ['recipe_id' => $this->recipe->id])
        ->update(['quantity' => 1, 'unit_vocab_id' => $this->concept->slots()->first()->unit_vocab_id]);
    $mitPaket = $concepts->create($this->rootTeam, ['name' => 'Menü mit Paket']);
    $s = $concepts->addSlot($this->rootTeam, $mitPaket->id, ['role' => 'Hauptgang']);
    $concepts->fillSlot($this->rootTeam, $s->id, ['embedded_concept_id' => $paket->id]);
    $concepts->recomputeCache($paket->refresh());
    $concepts->recomputeCache($mitPaket->refresh());

    $r = app(OrderCostingService::class)->costConcept($this->rootTeam, $mitPaket->refresh(), 100);

    expect($direkt['exploded_mek'])->toBeGreaterThan(0)
        ->and($r['exploded_mek'])->toBe($direkt['exploded_mek'])
        ->and($r['catalog_mek_total'])->toBe($direkt['catalog_mek_total'])
        ->and($r['kitchen_person_minutes'])->toBe($direkt['kitchen_person_minutes'])
        ->and(collect($r['requirements'])->pluck('recipe_id')->all())->toBe(collect($direkt['requirements'])->pluck('recipe_id')->all());
});

it('Nachtest #1041: eine optionale Position steckt nicht in MEK und Zeit der Kalkulation, steht aber als Zusatz mit Preis da', function () {
    $svc = app(OrderCostingService::class);
    $nur = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);

    $concepts = app(ConceptService::class);
    $extra = $concepts->fillSlot($this->rootTeam, $concepts->addSlot($this->rootTeam, $this->concept->id, ['role' => 'Zusatz'])->id, ['recipe_id' => $this->recipe->id]);
    $extra->update(['quantity' => 1, 'unit_vocab_id' => $this->concept->slots()->first()->unit_vocab_id, 'is_pflicht' => false]);
    $mit = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);

    expect($mit['mek'])->toBe($nur['mek'])
        ->and($mit['active_person_minutes'])->toBe($nur['active_person_minutes'])
        ->and($mit['catalog_price_per_person'])->toBe($nur['catalog_price_per_person'])
        ->and($mit['optionale_positionen'])->toHaveCount(1)
        ->and($mit['optionale_positionen'][0]['price'])->toBeGreaterThan(0);

    $extra->update(['is_pflicht' => true]);   // Gegenprobe: als Pflicht zählt sie
    expect($svc->costConcept($this->rootTeam, $this->concept->refresh(), 100)['mek'])->toBeGreaterThan($nur['mek']);
});

it('Hotfix 18.12.: nur optionale Positionen (Auswahl) — Kalkulation rechnet sie wie Pflichtpositionen, nicht 0 €', function () {
    $svc = app(OrderCostingService::class);
    $pflicht = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);
    $this->concept->slots()->update(['is_pflicht' => false]);
    $auswahl = $svc->costConcept($this->rootTeam, $this->concept->refresh(), 100);

    expect($auswahl['mek'])->toBe($pflicht['mek'])->toBeGreaterThan(0)
        ->and($auswahl['catalog_price_per_person'])->toBe($pflicht['catalog_price_per_person'])
        ->and($auswahl['optionale_positionen'])->toBe([]);
});

it('Konzept ohne Gesamtpreis (einzel): Kalkulation warnt, dass die Summe kein Verkaufspreis ist, und nennt den ab-Preis', function () {
    $this->concept->update(['price_display' => 'einzel']);
    $r = app(OrderCostingService::class)->costConcept($this->rootTeam, $this->concept->refresh(), 100);

    expect($r['einzelpreise'])->toBeTrue()
        ->and($r['ab_preis'])->toBeGreaterThan(0)
        ->and(implode(' ', $r['warnings']))->toContain('ohne Gesamtpreis');
});

it('Lohn nach Küchenrolle 19.12.2026: Abfüllen am Gericht rechnet mit der Rolle des Darreichungs-Zeitpostens (Küchenhilfe)', function () {
    $svc = app(DarreichungService::class);
    $dar = $this->recipe->standardPresentation()->firstOrFail();
    $zeiten = [['use_case' => 'abfuellen', 'basis' => 'einheit', 'ort' => 'kueche', 'wert' => 36]];   // 100 × 36 s = 60 min
    $svc->aktualisieren($this->rootTeam, $dar->id, ['arbeitszeiten' => $zeiten]);
    $abfuellen = fn () => collect(app(OrderCostingService::class)->costConcept($this->rootTeam, $this->concept->fresh(), 100)['cost_breakdown'])
        ->firstWhere('key', 'fek_abfuellen')['amount'] ?? null;
    $team = $abfuellen();

    $hilfe = \Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole::create(['team_id' => $this->rootTeam->id, 'slug' => 'kuechenhilfe',
        'name' => 'Küchenhilfe', 'stundensatz_eur' => 30]);
    $svc->aktualisieren($this->rootTeam, $dar->id, ['arbeitszeiten' => [$zeiten[0] + ['rolle_id' => $hilfe->id]]]);
    expect($dar->fresh()->arbeitszeiten[0]['rolle_id'])->toBe($hilfe->id)
        ->and(round($abfuellen() / $team, 2))->toBe(0.5);   // 30 € statt Team 60 €

    // Stilllegen mit Ersatzrolle übergibt auch den Darreichungs-Zeitposten
    $koch = \Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole::create(['team_id' => $this->rootTeam->id, 'slug' => 'koch', 'name' => 'Koch', 'stundensatz_eur' => 45]);
    app(\Platform\FoodAlchemist\Services\Einstellungen\KuechenRollenService::class)->aktivUmschalten($this->rootTeam, $hilfe->id, $koch->id);
    expect($dar->fresh()->arbeitszeiten[0]['rolle_id'])->toBe($koch->id)->and(round($abfuellen() / $team, 2))->toBe(0.75);
});
