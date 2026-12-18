<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Services\Concepter\ConceptService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;
use Platform\FoodAlchemist\Tools\FaRechteToolHuelle;

uses(TestCase::class, SeedsTeamHierarchy::class);

/** Live-Test 18.12.2026: `id` und `<objekt>_id` gelten beide — zentral in der FA-Tool-Hülle. */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->registry = app(ToolRegistry::class);
    $this->ctx = new ToolContext($this->user, $this->rootTeam);
});

it('Regel: id ⇄ <objekt>_id, nur wenn das Tool genau einen Namen kennt', function () {
    expect(FaRechteToolHuelle::idAlias('foodalchemist.recipes.GET', ['properties' => ['id' => []], 'required' => ['id']]))->toBe(['id', 'recipe_id'])
        ->and(FaRechteToolHuelle::idAlias('foodalchemist.recipes.REIFE', ['properties' => ['recipe_id' => []], 'required' => ['recipe_id']]))->toBe(['recipe_id', 'id'])
        ->and(FaRechteToolHuelle::idAlias('foodalchemist.verkaufsrezepte.PUT', ['properties' => ['id' => []], 'required' => ['id']]))->toBe(['id', 'recipe_id'])
        ->and(FaRechteToolHuelle::idAlias('foodalchemist.concepts.KALKULATION', ['properties' => ['concept_id' => []], 'required' => ['concept_id']]))->toBe(['concept_id', 'id'])
        ->and(FaRechteToolHuelle::idAlias('foodalchemist.recipes.GET', ['properties' => ['id' => [], 'recipe_id' => []]]))->toBeNull()
        ->and(FaRechteToolHuelle::idAlias('foodalchemist.recipe_ingredients.PUT', ['properties' => ['recipe_id' => []], 'required' => ['recipe_id']]))->toBeNull();
});

it('über die Hülle: REIFE mit id, concepts.GET/KALKULATION mit id, Fehlermeldung nennt den zweiten Namen', function () {
    $r = $this->makeRecipe($this->rootTeam, 'Creme: Test', ['status' => 'draft']);
    $reife = $this->registry->get('foodalchemist.recipes.REIFE');
    expect($reife->execute(['id' => $r->id], $this->ctx)->success)->toBeTrue()
        ->and($reife->execute(['recipe_id' => $r->id], $this->ctx)->success)->toBeTrue();
    $fehler = $reife->execute([], $this->ctx);
    expect($fehler->errorCode)->toBe('VALIDATION_ERROR')->and($fehler->error)->toContain("Feld 'recipe_id' ist erforderlich (alternativ 'id')");

    $c = app(ConceptService::class)->create($this->rootTeam, ['name' => 'Testkonzept']);
    $get = $this->registry->get('foodalchemist.concepts.GET')->execute(['id' => $c->id], $this->ctx);
    expect($get->success)->toBeTrue($get->error ?? '');
});

it('Übersicht: jedes FA-Tool mit Alias führt ihn ohne Kollision (kein Tool kennt beide Namen schon)', function () {
    $paare = [];
    foreach ($this->registry->all() as $tool) {
        if (! str_starts_with($tool->getName(), 'foodalchemist.')) {
            continue;
        }
        $a = FaRechteToolHuelle::idAlias($tool->getName(), $tool->getSchema());
        if ($a !== null) {
            $paare[$tool->getName()] = $a;
            expect(array_key_exists($a[1], (array) ($tool->getSchema()['properties'] ?? [])))->toBeFalse($tool->getName());
        }
    }
    fwrite(STDERR, "\nALIAS ".count($paare).': '.json_encode(array_map(fn ($a) => $a[0].'<-'.$a[1], $paare))."\n");
    expect(count($paare))->toBeGreaterThan(20)
        ->and(collect($paare)->flatten()->filter(fn ($n) => $n !== 'id')->unique()->diff(array_values(FaRechteToolHuelle::OBJEKT_IDS))->all())->toBe([]);
});
