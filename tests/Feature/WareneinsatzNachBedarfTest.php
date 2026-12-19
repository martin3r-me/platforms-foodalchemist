<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistPrice;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplier;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItem;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItemStructure;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabEinheit;
use Platform\FoodAlchemist\Services\Planung\PlanungsblattService;
use Platform\FoodAlchemist\Services\Produktion\MindestmengeService;
use Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter;
use Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Auftrag Dominique 19.12.2026 — Wareneinsatz nach Bedarf, Mindestmenge als Pflichtangabe.
 * Eigenproduktion = genau der Bedarf (keine ganzen Ansätze), technische Mindestmenge hebt an,
 * Zukauf = immer volle Gebinde des Leit-Lieferantenartikels (Rest = Überproduktion, ausgewiesen).
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->svc = app(PlanungsblattService::class);
    $this->g = FoodAlchemistVocabEinheit::create(['team_id' => $this->rootTeam->id, 'slug' => 'g', 'display_de' => 'Gramm', 'dimension' => 'mass', 'default_in_g' => 1]);

    $this->gp = function (string $name, float $preis, ?float $gebindeKg) {
        $supplier = FoodAlchemistSupplier::firstOrCreate(['team_id' => $this->rootTeam->id, 'name' => 'Chefs']);
        $gp = $this->makeGp($this->rootTeam, $name);
        $la = FoodAlchemistSupplierItem::create([
            'team_id' => $this->rootTeam->id, 'supplier_id' => $supplier->id, 'designation' => $name.' Gebinde',
            'article_number' => 'ART-'.$name, 'qty' => $gebindeKg, 'unit_code' => 'kg',
        ]);
        FoodAlchemistSupplierItemStructure::create(['team_id' => $this->rootTeam->id, 'supplier_item_id' => $la->id, 'gp_id' => $gp->id]);
        FoodAlchemistPrice::create(['team_id' => $this->rootTeam->id, 'supplier_item_id' => $la->id, 'price' => $preis * ($gebindeKg ?? 1), 'status' => '0']);
        $gp->update(['lead_la_supplier_item_id' => $la->id]);

        return $gp->refresh();
    };
    // Basisrezept mit einer Zutat (1000 g je Ansatz), Ertrag = yield kg
    $this->basis = function (string $name, $gp, float $yieldKg, array $extra = []) {
        $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => \Illuminate\Support\Str::slug($name), 'name' => $name,
            'is_sales_recipe' => false, 'yield_kg' => $yieldKg] + $extra + ['status' => 'approved']);
        $r->ingredients()->create(['team_id' => $this->rootTeam->id, 'position' => 0, 'gp_id' => $gp->id, 'raw_text' => $gp->name,
            'quantity' => $yieldKg * 1000, 'unit_vocab_id' => $this->g->id]);
        app(RecipeRecomputeService::class)->recomputePipeline($r->id);

        return $r->refresh();
    };
    $this->blatt = fn (FoodAlchemistRecipe $r, float $kg) => collect($this->svc->produktionsblatt($this->rootTeam, ['recipe_id' => $r->id, 'amount_kg' => $kg])['rezepte'])
        ->firstWhere('recipe_id', $r->id);
    $this->tool = fn (string $name, array $args) => app(ToolRegistry::class)->get($name)->execute($args, new ToolContext($this->user, $this->rootTeam));
});

it('Eigenproduktion ohne Mindestmenge: genau der Bedarf, kein ganzer Ansatz (#333 Kapern 0,03 kg)', function () {
    $kapern = ($this->basis)('Topping Kapern, frittiert', ($this->gp)('Kapern', 20.0, 1.0), 1.1);
    $z = ($this->blatt)($kapern, 0.03);

    expect($z['produzierte_menge_kg'])->toBe(0.03)
        ->and($z['bedarf_kg'])->toBe(0.03)
        ->and($z['ueberproduktion_kg'])->toBe(0.0)
        ->and($z['ansaetze'])->toBeLessThan(0.03);
    $zutat = collect($z['zutaten'])->firstWhere('name', 'Kapern');
    expect($zutat['menge_g'])->toEqualWithDelta(30.0, 0.01);   // Ware nur für 30 g
});

it('Gerät erzeugt keine Mehrmenge: Ertrag 120 kg, Bedarf 89 kg → Ware für 89 kg, Überproduktion 0', function () {
    $gulasch = ($this->basis)('Gulasch', ($this->gp)('Rind', 12.0, 5.0), 120.0);
    $z = ($this->blatt)($gulasch, 89.0);

    expect($z['produzierte_menge_kg'])->toBe(89.0)->and($z['ueberproduktion_kg'])->toBe(0.0);
});

it('Technische Mindestmenge hebt an und wird als Überproduktion ausgewiesen', function () {
    $gel = ($this->basis)('Gel Mango', ($this->gp)('Mango', 10.0, 1.0), 1.0, ['ansatz_min_kg' => 0.5, 'ansatz_min_quelle' => 'technik']);
    $z = ($this->blatt)($gel, 0.2);

    expect($z['produzierte_menge_kg'])->toBe(0.5)
        ->and($z['ueberproduktion_kg'])->toBe(0.3)
        ->and($z['ueberproduktion_eur'])->toBe(3.0)
        ->and($z['mindestmenge']['quelle'])->toBe('technik')
        ->and($z['mindestmenge']['volle_gebinde'])->toBeFalse();
    // Bedarf über der Mindestmenge: kein Aufrunden auf Vielfache
    expect(($this->blatt)($gel, 1.3)['produzierte_menge_kg'])->toBe(1.3);
});

it('Zukauf: Mindestmenge = Gebinde des Leit-Artikels, immer volle Gebinde (#345 Aromaöl)', function () {
    $oel = ($this->basis)('Aromaöl Schnittlauch, Zukauf', ($this->gp)('Schnittlauchöl', 30.0, 1.0), 1.0);

    $klein = ($this->blatt)($oel, 0.09);
    expect($klein['produzierte_menge_kg'])->toBe(1.0)
        ->and($klein['ueberproduktion_kg'])->toBe(0.91)
        ->and($klein['mindestmenge']['quelle'])->toBe('gebinde')
        ->and($klein['mindestmenge']['volle_gebinde'])->toBeTrue();
    // größerer Bedarf: auf volle Gebinde aufgerundet
    expect(($this->blatt)($oel, 2.5)['produzierte_menge_kg'])->toBe(3.0);

    $get = ($this->tool)('foodalchemist.recipes.GET', ['id' => $oel->id]);
    expect($get->success)->toBeTrue()
        ->and($get->data['recipe']['ansatz_min_kg'] ?? $get->data['ansatz_min_kg'] ?? null)->toBe(1.0)
        ->and($get->data['recipe']['ansatz_min_quelle'] ?? $get->data['ansatz_min_quelle'] ?? null)->toBe('gebinde');
});

it('Zukauf ohne Gebinde: nach Bedarf gerechnet, mit Hinweis und REIFE-Lücke', function () {
    $salat = ($this->basis)('Salat Schwarzer Reis, Zukauf', ($this->gp)('Schwarzer Reis Salat', 8.0, null), 2.0);
    $blatt = $this->svc->produktionsblatt($this->rootTeam, ['recipe_id' => $salat->id, 'amount_kg' => 0.5]);
    $z = collect($blatt['rezepte'])->firstWhere('recipe_id', $salat->id);

    expect($z['produzierte_menge_kg'])->toBe(0.5)
        ->and(collect($blatt['warnungen'])->contains(fn ($w) => str_contains($w, 'kein Gebinde')))->toBeTrue();
    $luecke = collect(app(RecipeReifeAdapter::class)->messe($this->rootTeam, $salat->id)['luecken'])->firstWhere('code', 'mindestmenge');
    expect($luecke)->not->toBeNull()->and($luecke['schwere'])->toBe('wichtig');
});

it('Gepflegter Wert (manuell) schlägt die Gebinde-Automatik', function () {
    $oel = ($this->basis)('Aromaöl Basilikum, Zukauf', ($this->gp)('Basilikumöl', 30.0, 1.0), 1.0, ['status' => 'draft']);
    $put = ($this->tool)('foodalchemist.recipes.PUT', ['recipe_id' => $oel->id, 'ansatz_min_kg' => 0.25]);
    expect($put->success)->toBeTrue('put: '.($put->error ?? ''));
    app(MindestmengeService::class)->vergiss();

    expect(($this->blatt)($oel, 0.4)['produzierte_menge_kg'])->toBe(0.5);   // volle 0,25-kg-Gebinde
    expect($oel->refresh()->ansatz_min_quelle)->toBe('manuell');
});

it('REIFE: Lücke mindestmenge bis gepflegt; 0 = beliebig teilbar erfüllt sie (#331 Rote Bete)', function () {
    $salat = ($this->basis)('Salat Rote Bete-Apfel', ($this->gp)('Rote Bete', 3.0, 5.0), 4.1, ['status' => 'draft']);
    $codes = fn () => collect(app(RecipeReifeAdapter::class)->messe($this->rootTeam, $salat->id)['luecken'])->pluck('code');
    expect($codes())->toContain('mindestmenge');

    expect(($this->tool)('foodalchemist.recipes.PUT', ['recipe_id' => $salat->id, 'ansatz_min_kg' => -1])->success)->toBeFalse();
    expect(($this->tool)('foodalchemist.recipes.PUT', ['recipe_id' => $salat->id, 'ansatz_min_kg' => 0, 'ansatz_min_quelle' => 'technik'])->success)->toBeTrue();
    app(MindestmengeService::class)->vergiss();

    expect($codes())->not->toContain('mindestmenge');
    expect(($this->blatt)($salat, 1.2)['produzierte_menge_kg'])->toBe(1.2);
});
