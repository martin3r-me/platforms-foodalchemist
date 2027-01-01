<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Livewire\Produktion\ZeitenLuecken;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeContainer as Behaelter;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeIngredient;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep as Schritt;
use Platform\FoodAlchemist\Models\FoodAlchemistServierform;
use Platform\FoodAlchemist\Services\Preis\CatalogPricingService;
use Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService;
use Platform\FoodAlchemist\Services\Produktion\ZeitenLueckenService;
use Platform\FoodAlchemist\Services\Rezept\DarreichungService;
use Platform\FoodAlchemist\Services\Rezept\RecipeStepService;
use Platform\FoodAlchemist\Services\TeamSettingsService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/** Zeiten belastbar machen (Dominique 01.01.2027): Lückenbericht, Packzeit-Preisvorschau, Schutz gepflegter Zeiten. */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->actingAs($this->user = $this->makeUser($this->rootTeam));
    app(TeamSettingsService::class)->update($this->rootTeam, ['stundensatz_eur' => 60]);
    $this->tool = function (string $name, array $a, $team = null) {
        $team ??= $this->rootTeam;

        return app(ToolRegistry::class)->get($name)->execute($a, new ToolContext($team->id === $this->rootTeam->id ? $this->user : $this->makeUser($team, 'Kind'), $team));
    };
    $this->rezept = $this->makeRecipe($this->rootTeam, 'Sauce: Curry', ['yield_kg' => 10, 'status' => 'draft', 'temperature' => 'warm']);
    app(RecipeStepService::class)->sync($this->rezept, [
        ['text' => 'Zwiebeln schneiden', 'zeit_art' => 'einmal', 'zeit_je_kg_min' => 5, 'zeit_quelle' => 'ki'],
        ['text' => 'Anbraten', 'zeit_art' => 'je_durchgang', 'zeit_fix_min' => 10, 'zeit_quelle' => 'manual'],
        ['text' => 'Abschmecken'],
    ]);
    [$this->s1, $this->s2, $this->s3] = Schritt::where('recipe_id', $this->rezept->id)->orderBy('position')->get()->all();
    $this->gerichtMit = function (?array $zeiten, array $dar = []) {
        $g = $this->makeRecipe($this->rootTeam, 'Curry im Teller', ['is_sales_recipe' => true, 'sales_unit_count' => 1, 'yield_kg' => 0.2]);
        FoodAlchemistRecipeIngredient::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $g->id, 'referenced_recipe_id' => $this->rezept->id, 'raw_text' => 'Sauce',
            'display_name' => 'Sauce', 'quantity' => '200', 'unit_vocab_id' => $this->unitG($this->rootTeam)->id, 'position' => 1]);
        $g->forceFill(['yield_kg' => 0.2])->save();
        $form = FoodAlchemistServierform::create(['team_id' => $this->rootTeam->id, 'code' => 'b'.$g->id, 'label' => 'Buffet']);
        $d = app(DarreichungService::class)->anlegen($this->rootTeam, $g->id, $form->id, ['unit_count' => 1]);
        FoodAlchemistRecipeDarreichung::whereKey($d->id)->update($dar + ['is_standard' => true, 'arbeitszeiten' => $zeiten === null ? null : json_encode($zeiten)]);

        return [$g, $d->fresh()];
    };
});

it('nennt fehlende Angaben je Rezept und Feld, zählt alle Rezepte und schreibt nichts', function () {
    [$g] = ($this->gerichtMit)(null);
    $fremd = $this->makeRecipe($this->childA, 'Fremdes Rezept');
    $vorher = [DB::table('foodalchemist_recipes')->get()->toJson(), DB::table('foodalchemist_recipe_steps')->get()->toJson()];

    $r = ($this->tool)('foodalchemist.zeiten_luecken.GET', []);
    expect($r->success)->toBeTrue();
    $b = $r->data;
    $luecken = collect($b['rezepte'])->keyBy('id')->map(fn ($x) => $x['luecken']);
    expect($luecken[$this->rezept->id])->toContain('schrittzeit_fehlt', 'regeneration_dauer', 'regeneration_behaelter', 'packen_ohne_behaelter')->not->toContain('schrittzeit_nur_ki')
        ->and($luecken[$g->id])->toBe(['arbeitszeiten_fehlen', 'packzeit_fehlt'])
        ->and($b['schritte'])->toMatchArray(['gesamt' => 3, 'ohne_zeit' => 1, 'ki' => 1, 'manual' => 1, 'gemessen' => 0])
        ->and($b['rezepte_geprueft']['gerichte'])->toBe(1)
        ->and([DB::table('foodalchemist_recipes')->get()->toJson(), DB::table('foodalchemist_recipe_steps')->get()->toJson()])->toBe($vorher);
    expect($luecken->has($fremd->id))->toBeFalse();

    $nur = ($this->tool)('foodalchemist.zeiten_luecken.GET', ['luecke' => 'packzeit_fehlt'])->data;
    expect(array_column($nur['rezepte'], 'id'))->toBe([$g->id])
        ->and(($this->tool)('foodalchemist.zeiten_luecken.GET', ['luecke' => 'quatsch'])->success)->toBeFalse();
});

it('meldet keine Lücke, wo das Packen gepflegt oder kalt serviert wird', function () {
    [$g] = ($this->gerichtMit)([['use_case' => 'packen', 'basis' => 'auftragszeile', 'ort' => 'kueche', 'wert' => 10]]);
    $this->rezept->forceFill(['temperature' => 'kalt'])->save();
    $l = collect(app(ZeitenLueckenService::class)->bericht($this->rootTeam)['rezepte'])->keyBy('id');
    expect($l->has($g->id))->toBeFalse()->and($l[$this->rezept->id]['luecken'])->not->toContain('regeneration_dauer');
});

it('zeigt die Lücken in der Oberfläche', function () {
    Livewire::test(ZeitenLuecken::class)->assertSee('Zeiten nachtragen')->assertSee('Sauce: Curry')
        ->call('waehle', 'packzeit_fehlt')->assertSet('luecke', 'packzeit_fehlt')->assertDontSee('Sauce: Curry');
    expect(route('foodalchemist.produktion.zeiten-luecken', absolute: false))->toContain('/produktion/zeiten-luecken');
});

it('rechnet die Packzeit-Vorschau wie der echte Preis danach und speichert nichts', function (bool $imGlas, string $basis, float $minuten, float $wert) {
    app(TeamSettingsService::class)->update($this->rootTeam, ['vk_methode' => 'vollkosten']);
    $eimer = DB::table('foodalchemist_vocab_containers')->insertGetId(['uuid' => (string) Str::uuid7(), 'team_id' => $this->rootTeam->id, 'slug' => 'eimer', 'name' => 'Eimer', 'sort_order' => 1,
        'familie' => 'Eimer', 'volumen_l' => 10, 'nutzfaktor' => 0.9, 'max_fuellgewicht_kg' => 10, 'eignung' => json_encode(['abfuellen', 'transport']), 'created_at' => now(), 'updated_at' => now()]);
    Behaelter::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $this->rezept->id, 'zweck' => 'transport', 'container_vocab_id' => $eimer, 'referenz_menge_kg' => 5, 'skalierung' => Behaelter::SKALIERUNG_FLAECHE]);
    $this->s3->update(['zeit_art' => 'einmal', 'zeit_fix_min' => 1]);
    $glas = $this->makeGp($this->rootTeam, 'Weckglas 290 ml');
    [$g, $d] = ($this->gerichtMit)([['use_case' => 'abfuellen', 'basis' => 'einheit', 'ort' => 'kueche', 'wert' => 6]], ['ek_portion' => 2] + ($imGlas ? ['vessel_gp_id' => $glas->id] : []));
    $vorher = $d->fresh()->arbeitszeiten;

    $z = ($this->tool)('foodalchemist.packzeit_preise.PREVIEW', ['minuten_je_behaelter' => 3, 'sekunden_je_glas' => 30, 'recipe_ids' => [$g->id]])->data['zeilen'][0];
    expect($z)->toHaveKey('vollkosten_neu')->and($z['basis'])->toBe($basis)->and((float) $z['packzeit_min'])->toBe($minuten)->and($d->fresh()->arbeitszeiten)->toBe($vorher);

    app(DarreichungService::class)->aktualisieren($this->rootTeam, $d->id, ['arbeitszeiten' => [...$vorher, ['use_case' => 'packen', 'basis' => $basis, 'ort' => 'kueche', 'wert' => $wert]]]);
    DB::table('foodalchemist_recipe_presentations')->where('id', $d->id)->update(['ek_portion' => 2]);
    Cache::flush();
    $echt = app(CatalogPricingService::class)->catalogPrice($this->rootTeam, $d->fresh());
    expect($echt['vollkosten']['lohn_teile'])->toHaveKey('packen')
        ->and(abs($echt['vollkosten']['hk2'] - $z['vollkosten_neu']))->toBeLessThan(0.001)
        ->and($echt['sales_net'])->toBe($z['preis_neu'])->and($z['preis_neu'])->toBeGreaterThan($z['preis_heute']);
})->with([
    'im Glas' => [true, 'einheit', 50.0, 30.0],
    'im Behälter' => [false, 'transportbehaelter', 12.0, 3.0],   // 20 kg ÷ 5 kg = 4 Behälter
]);

it('schützt gemessene und von Hand gepflegte Zeiten vor der KI', function () {
    $r = ($this->tool)('foodalchemist.recipe_steps.PUT', ['recipe_id' => $this->rezept->id, 'zeit_quelle' => 'gemessen', 'zeiten' => [['id' => $this->s1->id, 'zeit_je_kg_min' => 7]]]);
    expect($r->success)->toBeTrue()->and($this->s1->fresh()->zeit_quelle)->toBe('gemessen');
    $r = app(RezeptZeitenService::class)->setzeSchrittZeiten($this->rezept, [['id' => $this->s1->id, 'zeit_je_kg_min' => 1], ['id' => $this->s2->id, 'zeit_fix_min' => 1]], 'ki');
    expect($r['geschuetzt'])->toBe(2)->and($this->s1->fresh()->zeit_je_kg_min)->toBe(7.0)->and($this->s2->fresh()->zeit_fix_min)->toBe(10.0)
        ->and(app(RecipeStepService::class)->hatGeschuetzteZeiten($this->rezept))->toBeTrue();
});
