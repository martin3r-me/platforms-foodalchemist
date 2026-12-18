<?php

use Platform\Core\Contracts\LLMProviderContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistCascadeRun;
use Platform\FoodAlchemist\Services\Ai\FakeAiProvider;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * „Anlegen heißt Anreichern" (Dominique 18.12.2026: „später“ heißt meist nie): ein über MCP angelegtes Rezept startet seine Anreicherung
 * sofort im externen Weg; ohne Zutaten startet sie mit den ersten Zutaten. Zurückstellen nur ausdrücklich (Sammelimport).
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    config(['foodalchemist.ai.provider' => 'core', 'foodalchemist.ai.backoff' => [], 'foodalchemist.ai.mcp_extern' => true]);
    app()->instance(LLMProviderContract::class, new class extends FakeAiProvider
    {
        public function chat(array $messages, array $options = []): array
        {
            throw new \RuntimeException('Plattform-Provider darf im externen Weg nicht gerufen werden');
        }
    });
    \Platform\FoodAlchemist\Models\FoodAlchemistVocabEinheit::create(['team_id' => $this->rootTeam->id, 'slug' => 'g', 'display_de' => 'g', 'dimension' => 'mass']);
    $this->registry = app(ToolRegistry::class);
    $this->mcp = new ToolContext($this->user, $this->rootTeam, ['team_source' => 'user_current']);
    $this->post = fn (array $a) => $this->registry->get('foodalchemist.recipes.POST')->execute($a + ['name' => 'Creme: Meerrettich-Schmand'], $this->mcp);
    $this->zutaten = [['name' => 'Schmand', 'quantity' => 200, 'unit' => 'g'], ['name' => 'Meerrettich', 'quantity' => 30, 'unit' => 'g']];
});

it('recipes.POST mit Zutaten über MCP startet die Anreicherung und nennt den nächsten Schritt', function () {
    $vorher = FoodAlchemistCascadeRun::count();
    $res = ($this->post)(['zutaten' => $this->zutaten]);

    expect($res->success)->toBeTrue($res->error ?? '')
        ->and($res->data['anreicherung']['status'] ?? null)->toBe('gestartet', json_encode($res->data['anreicherung'] ?? null))
        ->and($res->data['anreicherung']['cascade_run_id'])->toBeInt()
        ->and($res->data['anreicherung']['naechster_schritt'])->toContain('planung_kaskade.WEITER')->toContain('compact=true')
        ->and(FoodAlchemistCascadeRun::count())->toBe($vorher + 1);

    $weiter = $this->registry->get('foodalchemist.planung_kaskade.WEITER')->execute(['run_id' => $res->data['anreicherung']['cascade_run_id']], $this->mcp);
    expect($weiter->success)->toBeTrue($weiter->error ?? '')
        ->and($weiter->data['zustand'])->toBeIn(['frage', 'arbeitet', 'tor', 'fertig']);
});

it('ohne Zutaten wartet die Anreicherung und startet mit den ersten Zutaten', function () {
    $vorher = FoodAlchemistCascadeRun::count();
    $res = ($this->post)([]);
    expect($res->data['anreicherung']['status'] ?? null)->toBe('wartet_auf_zutaten')
        ->and(FoodAlchemistCascadeRun::count())->toBe($vorher);

    $put = $this->registry->get('foodalchemist.recipe_ingredients.PUT')->execute(['recipe_id' => $res->data['recipe']['id'], 'zutaten' => $this->zutaten], $this->mcp);
    expect($put->success)->toBeTrue($put->error ?? '')
        ->and($put->data['anreicherung']['status'] ?? null)->toBe('gestartet', json_encode($put->data['anreicherung'] ?? null))
        ->and(FoodAlchemistCascadeRun::count())->toBe($vorher + 1);

    // ein weiteres Ändern der Zutaten startet keinen zweiten Lauf
    $wieder = $this->registry->get('foodalchemist.recipe_ingredients.PUT')->execute(['recipe_id' => $res->data['recipe']['id'], 'zutaten' => $this->zutaten], $this->mcp);
    expect($wieder->data)->not->toHaveKey('anreicherung')->and(FoodAlchemistCascadeRun::count())->toBe($vorher + 1);
});

it('anreichern=false stellt ausdrücklich zurück (Sammelimport) und sagt, wie es nachgeholt wird', function () {
    $vorher = FoodAlchemistCascadeRun::count();
    $res = ($this->post)(['zutaten' => $this->zutaten, 'anreichern' => false]);

    expect($res->data['anreicherung']['status'] ?? null)->toBe('zurueckgestellt')
        ->and($res->data['anreicherung']['hinweis'])->toContain('recipes.ENRICH')
        ->and(FoodAlchemistCascadeRun::count())->toBe($vorher);
});

it('Plattform-Weg (kein externer MCP-Lauf): keine automatische Anreicherung, Antwort unverändert', function () {
    config(['foodalchemist.ai.mcp_extern' => false]);
    $vorher = FoodAlchemistCascadeRun::count();
    $res = ($this->post)(['zutaten' => $this->zutaten]);

    expect($res->success)->toBeTrue($res->error ?? '')
        ->and($res->data)->not->toHaveKey('anreicherung')
        ->and(FoodAlchemistCascadeRun::count())->toBe($vorher);
});

it('external_ref-Treffer legt nichts an und startet keinen zweiten Lauf', function () {
    ($this->post)(['zutaten' => $this->zutaten, 'external_ref' => 'necta:1']);
    $nachErstem = FoodAlchemistCascadeRun::count();
    $zweiter = ($this->post)(['zutaten' => $this->zutaten, 'external_ref' => 'necta:1']);

    expect($zweiter->data['bereits_vorhanden'] ?? null)->toBeTrue()
        ->and(FoodAlchemistCascadeRun::count())->toBe($nachErstem);
});

it('verkaufsrezepte.POST aus einem Basisrezept startet die Anreicherung des Gerichts', function () {
    $basis = ($this->post)(['zutaten' => $this->zutaten, 'anreichern' => false])->data['recipe']['id'];
    $vorher = FoodAlchemistCascadeRun::count();
    $res = $this->registry->get('foodalchemist.verkaufsrezepte.POST')
        ->execute(['name' => '[VOR] Meerrettich-Schmand | Brot', 'basis_recipe_id' => $basis], $this->mcp);

    expect($res->success)->toBeTrue($res->error ?? '')
        ->and($res->data['anreicherung']['status'] ?? null)->toBe('gestartet', json_encode($res->data['anreicherung'] ?? null))
        ->and(FoodAlchemistCascadeRun::count())->toBe($vorher + 1);
});

it('Zutaten-Änderung während offener Fragen: Hinweis statt stillem Neufragen; ohne offene Fragen kein Hinweis', function () {
    $id = ($this->post)(['zutaten' => $this->zutaten, 'anreichern' => false])->data['recipe']['id'];
    $put = fn () => $this->registry->get('foodalchemist.recipe_ingredients.PUT')->execute(['recipe_id' => $id, 'zutaten' => $this->zutaten], $this->mcp);
    expect($put()->data)->not->toHaveKey('lauf_hinweis');

    \Illuminate\Support\Facades\DB::table('foodalchemist_ki_auftraege')->insert([
        'uuid' => 'h1', 'team_id' => $this->rootTeam->id, 'feature' => 'recipe.steps', 'messages_hash' => 'h1', 'messages' => '[]',
        'lauf_key' => 'recipe-enrich:1:'.$id, 'target_table' => 'foodalchemist_recipe_steps', 'target_id' => $id,
        'status' => 'offen', 'laeuft_ab_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $r = $put();
    expect($r->success)->toBeTrue($r->error ?? '')
        ->and($r->data['lauf_hinweis']['offene_fragen'])->toBe(1)
        ->and($r->data['lauf_hinweis']['features'])->toBe(['recipe.steps'])
        ->and($r->data['lauf_hinweis']['hinweis'])->toContain('zuerst alle Zutaten');
});
