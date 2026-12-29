<?php

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistGp;
use Platform\FoodAlchemist\Services\Ai\KiAuftragService;
use Platform\FoodAlchemist\Support\GpMerkmale;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Fehler 29.12.2026 (io, Lauf 38047): der Prompt gp.tags verlangt `werte = {is_vegan: bool, …}`, der Lauf las nur `werte.tags` —
 * jede Antwort in der verlangten Form ging verloren, ohne Grund in runs.GET. Dazu: Merkmale direkt setzen, Widerspruch zum Allergen melden.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    config(['foodalchemist.ai.provider' => 'fake', 'foodalchemist.ai.backoff' => [], 'foodalchemist.ai.mcp_extern' => true]);
    $this->gp = $this->makeGp($this->rootTeam, 'Veggie Granulat: trocken, pflanzlich');
    $this->gp->update(['tag_is_gluten_free' => true, 'tag_is_vegan' => true, 'tag_source' => 'ki', 'allergen_gluten' => 'enthalten']);
    $this->ruf = fn (string $tool, array $args) => app(ToolRegistry::class)->get("foodalchemist.{$tool}")
        ->execute($args, new ToolContext($this->user, $this->rootTeam, ['team_source' => 'user_current']));

    // Der ganze MCP-Weg: ENRICH → Auftrag beantworten → ENRICH; gibt die run_id des zweiten Laufs zurück
    $this->lauf = function (array $werte): int {
        ($this->ruf)('gps.ENRICH', ['gp_id' => $this->gp->id, 'felder' => ['tags']]);
        $uuid = DB::table('foodalchemist_ki_auftraege')->where('status', 'offen')->value('uuid');
        app(KiAuftragService::class)->beantworte($this->rootTeam->id, $uuid, ['werte' => $werte, 'confidence' => 0.97, 'reasoning' => 'Gluten enthalten'], 'anthropic', 'claude-opus-5-6');

        return (int) ($this->ruf)('gps.ENRICH', ['gp_id' => $this->gp->id, 'felder' => ['tags']])->data['run_id'];
    };
});

it('übernimmt die Antwort in der Form, die der Prompt verlangt (flach) und in der alten Form (unter tags)', function (array $werte) {
    $runId = ($this->lauf)($werte);

    expect(($this->ruf)('runs.GET', ['run_id' => $runId])->data['laeufe'][0]['fehler'])->toBe(0);
    $res = ($this->ruf)('gp_enrich.RESOLVE', ['action' => 'accept_all', 'run_id' => $runId]);
    expect($res->data['uebernommen'])->toBe(1);

    $gp = $this->gp->refresh();
    expect($gp->tag_is_gluten_free)->toBeFalse()
        ->and($gp->tag_is_vegan)->toBeTrue()
        ->and((float) $gp->tag_ai_confidence)->toBe(0.97);
})->with([
    'flach' => [['is_vegan' => true, 'is_gluten_free' => false]],
    'nur ein Merkmal' => [['is_gluten_free' => false]],
    'unter tags' => [['tags' => ['is_gluten_free' => false]]],
    'Kurznamen aus dem Prompt' => [['vegan' => true, 'gluten_free' => false]],
    'Text statt Wahrheitswert' => [['is_gluten_free' => 'false']],
]);

it('nennt in runs.GET den Grund, wenn die Antwort kein bekanntes Merkmal enthält', function () {
    $zeile = ($this->ruf)('runs.GET', ['run_id' => ($this->lauf)(['quatsch' => true])])->data['laeufe'][0];

    expect($zeile['fehler'])->toBe(1)
        ->and($zeile['fehler_grund'])->toContain('tags')->toContain('is_gluten_free');
    expect($this->gp->refresh()->tag_is_gluten_free)->toBeTrue();
});

it('RESOLVE nennt, warum nichts übernommen wurde (Merkmale von Hand gepflegt)', function () {
    $runId = ($this->lauf)(['is_gluten_free' => false]);
    $this->gp->update(['tag_source' => 'manual']);

    $res = ($this->ruf)('gp_enrich.RESOLVE', ['action' => 'accept_all', 'run_id' => $runId]);
    expect($res->data['uebernommen'])->toBe(0)->and($res->data['offen'])->toBe(1)->and($res->data['hinweis'])->toContain('gps.PUT');
});

it('gps.PUT setzt Merkmale direkt, ohne Name und ohne andere Merkmale anzufassen', function () {
    $res = ($this->ruf)('gps.PUT', ['id' => $this->gp->id, 'merkmale' => ['is_gluten_free' => false]]);
    expect($res->success)->toBeTrue()->and($res->data['tags']['is_gluten_free'])->toBeFalse()->and($res->data['warnungen'])->toBe([]);

    $gp = $this->gp->refresh();
    expect($gp->tag_is_gluten_free)->toBeFalse()->and($gp->tag_is_vegan)->toBeTrue()
        ->and($gp->tag_source)->toBe('manual')->and($gp->name)->toBe('Veggie Granulat: trocken, pflanzlich');

    ($this->ruf)('gps.PUT', ['id' => $this->gp->id, 'merkmale' => ['is_gluten_free' => null]]);
    expect($this->gp->refresh()->tag_is_gluten_free)->toBeNull();
});

it('gps.PUT lehnt unbekannte Merkmale und falsche Werte ab und schreibt dann nichts', function (mixed $merkmale) {
    $res = ($this->ruf)('gps.PUT', ['id' => $this->gp->id, 'name' => 'Anderer Name', 'merkmale' => $merkmale]);
    expect($res->success)->toBeFalse()->and($res->errorCode)->toBe('VALIDATION_ERROR')
        ->and($this->gp->refresh()->name)->toBe('Veggie Granulat: trocken, pflanzlich')
        ->and($this->gp->tag_is_gluten_free)->toBeTrue();
})->with([
    'unbekannt' => [['is_glutenfree' => false]],
    'kein Wahrheitswert' => [['is_gluten_free' => 'vielleicht']],
    'leer' => [[]],
    'kein Objekt' => ['is_gluten_free'],
]);

it('gps.PUT: fremdes GP bleibt gesperrt', function () {
    $fremd = $this->makeGp($this->childA, 'Fremd: frisch');
    $res = ($this->ruf)('gps.PUT', ['id' => $fremd->id, 'merkmale' => ['is_gluten_free' => true]]);
    expect($res->success)->toBeFalse()->and($fremd->refresh()->tag_is_gluten_free)->toBeNull();
});

it('gps.GET warnt bei glutenfrei trotz Gluten und laktosefrei trotz Milch', function () {
    $this->gp->update(['tag_is_lactose_free' => true, 'allergen_milk' => 'enthalten']);
    $w = ($this->ruf)('gps.GET', ['id' => $this->gp->id])->data['warnungen'];
    expect(array_column($w, 'merkmal'))->toBe(['is_gluten_free', 'is_lactose_free']);

    // „Laktosefrei“ im Namen (laktosefreie Milch): Milch enthalten ist dann richtig, kein Widerspruch
    $this->gp->update(['namens_laktosefrei' => true]);
    expect(array_column(($this->ruf)('gps.GET', ['id' => $this->gp->id])->data['warnungen'], 'merkmal'))->toBe(['is_gluten_free']);

    $this->gp->update(['tag_is_gluten_free' => false]);
    expect(($this->ruf)('gps.GET', ['id' => $this->gp->id])->data['warnungen'])->toBe([]);
});

it('GP-Ansicht zeigt den Widerspruch bei den Eigenschaften', function () {
    \Livewire\Livewire::test(\Platform\FoodAlchemist\Livewire\Gps\DetailPanel::class, ['gpId' => $this->gp->id])
        ->assertSeeHtml('data-merkmal-widerspruch="is_gluten_free"');

    $this->gp->update(['tag_is_gluten_free' => false]);
    \Livewire\Livewire::test(\Platform\FoodAlchemist\Livewire\Gps\DetailPanel::class, ['gpId' => $this->gp->id])
        ->assertDontSeeHtml('data-merkmal-widerspruch');
});
