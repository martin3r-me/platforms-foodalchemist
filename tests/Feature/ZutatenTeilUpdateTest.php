<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabEinheit;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Dominique 21.12.2026: recipe_ingredients.PUT ändert einzelne Zeilen (aendern/hinzufuegen/entfernen), der Rest bleibt unberührt;
 * dry_run zeigt alt → neu; ein versehentlich gekürztes zutaten löscht nichts mehr ohne loeschen_bestaetigt.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    config(['foodalchemist.ai.provider' => 'fake']);
    foreach ([['g', 1], ['kg', 1000]] as [$slug, $g]) {
        FoodAlchemistVocabEinheit::firstOrCreate(['team_id' => $this->rootTeam->id, 'slug' => $slug],
            ['display_de' => $slug, 'dimension' => 'mass', 'default_in_g' => $g]);
    }
    $this->ctx = new ToolContext($this->user, $this->rootTeam);
    $this->put = fn (array $args) => app(ToolRegistry::class)->get('foodalchemist.recipe_ingredients.PUT')->execute($args, $this->ctx);

    $this->r = $this->makeRecipe($this->rootTeam, 'Fond: Teil-Update', ['status' => 'draft']);
    $this->zwiebel = $this->makeIngredient($this->r, 'Zwiebeln', $this->makeGp($this->rootTeam, 'Zwiebeln: frisch'), '200', 1);
    $this->zwiebel->update(['cooking_loss_pct' => 20, 'cooking_loss_source' => 'manual', 'note' => 'grob gewürfelt']);
    $this->lorbeer = $this->makeIngredient($this->r, 'Lorbeer', null, '2', 2);
    $this->salz = $this->makeIngredient($this->r, 'Salz', $this->makeGp($this->rootTeam, 'Salz: fein'), '5', 3);
    $this->spalten = ['id', 'position', 'gp_id', 'referenced_recipe_id', 'raw_text', 'display_name', 'quantity', 'unit_vocab_id',
        'cooking_loss_pct', 'cooking_loss_source', 'trimming_loss_pct', 'note', 'role', 'role_source', 'zeilenart', 'is_optional', 'match_method'];
    $this->schnappschuss = fn () => $this->r->ingredients()->orderBy('position')->get($this->spalten)->keyBy('id')->toArray();
});

it('aendern: eine Mengenänderung ändert nur diese Zeile, alle anderen Felder und Zeilen bleiben', function () {
    $vorher = ($this->schnappschuss)();

    $res = ($this->put)(['recipe_id' => $this->r->id, 'aendern' => [['ingredient_id' => $this->zwiebel->id, 'quantity' => 250]]]);
    expect($res->success)->toBeTrue($res->error ?? '');

    $nachher = ($this->schnappschuss)();
    expect((float) $nachher[$this->zwiebel->id]['quantity'])->toBe(250.0);
    $vorher[$this->zwiebel->id]['quantity'] = $nachher[$this->zwiebel->id]['quantity'];
    expect($nachher)->toBe($vorher)                                          // Garverlust, Notiz, Quelle, andere Zeilen: unverändert
        ->and($this->r->ingredients()->onlyTrashed()->count())->toBe(0)
        ->and($res->data['vergleich']['zeilen'])->toHaveCount(1)
        ->and($res->data['vergleich']['zeilen'][0]['aktion'])->toBe('geaendert')
        ->and($res->data['vergleich']['zeilen'][0]['alt']['menge'])->toEqual(200)
        ->and($res->data['vergleich']['zeilen'][0]['neu']['menge'])->toEqual(250);
});

it('aendern mit Einheit, hinzufuegen und entfernen in einem Aufruf', function () {
    $gp = $this->makeGp($this->rootTeam, 'Karotten: frisch');
    $res = ($this->put)(['recipe_id' => $this->r->id,
        'aendern' => [['ingredient_id' => $this->zwiebel->id, 'quantity' => 0.3, 'unit' => 'kg']],
        'hinzufuegen' => [['name' => 'Karotten', 'gp_id' => $gp->id, 'quantity' => 100, 'unit' => 'g']],
        'entfernen' => [$this->lorbeer->id],
    ]);
    expect($res->success)->toBeTrue($res->error ?? '');

    $zeilen = $this->r->ingredients()->orderBy('position')->get();
    expect($zeilen->pluck('id')->take(2)->all())->toBe([$this->zwiebel->id, $this->salz->id])
        ->and($zeilen->count())->toBe(3)
        ->and($zeilen[2]->gp_id)->toBe($gp->id)
        ->and($zeilen[0]->unit_vocab_id)->toBe(FoodAlchemistVocabEinheit::where('team_id', $this->rootTeam->id)->where('slug', 'kg')->value('id'))
        ->and($this->r->ingredients()->onlyTrashed()->pluck('id')->all())->toBe([$this->lorbeer->id]);
});

it('eine unbekannte Zutaten-ID wird abgelehnt und nichts geändert', function () {
    $vorher = ($this->schnappschuss)();
    $fremd = $this->makeIngredient($this->makeRecipe($this->rootTeam, 'Anderes Rezept', ['status' => 'draft']), 'Pfeffer', null, '1', 1);

    foreach ([['aendern' => [['ingredient_id' => 999999, 'quantity' => 1]]], ['entfernen' => [$fremd->id]],
        ['aendern' => [['ingredient_id' => $this->zwiebel->id, 'quantity' => 1]], 'entfernen' => [$this->zwiebel->id]]] as $args) {
        $res = ($this->put)(['recipe_id' => $this->r->id] + $args);
        expect($res->success)->toBeFalse();
    }
    expect(($this->put)(['recipe_id' => $this->r->id, 'aendern' => [['ingredient_id' => 999999, 'quantity' => 1]]])->errorCode)
        ->toBe('UNKNOWN_INGREDIENT')
        ->and(($this->schnappschuss)())->toBe($vorher);
});

it('dry_run zeigt alt → neu mit Ausbeute, EK und Allergenen und speichert nichts', function () {
    $vorher = ($this->schnappschuss)();
    $res = ($this->put)(['recipe_id' => $this->r->id, 'dry_run' => true,
        'aendern' => [['ingredient_id' => $this->zwiebel->id, 'quantity' => 400]], 'entfernen' => [$this->salz->id]]);
    expect($res->success)->toBeTrue($res->error ?? '');

    $v = $res->data['vergleich'];
    expect($res->data['gespeichert'])->toBeFalse()
        ->and($v)->toHaveKeys(['ausbeute_kg', 'ek_gesamt_eur', 'ek_je_kg_eur', 'allergene', 'zeilen'])
        ->and($v['ausbeute_kg'])->toHaveKeys(['alt', 'neu'])
        ->and($v['allergene'])->toHaveKeys(['alt', 'neu', 'hinzu', 'weg'])
        ->and(collect($v['zeilen'])->pluck('aktion')->sort()->values()->all())->toBe(['entfernt', 'geaendert'])
        ->and(($this->schnappschuss)())->toBe($vorher)
        ->and($this->r->ingredients()->onlyTrashed()->count())->toBe(0);
});

it('ein versehentlich gekürztes zutaten löscht nichts — erst mit loeschen_bestaetigt', function () {
    $vorher = ($this->schnappschuss)();
    $gekuerzt = ['recipe_id' => $this->r->id, 'zutaten' => [
        ['id' => $this->zwiebel->id, 'name' => 'Zwiebeln', 'gp_id' => $this->zwiebel->gp_id, 'quantity' => 210, 'unit' => 'g'],
    ]];

    $res = ($this->put)($gekuerzt);
    expect($res->success)->toBeFalse()
        ->and($res->errorCode)->toBe('ZEILEN_WUERDEN_GELOESCHT')
        ->and($res->error)->toContain('Lorbeer')->toContain('Salz')
        ->and(($this->schnappschuss)())->toBe($vorher);

    $res = ($this->put)($gekuerzt + ['loeschen_bestaetigt' => true]);
    expect($res->success)->toBeTrue($res->error ?? '')
        ->and($this->r->ingredients()->count())->toBe(1)
        ->and((float) $this->zwiebel->fresh()->quantity)->toBe(210.0);
});

it('ein vollständiges zutaten ohne Löschung braucht keine Bestätigung', function () {
    $res = ($this->put)(['recipe_id' => $this->r->id, 'zutaten' => [
        ['id' => $this->zwiebel->id, 'name' => 'Zwiebeln', 'gp_id' => $this->zwiebel->gp_id, 'quantity' => 210, 'unit' => 'g'],
        ['id' => $this->lorbeer->id, 'name' => 'Lorbeer', 'quantity' => 2, 'unit' => 'g'],
        ['id' => $this->salz->id, 'name' => 'Salz', 'gp_id' => $this->salz->gp_id, 'quantity' => 5, 'unit' => 'g'],
    ]]);
    expect($res->success)->toBeTrue($res->error ?? '')
        ->and((float) $this->zwiebel->fresh()->quantity)->toBe(210.0);
});

it('zutaten und Teil-Update zugleich wird abgelehnt', function () {
    $res = ($this->put)(['recipe_id' => $this->r->id, 'entfernen' => [$this->salz->id],
        'zutaten' => [['name' => 'Salz', 'quantity' => 1, 'unit' => 'g']]]);
    expect($res->success)->toBeFalse()->and($res->errorCode)->toBe('VALIDATION_ERROR');
});

it('hinzufuegen ohne gefundene Zuordnung wird mit ZUORDNUNG_FEHLT abgelehnt — mit offen_halten gespeichert', function () {
    $vorher = ($this->schnappschuss)();
    $res = ($this->put)(['recipe_id' => $this->r->id, 'hinzufuegen' => [['name' => 'Xyzzy-Phantasiezutat', 'quantity' => 50, 'unit' => 'g']]]);
    expect($res->success)->toBeFalse()
        ->and($res->errorCode)->toBe('ZUORDNUNG_FEHLT')
        ->and($res->error)->toContain('Xyzzy-Phantasiezutat')
        ->and(($this->schnappschuss)())->toBe($vorher);

    $res = ($this->put)(['recipe_id' => $this->r->id, 'dry_run' => true, 'hinzufuegen' => [['name' => 'Xyzzy-Phantasiezutat', 'quantity' => 50, 'unit' => 'g']]]);
    expect($res->errorCode)->toBe('ZUORDNUNG_FEHLT');

    $res = ($this->put)(['recipe_id' => $this->r->id, 'hinzufuegen' => [
        ['name' => 'Karotten', 'gp_id' => $this->makeGp($this->rootTeam, 'Karotten: frisch')->id, 'quantity' => 10, 'unit' => 'g'],
        ['name' => 'Xyzzy-Phantasiezutat', 'quantity' => 50, 'unit' => 'g', 'offen_halten' => true],
    ]]);
    expect($res->success)->toBeTrue($res->error ?? '')
        ->and($this->r->ingredients()->count())->toBe(5);
});

it('eine bestehende offene Zeile stört hinzufuegen nicht', function () {
    // Lorbeer ist offen (ohne GP); eine neue, zugeordnete Zeile wird trotzdem gespeichert
    $res = ($this->put)(['recipe_id' => $this->r->id, 'hinzufuegen' => [
        ['name' => 'Karotten', 'gp_id' => $this->makeGp($this->rootTeam, 'Karotten: frisch')->id, 'quantity' => 10, 'unit' => 'g'],
    ]]);
    expect($res->success)->toBeTrue($res->error ?? '');
});
