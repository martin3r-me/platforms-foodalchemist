<?php

use Platform\Core\Contracts\LLMProviderContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Ai\FakeAiProvider;
use Platform\FoodAlchemist\Services\Rezept\RecipeOneShotService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Coding-Übergabe 18.12.2026, A2.6: die Anreicherung ließ die Lagerung leer (Stichprobe 18.12.: 7 von 20 ohne Lagerart).
 * Jetzt setzt ein eigenes Glied Lagerart und Haltbarkeit — nur wenn leer, nur Werte aus dem Vokabular und in üblichen Grenzen.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    config(['foodalchemist.ai.provider' => 'core', 'foodalchemist.ai.backoff' => []]);
    $this->mcp = new ToolContext($this->user, $this->rootTeam, ['team_source' => 'user_current']);

    // Plattform-Provider: recipe.lagerung (erkannt an der Anweisung) bekommt $this->provider->lagerung, sonst Fake-Standard
    $this->provider = new class extends FakeAiProvider
    {
        public array $lagerung = [];

        public int $lagerungsAufrufe = 0;

        public function chat(array $messages, array $options = []): array
        {
            if (str_contains(json_encode($messages, JSON_UNESCAPED_UNICODE), 'Lege Lagerart und Haltbarkeit')) {
                $this->lagerungsAufrufe++;

                return ['content' => json_encode(['werte' => $this->lagerung, 'confidence' => 0.8, 'reasoning' => 'stub'], JSON_UNESCAPED_UNICODE),
                    'usage' => ['input_tokens' => 0, 'output_tokens' => 0], 'model' => 'fake-deterministic-1', 'tool_calls' => null];
            }

            return parent::chat($messages, $options);
        }
    };
    app()->instance(LLMProviderContract::class, $this->provider);

    $res = app(ToolRegistry::class)->get('foodalchemist.recipes.POST')->execute([
        'name' => 'Creme: Meerrettich-Schmand', 'preparation' => "1. Meerrettich reiben.\n2. Mit Schmand glatt rühren.",
    ], $this->mcp);
    expect($res->success)->toBeTrue($res->error ?? '');
    $this->recipe = FoodAlchemistRecipe::findOrFail((int) $res->data['recipe']['id']);
    $this->anreichern = fn () => app(RecipeOneShotService::class)->anreichern($this->rootTeam, $this->recipe->fresh(), completeCoverage: true);
});

it('setzt Lagerart, mögliche Lagerarten und Haltbarkeit, wenn sie fehlen', function () {
    $this->provider->lagerung = ['storage_type' => 'gekuehlt', 'storage_types' => ['gekuehlt', 'tiefgekuehlt'],
        'shelf_life_chilled_days' => 3, 'shelf_life_frozen_days' => 60];

    $erg = ($this->anreichern)();
    $r = $this->recipe->fresh();

    expect($erg['coverage']['lagerung']['status'] ?? null)->toBe('aktualisiert', json_encode($erg['coverage']['lagerung'] ?? null))
        ->and($r->storage_type)->toBe('gekuehlt')
        ->and($r->storage_types)->toBe(['gekuehlt', 'tiefgekuehlt'])
        ->and($r->shelf_life_chilled_days)->toBe(3)
        ->and($r->shelf_life_frozen_days)->toBe(60)
        ->and($r->shelf_life_dry_days)->toBeNull();
});

it('eine gepflegte Lagerung bleibt unangetastet, ohne KI-Aufruf', function () {
    $this->recipe->forceFill(['storage_type' => 'trocken', 'shelf_life_dry_days' => 30])->save();
    $this->provider->lagerung = ['storage_type' => 'gekuehlt', 'shelf_life_chilled_days' => 2];

    $erg = ($this->anreichern)();
    $r = $this->recipe->fresh();

    expect($erg['coverage']['lagerung']['status'] ?? null)->toBe('gefuellt_geschuetzt')
        ->and($this->provider->lagerungsAufrufe)->toBe(0)
        ->and($r->storage_type)->toBe('trocken')
        ->and($r->shelf_life_dry_days)->toBe(30)
        ->and($r->shelf_life_chilled_days)->toBeNull();
});

it('Werte außerhalb des Vokabulars oder über den üblichen Grenzen werden verworfen', function () {
    $this->provider->lagerung = ['storage_type' => 'gekuehlt', 'storage_types' => ['gekuehlt', 'kalt'], 'shelf_life_chilled_days' => 30];
    ($this->anreichern)();
    $r = $this->recipe->fresh();

    expect($r->storage_type)->toBe('gekuehlt')
        ->and($r->storage_types)->toBe(['gekuehlt'])
        ->and($r->shelf_life_chilled_days)->toBeNull();             // 30 Tage gekühlt: über der Grenze, nicht übernommen
});

it('eine Lagerart außerhalb des Vokabulars wird nicht übernommen', function () {
    $this->provider->lagerung = ['storage_type' => 'kalt'];
    $erg = ($this->anreichern)();

    expect($erg['coverage']['lagerung']['status'] ?? null)->toBe('leer')
        ->and($this->recipe->fresh()->storage_type)->toBeNull();
});

it('die Reifeprüfung meldet nach der Anreicherung keine Lagerungs-Lücke mehr', function () {
    $this->provider->lagerung = ['storage_type' => 'gekuehlt', 'shelf_life_chilled_days' => 3];
    ($this->anreichern)();

    $reife = app(ToolRegistry::class)->get('foodalchemist.recipes.REIFE')?->execute(['recipe_id' => $this->recipe->id], $this->mcp);
    expect($reife?->success)->toBeTrue($reife?->error ?? 'recipes.REIFE fehlt');
    expect(json_encode($reife->data, JSON_UNESCAPED_UNICODE))->not->toContain('Keine Lagerart gepflegt');
});
