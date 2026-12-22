<?php

use Livewire\Livewire;
use Platform\Core\Contracts\LLMProviderContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Livewire\Recipes\HaltbarmachungEditor;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipePreservation as Variante;
use Platform\FoodAlchemist\Services\Ai\FakeAiProvider;
use Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService;
use Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter;
use Platform\FoodAlchemist\Services\Rezept\RecipeOneShotService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Stufe 4 · Haltbarmachung in Anreicherung, Reife und Rezept-Editor (22.12.2026). Die KI schlägt nur freigegebene Verfahren vor,
 * Tage nie über der Grenze, höchstens ein Standard; gepflegte Haltbarmachungen bleiben unangetastet.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam, 'owner');
    $this->actingAs($this->user);
    config(['foodalchemist.ai.provider' => 'core', 'foodalchemist.ai.backoff' => []]);
    $this->mcp = new ToolContext($this->user, $this->rootTeam, ['team_source' => 'user_current']);

    $this->provider = new class extends FakeAiProvider
    {
        public array $haltbar = [];

        public int $aufrufe = 0;

        public function chat(array $messages, array $options = []): array
        {
            if (str_contains(json_encode($messages, JSON_UNESCAPED_UNICODE), 'mit welchen der mitgegebenen Verfahren')) {
                $this->aufrufe++;

                return ['content' => json_encode(['werte' => $this->haltbar, 'confidence' => 0.8, 'reasoning' => 'stub'], JSON_UNESCAPED_UNICODE),
                    'usage' => ['input_tokens' => 0, 'output_tokens' => 0], 'model' => 'fake-deterministic-1', 'tool_calls' => null];
            }

            return parent::chat($messages, $options);
        }
    };
    app()->instance(LLMProviderContract::class, $this->provider);

    $this->haltbar = app(HaltbarmachungService::class);
    $this->sousVide = $this->haltbar->verfahrenSpeichern($this->rootTeam, ['name' => 'Sous-vide gegart', 'lagerart' => 'gekuehlt', 'max_temp_c' => 3, 'max_haltbarkeit_tage' => 14]);
    $this->tk = $this->haltbar->verfahrenSpeichern($this->rootTeam, ['name' => 'Tiefgekühlt', 'lagerart' => 'tiefgekuehlt', 'max_temp_c' => -18, 'max_haltbarkeit_tage' => 180, 'auftau_tage' => 1]);
    $this->entwurf = $this->haltbar->verfahrenSpeichern($this->rootTeam, ['name' => 'Eingeweckt', 'lagerart' => 'gekuehlt', 'max_haltbarkeit_tage' => 90]);
    $this->freigeben = function () {
        $this->haltbar->freigeben($this->rootTeam, $this->sousVide->id, $this->user);
        $this->haltbar->freigeben($this->rootTeam, $this->tk->id, $this->user);
    };

    $res = app(ToolRegistry::class)->get('foodalchemist.recipes.POST')->execute([
        'name' => 'Ragout: Rind', 'preparation' => "1. Rind anbraten.\n2. Mit Fond aufgießen und schmoren.",
    ], $this->mcp);
    expect($res->success)->toBeTrue($res->error ?? '');
    $this->recipe = FoodAlchemistRecipe::findOrFail((int) $res->data['recipe']['id']);
    $this->anreichern = fn () => app(RecipeOneShotService::class)->anreichern($this->rootTeam, $this->recipe->fresh(), completeCoverage: true);
});

it('Anreicherung legt Haltbarmachungen mit Schritten an: nur freigegebene Verfahren, Tage gekappt, ein Standard', function () {
    ($this->freigeben)();
    $this->provider->haltbar = ['varianten' => [
        ['verfahren_id' => $this->sousVide->id, 'haltbarkeit_tage' => 30, 'is_standard' => true, 'begruendung' => 'Schmorgericht, verträgt Nachgaren',
            'schritte' => [
                ['text' => 'In Beutel portionieren', 'zeit_art' => 'je_durchgang', 'zeit_min' => 5],
                ['text' => 'Vakuumieren', 'zeit_art' => 'je_durchgang', 'zeit_min' => 8],
                ['text' => 'Bei 90 °C nachgaren', 'zeit_art' => 'passiv', 'zeit_min' => 60],
                ['text' => 'Etikettieren', 'zeit_art' => 'irgendwas', 'zeit_min' => 3],
            ]],
        ['verfahren_id' => $this->tk->id, 'is_standard' => true],          // zweiter Standard → kein Standard
        ['verfahren_id' => $this->entwurf->id],                            // Entwurf → verworfen
        ['verfahren_id' => 99999],                                         // unbekannt → verworfen
    ]];

    $erg = ($this->anreichern)();
    $glied = $erg['coverage']['haltbarmachung'] ?? null;
    expect($glied['status'] ?? null)->toBe('aktualisiert', json_encode($glied))
        ->and($glied['varianten'])->toBe(2)
        ->and($glied['verworfen'])->toHaveCount(2);

    $liste = collect($this->haltbar->variantenFuerRezept($this->rootTeam, $this->recipe->id));
    $sv = $liste->firstWhere('verfahren', 'Sous-vide gegart');
    expect($sv['haltbarkeit_tage'])->toBe(14)                    // 30 auf die Grenze gekappt
        ->and($sv['is_standard'])->toBeTrue()
        ->and(array_column($sv['schritte'], 'text'))->toBe(['In Beutel portionieren', 'Vakuumieren', 'Bei 90 °C nachgaren', 'Etikettieren'])
        ->and($sv['schritte'][3]['zeit_art'])->toBe('je_durchgang')   // ungültige Zeit-Art → Standard
        ->and($sv['note'])->toBe('Schmorgericht, verträgt Nachgaren');
    $tk = $liste->firstWhere('verfahren', 'Tiefgekühlt');
    expect($tk['haltbarkeit_tage'])->toBe(180)->and($tk['is_standard'])->toBeFalse();
    expect(Variante::where('recipe_id', $this->recipe->id)->pluck('created_via')->unique()->all())->toBe(['ki']);
});

it('ohne freigegebene Verfahren fragt die Anreicherung nicht', function () {
    $erg = ($this->anreichern)();
    expect($erg['coverage']['haltbarmachung']['status'] ?? null)->toBe('keine_freigegebenen_verfahren')
        ->and($this->provider->aufrufe)->toBe(0);
});

it('eine gepflegte Haltbarmachung bleibt unangetastet, ohne KI-Aufruf', function () {
    ($this->freigeben)();
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->recipe->id, ['verfahren_id' => $this->tk->id, 'haltbarkeit_tage' => 90]);
    $this->provider->haltbar = ['varianten' => [['verfahren_id' => $this->sousVide->id]]];

    $erg = ($this->anreichern)();
    expect($erg['coverage']['haltbarmachung']['status'] ?? null)->toBe('gefuellt_geschuetzt')
        ->and($this->provider->aufrufe)->toBe(0)
        ->and(Variante::where('recipe_id', $this->recipe->id)->count())->toBe(1);
});

it('Reife meldet eine fehlende Haltbarmachung nur, wenn es freigegebene Verfahren gibt', function () {
    $codes = fn () => array_column(app(RecipeReifeAdapter::class)->messe($this->rootTeam, $this->recipe->id)['luecken'], 'code');
    expect($codes())->not->toContain('haltbarmachung');

    ($this->freigeben)();
    expect($codes())->toContain('haltbarmachung');

    $this->haltbar->varianteSpeichern($this->rootTeam, $this->recipe->id, ['verfahren_id' => $this->tk->id]);
    expect($codes())->not->toContain('haltbarmachung')
        ->and(app(RecipeReifeAdapter::class)->messe($this->rootTeam, $this->recipe->id)['erfuellt'])->toContain('haltbarmachung');
});

it('Rezept-Editor: hinzufügen, Tage, Standard, Schritte, entfernen', function () {
    ($this->freigeben)();
    $t = Livewire::test(HaltbarmachungEditor::class, ['recipeId' => $this->recipe->id])
        ->assertSee('Noch keine Haltbarmachung')
        ->set('neuesVerfahren', (string) $this->sousVide->id)->call('hinzufuegen')
        ->assertSet('fehler', null)
        ->assertSee('Sous-vide gegart');
    $id = (int) Variante::where('recipe_id', $this->recipe->id)->value('id');

    $t->set("tage.$id", 20)->call('tageSpeichern', $id)->assertSet('fehler', fn ($f) => str_contains((string) $f, 'Höchstens 14 Tage'));
    $t->set("tage.$id", 10)->call('tageSpeichern', $id)->assertSet('fehler', null);
    expect(Variante::find($id)->haltbarkeit_tage)->toBe(10);

    $t->call('standardSetzen', $id);
    expect((bool) Variante::find($id)->is_standard)->toBeTrue();

    $t->call('schrittHinzufuegen', $id)->set("schritte.$id.0.text", 'Vakuumieren')->set("schritte.$id.0.zeit_min", 8)
        ->call('schrittHinzufuegen', $id)->set("schritte.$id.1.text", 'Abkühlen')->set("schritte.$id.1.zeit_art", 'passiv')
        ->call('schritteSpeichern', $id)->assertSet('fehler', null);
    $v = collect($this->haltbar->variantenFuerRezept($this->rootTeam, $this->recipe->id))->first();
    expect(array_column($v['schritte'], 'text'))->toBe(['Vakuumieren', 'Abkühlen'])
        ->and($v['zeit']['je_ansatz_min'])->toBe(8.0);

    $t->call('entfernen', $id)->assertSee('Noch keine Haltbarmachung');
});
