<?php

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Services\Planung\VorgangsRegisterService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Auftrag Dominique 18.12.2026: das Vorgangs-Register statt eines Skill-Baukastens — ein Agent arbeitet mit
 * ablauf.GET allein, und der Ablauf kommt in den Werkzeug-Antworten mit, ohne dass er danach suchen muss.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    config(['foodalchemist.master_team_id' => $this->rootTeam->id]);
    \Platform\FoodAlchemist\Support\MasterTeam::flush();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->registry = app(ToolRegistry::class);
    $this->kontext = new ToolContext($this->user, $this->rootTeam);
    $this->run = fn (string $n, array $a = []) => $this->registry->get($n)->execute($a, $this->kontext);
});

it('die vier neuen Vorgänge sind gelistet und liefern ihre Dossiers aus der Migration', function () {
    $codes = collect(($this->run)('foodalchemist.ablauf.GET')->data['vorgaenge'] ?? [])->pluck('code')->all();
    expect($codes)->toContain('basisrezept_anreichern', 'gericht_anreichern', 'ki_auftraege_beantworten', 'sammelimport');

    $res = ($this->run)('foodalchemist.ablauf.GET', ['vorgang' => 'basisrezept_anreichern']);
    expect($res->success)->toBeTrue()
        ->and($res->data['einstieg'])->toBe('foodalchemist.recipes.ENRICH')
        ->and($res->data['kette'])->toBe(['foodalchemist.recipes.ENRICH', 'foodalchemist.planung_kaskade.WEITER',
            'foodalchemist.planung_kaskade.FREIGABE', 'foodalchemist.recipes.REIFE'])
        ->and(collect($res->data['dossiers'])->pluck('slug')->all())->toContain('workflow.basisrezept_anreichern')
        ->and($res->data['soll_aspekte'])->not->toBeEmpty();
});

it('Antwortschemata werden aus der Prompt-Konfiguration abgeleitet, nicht abgeschrieben', function () {
    $res = ($this->run)('foodalchemist.ablauf.GET', ['vorgang' => 'ki_auftraege_beantworten']);
    $je = $res->data['antwort_schemata']['je_feature'];
    expect($je['recipe.category'])->toBe('{category_id, kategorie_name}')
        ->and($je['recipe.lagerung'])->toContain('storage_type')
        ->and($je)->toHaveKey('gp.naehrwerte')
        ->and($je)->toHaveKey('vk.wording');

    // geschachtelte Klammern bleiben ganz
    expect(VorgangsRegisterService::antwortSchemata(['recipe.'], ['recipe.garverlust']))
        ->toBe(['recipe.garverlust' => '{verluste: {<nummer>: pct}}']);

    // ändert sich der Prompt, ändert sich die Auskunft
    $prompts = config('foodalchemist.prompts');
    $prompts['recipe.category']['task'] = 'Neu: werte = {kategorie_id}.';
    config(['foodalchemist.prompts' => $prompts]);
    expect(VorgangsRegisterService::antwortSchemata(['recipe.'], ['recipe.category']))->toBe(['recipe.category' => '{kategorie_id}']);
});

it('der Zeiger trägt die Stolperfallen aus dem Dossier — für die Werkzeug-Antworten', function () {
    $z = app(VorgangsRegisterService::class)->zeiger('basisrezept_anreichern', $this->rootTeam);
    expect($z['lesen_mit'])->toBe(['tool' => 'foodalchemist.ablauf.GET', 'args' => ['vorgang' => 'basisrezept_anreichern']])
        ->and(implode(' ', $z['stolperfallen']))->toContain('Doppelfragen')->toContain('40 %')->toContain('Pulver im Originalgebinde');
});

it('basisrezept_anlegen: Kette um WEITER ergänzt, Anreicherungs-Dossier angehängt', function () {
    $res = ($this->run)('foodalchemist.ablauf.GET', ['vorgang' => 'basisrezept_anlegen']);
    expect(collect($res->data['dossiers'])->pluck('slug')->all())->toContain('workflow.basisrezept_anreichern');
    $regeln = DB::table('foodalchemist_knowledge_documents')->where('slug', 'workflow.basisrezept_regeln')->value('content_md');
    if ($regeln !== null && str_contains((string) $regeln, 'required_tools')) {
        expect($res->data['kette'])->toContain('foodalchemist.planung_kaskade.WEITER');
    }
});

it('die Einstiegs-Werkzeuge nennen ihren Vorgang schon im ersten Satz (Suchtreffer zeigen nur den)', function () {
    foreach (['foodalchemist.recipes.ENRICH' => 'basisrezept_anreichern', 'foodalchemist.verkaufsrezepte.ENRICH' => 'gericht_anreichern',
        'foodalchemist.ki_auftraege.GET' => 'ki_auftraege_beantworten'] as $tool => $code) {
        $erster = explode('. ', $this->registry->get($tool)->getDescription())[0];
        expect($erster)->toContain('foodalchemist.ablauf.GET(vorgang="' . $code . '")');
    }
});
