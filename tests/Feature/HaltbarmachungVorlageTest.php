<?php

use Livewire\Livewire;
use Platform\Core\Contracts\LLMProviderContract;
use Platform\Core\Contracts\ToolContext;
use Platform\FoodAlchemist\Livewire\Recipes\HaltbarmachungEditor;
use Platform\FoodAlchemist\Livewire\Settings\Haltbarmachung as Einstellungen;
use Platform\FoodAlchemist\Models\FoodAlchemistPreservationMethod as Verfahren;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipePreservation as Variante;
use Platform\FoodAlchemist\Services\Ai\FakeAiProvider;
use Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService;
use Platform\FoodAlchemist\Tools\HaltbarmachungVerfahrenPostTool;
use Platform\FoodAlchemist\Tools\RecipeHaltbarmachungenPutTool;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Stufe 4 · Vorlage-Schritte am Verfahren (22.12.2026): füllen die Schritte vor, wenn ein Verfahren neu an ein Rezept kommt.
 * Eigene Schritte gehen vor, Bestehendes bleibt unangetastet, die KI bekommt die Vorlage als Grundgerüst.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->mensch = $this->makeUser($this->rootTeam, 'owner');
    $this->actingAs($this->mensch);
    $this->ctx = new ToolContext($this->mensch, $this->rootTeam);
    $this->svc = app(HaltbarmachungService::class);
    $this->vorlage = [
        ['text' => 'Kerntemperatur messen und dokumentieren', 'zeit_art' => 'je_durchgang', 'zeit_min' => 2],
        ['text' => 'Unter 3 °C abkühlen', 'zeit_art' => 'passiv', 'zeit_min' => 30],
        ['text' => 'Etikettieren', 'zeit_art' => 'einmal', 'zeit_min' => '3'],
    ];
    $this->vakuum = $this->svc->verfahrenSpeichern($this->rootTeam, [
        'name' => 'Vakuumiert', 'lagerart' => 'gekuehlt', 'max_haltbarkeit_tage' => 7, 'vorlage_schritte' => $this->vorlage,
    ]);
    $this->rezept = FoodAlchemistRecipe::create([
        'team_id' => $this->rootTeam->id, 'recipe_key' => 'ragout', 'name' => 'Ragout: Rind', 'status' => 'draft',
        'is_sales_recipe' => false, 'yield_kg' => 5.0,
    ]);
    $this->texte = fn () => array_column(collect($this->svc->variantenFuerRezept($this->rootTeam, $this->rezept->id))->first()['schritte'] ?? [], 'text');
});

it('speichert die Vorlage gesäubert, leert sie mit [] und lehnt Ungültiges klar ab', function () {
    $v = Verfahren::find($this->vakuum->id);
    expect($v->vorlage_schritte)->toHaveCount(3)
        ->and($v->vorlage_schritte[2]['zeit_min'])->toEqual(3)
        ->and($this->svc->verfahrenArr($v)['vorlage_schritte'][0]['text'])->toBe('Kerntemperatur messen und dokumentieren');

    expect(fn () => $this->svc->verfahrenSpeichern($this->rootTeam, ['vorlage_schritte' => [['text' => 'x', 'zeit_art' => 'quatsch']]], $v->id))
        ->toThrow(InvalidArgumentException::class, 'Vorlage-Schritt 1');
    expect(fn () => $this->svc->verfahrenSpeichern($this->rootTeam, ['quelle' => str_repeat('a', 300)], $v->id))
        ->toThrow(InvalidArgumentException::class, 'höchstens 255 Zeichen');

    $this->svc->verfahrenSpeichern($this->rootTeam, ['vorlage_schritte' => []], $v->id);
    expect(Verfahren::find($v->id)->vorlage_schritte)->toBeNull();
});

it('eine geänderte Vorlage setzt ein freigegebenes Verfahren nicht auf Entwurf zurück', function () {
    $this->svc->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $this->svc->verfahrenSpeichern($this->rootTeam, ['vorlage_schritte' => [['text' => 'Vakuumieren']]], $this->vakuum->id);
    expect(Verfahren::find($this->vakuum->id)->status)->toBe('freigegeben');
});

it('neu angehängt: Schritte kommen aus der Vorlage; erneutes Speichern ändert sie nicht', function () {
    $v = $this->svc->varianteSpeichern($this->rootTeam, $this->rezept->id, ['verfahren_id' => $this->vakuum->id]);
    expect(array_column($v['schritte'], 'text'))->toBe(['Kerntemperatur messen und dokumentieren', 'Unter 3 °C abkühlen', 'Etikettieren'])
        ->and($v['zeit']['einmal_min'])->toBe(3.0)->and($v['zeit']['je_ansatz_min'])->toBe(2.0);

    $this->svc->schritteSetzen($this->rootTeam, $v['id'], [['text' => 'Nur das']]);
    $this->svc->varianteSpeichern($this->rootTeam, $this->rezept->id, ['verfahren_id' => $this->vakuum->id, 'haltbarkeit_tage' => 5]);
    expect(($this->texte)())->toBe(['Nur das']);

    // Änderung an der Vorlage wirkt nicht rückwirkend
    $this->svc->verfahrenSpeichern($this->rootTeam, ['vorlage_schritte' => [['text' => 'Neu']]], $this->vakuum->id);
    expect(($this->texte)())->toBe(['Nur das']);
});

it('vorlage=false und dry_run: keine Schritte geschrieben, dry_run zeigt die Vorlage', function () {
    $d = $this->svc->varianteSpeichern($this->rootTeam, $this->rezept->id, ['verfahren_id' => $this->vakuum->id], true);
    expect($d['schritte'])->toHaveCount(3)->and(Variante::count())->toBe(0);

    $v = $this->svc->varianteSpeichern($this->rootTeam, $this->rezept->id, ['verfahren_id' => $this->vakuum->id, 'vorlage' => false]);
    expect($v['schritte'])->toBe([]);
});

it('MCP: PUT ohne Schritte nimmt die Vorlage, mit Schritten die eigenen; POST setzt die Vorlage', function () {
    $r = (new RecipeHaltbarmachungenPutTool)->execute(['recipe_id' => $this->rezept->id, 'verfahren_id' => $this->vakuum->id], $this->ctx);
    expect($r->success)->toBeTrue($r->error ?? '')->and($r->data['haltbarmachung']['schritte'])->toHaveCount(3);

    $tk = $this->svc->verfahrenSpeichern($this->rootTeam, ['name' => 'TK', 'lagerart' => 'tiefgekuehlt', 'max_haltbarkeit_tage' => 180]);
    $p = (new HaltbarmachungVerfahrenPostTool)->execute(['id' => $tk->id, 'vorlage_schritte' => [['text' => 'Schockfrosten', 'zeit_art' => 'passiv', 'zeit_min' => 120]]], $this->ctx);
    expect($p->success)->toBeTrue($p->error ?? '');
    $r = (new RecipeHaltbarmachungenPutTool)->execute(['recipe_id' => $this->rezept->id, 'verfahren_id' => $tk->id,
        'schritte' => [['text' => 'Eigener Schritt']]], $this->ctx);
    expect(array_column($r->data['haltbarmachung']['schritte'], 'text'))->toBe(['Eigener Schritt']);
});

it('KI: ohne eigene Schritte greift die Vorlage, die Vorlage steht im KI-Kontext', function () {
    $this->svc->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $erg = $this->svc->kiVorschlagUebernehmen($this->rootTeam, $this->rezept->id, [['verfahren_id' => $this->vakuum->id, 'is_standard' => true]]);
    expect($erg['angelegt'])->toBe(1)->and(($this->texte)())->toHaveCount(3);

    config(['foodalchemist.ai.provider' => 'core', 'foodalchemist.ai.backoff' => []]);
    $provider = new class extends FakeAiProvider
    {
        public string $gesehen = '';

        public function chat(array $messages, array $options = []): array
        {
            $j = json_encode($messages, JSON_UNESCAPED_UNICODE);
            if (str_contains($j, 'mit welchen der mitgegebenen Verfahren')) {
                $this->gesehen = $j;

                return ['content' => json_encode(['werte' => ['varianten' => []], 'confidence' => 0.8, 'reasoning' => 'stub']),
                    'usage' => ['input_tokens' => 0, 'output_tokens' => 0], 'model' => 'fake', 'tool_calls' => null];
            }

            return parent::chat($messages, $options);
        }
    };
    app()->instance(LLMProviderContract::class, $provider);
    $neu = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'fond', 'name' => 'Fond: Kalb', 'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 5.0]);
    app(\Platform\FoodAlchemist\Services\Rezept\RecipeOneShotService::class)->anreichern($this->rootTeam, $neu, completeCoverage: true);
    expect($provider->gesehen)->toContain('vorlage_schritte')->toContain('Kerntemperatur messen und dokumentieren')->toContain('jeden Vorlage-Schritt behalten');
});

it('Einstellungen: Vorlage pflegen, leere Zeilen fallen weg; Editor füllt beim Hinzufügen vor', function () {
    $tk = $this->svc->verfahrenSpeichern($this->rootTeam, ['name' => 'TK', 'lagerart' => 'tiefgekuehlt', 'max_haltbarkeit_tage' => 180]);
    Livewire::test(Einstellungen::class)
        ->call('bearbeiten', $tk->id)
        ->call('vorlageHinzufuegen')->set('form.vorlage_schritte.0.text', 'Schockfrosten')->set('form.vorlage_schritte.0.zeit_art', 'passiv')
        ->call('vorlageHinzufuegen')->set('form.vorlage_schritte.1.text', 'Vakuumieren')
        ->call('vorlageHinzufuegen')   // leer
        ->call('vorlageHoch', 1)
        ->call('speichern')->assertSet('fehler', null);
    expect(array_column(Verfahren::find($tk->id)->vorlage_schritte, 'text'))->toBe(['Vakuumieren', 'Schockfrosten']);

    Livewire::test(Einstellungen::class)->call('bearbeiten', $tk->id)->assertSet('form.vorlage_schritte.1.zeit_art', 'passiv');

    Livewire::test(HaltbarmachungEditor::class, ['recipeId' => $this->rezept->id])
        ->set('neuesVerfahren', (string) $tk->id)->call('hinzufuegen')->assertSet('fehler', null);
    expect(($this->texte)())->toBe(['Vakuumieren', 'Schockfrosten']);
});

it('Testbefund 22.12.: dry_run mit eigenen Schritten zeigt sie samt Zeit, schreibt aber nichts', function () {
    $r = (new RecipeHaltbarmachungenPutTool)->execute(['recipe_id' => $this->rezept->id, 'verfahren_id' => $this->vakuum->id, 'dry_run' => true,
        'schritte' => [['text' => 'Test', 'zeit_art' => 'einmal', 'zeit_min' => 1], ['text' => 'Ruhen', 'zeit_art' => 'passiv', 'zeit_min' => 20]]], $this->ctx);
    expect($r->success)->toBeTrue($r->error ?? '');
    $h = $r->data['haltbarmachung'];
    expect(array_column($h['schritte'], 'text'))->toBe(['Test', 'Ruhen'])
        ->and($h['zeit']['einmal_min'])->toBe(1.0)->and($h['zeit']['je_ansatz_min'])->toBe(0.0)
        ->and(Variante::where('recipe_id', $this->rezept->id)->exists())->toBeFalse();

    $bad = (new RecipeHaltbarmachungenPutTool)->execute(['recipe_id' => $this->rezept->id, 'verfahren_id' => $this->vakuum->id, 'dry_run' => true,
        'schritte' => [['text' => '']]], $this->ctx);
    expect($bad->success)->toBeFalse();
});

it('Testbefund 22.12.: produktionszeit.PREVIEW zeigt die Standard-Haltbarmachung getrennt von der Lohnzeit', function () {
    $this->svc->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $this->svc->varianteSpeichern($this->rootTeam, $this->rezept->id, ['verfahren_id' => $this->vakuum->id, 'is_standard' => true]);

    $r = (new \Platform\FoodAlchemist\Tools\ProduktionszeitPreviewTool)->execute(['recipe_id' => $this->rezept->id, 'menge_kg' => 10], $this->ctx);
    expect($r->success)->toBeTrue($r->error ?? '');
    $h = $r->data['haltbarmachung'];
    expect($h['verfahren'])->toBe('Vakuumiert')->and($h['nutzbar'])->toBeTrue()->and($h['vorlauf_tage'])->toBe(6)
        ->and($h['zusatz_min'])->toBe(5)->and($h['passiv_min'])->toEqual(30);

    $ohne = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'jus', 'name' => 'Jus', 'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 2.0]);
    $r2 = (new \Platform\FoodAlchemist\Tools\ProduktionszeitPreviewTool)->execute(['recipe_id' => $ohne->id, 'menge_kg' => 2], $this->ctx);
    expect($r2->data['haltbarmachung'])->toBeNull();
});

it('Testbefund 22.12.: kürzt die KI die Vorlage, gilt die Vorlage; ergänzt sie, bleiben ihre Schritte', function () {
    $this->svc->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $this->svc->kiVorschlagUebernehmen($this->rootTeam, $this->rezept->id, [['verfahren_id' => $this->vakuum->id, 'is_standard' => true,
        'schritte' => [['text' => 'Abfüllen, etikettieren, kühlen', 'zeit_art' => 'einmal', 'zeit_min' => 1]]]]);
    expect(($this->texte)())->toBe(['Kerntemperatur messen und dokumentieren', 'Unter 3 °C abkühlen', 'Etikettieren']);

    $neu = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'jus2', 'name' => 'Jus: Kalb', 'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 3.0]);
    $vier = [['text' => 'Messen'], ['text' => 'Abkühlen', 'zeit_art' => 'passiv'], ['text' => 'Portionieren'], ['text' => 'Etikettieren', 'zeit_art' => 'einmal']];
    $this->svc->kiVorschlagUebernehmen($this->rootTeam, $neu->id, [['verfahren_id' => $this->vakuum->id, 'is_standard' => true, 'schritte' => $vier]]);
    expect(array_column(collect($this->svc->variantenFuerRezept($this->rootTeam, $neu->id))->first()['schritte'], 'text'))
        ->toBe(['Messen', 'Abkühlen', 'Portionieren', 'Etikettieren']);
});
