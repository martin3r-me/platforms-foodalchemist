<?php

use Illuminate\Support\Facades\DB;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment;
use Platform\FoodAlchemist\Services\Produktion\GeraeteKatalogService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/** Nachtrag 2027_01_20_100002: Gehört das Geräte-Vokabular einem Team (foodalchemist.io: BHG.DIGITAL), kommen die Varianten dorthin. */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->katalog = app(GeraeteKatalogService::class);
});

it('ohne Vokabular: kein Besitzer, nichts anzulegen', function () {
    expect($this->katalog->standardBesitzer())->toBeFalse();
});

it('Team-Vokabular: Varianten und der neue Typ iVario gehören dem Team, ein zweiter Lauf legt nichts an', function () {
    $tid = $this->rootTeam->id;
    foreach (['topf' => 'Topf', 'kippbratpfanne' => 'Kippbratpfanne', 'kombidaempfer' => 'Kombidämpfer', 'pfanne' => 'Pfanne'] as $slug => $name) {
        FoodAlchemistVocabKochequipment::create(['team_id' => $tid, 'slug' => $slug, 'name' => $name, 'group_name' => 'Garen']);
    }
    expect($this->katalog->standardBesitzer())->toBe($tid);

    $r = $this->katalog->standardVariantenAnlegen($tid);
    $tab = fn () => DB::table('foodalchemist_vocab_kitchen_equipment');
    $topf = $tab()->where('team_id', $tid)->where('slug', 'topf')->first();
    expect($r['varianten_neu'])->toBeGreaterThan(10)
        ->and($topf->kapazitaet_art)->toBe('volumen')
        ->and($tab()->where('parent_id', $topf->id)->where('team_id', $tid)->pluck('volumen_l')->map(fn ($v) => (float) $v)->sort()->values()->all())->toBe([5.0, 10.0, 20.0, 50.0])
        ->and($tab()->whereNull('parent_id')->where('name', 'iVario')->value('team_id'))->toBe($tid)
        ->and($tab()->whereNull('team_id')->count())->toBe(0);

    expect($this->katalog->standardVariantenAnlegen($tid))->toBe(['typen_neu' => 0, 'varianten_neu' => 0]);
});
