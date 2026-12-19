<?php

use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Platform\FoodAlchemist\Livewire\Recipes\RecipeModal;
use Platform\FoodAlchemist\Livewire\Recipes\StepEditor;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep;
use Platform\FoodAlchemist\Tests\Support\GeraeteWelt;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class, GeraeteWelt::class);

/** Spec Geräte/Ansatz §9 — der Block „Produktion: Geräte, Zeiten, Lohn" im Rezept-Modal und die Zeiten im Schritt-Editor. */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->geraeteTeam($this->rootTeam);
    $this->gulasch = $this->gulasch($this->rootTeam);
});

it('zeigt Geräte, Küche, Zeiten aus den Schritten, Standardlohn und Vorschau 10 kg / Standard / 600 kg in einem Block', function () {
    Livewire::test(RecipeModal::class)->call('oeffnen', $this->gulasch->id)->call('tabLaden', 'preparation')
        ->assertSee('Produktion: Geräte, Zeiten, Lohn')
        ->assertSee('In deiner Küche:')
        ->assertSee('iVario 150 l = 120 kg', false)
        ->assertSee('aus den Schritten')
        ->assertSee('Produktionslohn bei Standardansatz (Kippbratpfanne 290 l, 232 kg)', false)
        ->assertSeeHtml('data-vorschau-zeile="10"')
        ->assertSeeHtml('data-vorschau-zeile="232"')
        ->assertSeeHtml('data-vorschau-zeile="600"')
        ->set('vorschauKg', '120')
        ->assertSeeHtml('data-vorschau-zeile="120"')
        ->assertSee('3 h 22');   // Klickdummy: 120 kg im iVario, 202 min Lohnzeit
});

it('Speichern ohne Änderung an den Zeiten macht sie nicht manuell, Füllgrad und Standard landen am Gerät', function () {
    $ivario = $this->typId('iVario');
    Livewire::test(RecipeModal::class)->call('oeffnen', $this->gulasch->id)->call('tabLaden', 'preparation')
        ->set('form.geraete_pivot.'.$ivario.'.fuellgrad_pct', 90)
        ->set('form.standard_geraet', (string) $ivario)
        ->call('speichern')->assertSet('fehler', null);

    $z = DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $this->gulasch->id)->where('equipment_id', $ivario)->first();
    expect((int) $z->fuellgrad_pct)->toBe(90)->and((bool) $z->ist_standard)->toBeTrue()
        ->and($this->gulasch->fresh()->zeiten_quelle)->not->toBe('manuell');
});

it('eine Zeit von Hand im Block gilt als manuell, „Aus den Schritten rechnen" hebt das auf', function () {
    $lw = Livewire::test(RecipeModal::class)->call('oeffnen', $this->gulasch->id)->call('tabLaden', 'preparation')
        ->set('form.setup_time_min', 40)->call('speichern')->assertSet('fehler', null);
    expect($this->gulasch->fresh()->zeiten_quelle)->toBe('manuell');

    $lw->call('zeitenAusSchritten')->assertSet('form.setup_time_min', 15);
    expect($this->gulasch->fresh()->zeiten_quelle)->not->toBe('manuell')->and($this->gulasch->fresh()->setup_time_min)->toBe(15);
});

it('Schritt-Editor: Art-Knopf und Minuten schreiben die Schrittzeit (Quelle manual) und das Rezept zieht nach', function () {
    $step = FoodAlchemistRecipeStep::where('recipe_id', $this->gulasch->id)->where('zeit_art', 'einmal')->orderBy('position')->firstOrFail();
    $erwartet = (int) $this->gulasch->setup_time_min - (int) $step->zeit_fix_min + 25;

    Livewire::test(StepEditor::class, ['recipeId' => $this->gulasch->id])
        ->assertSeeHtml('data-step-zeit="'.$step->id.'"')
        ->set("zeiten.{$step->id}.fix", '25')
        ->assertDispatched('schritte-gespeichert');

    expect((float) $step->fresh()->zeit_fix_min)->toBe(25.0)->and($step->fresh()->zeit_quelle)->toBe('manual')
        ->and($this->gulasch->fresh()->setup_time_min)->toBe($erwartet);

    Livewire::test(StepEditor::class, ['recipeId' => $this->gulasch->id])->call('zeitArtSetzen', $step->id, 'passiv');
    expect($step->fresh()->zeit_art)->toBe('passiv')->and($step->fresh()->zeit_je_kg_min)->toBeNull();
});

it('Schritt-Editor: passiver Schritt hat den Schalter „belegt Gerät“ ↔ „parallel“ (Entscheid 19.12.2026)', function () {
    $step = FoodAlchemistRecipeStep::where('recipe_id', $this->gulasch->id)->where('zeit_art', 'passiv')->firstOrFail();
    expect($step->belegt_geraet)->toBeNull()->and($step->belegtGeraet())->toBeTrue();   // „Schmoren“ aus dem Text

    Livewire::test(StepEditor::class, ['recipeId' => $this->gulasch->id])
        ->assertSeeHtml('data-step-belegt-geraet')->assertSee('belegt Gerät')
        ->call('belegtGeraetUmschalten', $step->id)
        ->assertSee('parallel');
    expect($step->fresh()->belegt_geraet)->toBeFalse();
});

it('Teamprofil: Größen stehen unter ihrem Gerät, eine Anzahl hakt die Größe an, ein Zustandswechsel behält sie', function () {
    $iv100 = DB::table('foodalchemist_vocab_kitchen_equipment')->where('parent_id', $this->typId('iVario'))->where('volumen_l', 100)->value('id');
    $lw = Livewire::test(\Platform\FoodAlchemist\Livewire\Settings\Teamprofil::class)
        ->assertSeeHtml('data-teamprofil-variante="'.$this->typId('iVario').'"')
        ->call('anzahlSetzen', $iv100, '2');
    $zeile = fn () => DB::table('foodalchemist_team_profile_equipment')->where('equipment_id', $iv100)->whereNull('deleted_at')->first();
    expect($zeile()->status)->toBe('vorhanden')->and((int) $zeile()->anzahl)->toBe(2);

    $lw->call('equipmentSetzen', $iv100, 'nicht_vorhanden');
    expect($zeile()->status)->toBe('nicht_vorhanden')->and((int) $zeile()->anzahl)->toBe(2);
});

it('Einstellungen: Größe je Gerät anlegen, Zuschlag nur am eigenen Gerätetyp', function () {
    $topf = $this->typId('Topf');
    Livewire::test(\Platform\FoodAlchemist\Livewire\Settings\Behaelter::class)
        ->assertSee('Größen je Gerät')
        ->set('groesseNeu.'.$topf, '80')->call('groesseAnlegen', $topf)->assertSet('fehler', null);
    expect(DB::table('foodalchemist_vocab_kitchen_equipment')->where('parent_id', $topf)->where('volumen_l', 80)->exists())->toBeTrue();

    $eigen = \Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment::create(['team_id' => $this->rootTeam->id, 'slug' => 'raeucherofen', 'name' => 'Räucherofen',
        'group_name' => 'Garen', 'kapazitaet_art' => 'volumen'])->id;
    Livewire::test(\Platform\FoodAlchemist\Livewire\Settings\Behaelter::class)->call('zuschlagSetzen', $eigen, '15')->assertSet('fehler', null);
    expect((float) DB::table('foodalchemist_vocab_kitchen_equipment')->where('id', $eigen)->value('zuschlag_je_durchgang_min'))->toBe(15.0);

    Livewire::test(\Platform\FoodAlchemist\Livewire\Settings\Behaelter::class)->call('zuschlagSetzen', $topf, '15')
        ->assertSet('fehler', 'Geräte aus dem Standard-Vokabular pflegt das Plattform-Team; eigene Varianten kannst du ändern.');
});
