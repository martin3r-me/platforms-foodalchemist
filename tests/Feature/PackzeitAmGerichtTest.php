<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Platform\FoodAlchemist\Livewire\Verkauf\VkModal;
use Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeContainer as RC;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeIngredient;
use Platform\FoodAlchemist\Models\FoodAlchemistServierform;
use Platform\FoodAlchemist\Services\Bestellung\OrderCostingService;
use Platform\FoodAlchemist\Services\Preis\VollkostenVkService;
use Platform\FoodAlchemist\Services\Produktion\ProductionTimeService;
use Platform\FoodAlchemist\Services\Rezept\DarreichungService;
use Platform\FoodAlchemist\Services\Rezept\DarreichungsZeitService;
use Platform\FoodAlchemist\Services\TeamSettingsService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Packzeit am Gericht (Dominique 01.01.2027): die Küche geht bis zur Rampe. Packen ist direkter Küchenlohn an der
 * Darreichung, gerechnet je Transportbehälter der Komponenten.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->actingAs($this->makeUser($this->rootTeam));
    app(TeamSettingsService::class)->update($this->rootTeam, ['stundensatz_eur' => 60]);

    $this->eimer = DB::table('foodalchemist_vocab_containers')->insertGetId([
        'uuid' => (string) Str::uuid7(), 'team_id' => $this->rootTeam->id,
        'slug' => 'eimer_10_l', 'name' => 'Eimer 10 l', 'sort_order' => 1, 'familie' => 'Eimer',
        'volumen_l' => 10, 'nutzfaktor' => 0.9, 'max_fuellgewicht_kg' => 10,
        'eignung' => json_encode(['abfuellen', 'transport']), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->behaelterAn = fn ($recipe, string $zweck, float $ref) => RC::create([
        'team_id' => $recipe->team_id, 'recipe_id' => $recipe->id, 'zweck' => $zweck,
        'container_vocab_id' => $this->eimer, 'referenz_menge_kg' => $ref, 'skalierung' => RC::SKALIERUNG_FLAECHE,
    ]);

    // Gericht: 90 g Sauce + 50 g Reis je Portion. 100 Portionen ⇒ 9 kg Sauce, 5 kg Reis.
    $this->sauce = $this->makeRecipe($this->rootTeam, 'Sauce: Curry', ['yield_kg' => 10]);
    $this->reis = $this->makeRecipe($this->rootTeam, 'Reis: Basmati', ['yield_kg' => 10]);
    $this->gericht = $this->makeRecipe($this->rootTeam, 'Curry mit Reis', ['is_sales_recipe' => true, 'sales_unit_count' => 1, 'yield_kg' => 0.14]);
    foreach ([[$this->sauce, '90'], [$this->reis, '50']] as $i => [$sub, $menge]) {
        FoodAlchemistRecipeIngredient::create([
            'team_id' => $this->rootTeam->id, 'recipe_id' => $this->gericht->id, 'referenced_recipe_id' => $sub->id,
            'raw_text' => $sub->name, 'display_name' => $sub->name, 'quantity' => $menge, 'unit_vocab_id' => $this->unitG($this->rootTeam)->id, 'position' => $i + 1,
        ]);
    }
    $this->gericht->forceFill(['yield_kg' => 0.14])->save();
    $form = FoodAlchemistServierform::create(['team_id' => $this->rootTeam->id, 'code' => 'buffet', 'label' => 'Buffet']);
    $this->dar = app(DarreichungService::class)->anlegen($this->rootTeam, $this->gericht->id, $form->id, ['unit_count' => 1]);

    $this->setze = fn (array $zeiten) => app(DarreichungService::class)->aktualisieren($this->rootTeam, $this->dar->id, ['arbeitszeiten' => $zeiten]);
    $this->rechne = fn () => app(ProductionTimeService::class)->calculateForBatches($this->rootTeam, $this->gericht->fresh(), 100);
    $this->packen = ['use_case' => 'packen', 'basis' => 'transportbehaelter', 'ort' => 'kueche', 'wert' => 3];
});

it('rechnet Packen je Transportbehälter, mit Rückgriff auf den Abfüllbehälter', function () {
    ($this->behaelterAn)($this->sauce, 'transport', 3.0);    // 9 kg ÷ 3 = 3
    ($this->behaelterAn)($this->sauce, 'abfuellen', 9.0);    // zählt nicht: Transport geht vor
    ($this->behaelterAn)($this->reis, 'abfuellen', 2.5);     // 5 kg ÷ 2,5 = 2, kein Transport gepflegt
    ($this->setze)([$this->packen]);

    $r = ($this->rechne)();
    $posten = $r['bloecke']['anrichten']['formen'][0]['posten'][0];
    expect($posten['menge'])->toBe(5.0)->and($posten['minuten'])->toBe(15.0)
        ->and($r['bloecke']['packen']['minuten'])->toBe(15.0)
        ->and($r['bloecke']['anrichten']['minuten'])->toBe(0.0)
        ->and($r['active_person_minutes'])->toBe(15.0)
        ->and($r['vor_ort_minutes'])->toBe(0.0)
        ->and($r['time_complete'])->toBeTrue();
});

it('meldet eine Lücke statt null, wenn einer Komponente der Behälter fehlt', function () {
    ($this->behaelterAn)($this->sauce, 'transport', 3.0);
    ($this->setze)([$this->packen]);

    $r = ($this->rechne)();
    expect($r['time_complete'])->toBeFalse()
        ->and($r['bloecke']['anrichten']['formen'][0]['posten'][0]['menge'])->toBeNull()
        ->and(implode(' ', $r['warnings']))->toContain('Packen: Transportbehälter fehlt', 'Reis: Basmati')
        ->not->toContain('Sauce: Curry');
});

it('trennt Abfüllen, Packen und Anrichten ohne Doppelzählung', function () {
    ($this->setze)([
        ['use_case' => 'abfuellen', 'basis' => 'einheit', 'ort' => 'kueche', 'wert' => 6],     // 10 min
        ['use_case' => 'packen', 'basis' => 'auftragszeile', 'ort' => 'kueche', 'wert' => 15],
        ['use_case' => 'anrichten_teller', 'basis' => 'portion', 'ort' => 'kueche', 'wert' => 12],   // 20 min
    ]);
    $b = ($this->rechne)()['bloecke'];
    expect([$b['abfuellen']['minuten'], $b['packen']['minuten'], $b['anrichten']['minuten']])->toBe([10.0, 15.0, 20.0])
        ->and(($this->rechne)()['active_person_minutes'])->toBe(45.0);
});

it('führt Packen als Küchenlohn in Gerichtslohn und Vollkosten, je Rolle bewertet', function () {
    $lohn = fn () => app(OrderCostingService::class)->lohnFuerGericht($this->rootTeam, $this->gericht->fresh(), 100, null, $this->dar->id)['teile_je_portion'];
    $zeile = ['use_case' => 'packen', 'basis' => 'auftragszeile', 'ort' => 'kueche', 'wert' => 60];
    ($this->setze)([]);
    expect((float) ($lohn()['packen'] ?? 0))->toBe(0.0);          // ohne Packzeit kein Packlohn

    ($this->setze)([$zeile]);
    $team = $lohn()['packen'];
    expect($team)->toBeGreaterThan(0.0)->and(VollkostenVkService::KUECHE)->toContain('packen');

    $hilfe = FoodAlchemistKitchenRole::create(['team_id' => $this->rootTeam->id, 'slug' => 'kuechenhilfe', 'name' => 'Küchenhilfe', 'stundensatz_eur' => 30]);
    ($this->setze)([$zeile + ['rolle_id' => $hilfe->id]]);
    expect(round($lohn()['packen'] / $team, 2))->toBe(0.5);
});

it('lässt Packen nur in der Küche zu und Transportbehälter nur beim Packen', function () {
    $svc = app(DarreichungsZeitService::class);
    expect(fn () => $svc->normalisieren([['ort' => 'vor_ort'] + $this->packen]))->toThrow(RuntimeException::class, 'Küchenarbeit')
        ->and(fn () => $svc->normalisieren([['use_case' => 'abfuellen'] + $this->packen]))->toThrow(RuntimeException::class, 'Transportbehälter');
});

it('schlägt in der Oberfläche beim Packen den Transportbehälter vor', function () {
    ($this->setze)([['use_case' => 'abfuellen', 'basis' => 'einheit', 'ort' => 'kueche', 'wert' => 6]]);
    Livewire::test(VkModal::class)->call('oeffnen', $this->gericht->id)
        ->assertSee('Transportbehälter (min)')
        ->set('darZeitForm.'.$this->dar->id.'.0.use_case', 'packen')
        ->assertSet('darZeitForm.'.$this->dar->id.'.0.basis', 'transportbehaelter')
        ->set('darZeitForm.'.$this->dar->id.'.0.wert', '3')
        ->call('darZeitenSpeichern', $this->dar->id)->assertSet('fehler', null);
    expect($this->dar->fresh()->arbeitszeiten[0]['use_case'])->toBe('packen');
});
