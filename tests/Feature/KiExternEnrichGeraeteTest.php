<?php

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Jobs\EnrichRecipeJob;
use Platform\FoodAlchemist\Models\FoodAlchemistCascadeRun;
use Platform\FoodAlchemist\Models\FoodAlchemistCascadeRunStep;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Ai\FakeAiProvider;
use Platform\FoodAlchemist\Services\Ai\KiAuftragService;
use Platform\FoodAlchemist\Services\Rezept\RecipeOneShotService;
use Platform\FoodAlchemist\Tests\Support\GeraeteWelt;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class, GeraeteWelt::class);

/**
 * Testbefund 19.12.2026 (#2860, Lauf 466, externer KI-Weg): die Anreicherung speicherte nichts. Jede Runde legte die Schritte neu an
 * (neue IDs nach dem Rollback), `recipe.schritt_zeiten` trug die Schritt-IDs im Prompt → neuer Fingerabdruck je Runde, Endlosschleife;
 * `recipe.equipment` kam doppelt, weil es die Dichteklasse liest, die der Anreicherungs-Pass erst später schrieb.
 * Erwartet: ein kompletter externer Lauf an einem leeren Entwurf endet „done", alles ist gespeichert, kein Auftrag doppelt.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->geraeteTeam($this->rootTeam);
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    config(['foodalchemist.ai.provider' => 'fake', 'foodalchemist.ai.backoff' => [], 'foodalchemist.ai.mcp_extern' => true]);

    $this->stub = new class extends FakeAiProvider
    {
        /** @var array<string, int> */
        public array $features = [];

        public function chat(array $messages, array $options = []): array
        {
            $text = json_encode($messages, JSON_UNESCAPED_UNICODE);
            $werte = match (true) {
                str_contains($text, 'Schreibe die Zubereitung als Schrittfolge') => ['steps' => [
                    ['phase' => 'Vorbereitung', 'text' => 'Rindfleisch würfeln.'],
                    ['phase' => 'Garen', 'text' => 'Fleisch in Etappen anbraten, ablöschen.'],
                    ['phase' => 'Garen', 'text' => 'Zwei Stunden schmoren.'],
                ]],
                str_contains($text, 'Equipment-Set') => ['equipment_slugs' => ['topf', 'kippbratpfanne'],
                    'fuellgrad_pct_je_slug' => ['kippbratpfanne' => 80], 'standard_slug' => 'kippbratpfanne'],
                str_contains($text, 'Ordne JEDEM offenen Produktionsschritt') => ['schritte' => [
                    ['nr' => 1, 'zeit_art' => 'einmal', 'zeit_fix_min' => 5, 'zeit_je_kg_min' => 0.8],
                    ['nr' => 2, 'zeit_art' => 'je_durchgang', 'zeit_fix_min' => 20, 'zeit_je_kg_min' => null],
                    ['nr' => 3, 'zeit_art' => 'passiv', 'zeit_fix_min' => 120, 'zeit_je_kg_min' => null],
                ]],
                str_contains($text, 'operativen Rezept-Eigenschaften') => ['work_time_min' => 99, 'setup_time_min' => 99,
                    'variable_work_time_min' => 9.9, 'standzeit_min' => 999, 'max_vorlauf_tage' => 2, 'temperature' => 'warm'],
                default => ['description' => 'Rindergulasch, geschmort.', 'taste_direction' => 'herzhaft'],
            };

            return ['content' => json_encode(['werte' => $werte, 'confidence' => 0.8]), 'model' => 'fake', 'usage' => []];
        }
    };
    app()->singleton(FakeAiProvider::class, fn () => $this->stub);

    $this->rezept = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'tb19-'.bin2hex(random_bytes(4)),
        'name' => 'Schmorgericht: Rindergulasch, Kessel', 'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 1.112]);
    $run = FoodAlchemistCascadeRun::create(['team_id' => $this->rootTeam->id, 'scope' => 'rezept', 'status' => 'done', 'staged' => false, 'created_via' => 'import']);
    $this->step = FoodAlchemistCascadeRunStep::create(['team_id' => $this->rootTeam->id, 'cascade_run_id' => $run->id, 'kind' => 'rezept',
        'status' => 'done', 'ref_type' => 'recipe', 'ref_id' => $this->rezept->id, 'sort' => 0]);
});

it('externer Lauf an einem leeren Entwurf endet fertig: Schritte, Zeiten, Geräte gespeichert, kein Auftrag doppelt', function () {
    (new EnrichRecipeJob($this->rootTeam->id, (int) $this->user->id, (int) $this->rezept->id, null, false, (int) $this->step->id,
        false, false, true, false, [], true))->handle(app(RecipeOneShotService::class));

    $tool = app(ToolRegistry::class)->get('foodalchemist.ki_auftraege.ANTWORT');
    $ctx = new ToolContext($this->user, $this->rootTeam, ['team_source' => 'user_current']);
    $runden = 0;
    while (DB::table('foodalchemist_ki_auftraege')->where('status', 'offen')->exists() && $runden++ < 15) {
        $antworten = DB::table('foodalchemist_ki_auftraege')->where('status', 'offen')->get()->map(fn ($a) => ['auftrag_id' => $a->uuid,
            'werte' => json_decode($this->stub->chat(json_decode($a->messages, true), [])['content'], true)])->all();
        $r = $tool->execute(['antworten' => $antworten, 'anbieter' => 'anthropic', 'modell' => 'claude-opus-5-5'], $ctx);
        expect($r->success)->toBeTrue($r->error ?? '');
    }

    $rezept = $this->rezept->fresh();
    $schritte = $rezept->steps()->get();
    expect($this->step->fresh()->deferred['enrich']['status'] ?? null)->toBe('done')
        ->and($runden)->toBeLessThanOrEqual(10, 'die Prozess-Vorgabe erlaubt höchstens 10 Runden')
        ->and($schritte)->toHaveCount(3)
        ->and($schritte->pluck('zeit_art')->all())->toBe(['einmal', 'je_durchgang', 'passiv'])
        ->and($rezept->equipment()->pluck('slug')->sort()->values()->all())->toBe(['kippbratpfanne', 'topf'])
        // Zeiten aus den Schritten, nicht aus den Eigenschaften (99/999 wären die zweite Zeitquelle)
        ->and((int) $rezept->setup_time_min)->not->toBe(99)
        ->and((int) $rezept->standzeit_min)->toBe(120)
        ->and($rezept->temperature)->toBe('warm');

    $z = app(KiAuftragService::class)->zaehler($this->rootTeam->id);
    $jeFeature = DB::table('foodalchemist_ki_auftraege')->selectRaw('feature, count(*) n')->groupBy('feature')->pluck('n', 'feature')->all();
    expect($z['doppelt'])->toBe(0, json_encode($jeFeature))->and($z['offen'])->toBe(0)
        ->and(DB::table('foodalchemist_ki_auftraege')->where('feature', 'recipe.schritt_zeiten')->count())->toBe(1)
        ->and(DB::table('foodalchemist_ki_auftraege')->where('feature', 'recipe.equipment')->count())->toBe(1);
});
