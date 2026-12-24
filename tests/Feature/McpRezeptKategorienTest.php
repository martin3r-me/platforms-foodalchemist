<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeCategory;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeMainGroup;
use Platform\FoodAlchemist\Models\FoodAlchemistRule;
use Platform\FoodAlchemist\Support\MasterTeam;
use Platform\FoodAlchemist\Support\RezeptTypVokabular;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/** office #5292 — Rezept-Kategorien per MCP lesen, anlegen, umbenennen, sortieren (kein Löschen). */
beforeEach(function () {
    $this->seedTeamHierarchy();
    config(['foodalchemist.master_team_id' => $this->rootTeam->id]);
    MasterTeam::flush();
    $this->hg = FoodAlchemistRecipeMainGroup::create(['team_id' => null, 'code' => 'test_mischungen', 'label' => 'Test Mischungen', 'sort_order' => 1]);
    $kontext = fn ($team, string $rolle = 'owner') => new ToolContext($this->makeUser($team, 'Nutzer '.$rolle, $rolle), $team);
    $this->master = $kontext($this->rootTeam);
    $this->kindA = $kontext($this->childA);
    $this->kindB = $kontext($this->childB);
    $this->run = fn (string $verb, array $a, ?ToolContext $k = null) => app(ToolRegistry::class)
        ->get("foodalchemist.vocab_recipe_categories.{$verb}")->execute($a, $k ?? $this->master);
    $this->neu = fn (string $label, ?ToolContext $k = null) => ($this->run)('POST', ['main_group_id' => $this->hg->id, 'label' => $label], $k);
    $this->liste = fn (?ToolContext $k = null, array $a = []) => collect(($this->run)('GET', ['main_group_id' => $this->hg->id] + $a, $k)->data['hauptgruppen'][0]['kategorien']);
});

it('GET: leere Kategorien und leere Hauptgruppen stehen in der Liste, Rezepte sind gezählt', function () {
    $voll = ($this->neu)('Butter')->data['id'];
    $leer = ($this->neu)('Panade')->data['id'];
    $this->makeRecipe($this->rootTeam, 'Buttermischung: Kräuter', ['category_id' => $voll]);
    $ohne = FoodAlchemistRecipeMainGroup::create(['team_id' => null, 'code' => 'test_leer', 'label' => 'Test Leer', 'sort_order' => 2]);

    expect(($this->liste)()->pluck('anzahl_rezepte', 'id')->all())->toBe([$voll => 1, $leer => 0])
        ->and(($this->liste)(null, ['nur_leere' => true])->pluck('id')->all())->toBe([$leer]);
    $alle = collect(($this->run)('GET', [])->data['hauptgruppen']);
    expect($alle->firstWhere('id', $ohne->id)['kategorien'])->toBe([])
        ->and($alle->firstWhere('id', $this->hg->id)['anzahl_rezepte'])->toBe(1)
        ->and(($this->run)('GET', ['main_group_id' => 999999])->errorCode)->toBe('NOT_FOUND');
});

it('GET zählt nur Rezepte, die das Team sieht', function () {
    $id = ($this->neu)('Butter')->data['id'];
    $this->makeRecipe($this->childB, 'Buttermischung: Fremd', ['category_id' => $id]);

    expect(($this->liste)($this->kindA)->first()['anzahl_rezepte'])->toBe(0)
        ->and(($this->liste)($this->kindB)->first()['anzahl_rezepte'])->toBe(1);
});

it('POST: Master legt global an, ein anderes Team nur für sich; ans Ende sortiert', function () {
    $g = ($this->neu)('Panade');
    $e = ($this->neu)('Hausmischung', $this->kindA);

    expect($g->success)->toBeTrue($g->error ?? '')->and($g->data['global'])->toBeTrue()
        ->and(FoodAlchemistRecipeCategory::find($g->data['id'])->team_id)->toBeNull()
        ->and($e->data['global'])->toBeFalse()
        ->and(FoodAlchemistRecipeCategory::find($e->data['id'])->team_id)->toBe($this->childA->id)
        ->and($e->data['sort_order'])->toBeGreaterThan($g->data['sort_order'])
        ->and(($this->liste)($this->kindA)->pluck('pflegbar', 'label')->all())->toBe(['Panade' => false, 'Hausmischung' => true])
        ->and(($this->liste)($this->kindB)->pluck('label')->all())->toBe(['Panade']);
});

it('Unter einer team-eigenen Hauptgruppe bleibt auch die Kategorie des Masters team-eigen', function () {
    $eigene = FoodAlchemistRecipeMainGroup::create(['team_id' => $this->rootTeam->id, 'code' => 'test_eigen', 'label' => 'Test Eigen', 'sort_order' => 3]);
    $r = ($this->run)('POST', ['main_group_id' => $eigene->id, 'label' => 'X']);

    expect(FoodAlchemistRecipeCategory::find($r->data['id'])->team_id)->toBe($this->rootTeam->id);
});

it('Dubletten: gleicher Name in der Hauptgruppe wird mit vorhandener ID abgewiesen, in einer anderen nicht', function () {
    $id = ($this->neu)('Gewürzmischung')->data['id'];
    foreach (['Gewürzmischung', ' gewürzmischung ', 'GEWÜRZMISCHUNG'] as $name) {
        foreach ([$this->master, $this->kindA] as $k) {
            $r = ($this->neu)($name, $k);
            expect($r->success)->toBeFalse($name)->and($r->errorCode)->toBe('DUPLICATE')->and($r->error)->toContain("ID {$id}");
        }
    }
    $butter = ($this->neu)('Butter')->data['id'];
    expect(($this->run)('PUT', ['id' => $butter, 'felder' => ['label' => 'gewürzmischung']])->errorCode)->toBe('DUPLICATE')
        ->and(FoodAlchemistRecipeCategory::find($butter)->label)->toBe('Butter')
        ->and(($this->run)('PUT', ['id' => $id, 'felder' => ['label' => 'Gewürz-Mischung']])->success)->toBeTrue();

    $andere = FoodAlchemistRecipeMainGroup::create(['team_id' => null, 'code' => 'test_andere', 'label' => 'Test Andere', 'sort_order' => 4]);
    expect(($this->run)('POST', ['main_group_id' => $andere->id, 'label' => 'Butter'])->success)->toBeTrue();
});

it('Dubletten: ein gelöschter eigener Name gibt einen klaren Fehler statt eines Datenbankfehlers', function () {
    $id = ($this->neu)('Hausmischung', $this->kindA)->data['id'];
    FoodAlchemistRecipeCategory::find($id)->delete();

    expect(($this->neu)('Hausmischung', $this->kindA)->errorCode)->toBe('DUPLICATE');
});

it('PUT: umbenennen lässt Technik, Code und Rezepte stehen', function () {
    $id = ($this->run)('POST', ['main_group_id' => $this->hg->id, 'label' => 'Panade', 'technik' => 'panieren'])->data['id'];
    $rezept = $this->makeRecipe($this->rootTeam, 'Panade: Panko', ['category_id' => $id]);
    $r = ($this->run)('PUT', ['id' => $id, 'felder' => ['label' => 'Panaden']]);
    $kat = FoodAlchemistRecipeCategory::find($id);

    expect($r->success)->toBeTrue($r->error ?? '')->and($kat->label)->toBe('Panaden')
        ->and($kat->technik)->toBe('panieren')->and($kat->code)->toBe('panade')
        ->and((int) $rezept->fresh()->category_id)->toBe($id)
        ->and(($this->run)('PUT', ['id' => $id, 'felder' => ['label' => ' ']])->errorCode)->toBe('VALIDATION_ERROR')
        ->and(($this->run)('PUT', ['id' => $id, 'felder' => ['team_id' => 5]])->errorCode)->toBe('VALIDATION_ERROR');
});

it('REORDER: vollständige Liste sortiert, unvollständige oder doppelte ändert nichts', function () {
    [$a, $b, $c] = array_map(fn ($l) => ($this->neu)($l)->data['id'], ['A1', 'B1', 'C1']);
    $sortiere = fn (array $ids) => ($this->run)('REORDER', ['main_group_id' => $this->hg->id, 'ids' => $ids]);

    expect($sortiere([$c, $a, $b])->success)->toBeTrue()
        ->and(($this->liste)()->pluck('id')->all())->toBe([$c, $a, $b]);
    foreach ([[$a, $b], [$a, $a, $b, $c], [$a, $b, $c, 999999]] as $falsch) {
        expect($sortiere($falsch)->errorCode)->toBe('VALIDATION_ERROR');
    }
    expect(($this->liste)()->pluck('id')->all())->toBe([$c, $a, $b]);
});

it('Rechte: globale und fremde Kategorien ändert und sortiert ein anderes Team nicht', function () {
    $global = ($this->neu)('Panade')->data['id'];
    $vonA = ($this->neu)('Hausmischung', $this->kindA)->data['id'];
    $vonA2 = ($this->neu)('Zweite', $this->kindA)->data['id'];

    expect(($this->run)('PUT', ['id' => $global, 'felder' => ['label' => 'Fremd']], $this->kindA)->errorCode)->toBe('ACCESS_DENIED')
        ->and(($this->run)('PUT', ['id' => $vonA, 'felder' => ['label' => 'Fremd']], $this->kindB)->errorCode)->toBe('NOT_FOUND')
        ->and(($this->run)('REORDER', ['main_group_id' => $this->hg->id, 'ids' => [$vonA, $global, $vonA2]], $this->kindA)->errorCode)->toBe('ACCESS_DENIED')
        ->and(($this->run)('REORDER', ['main_group_id' => $this->hg->id, 'ids' => [$vonA2, $vonA]], $this->kindA)->success)->toBeTrue()
        ->and(($this->liste)($this->kindA)->pluck('id')->all())->toBe([$global, $vonA2, $vonA])
        ->and(FoodAlchemistRecipeCategory::find($global)->label)->toBe('Panade');
});

it('Rechte: eine reine Lese-Rolle liest, schreibt aber nicht; ein Lösch-Werkzeug gibt es nicht', function () {
    $leser = new ToolContext($this->makeUser($this->rootTeam, 'Leser', 'viewer'), $this->rootTeam);

    expect(($this->run)('GET', [], $leser)->success)->toBeTrue()
        ->and(($this->neu)('Verboten', $leser)->success)->toBeFalse()
        ->and(FoodAlchemistRecipeCategory::where('label', 'Verboten')->exists())->toBeFalse()
        ->and(app(ToolRegistry::class)->get('foodalchemist.vocab_recipe_categories.DELETE'))->toBeNull();
});

it('Typ „Panade“ steht in recipe_typen.GET; die Regel bleibt aktiv, ein zweiter Lauf schreibt keine neue Version', function () {
    RezeptTypVokabular::vergessen();
    $r = app(ToolRegistry::class)->get('foodalchemist.recipe_typen.GET')->execute([], $this->kindA);
    $regel = fn () => FoodAlchemistRule::query()->whereNull('team_id')->where('schluessel', 'basisrezept.1.2.typ')->first();
    $vorher = $regel()->version;
    (require dirname(__DIR__, 2).'/database/migrations/2027_02_06_100000_regel_basisrezept_typ_panade.php')->up();

    expect($r->data['typen'])->toContain('Panade')->toContain('Topping')
        ->and($regel()->aktiv)->toBeTrue()->and($regel()->version)->toBe($vorher);
});
