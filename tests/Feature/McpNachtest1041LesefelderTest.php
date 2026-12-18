<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Services\Concepter\ConceptService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/** Nachtest #1041 (Portal, 18.12.2026): Lesefelder und Parameternamen, die beim Live-Test fehlten. */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->registry = app(ToolRegistry::class);
    $this->ctx = new ToolContext($this->user, $this->rootTeam);
});

it('recipes.GET nimmt id oder recipe_id und zeigt die Lagerung', function () {
    $r = $this->makeRecipe($this->rootTeam, 'Creme: Test', ['status' => 'draft']);
    $r->forceFill(['storage_type' => 'gekuehlt', 'shelf_life_chilled_days' => 2])->save();
    $get = $this->registry->get('foodalchemist.recipes.GET');

    $a = $get->execute(['recipe_id' => $r->id], $this->ctx);
    expect($a->success)->toBeTrue($a->error ?? '')
        ->and($a->data['lagerung'])->toMatchArray(['storage_type' => 'gekuehlt', 'shelf_life_chilled_days' => 2, 'lagerarten' => ['gekuehlt']])
        ->and($get->execute(['id' => $r->id], $this->ctx)->data['id'])->toBe($r->id)
        ->and($get->execute([], $this->ctx)->errorCode)->toBe('VALIDATION_ERROR');
});

it('concepts.GET zeigt Festpreis, Begründung und Modus', function () {
    $svc = app(ConceptService::class);
    $c = $svc->create($this->rootTeam, ['name' => 'Testkonzept']);
    $c->forceFill(['price_mode' => 'fixed', 'price_per_person_manual' => 7.5, 'price_override_reason' => 'Kundenabsprache'])->save();

    $res = $this->registry->get('foodalchemist.concepts.GET')->execute(['concept_id' => $c->id], $this->ctx);
    $daten = json_encode($res->data);
    expect($res->success)->toBeTrue($res->error ?? '')
        ->and($daten)->toContain('"price_mode":"fixed"')->toContain('"price_per_person_manual":7.5')->toContain('Kundenabsprache');
});
