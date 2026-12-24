<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Jobs\HandbuchErstellenJob;
use Platform\FoodAlchemist\Livewire\Handbuch\Panel;
use Platform\FoodAlchemist\Models\FoodAlchemistHandbuch;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep;
use Platform\FoodAlchemist\Services\Ausgabe\HandbuchService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Coding-Auftrag 24.12.2026 „Handbuch-Link für große Foodbooks“: Foodbook 7 (68 Kapitel) brach beim
 * Veröffentlichen nach rund 47 s ab. Der Snapshot entsteht jetzt im Hintergrund-Job; der Link wird erst mit
 * fertigem Snapshot erreichbar, ein vorhandener Link zeigt bis dahin den alten Stand; Lücken ohne Neuaufbau.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam, 'Handbuch');
    $this->actingAs($this->user);
    $this->hb = app(HandbuchService::class);

    $team = $this->rootTeam;
    $concept = $this->makeConcept($team, 'Menü A', ['kind' => 'concept', 'consumer_name' => 'Genuss']);
    $this->dish = $this->makeRecipe($team, 'Zanderfilet', ['is_sales_recipe' => true]);
    $this->makeStandardDarreichung($this->dish, 12.34);
    $this->makeConceptSlot($concept, ['recipe_id' => $this->dish->id, 'wording' => 'Zanderfilet auf Linsen', 'position' => 1]);
    $this->schritt = FoodAlchemistRecipeStep::create(['team_id' => $team->id, 'recipe_id' => $this->dish->id, 'position' => 1, 'ebene' => 'produktion', 'text' => 'Zander kross braten.']);
    $this->fb = $this->makeFoodbook($team, 'Sommerfest', ['personen' => 6]);
    $kap = $this->makeChapter($this->fb, ['title' => 'Hauptgänge', 'consumer_title' => 'Hauptgänge', 'position' => 1]);
    $this->makeFoodbookBlock($kap, ['type' => 'concept_ref', 'concept_id' => $concept->id, 'position' => 1]);

    $this->publish = fn () => $this->hb->publish($this->rootTeam, 'foodbook', $this->fb->id, ['expires_at' => now()->addDays(30)->toDateString()]);
    $this->jobAusfuehren = function () {
        Queue::assertPushed(HandbuchErstellenJob::class);
        foreach (Queue::pushedJobs()[HandbuchErstellenJob::class] ?? [] as $eintrag) {
            app()->call([$eintrag['job'], 'handle']);
        }
    };
});

it('erstes Veröffentlichen: antwortet sofort mit „in Arbeit“, der Link ist erst nach dem Job erreichbar', function () {
    Queue::fake();
    $res = ($this->publish)();

    expect($res['status'])->toBe('in_arbeit')
        ->and($res['luecken'])->toBeNull()
        ->and($res['url'])->toContain($res['token']);
    $this->get('/p/handbuch/' . $res['token'])->assertNotFound();
    $status = $this->hb->status($this->rootTeam, 'foodbook', $this->fb->id);
    expect($status['veroeffentlicht'])->toBeFalse()->and($status['url'])->toBeNull()
        ->and($status['erstellung']['status'])->toBe('in_arbeit');

    ($this->jobAusfuehren)();

    $this->get('/p/handbuch/' . $res['token'])->assertOk()->assertSee('Zander kross braten.');
    $status = $this->hb->status($this->rootTeam, 'foodbook', $this->fb->id);
    expect($status['live'])->toBeTrue()->and($status['url'])->toContain($res['token'])
        ->and($status['erstellung']['status'])->toBe('fertig')
        ->and($status['erstellung']['fertig_at'])->not->toBeNull();
});

it('neu veröffentlichen: der Link zeigt bis zum Abschluss den alten Stand, danach den neuen', function () {
    $alt = ($this->publish)();   // Sync-Queue: sofort fertig
    expect($alt['status'])->toBe('fertig');

    $this->schritt->update(['text' => 'Zander auf der Haut glasig braten.']);
    Queue::fake();
    $neu = ($this->publish)();
    expect($neu['token'])->toBe($alt['token'])->and($neu['status'])->toBe('in_arbeit');
    $this->get('/p/handbuch/' . $alt['token'])->assertOk()->assertSee('Zander kross braten.')->assertDontSee('glasig');

    ($this->jobAusfuehren)();
    $this->get('/p/handbuch/' . $alt['token'])->assertOk()->assertSee('Zander auf der Haut glasig braten.');
});

it('zweites Veröffentlichen während der Erstellung startet keinen zweiten Job, übernimmt aber das neue Ablaufdatum', function () {
    Queue::fake();
    ($this->publish)();
    $this->hb->publish($this->rootTeam, 'foodbook', $this->fb->id, ['expires_at' => now()->addDays(90)->toDateString()]);

    Queue::assertPushed(HandbuchErstellenJob::class, 1);
    ($this->jobAusfuehren)();
    expect(FoodAlchemistHandbuch::firstOrFail()->expires_at->toDateString())->toBe(now()->addDays(90)->toDateString());
});

it('zurückziehen während der Erstellung: der Abschluss schaltet den Link nicht frei', function () {
    Queue::fake();
    $res = ($this->publish)();
    $this->hb->withdraw($this->rootTeam, 'foodbook', $this->fb->id);

    ($this->jobAusfuehren)();

    $this->get('/p/handbuch/' . $res['token'])->assertNotFound();
    expect(FoodAlchemistHandbuch::firstOrFail()->enabled)->toBeFalse();
});

it('scheitert die Erstellung, steht der Grund im Status und der alte Stand bleibt erreichbar', function () {
    $alt = ($this->publish)();
    Queue::fake();
    ($this->publish)();
    $hb = FoodAlchemistHandbuch::firstOrFail();

    app(HandbuchService::class)->erstellungFehlgeschlagen($hb, new \RuntimeException('Zeitlimit überschritten'));

    $status = $this->hb->status($this->rootTeam, 'foodbook', $this->fb->id);
    expect($status['erstellung']['status'])->toBe('fehler')
        ->and($status['erstellung']['fehler'])->toBe('Zeitlimit überschritten')
        ->and($status['live'])->toBeTrue();
    $this->get('/p/handbuch/' . $alt['token'])->assertOk()->assertSee('Zander kross braten.');
});

it('vergibt die Warteschlange den langen Job doppelt, zählt das fertige Ergebnis trotzdem', function () {
    Queue::fake();
    $res = ($this->publish)();
    // Zweiter Versuch schlägt fehl, während der erste noch rechnet: failed() läuft MITTEN im Aufbau.
    $svc = \Mockery::mock(HandbuchService::class, [
        app(\Platform\FoodAlchemist\Services\Plattform\FoodAlchemistMediaService::class),
        app(\Platform\FoodAlchemist\Services\Produktion\RegenerationCascadeService::class),
        app(\Platform\FoodAlchemist\Services\Ausgabe\HandbuchQuellenService::class),
        app(\Platform\FoodAlchemist\Services\Ausgabe\HandbuchZutatenService::class),
    ])->makePartial();
    $hb = FoodAlchemistHandbuch::firstOrFail();
    $svc->shouldReceive('buildSnapshot')->once()->andReturnUsing(function (...$args) use ($hb) {
        (new HandbuchErstellenJob((int) $hb->id))->failed(new \Illuminate\Queue\MaxAttemptsExceededException('attempted too many times'));
        expect($hb->fresh()->erstellung_status)->toBe('fehler');

        return app(HandbuchService::class)->buildSnapshot(...$args);
    });

    (new HandbuchErstellenJob((int) $hb->id, $this->user->id))->handle($svc);

    expect($hb->fresh()->erstellung_status)->toBe('fertig')->and($hb->fresh()->erstellung_fehler)->toBeNull();
    $this->get('/p/handbuch/' . $res['token'])->assertOk()->assertSee('Zander kross braten.');
});

it('nutzt die interaktive Schlange und unterscheidet „wartet“ von „läuft“', function () {
    config(['foodalchemist.queue.interaktiv' => 'fa-interaktiv']);
    Queue::fake();
    ($this->publish)();
    Queue::assertPushedOn('fa-interaktiv', HandbuchErstellenJob::class);
    $stand = fn () => $this->hb->status($this->rootTeam, 'foodbook', $this->fb->id)['erstellung'];
    expect($stand()['status'])->toBe('in_arbeit')->and($stand()['laeuft_seit'])->toBeNull();

    $hb = FoodAlchemistHandbuch::firstOrFail();
    $svc = \Mockery::mock(HandbuchService::class, [
        app(\Platform\FoodAlchemist\Services\Plattform\FoodAlchemistMediaService::class),
        app(\Platform\FoodAlchemist\Services\Produktion\RegenerationCascadeService::class),
        app(\Platform\FoodAlchemist\Services\Ausgabe\HandbuchQuellenService::class),
        app(\Platform\FoodAlchemist\Services\Ausgabe\HandbuchZutatenService::class),
    ])->makePartial();
    $svc->shouldReceive('buildSnapshot')->once()->andReturnUsing(function (...$args) use ($stand) {
        expect($stand()['laeuft_seit'])->not->toBeNull();

        return app(HandbuchService::class)->buildSnapshot(...$args);
    });
    $svc->erstelle($hb);
    expect($stand()['status'])->toBe('fertig');
});

it('Fehler im Job (Foodbook inzwischen gelöscht) wird festgehalten statt den Status hängen zu lassen', function () {
    Queue::fake();
    ($this->publish)();
    $this->fb->delete();

    ($this->jobAusfuehren)();

    expect(FoodAlchemistHandbuch::firstOrFail()->erstellung_status)->toBe('fehler');
});

it('Lücken kommen nach dem Veröffentlichen aus dem Snapshot, ohne Neuaufbau', function () {
    $this->schritt->delete();
    ($this->publish)();
    FoodAlchemistRecipeStep::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $this->dish->id, 'position' => 1, 'ebene' => 'produktion', 'text' => 'Nachgetragen.']);

    $l = $this->hb->lueckenMitStand($this->rootTeam, 'foodbook', $this->fb->id);
    expect($l['quelle'])->toBe('veroeffentlichung')
        ->and($l['stand'])->not->toBeNull()
        ->and($l['luecken'][0]['fehlt'])->toContain('Zubereitung');

    $kontext = new ToolContext($this->user, $this->rootTeam);
    $get = app(ToolRegistry::class)->get('foodalchemist.foodbook_handbuch.GET')->execute(['foodbook_id' => $this->fb->id, 'luecken' => true], $kontext);
    expect($get->success)->toBeTrue()
        ->and($get->data['luecken_stand']['quelle'])->toBe('veroeffentlichung')
        ->and($get->data['erstellung']['status'])->toBe('fertig');
});

it('MCP PUBLISH meldet „in Arbeit“ mit Hinweis auf GET', function () {
    Queue::fake();
    $kontext = new ToolContext($this->user, $this->rootTeam);
    $pub = app(ToolRegistry::class)->get('foodalchemist.foodbook_handbuch.PUBLISH')
        ->execute(['foodbook_id' => $this->fb->id, 'expires_at' => now()->addDays(20)->toDateString()], $kontext);

    expect($pub->success)->toBeTrue()
        ->and($pub->data['status'])->toBe('in_arbeit')
        ->and($pub->data['hinweis'])->toContain('GET');
});

it('Panel: zeigt die laufende Erstellung und sperrt erneutes Veröffentlichen', function () {
    Queue::fake();
    Livewire::test(Panel::class, ['type' => 'foodbook', 'quelleId' => $this->fb->id])
        ->set('gueltigBis', now()->addDays(14)->toDateString())
        ->call('veroeffentlichen')
        ->assertSee('Handbuch wartet auf den Hintergrunddienst')
        ->assertSee('Der Link wird erreichbar, sobald es fertig ist.')
        ->assertDontSee('/p/handbuch/');
});

it('lädt Gerichte und Basisrezept-Baum gebündelt: verschachtelte Basisrezepte stehen vollständig im Snapshot', function () {
    $team = $this->rootTeam;
    $fond = $this->makeRecipe($team, 'Fischfond Basis', ['is_sales_recipe' => false]);
    $this->makeIngredient($fond, 'Gräten', $this->makeGp($team, 'Fischgräten'), '1000', 1);
    $sauce = $this->makeRecipe($team, 'Weißweinsauce Basis', ['is_sales_recipe' => false]);
    $this->makeIngredient($sauce, 'Fischfond', null, '500', 1)->update(['referenced_recipe_id' => $fond->id]);
    $this->makeIngredient($this->dish, 'Weißweinsauce', null, '60', 1)->update(['referenced_recipe_id' => $sauce->id]);

    DB::enableQueryLog();
    $res = ($this->publish)();
    $einzeln = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from "foodalchemist_recipes"')
        && str_contains($q['query'], '"id" = ?'))->count();
    DB::disableQueryLog();

    $snap = FoodAlchemistHandbuch::where('token', $res['token'])->firstOrFail()->snapshot_json;
    $namen = array_column($snap['basisrezepte'], 'name');
    expect($namen)->toContain('Weißweinsauce Basis', 'Fischfond Basis')
        // Vorher: je Gericht und je Basisrezept eigene Einzelabfragen. Übrig bleiben zwei feste Abfragen
        // außerhalb des Zutaten-Wegs, die nicht mit der Zahl der Rezepte wachsen.
        ->and($einzeln)->toBeLessThanOrEqual(2);
});
