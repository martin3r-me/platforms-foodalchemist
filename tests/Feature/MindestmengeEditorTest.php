<?php

use Livewire\Livewire;
use Platform\FoodAlchemist\Livewire\Recipes\RecipeModal;
use Platform\FoodAlchemist\Services\Rezept\RecipeService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/** 19.12.2026: Mindestmenge im Rezept-Editor — Eingabe = Quelle manuell, leeren gibt die Automatik frei. */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->actingAs($this->makeUser($this->rootTeam, 'Root User'));
    $this->r = $this->makeRecipe($this->rootTeam, 'Gel: Test', ['status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 1]);
});

it('RecipeService::update: setzen = manuell, ohne Schlüssel bleibt der Wert, leeren = Automatik', function () {
    $svc = app(RecipeService::class);
    $id = $this->r->id;

    $svc->update($this->rootTeam, $id, ['ansatz_min_kg' => 0.5]);
    expect((float) $this->r->fresh()->ansatz_min_kg)->toBe(0.5)->and($this->r->fresh()->ansatz_min_quelle)->toBe('manuell');

    $svc->update($this->rootTeam, $id, ['name' => 'Gel: Test 2']);
    expect((float) $this->r->fresh()->ansatz_min_kg)->toBe(0.5)->and($this->r->fresh()->ansatz_min_quelle)->toBe('manuell');

    $svc->update($this->rootTeam, $id, ['ansatz_min_kg' => null]);
    expect($this->r->fresh()->ansatz_min_kg)->toBeNull()->and($this->r->fresh()->ansatz_min_quelle)->toBeNull();
});

it('Editor: Feld lädt nur den manuellen Wert, Speichern schreibt manuell, KI-Wert bleibt unberührt wenn das Feld nicht geändert wird', function () {
    $this->r->forceFill(['ansatz_min_kg' => 0.3, 'ansatz_min_quelle' => 'ki'])->save();

    $c = Livewire::test(RecipeModal::class)->call('oeffnen', $this->r->id)->assertSet('form.ansatz_min_kg', null)
        ->call('tabLaden', 'preparation')->assertSee('Mindestmenge (kg Ertrag)')->assertSee('0,300 (KI)');
    $c->call('speichern')->assertSet('fehler', null);
    expect((float) $this->r->fresh()->ansatz_min_kg)->toBe(0.3)->and($this->r->fresh()->ansatz_min_quelle)->toBe('ki');

    Livewire::test(RecipeModal::class)->call('oeffnen', $this->r->id)->set('form.ansatz_min_kg', '0,25')->call('speichern')->assertSet('fehler', null);
    expect((float) $this->r->fresh()->ansatz_min_kg)->toBe(0.25)->and($this->r->fresh()->ansatz_min_quelle)->toBe('manuell');
});
