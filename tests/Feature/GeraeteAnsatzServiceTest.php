<?php

use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService;
use Platform\FoodAlchemist\Tests\Support\GeraeteWelt;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class, GeraeteWelt::class);

beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->geraeteTeam($this->rootTeam);
    $this->svc = app(GeraeteAnsatzService::class);
    $this->gulasch = $this->gulasch($this->rootTeam);
});

it('legt die globalen Standard-Varianten an (Seeder, idempotent)', function () {
    expect($this->variantenId('Topf 50 l'))->toBeGreaterThan(0)
        ->and($this->variantenId('iVario 150 l'))->toBeGreaterThan(0)
        ->and($this->variantenId('Kombidämpfer 20-1/1'))->toBeGreaterThan(0)
        ->and($this->variantenId('Planetenrührwerk 30 l'))->toBeGreaterThan(0);
    $zweiter = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteKatalogService::class)->standardVariantenAnlegen();
    expect($zweiter)->toBe(['typen_neu' => 0, 'varianten_neu' => 0]);
});

it('wählt die kleinste Variante, die die Menge in einem Durchgang schafft', function (float $kg, string $variante, int $durchgaenge) {
    $e = $this->svc->waehle($this->rootTeam, $this->gulasch, $kg);
    expect($e['variante'])->toBe($variante)->and($e['durchgaenge'])->toBe($durchgaenge);
})->with([
    '6 kg → Topf 10 l' => [6, 'Topf 10 l', 1],
    '10 kg → Topf 50 l' => [10, 'Topf 50 l', 1],
    '35 kg → Topf 50 l' => [35, 'Topf 50 l', 1],
    '120 kg → iVario 150 l' => [120, 'iVario 150 l', 1],
    '600 kg → Kipper 290 l, 3 Durchgänge' => [600, 'Kippbratpfanne 290 l', 3],
]);

it('deckelt mit der technischen Höchstmenge, auch im großen Gerät', function () {
    $gel = $this->gulasch($this->rootTeam, ['name' => 'Gel', 'batch_max_kg' => 1.5], false);
    $e = $this->svc->waehle($this->rootTeam, $gel, 6);
    expect($e['ansatz_kg'])->toBe(1.5)->and($e['durchgaenge'])->toBe(4);
});

it('wählt keine Variante, die im Teamprofil nicht angehakt ist', function () {
    $e = $this->svc->waehle($this->rootTeam, $this->gulasch, 40);
    expect($e['variante'])->toBe('Topf 50 l');   // Topf 20 l gäbe es global, ist aber nicht angehakt
    $kandidaten = array_column($e['kandidaten'], 'variante');
    expect($kandidaten)->not->toContain('Topf 20 l')->not->toContain('Kippbratpfanne 150 l');
});

it('rechnet ohne Gerät die ganze Menge in einem Durchgang und meldet „Gerät fehlt" (Testbefund 19.12.: nicht der Ertrag)', function () {
    $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'ohne', 'name' => 'Ohne Gerät',
        'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 1.1]);
    $e = $this->svc->waehle($this->rootTeam, $r, 600);
    expect($e['ansatz_kg'])->toBe(600.0)->and($e['durchgaenge'])->toBe(1)->and($e['quelle'])->toBe('ohne_geraet')
        ->and(implode(' ', $e['hinweise']))->toContain('Gerät fehlt');

    // eine technische Höchstmenge deckelt weiterhin
    $r->forceFill(['batch_max_kg' => 250])->save();
    $d = $this->svc->waehle($this->rootTeam, $r->fresh(), 600);
    expect($d['ansatz_kg'])->toBe(250.0)->and($d['durchgaenge'])->toBe(3)->and($d['quelle'])->toBe('deckel');
});

it('lässt die Dichteklasse wirken', function () {
    $locker = $this->gulasch($this->rootTeam, ['name' => 'Croutons', 'dichteklasse' => 'locker'], false);
    $e = $this->svc->waehle($this->rootTeam, $locker, 10);
    // Topf 50 l × 80 % × 0,2 = 8 kg < 10 → iVario 150 l × 0,8 × 0,2 = 24 kg
    expect($e['variante'])->toBe('iVario 150 l')->and($e['ansatz_kg'])->toBe(24.0);
});

it('rechnet ohne Dichteklasse mit 1,0 und sagt es', function () {
    $r = $this->gulasch($this->rootTeam, ['name' => 'Ohne Dichte', 'dichteklasse' => null], false);
    $e = $this->svc->waehle($this->rootTeam, $r, 6);
    expect($e['ansatz_kg'])->toBe(8.0)->and(implode(' ', $e['hinweise']))->toContain('Dichte fehlt');
});

it('nutzt den Füllgrad am Rezept', function () {
    $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'fond', 'name' => 'Fond',
        'status' => 'draft', 'is_sales_recipe' => false, 'dichteklasse' => 'fluessig']);
    $this->rezeptGeraete($r, ['Topf' => ['fuellgrad_pct' => 90]]);
    $e = $this->svc->waehle($this->rootTeam, $r, 9);
    expect($e['variante'])->toBe('Topf 10 l')->and($e['ansatz_kg'])->toBe(9.0)->and($e['fuellgrad_pct'])->toBe(90);
});

it('rechnet den Kombidämpfer über GN-Behälter und Einschübe', function () {
    $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'kombi', 'name' => 'Schmorbraten',
        'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 10]);
    $this->rezeptGeraete($r, ['Kombidämpfer' => []]);
    $this->gnBehaelter($this->rootTeam, $r, 'garen', 10, 100);
    $e = $this->svc->waehle($this->rootTeam, $r, 120);
    $k = $this->svc->kombiDurchgaenge($this->rootTeam, $r, 120, 'garen', 20);
    // 12 Behälter × 2 Einschübe = 24 > 20 → 2 Durchgänge
    expect($k['behaelter_anzahl'])->toBe(12)->and($k['einschuebe_belegt'])->toBe(24)->and($k['durchgaenge'])->toBe(2)
        ->and($e['variante'])->toBe('Kombidämpfer 20-1/1')->and($e['durchgaenge'])->toBe(2);
});

it('Kombidämpfer rechnet mit der Füllmenge: Füllfaktor 1,2 macht aus 100 kg Ertrag 120 kg in den Behältern → 2 Durchgänge', function () {
    $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'kombi-ff', 'name' => 'Reis',
        'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 10, 'rohmasse_kg' => 12]);
    $this->rezeptGeraete($r, ['Kombidämpfer' => []]);
    $this->gnBehaelter($this->rootTeam, $r, 'garen', 10, 100);   // 10 kg je Behälter, 100 mm = 2 Einschübe → 10 Behälter je Durchgang
    $e = $this->svc->waehle($this->rootTeam, $r, 100);
    expect($e['variante'])->toBe('Kombidämpfer 20-1/1')
        ->and($e['fuellfaktor'])->toBe(1.2)
        ->and($e['ansatz_kg'])->toBe(83.333)          // 100 kg Behälter-Kapazität ÷ 1,2
        ->and($e['durchgaenge'])->toBe(2)            // 120 kg Füllmenge = 12 Behälter = 24 Einschübe > 20
        ->and($e['fuellmenge_kg'])->toBe(60.0);      // je Durchgang 50 kg Ertrag × 1,2

    // ohne Füllfaktor (Rohmasse = Ertrag) bleibt es ein Durchgang
    $r->forceFill(['rohmasse_kg' => 10])->save();
    $this->svc->vergiss();
    expect($this->svc->waehle($this->rootTeam, $r->fresh(), 100)['durchgaenge'])->toBe(1);
});

it('Kombidämpfer nimmt den hinterlegten Garbehälter (GN 1/1), nicht die GN-2/1-Variante mit weniger Behältern', function () {
    $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'kombi-reis', 'name' => 'Basmatireis',
        'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 10, 'rohmasse_kg' => 10.75]);
    $this->rezeptGeraete($r, ['Kombidämpfer' => []]);
    $this->gnBehaelter($this->rootTeam, $r, 'garen', 5, 65);   // GN 1/1-65 à 5 kg
    \Illuminate\Support\Facades\DB::table('foodalchemist_vocab_containers')->insert([   // GN 2/1-65 in derselben Familie
        'uuid' => (string) \Illuminate\Support\Str::uuid7(), 'team_id' => $this->rootTeam->id, 'slug' => 'gn21-65-x', 'name' => 'GN 2/1-65',
        'sort_order' => 1, 'familie' => 'GN', 'laenge_mm' => 650, 'breite_mm' => 530, 'tiefe_mm' => 65, 'volumen_l' => 17.6, 'nutzfaktor' => 0.85,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $e = $this->svc->waehle($this->rootTeam, $r, 100);
    // 100 kg × 1,075 = 107,5 kg Füllmenge = 22 × GN 1/1 à 5 kg > 20 Einschübe → 2 Durchgänge
    expect($e['variante'])->toBe('Kombidämpfer 20-1/1')
        ->and($e['kapazitaet_info'])->toContain('GN 1/1-65')
        ->and($e['durchgaenge'])->toBe(2)
        ->and($e['ansatz_kg'])->toBe(round(100 / 1.075, 3));   // 20 × 5 kg ÷ 1,075
});

it('Kombidämpfer: ein GN-2/1-Garbehälter passt nicht ins 1/1-Gerät — dann die beste Variante, die passt, mit Hinweis', function () {
    $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'kombi-21', 'name' => 'Püree',
        'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 10]);
    $this->rezeptGeraete($r, ['Kombidämpfer' => []]);
    $gn21 = \Illuminate\Support\Facades\DB::table('foodalchemist_vocab_containers')->insertGetId([
        'uuid' => (string) \Illuminate\Support\Str::uuid7(), 'team_id' => $this->rootTeam->id, 'slug' => 'gn21-65-y', 'name' => 'GN 2/1-65',
        'sort_order' => 1, 'familie' => 'GN', 'laenge_mm' => 650, 'breite_mm' => 530, 'tiefe_mm' => 65, 'volumen_l' => 17.6, 'nutzfaktor' => 0.85,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    \Illuminate\Support\Facades\DB::table('foodalchemist_vocab_containers')->insert([
        'uuid' => (string) \Illuminate\Support\Str::uuid7(), 'team_id' => $this->rootTeam->id, 'slug' => 'gn11-65-y', 'name' => 'GN 1/1-65',
        'sort_order' => 1, 'familie' => 'GN', 'laenge_mm' => 530, 'breite_mm' => 325, 'tiefe_mm' => 65, 'volumen_l' => 8.8, 'nutzfaktor' => 0.85,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    \Illuminate\Support\Facades\DB::table('foodalchemist_recipe_containers')->insert([
        'uuid' => (string) \Illuminate\Support\Str::uuid7(), 'team_id' => $this->rootTeam->id, 'recipe_id' => $r->id, 'zweck' => 'garen',
        'container_vocab_id' => $gn21, 'referenz_menge_kg' => 10, 'source' => 'manual', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $k = $this->svc->kombiDurchgaenge($this->rootTeam, $r, 40, 'garen', 20, 1.0);
    expect($k['behaelter'])->toBe('GN 1/1-65')
        ->and(implode(' ', $k['hinweise']))->toContain('passt nicht ins Gerät');
});

it('nimmt beim Garen ohne Garbehälter den Abfüllbehälter', function () {
    $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'kombi2', 'name' => 'Braten',
        'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 10]);
    $this->gnBehaelter($this->rootTeam, $r, 'abfuellen', 10, 65);
    $k = $this->svc->kombiDurchgaenge($this->rootTeam, $r, 120, 'garen', 20);
    expect($k['zweck'])->toBe('abfuellen')->and($k['einschuebe_belegt'])->toBe(12)->and($k['durchgaenge'])->toBe(1);
});

it('meldet beim Kombi ohne Behälter „Behälter fehlt" und rechnet mit einem Durchgang', function () {
    $r = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'kombi3', 'name' => 'Ohne GN',
        'status' => 'draft', 'is_sales_recipe' => false, 'yield_kg' => 10]);
    $this->rezeptGeraete($r, ['Kombidämpfer' => []]);
    $e = $this->svc->waehle($this->rootTeam, $r, 30);
    expect($e['quelle'])->toBe('ohne_geraet')->and($e['durchgaenge'])->toBe(1)
        ->and(implode(' ', $e['hinweise']))->toContain('Behälter fehlt');
});

it('liefert den Standardansatz: Standardtyp, größte Variante im Teamprofil', function () {
    $s = $this->svc->standard($this->rootTeam, $this->gulasch);
    expect($s['variante'])->toBe('Kippbratpfanne 290 l')->and($s['ansatz_kg'])->toBe(232.0)->and($s['quelle'])->toBe('teamprofil');
});

it('fällt beim Standardansatz auf die größte globale Variante zurück', function () {
    $s = $this->svc->standard($this->childA, $this->gulasch);
    expect($s['variante'])->toBe('Kippbratpfanne 290 l')->and($s['quelle'])->toBe('global');
});
