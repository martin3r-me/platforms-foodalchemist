<?php

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistConceptSlot;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Concepter\ConceptService;
use Platform\FoodAlchemist\Services\Import\ExternalRefService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Coding-Übergabe 18.12.2026, Stufe 1: abgelehnter POST hinterlässt keine Hülle (A1.1), external_ref macht die Anlage
 * idempotent (A1.2), concept_slots.PUT lässt nicht genannte Felder wie Menge und Einheit unverändert (A2.5).
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->registry = app(ToolRegistry::class);
    $this->kontext = new ToolContext($this->user, $this->rootTeam);
    $this->run = fn (string $n, array $a, ?ToolContext $k = null) => $this->registry->get("foodalchemist.{$n}")->execute($a, $k ?? $this->kontext);
    $this->zahl = fn (string $name) => FoodAlchemistRecipe::query()->where('team_id', $this->rootTeam->id)->where('name', $name)->count();
});

it('A1.1: recipes.POST mit Non-Food-Zutat lehnt ab und legt keine Rezept-Hülle an', function () {
    $nf = $this->makeGp($this->rootTeam, 'Sahnekapsel: Stahl, 8 g N2O');
    $nf->update(['status' => 'approved', 'commodity_group_code' => '16']);

    $r = ($this->run)('recipes.POST', [
        'name' => 'Sahne: Espuma, Vanille',
        'zutaten' => [['name' => 'Sahnekapsel', 'gp_id' => $nf->id, 'quantity' => 1, 'unit' => 'stk']],
    ]);

    expect($r->success)->toBeFalse()
        ->and(($this->zahl)('Sahne: Espuma, Vanille'))->toBe(0);
});

it('A1.1: recipes.POST ohne Fehler legt das Rezept weiter normal an', function () {
    $r = ($this->run)('recipes.POST', ['name' => 'Sauce: Hollandaise']);

    expect($r->success)->toBeTrue()
        ->and(($this->zahl)('Sauce: Hollandaise'))->toBe(1);
});

it('A1.2: recipes.POST mit external_ref zweimal → ein Rezept, zweiter Aufruf meldet bereits_vorhanden', function () {
    $erst = ($this->run)('recipes.POST', ['name' => 'Fond: Kalb, braun', 'external_ref' => 'necta:9183493']);
    $zweit = ($this->run)('recipes.POST', ['name' => 'Fond: Kalb, braun', 'external_ref' => ' necta:9183493 ']);

    expect($erst->success)->toBeTrue()
        ->and($zweit->success)->toBeTrue()
        ->and($zweit->data['bereits_vorhanden'])->toBeTrue()
        ->and($zweit->data['id'])->toBe($erst->data['recipe']['id'])
        ->and(($this->zahl)('Fond: Kalb, braun'))->toBe(1);
});

it('A1.2: ohne external_ref bleibt das Verhalten wie bisher (zwei Aufrufe, zwei Rezepte)', function () {
    ($this->run)('recipes.POST', ['name' => 'Fond: Gemüse']);
    ($this->run)('recipes.POST', ['name' => 'Fond: Gemüse']);

    expect(($this->zahl)('Fond: Gemüse'))->toBe(2);
});

it('A1.2: gleicher Schlüssel in einem anderen Team legt dort neu an', function () {
    $kind = new ToolContext($this->makeUser($this->childA), $this->childA);
    $a = ($this->run)('recipes.POST', ['name' => 'Fond: Fisch', 'external_ref' => 'necta:1']);
    $b = ($this->run)('recipes.POST', ['name' => 'Fond: Fisch', 'external_ref' => 'necta:1'], $kind);

    expect($a->success)->toBeTrue()->and($b->success)->toBeTrue()
        ->and($b->data['bereits_vorhanden'] ?? false)->toBeFalse()
        ->and($b->data['recipe']['id'])->not->toBe($a->data['recipe']['id']);
});

it('A1.2: gelöschtes Objekt gibt den Schlüssel wieder frei', function () {
    $a = ($this->run)('recipes.POST', ['name' => 'Fond: Wild', 'external_ref' => 'necta:2']);
    FoodAlchemistRecipe::query()->whereKey($a->data['recipe']['id'])->first()->delete();

    $b = ($this->run)('recipes.POST', ['name' => 'Fond: Wild', 'external_ref' => 'necta:2']);

    expect($b->data['bereits_vorhanden'] ?? false)->toBeFalse()
        ->and($b->data['recipe']['id'])->not->toBe($a->data['recipe']['id']);
});

it('A1.2: abgelehnter POST mit external_ref merkt sich keinen Schlüssel', function () {
    $nf = $this->makeGp($this->rootTeam, 'Serviette: Papier, 33 x 33 cm');
    $nf->update(['status' => 'approved', 'commodity_group_code' => '16']);

    ($this->run)('recipes.POST', ['name' => 'Deko: Serviette', 'external_ref' => 'necta:3',
        'zutaten' => [['name' => 'Serviette', 'gp_id' => $nf->id, 'quantity' => 1, 'unit' => 'stk']]]);

    expect(DB::table(ExternalRefService::TABELLE)->where('external_ref', 'necta:3')->count())->toBe(0);
});

it('A1.2: verkaufsrezepte.POST, concepts.POST und pakete.POST sind mit external_ref idempotent', function () {
    $g1 = ($this->run)('verkaufsrezepte.POST', ['name' => '[HG] Rinderfilet | Portwein-Jus', 'external_ref' => 'necta:g1']);
    $g2 = ($this->run)('verkaufsrezepte.POST', ['name' => '[HG] Rinderfilet | Portwein-Jus', 'external_ref' => 'necta:g1']);
    $k1 = ($this->run)('concepts.POST', ['name' => 'Lunchbuffet Nord', 'external_ref' => 'necta:k1']);
    $k2 = ($this->run)('concepts.POST', ['name' => 'Lunchbuffet Nord', 'external_ref' => 'necta:k1']);
    $p1 = ($this->run)('pakete.POST', ['name' => 'Fingerfood Klassik', 'external_ref' => 'necta:p1']);
    $p2 = ($this->run)('pakete.POST', ['name' => 'Fingerfood Klassik', 'external_ref' => 'necta:p1']);

    expect($g1->success && $k1->success && $p1->success)->toBeTrue()
        ->and($g2->data['bereits_vorhanden'])->toBeTrue()->and($g2->data['id'])->toBe($g1->data['id'])
        ->and($k2->data['bereits_vorhanden'])->toBeTrue()->and($k2->data['id'])->toBe($k1->data['concept']['id'])
        ->and($p2->data['bereits_vorhanden'])->toBeTrue()->and($p2->data['id'])->toBe($p1->data['paket']['id'])
        ->and(FoodAlchemistConcept::query()->where('name', 'Lunchbuffet Nord')->count())->toBe(1)
        ->and(FoodAlchemistConcept::query()->where('name', 'Fingerfood Klassik')->count())->toBe(1);
});

it('A1.2: zu langer Schlüssel wird abgelehnt, nichts angelegt', function () {
    $r = ($this->run)('recipes.POST', ['name' => 'Fond: Lang', 'external_ref' => str_repeat('x', 192)]);

    expect($r->success)->toBeFalse()->and($r->errorCode)->toBe('VALIDATION_ERROR')
        ->and(($this->zahl)('Fond: Lang'))->toBe(0);
});

it('A2.5: concept_slots.PUT ohne quantity lässt die Slot-Menge unverändert', function () {
    $svc = app(ConceptService::class);
    $konzept = $svc->create($this->rootTeam, ['name' => 'Slot-Test']);
    $gericht = $this->makeRecipe($this->rootTeam, 'DES: Mousse', ['is_sales_recipe' => true]);
    $slot = $svc->addSlot($this->rootTeam, $konzept->id, ['role' => 'Dessert']);
    $svc->fillSlot($this->rootTeam, $slot->id, ['recipe_id' => $gericht->id]);
    $svc->setSlotMengeEinheit($this->rootTeam, $slot->id, 3.0);

    $titel = ($this->run)('concept_slots.PUT', ['slot_id' => $slot->id, 'felder' => ['title' => 'Süßer Abschluss']]);
    $gleich = ($this->run)('concept_slots.PUT', ['slot_id' => $slot->id, 'felder' => ['recipe_id' => $gericht->id]]);
    $neu = FoodAlchemistConceptSlot::query()->find($slot->id);

    expect($titel->success)->toBeTrue()->and($gleich->success)->toBeTrue()
        ->and((float) $neu->quantity)->toBe(3.0)
        ->and($neu->title)->toBe('Süßer Abschluss');
});

it('A2.5: concept_slots.PUT mit quantity setzt die neue Menge', function () {
    $svc = app(ConceptService::class);
    $konzept = $svc->create($this->rootTeam, ['name' => 'Slot-Test 2']);
    $gericht = $this->makeRecipe($this->rootTeam, 'DES: Panna Cotta', ['is_sales_recipe' => true]);
    $slot = $svc->addSlot($this->rootTeam, $konzept->id, ['role' => 'Dessert']);
    $svc->fillSlot($this->rootTeam, $slot->id, ['recipe_id' => $gericht->id]);
    $svc->setSlotMengeEinheit($this->rootTeam, $slot->id, 3.0);

    $r = ($this->run)('concept_slots.PUT', ['slot_id' => $slot->id, 'felder' => ['quantity' => 5]]);

    expect($r->success)->toBeTrue()
        ->and((float) FoodAlchemistConceptSlot::query()->find($slot->id)->quantity)->toBe(5.0);
});
