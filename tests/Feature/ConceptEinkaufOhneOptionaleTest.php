<?php

use Platform\FoodAlchemist\Models\FoodAlchemistConceptSlot;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Concepter\ConceptPreisService;
use Platform\FoodAlchemist\Services\Concepter\ConceptService;
use Platform\FoodAlchemist\Services\Concepter\ConcepterAggregateService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Übergabe A2.4 auch im Einkauf (Auftrag Dominique, 24.12.2026): Seit dem 18.12.2026 zählen optionale Positionen nicht in den
 * Konzeptpreis, im Einkauf je Person aber noch (Konzept 169: 41,16 statt 11,03 €). conceptAggregat() lässt sie jetzt mit derselben
 * Regel (FoodAlchemistConcept::optionaleAusserhalb + is_pflicht === false) aus allen Summen je Person. Allergene und Diät-Rollup
 * bleiben über ALLE Positionen — der Gast kann die optionale Position essen.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->actingAs($this->makeUser($this->rootTeam));
    $this->concepts = app(ConceptService::class);
    $this->agg = app(ConcepterAggregateService::class);

    $mk = fn (array $attr) => FoodAlchemistRecipe::create(array_merge([
        'team_id' => $this->rootTeam->id, 'status' => 'approved', 'is_sales_recipe' => true,
    ], $attr));

    // Pflicht: veganer, glutenfreier Salat.
    $this->salat = $mk([
        'recipe_key' => 'salat', 'name' => 'Green Power', 'ek_total_eur' => 0.60,
        'work_time_min' => 15, 'sales_quantity_per_unit_g' => 250,
        'nutri_kcal_per_100g' => 200, 'nutri_confidence' => 'high',
        'spec_is_vegan' => true, 'spec_is_vegetarian' => true, 'spec_is_gluten_free' => true,
        'allergens_confidence' => 'high', 'allergen_tree_nuts' => 'nicht_enthalten',
    ]);
    // Optional: Nusskuchen — nicht vegan, nicht glutenfrei, mit Schalenfrüchten.
    $this->kuchen = $mk([
        'recipe_key' => 'kuchen', 'name' => 'Nusskuchen', 'ek_total_eur' => 2.40,
        'work_time_min' => 30, 'sales_quantity_per_unit_g' => 120,
        'nutri_kcal_per_100g' => 450, 'nutri_confidence' => 'high',
        'spec_is_vegan' => false, 'spec_is_vegetarian' => true, 'spec_is_gluten_free' => false,
        'allergens_confidence' => 'high', 'allergen_tree_nuts' => 'enthalten',
    ]);
    $this->portionsgewichtAnDarreichung($this->salat, 250);
    $this->portionsgewichtAnDarreichung($this->kuchen, 120);

    $this->slot = function (int $conceptId, array $fill, bool $pflicht = true): FoodAlchemistConceptSlot {
        $s = $this->concepts->addSlot($this->rootTeam, $conceptId, ['role' => 'Gang']);
        $this->concepts->fillSlot($this->rootTeam, $s->id, $fill);
        $s->refresh()->update(['is_pflicht' => $pflicht]);

        return $s->refresh();
    };
});

it('Pflicht + optionale Position: Einkauf, Nährwerte, Gewicht und Arbeitszeit nur aus der Pflichtposition', function () {
    $c = $this->concepts->create($this->rootTeam, ['name' => 'Lunch']);
    ($this->slot)($c->id, ['recipe_id' => $this->salat->id]);
    ($this->slot)($c->id, ['recipe_id' => $this->kuchen->id], false);

    $a = $this->agg->conceptAggregat($c->fresh());

    expect((float) $a['ek_per_person'])->toBe(0.6)
        ->and($a['naehrwerte']['kcal'])->toBe(500.0)          // 200 × 2,5
        ->and($a['gewicht_pro_person_g'])->toEqual(250)
        ->and($a['work_time_min'])->toBe(15)
        ->and($a['ek_n_positionen'])->toBe(1)
        ->and($a['ek_n_beitragend'])->toBe(1);
});

it('nur optionale Positionen (Auswahlkonzept): alles zählt wie bisher', function () {
    $c = $this->concepts->create($this->rootTeam, ['name' => 'City Rush']);
    ($this->slot)($c->id, ['recipe_id' => $this->salat->id], false);
    ($this->slot)($c->id, ['recipe_id' => $this->kuchen->id], false);

    $a = $this->agg->conceptAggregat($c->fresh());

    expect((float) $a['ek_per_person'])->toBe(3.0)
        ->and($a['work_time_min'])->toBe(45)
        ->and($a['naehrwerte']['kcal'])->toBe(1040.0);        // 500 + 450 × 1,2
});

it('optionales Paket zählt nicht; im Pflicht-Paket fällt nur dessen optionale Position weg', function () {
    $paketOpt = $this->concepts->createPaket($this->rootTeam, ['name' => 'Kuchenbuffet']);
    ($this->slot)($paketOpt->id, ['recipe_id' => $this->kuchen->id]);

    $paketPflicht = $this->concepts->createPaket($this->rootTeam, ['name' => 'Salatbar']);
    ($this->slot)($paketPflicht->id, ['recipe_id' => $this->salat->id]);
    ($this->slot)($paketPflicht->id, ['recipe_id' => $this->kuchen->id], false);

    $c = $this->concepts->create($this->rootTeam, ['name' => 'Sommerfest']);
    ($this->slot)($c->id, ['embedded_concept_id' => $paketPflicht->id]);
    ($this->slot)($c->id, ['embedded_concept_id' => $paketOpt->id], false);

    $a = $this->agg->conceptAggregat($c->fresh());

    expect((float) $a['ek_per_person'])->toBe(0.6)
        ->and($a['work_time_min'])->toBe(15)
        ->and($a['n_gerichte'])->toBe(2);                     // Grundmenge wie Allergen-Kopfzeile: alle Gerichte
});

it('optionale Position ohne Einkaufspreis macht das Konzept nicht unvollständig', function () {
    $this->kuchen->update(['ek_total_eur' => null]);
    $c = $this->concepts->create($this->rootTeam, ['name' => 'Lunch']);
    ($this->slot)($c->id, ['recipe_id' => $this->salat->id]);
    ($this->slot)($c->id, ['recipe_id' => $this->kuchen->id], false);

    $a = $this->agg->conceptAggregat($c->fresh());

    expect($a['ek_vollstaendig'])->toBeTrue()
        ->and($a['ek_n_fehlend'])->toBe(0);
});

it('optionale Position mit Nuss: Allergen-Rollup, Aggregat-Allergene und Deklaration weisen sie weiter aus', function () {
    $c = $this->concepts->create($this->rootTeam, ['name' => 'Lunch']);
    ($this->slot)($c->id, ['recipe_id' => $this->salat->id]);
    ($this->slot)($c->id, ['recipe_id' => $this->kuchen->id], false);
    $c = $c->fresh();

    $rollup = $this->concepts->allergenRollup($c);
    $a = $this->agg->conceptAggregat($c);
    // conceptPositionen() liefert die Gerichte mit reduzierten Spalten → Kennzeichnung am vollen Datensatz derselben Gericht-IDs
    $ids = $this->agg->conceptPositionen($c)->pluck('gericht.id')->all();
    expect($ids)->toContain($this->kuchen->id);
    $kennz = $this->agg->kennzeichnungFromGerichte(FoodAlchemistRecipe::whereIn('id', $ids)->get());
    $nuss = collect($kennz['allergene'])->firstWhere('slug', 'tree_nuts');
    $dekl = $this->agg->conceptDeklaration($c);

    expect($rollup['n_gerichte'])->toBe(2)
        ->and($rollup['is_vegan'])->toBeFalse()
        ->and($rollup['is_gluten_free'])->toBeFalse()
        ->and($a['allergene']['is_vegan'])->toBeFalse()
        ->and($a['allergene']['n_gerichte'])->toBe(2)
        ->and($nuss['status'])->toBe('enthalten')
        ->and(collect($dekl['zeilen'])->pluck('name')->all())->toContain('Nusskuchen', 'Green Power');
});

it('Einkauf aus conceptAggregat() und ConceptPreisService::cockpit() stimmt überein, auch im Cache', function () {
    $c = $this->concepts->create($this->rootTeam, ['name' => 'Lunch']);
    ($this->slot)($c->id, ['recipe_id' => $this->salat->id]);
    ($this->slot)($c->id, ['recipe_id' => $this->kuchen->id], false);

    $a = $this->agg->conceptAggregat($c->fresh());
    $cockpit = app(ConceptPreisService::class)->cockpit($c->fresh(), $this->rootTeam);
    $cache = $this->concepts->recomputeCache($c->fresh());

    expect(round((float) $a['ek_per_person'], 2))->toBe((float) $cockpit['ek_per_person'])
        ->and((float) $cache->ek_per_person_cache)->toBe(0.6)
        ->and((int) $cache->work_time_min_cache)->toBe(15);
});
