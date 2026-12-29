<?php

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Platform\Core\Contracts\LLMProviderContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Jobs\ProduktpassLesenJob;
use Platform\FoodAlchemist\Models\FoodAlchemistProduktpass;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplier;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItem;
use Platform\FoodAlchemist\Services\Ai\FakeAiProvider;
use Platform\FoodAlchemist\Services\Ai\KiExternLauf;
use Platform\FoodAlchemist\Services\FaRechte;
use Platform\FoodAlchemist\Services\Produktpass\ProduktpassService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * #1002 · Produktpass per MCP (Dominique 29.12.2026): der MCP-Client liest das Dokument selbst. produktpass.POST/LESEN → KI-Auftrag mit
 * Verweis auf die Datei → produktpass.DATEI → ki_auftraege.ANTWORT → derselbe Übernahme-Weg wie bei der Plattform-KI. Der Provider
 * wird dabei nie gerufen; aus der Oberfläche liest weiter die Plattform-KI.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    config(['foodalchemist.master_team_id' => $this->rootTeam->id, 'foodalchemist.ai.provider' => 'core', 'foodalchemist.ai.backoff' => [], 'foodalchemist.ai.mcp_extern' => true]);
    Storage::fake('public');
    Storage::fake('local');
    $this->user = $this->makeUser($this->rootTeam, 'Admin M', 'owner');
    $this->actingAs($this->user);
    $this->mcp = new ToolContext($this->user, $this->rootTeam, ['team_source' => 'user_current']);
    $this->intern = new ToolContext($this->user, $this->rootTeam);
    $this->tool = fn (string $name, array $args, ?ToolContext $k = null) => app(ToolRegistry::class)->get('foodalchemist.'.$name)->execute($args, $k ?? $this->mcp);

    $lieferant = FoodAlchemistSupplier::create(['team_id' => $this->rootTeam->id, 'name' => 'Chefs']);
    $this->la = FoodAlchemistSupplierItem::create(['team_id' => $this->rootTeam->id, 'supplier_id' => $lieferant->id, 'article_number' => 'A1', 'designation' => 'Weizenmehl 405']);
    $this->pdf = Pdf::loadHTML('<p>Zutaten: Weizenmehl. Enthaelt Gluten.</p>')->output();
    $this->werte = ['felder' => ['zutatenliste' => ['wert' => 'Weizenmehl', 'konfidenz' => 0.95], 'naehrwerte.energy_kcal' => ['wert' => 350, 'konfidenz' => 0.9]],
        'allergene' => ['gluten' => ['wert' => 'enthalten', 'konfidenz' => 0.95]]];
    $this->stub = new class extends FakeAiProvider
    {
        public int $calls = 0;

        public array $werte = [];

        public function chat(array $messages, array $options = []): array
        {
            $this->calls++;

            return ['content' => json_encode(['werte' => $this->werte, 'confidence' => 0.9, 'reasoning' => 'stub']), 'usage' => [], 'model' => 'stub-1', 'tool_calls' => null];
        }
    };
    $this->stub->werte = $this->werte;
    app()->instance(LLMProviderContract::class, $this->stub);

    $this->hochladen = fn (?ToolContext $k = null) => ($this->tool)('produktpass.POST', ['supplier_item_id' => $this->la->id,
        'datei' => ['base64' => base64_encode($this->pdf), 'name' => 'mehl.pdf']], $k);
    $this->antworte = fn (string $id, ?array $werte = null) => ($this->tool)('ki_auftraege.ANTWORT', ['anbieter' => 'anthropic', 'modell' => 'claude-opus-5-6',
        'antworten' => [['auftrag_id' => $id, 'werte' => ['werte' => $werte ?? $this->werte, 'confidence' => 0.9, 'reasoning' => 'gelesen']]]]);
    $this->offen = fn () => ($this->tool)('ki_auftraege.GET', ['feature' => 'produktpass.extract'])->data['auftraege'];
});

it('ganzer Weg per MCP: hochladen → Auftrag → Datei → Antwort → gelesen; der Plattform-Provider wird nie gerufen', function () {
    $r = ($this->hochladen)();
    expect($r->success)->toBeTrue($r->error ?? '')->and($r->data['hinweis'])->toContain('KI-Auftrag');
    $pass = FoodAlchemistProduktpass::findOrFail($r->data['produktpass_id']);
    expect($pass->status)->toBe('hochgeladen')->and($pass->fehler)->toBeNull();

    $auftraege = ($this->offen)();
    expect($auftraege)->toHaveCount(1)->and($auftraege[0]['ziel'])->toBe(['tabelle' => 'foodalchemist_produktpaesse', 'id' => $pass->id]);
    $prompt = json_encode($auftraege[0]['messages'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    expect($prompt)->toContain('foodalchemist.produktpass.DATEI')->toContain(hash('sha256', $this->pdf))
        ->not->toContain('base64,')                                                 // keine Datei im Auftrag
        ->and(($this->tool)('produktpass.GET', ['supplier_item_id' => $this->la->id])->data['ki_auftraege_offen'])->toBe([$auftraege[0]['auftrag_id']]);

    $datei = ($this->tool)('produktpass.DATEI', ['produktpass_id' => $pass->id])->data;
    expect($datei['text'])->toContain('Weizenmehl')->and($datei['text_weiter_ab'])->toBeNull()
        ->and($datei['sha256'])->toBe(hash('sha256', $this->pdf))->and($datei['download_url'])->toBeString();

    $a = ($this->antworte)($auftraege[0]['auftrag_id']);
    expect($a->data['laeufe_neu_gestartet'][0]['job'] ?? null)->toBe('ProduktpassLesenJob');

    $pass->refresh();
    $item = $this->la->fresh();
    expect($pass->status)->toBe('gelesen')->and($pass->ki_modell)->toBe('anthropic/claude-opus-5-6')
        ->and($item->ingredients_supplier)->toBe('Weizenmehl')->and((float) $item->nutritionals->energy_kcal)->toBe(350.0)
        ->and($pass->allergene_status)->toBe('vorschlag')->and($item->allergens)->toBeNull()   // Allergene weiter nur nach Bestätigung
        ->and($this->stub->calls)->toBe(0)
        ->and(DB::table('foodalchemist_ki_auftraege')->pluck('status')->all())->toBe(['verbraucht'])
        ->and(KiExternLauf::$nebenwirkungen)->toBe([])
        ->and(($this->tool)('produktpass.GET', ['supplier_item_id' => $this->la->id])->data['ki_auftraege_offen'])->toBe([]);
});

it('Gegenprobe: Oberfläche und abgeschalteter Schalter lesen weiter mit der Plattform-KI', function () {
    app(ProduktpassService::class)->hochladen($this->rootTeam, $this->la, UploadedFile::fake()->createWithContent('mehl.pdf', $this->pdf), $this->user->id);
    expect($this->stub->calls)->toBe(1)->and(FoodAlchemistProduktpass::first()->status)->toBe('gelesen');
    ($this->hochladen)($this->intern);
    expect($this->stub->calls)->toBe(2);
    config(['foodalchemist.ai.mcp_extern' => false]);
    ($this->hochladen)();
    expect($this->stub->calls)->toBe(3)->and(DB::table('foodalchemist_ki_auftraege')->count())->toBe(0);
});

it('LESEN holt einen gescheiterten Pass nach; ein zweiter Start legt keinen zweiten Auftrag an', function () {
    Queue::fake();
    $id = ($this->hochladen)()->data['produktpass_id'];
    FoodAlchemistProduktpass::find($id)->update(['status' => 'fehler', 'fehler' => 'insufficient_quota']);

    expect(($this->tool)('produktpass.LESEN', ['produktpass_ids' => [$id, 999999]])->data)->toMatchArray(['gestartet' => 1, 'abgelehnt' => 1]);
    Queue::assertPushed(ProduktpassLesenJob::class, fn ($j) => $j->extern && $j->teamId === $this->rootTeam->id);
    foreach ([1, 2] as $_) {
        (new ProduktpassLesenJob($id, true, $this->rootTeam->id))->handle(app(ProduktpassService::class));
    }
    expect(($this->offen)())->toHaveCount(1)->and(FoodAlchemistProduktpass::find($id)->fehler)->toBeNull();
});

it('LESEN fasst gelesene Pässe nur ausdrücklich an und bestätigte nie', function () {
    ($this->hochladen)($this->intern);
    $pass = FoodAlchemistProduktpass::first();
    $grund = fn (array $extra = []) => ($this->tool)('produktpass.LESEN', ['produktpass_ids' => [$pass->id]] + $extra)->data['ergebnisse'][0];

    expect($grund()['grund'])->toContain('Schon gelesen');
    app(ProduktpassService::class)->kennzeichnungBestaetigen($this->rootTeam, $pass->fresh(), $this->user->id);
    expect($grund(['gelesene_neu' => true])['grund'])->toContain('bestätigt')
        ->and($pass->fresh()->allergene_status)->toBe('bestaetigt');
    $pass->fresh()->update(['allergene_status' => 'verworfen']);
    expect($grund(['gelesene_neu' => true])['status'])->toBe('gestartet');
});

it('aufgebrauchtes Plattform-Budget hält das Lesen per MCP nicht auf, wohl aber das der Plattform', function () {
    $this->partialMock(FaRechte::class, fn ($m) => $m->shouldReceive('kiBudgetErschoepft')->andReturn(true));
    ($this->hochladen)($this->intern);
    expect(FoodAlchemistProduktpass::first()->fehler)->toContain('KI-Budget');
    ($this->hochladen)();
    expect(($this->offen)())->toHaveCount(1);
});

it('DATEI: Foto kommt als Bild, ein PDF ohne Text sagt es, ein fremdes Team sieht nichts', function () {
    Queue::fake();
    $png = UploadedFile::fake()->image('pass.png', 40, 40)->getContent();
    $lade = fn (string $inhalt, string $name) => ($this->tool)('produktpass.POST', ['supplier_item_id' => $this->la->id, 'datei' => ['base64' => base64_encode($inhalt), 'name' => $name]])->data['produktpass_id'];
    $foto = ($this->tool)('produktpass.DATEI', ['produktpass_id' => $lade($png, 'pass.png')]);
    expect($foto->images)->toHaveCount(1)
        ->and($foto->images[0]['mime'])->toBe((new finfo(FILEINFO_MIME_TYPE))->buffer($foto->images[0]['data']))   // Typ passt zum Inhalt (Core speichert WebP)
        ->and(getimagesizefromstring($foto->images[0]['data'])[0])->toBe(40);

    $scanId = $lade(Pdf::loadHTML('<p></p>')->output(), 'scan.pdf');
    $scan = ($this->tool)('produktpass.DATEI', ['produktpass_id' => $scanId]);
    expect($scan->data['text'])->toBeNull()->and($scan->data['hinweis'])->toContain('Scan');

    $lieferantA = FoodAlchemistSupplier::create(['team_id' => $this->childA->id, 'name' => 'Lieferant A']);
    $eigen = FoodAlchemistSupplierItem::create(['team_id' => $this->childA->id, 'supplier_id' => $lieferantA->id, 'designation' => 'Hausmarmelade']);
    $ownerA = $this->makeUser($this->childA, 'Owner A', 'owner');
    $passA = app(ProduktpassService::class)->hochladen($this->childA, $eigen, UploadedFile::fake()->createWithContent('a.pdf', $this->pdf), $ownerA->id);
    $ownerB = $this->makeUser($this->childB, 'Owner B', 'owner');
    $fremd = ($this->tool)('produktpass.DATEI', ['produktpass_id' => $passA->id], new ToolContext($ownerB, $this->childB, ['team_source' => 'user_current']));
    expect($fremd->success)->toBeFalse()->and($fremd->errorCode)->toBe('NOT_FOUND');
});
