<?php

use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationDesignService;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationService;
use Platform\FoodAlchemist\Services\Bestellung\OrderCostingService;
use Platform\FoodAlchemist\Support\PraesentationsBaukasten;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Baustein „Angebot zusammenstellen“ (Dominique 24.12.2026): Paketpreis = bleibt zusammen, Paket ohne Preis mit Speisenpreisen =
 * Speisen einzeln, Baukasten (Crew) = aus Wahlgruppen auswählen.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->actingAs($this->makeUser($this->rootTeam, 'Baukasten'));
    $this->pres = app(PresentationService::class);
    $this->designs = app(PresentationDesignService::class);
    $this->fb = $this->makeFoodbook($this->rootTeam, 'Katalog', ['personen' => null]);
    $pos = 0;
    $this->gericht = function (string $name, float $vk): FoodAlchemistRecipe {
        $r = $this->makeRecipe($this->rootTeam, $name, ['is_sales_recipe' => true, 'sales_wording_standard' => $name]);
        $this->makeStandardDarreichung($r, $vk);
        $this->makeIngredient($r, 'Zutat', $this->makeGp($this->rootTeam, 'GP ' . $name));

        return $r;
    };
    $this->konzept = function (string $name, array $attrs = []) {
        return $this->makeConcept($this->rootTeam, $name, ['kind' => 'concept', 'consumer_name' => $name] + $attrs);
    };
    $this->insBuch = function (string $kapitel, array $block) use (&$pos) {
        $kap = $this->makeChapter($this->fb, ['title' => $kapitel, 'consumer_title' => $kapitel, 'position' => ++$pos]);
        $this->makeFoodbookBlock($kap, $block + ['position' => 1]);
    };
    $this->paket = function (string $name, float $preis, array $speisen) {
        $p = $this->makeConcept($this->rootTeam, $name, ['kind' => 'paket', 'consumer_name' => $name, 'price_mode' => 'fixed', 'price_per_person_manual' => $preis, 'price_per_person_cache' => $preis, 'price_override_reason' => 'Test']);
        foreach (array_values($speisen) as $i => [$r, $menge]) {
            $this->makeConceptSlot($p, ['recipe_id' => $r->id, 'position' => $i + 1, 'quantity' => $menge, 'wording' => $r->name]);
        }

        return $p;
    };
    $this->snap = function (array $style = []): array {
        $d = $this->designs->create($this->rootTeam, ['name' => 'V', 'output_types' => ['foodbook'],
            'layout_json' => [['block_type' => 'baukasten', 'style' => $style], ['block_type' => 'chapter_loop', 'style' => []]]]);
        $this->design = 'design:' . $d->id;

        return $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => $this->design]);
    };
    $this->wahl = fn (array $snap) => array_column(PraesentationsBaukasten::eintraege($snap['content']['sections']), null, 'n');
});

it('Paketpreis bleibt zusammen, Speisen mit eigenem Preis sind einzeln wählbar', function () {
    $menue = ($this->konzept)('Menü Lunch');
    $this->makeConceptSlot($menue, ['recipe_id' => ($this->gericht)('Suppe im Menü', 20.0)->id, 'position' => 1, 'wording' => 'Suppe im Menü']);
    ($this->insBuch)('Lunch', ['type' => 'concept_ref', 'concept_id' => $menue->id]);

    $kuchen = ($this->konzept)('Kuchen', ['price_display' => 'einzel']);
    $this->makeConceptSlot($kuchen, ['recipe_id' => ($this->gericht)('Apfelkuchen (vegan)', 2.2)->id, 'position' => 1, 'wording' => 'Apfelkuchen (vegan)']);
    ($this->insBuch)('Kuchen', ['type' => 'concept_ref', 'concept_id' => $kuchen->id]);
    ($this->insBuch)('Snacks', ['type' => 'recipe_ref', 'recipe_id' => ($this->gericht)('Sandwich', 2.9)->id]);

    $wahl = ($this->wahl)(($this->snap)());
    expect(array_map(fn ($e) => $e['art'], $wahl))->toBe(['Menü Lunch' => 'paket', 'Apfelkuchen (vegan)' => 'speise', 'Sandwich' => 'speise'])
        ->and($wahl)->not->toHaveKey('Suppe im Menü')
        ->and($wahl['Apfelkuchen (vegan)']['tags']['kost'])->toBe(['Vegan'])
        ->and($wahl['Menü Lunch']['s'])->toContain('Suppe im Menü');   // über den Inhalt findbar

    // Halbe Mengen gelten nur für Speisen, ein Paket bleibt ganz
    $snap = ($this->snap)();
    $z = PraesentationsBaukasten::ziele($snap, $wahl['Menü Lunch']['id'] . '*0.5,' . $wahl['Apfelkuchen (vegan)']['id'] . '*0.5,' . $wahl['Sandwich']['id'] . '*0.5,9-9,quatsch', 80);
    expect($z)->toHaveCount(3)->and($z[0])->toMatchArray(['concept_id' => $menue->id, 'persons' => 80])->and($z[1]['persons'])->toBe(40)->and($z[2]['portions'])->toBe(40.0);
});

it('Baukasten: Wahlgruppen aus dem Titel, Alternative mit Preisunterschied, Zusatz, Festes ist immer dabei', function () {
    $g = [];
    foreach (['Kartoffelsalat', 'Coleslaw', 'Quinoasalat', 'Brot', 'Curry', 'Köfte', 'Pudding'] as $n) {
        $g[$n] = ($this->gericht)($n, 3.0);
    }
    $crew = ($this->konzept)('Crew Baukasten');
    foreach ([
        ['Salat Basic (1 aus 2)', true, ($this->paket)('Basic', 2.5, [[$g['Kartoffelsalat'], 0.5], [$g['Coleslaw'], 0.5], [$g['Brot'], 1]])],
        ['Alternative: Salat Wertig statt Basic (1 aus 1)', false, ($this->paket)('Wertig', 3.5, [[$g['Quinoasalat'], 0.9], [$g['Brot'], 1]])],
        ['Hauptgang Fleisch (1 aus 2)', true, ($this->paket)('Fleisch', 12.0, [[$g['Curry'], 0.5], [$g['Köfte'], 0.5]])],
        ['Dessert optional (1 aus 1, +3,50 €)', false, ($this->paket)('Dessert', 3.5, [[$g['Pudding'], 0.9]])],
    ] as $i => [$titel, $pflicht, $paket]) {
        $this->makeConceptSlot($crew, ['type' => 'paket', 'recipe_id' => null, 'embedded_concept_id' => $paket->id, 'title' => $titel, 'is_pflicht' => $pflicht, 'position' => $i + 1]);
    }
    ($this->insBuch)('Crew', ['type' => 'concept_ref', 'concept_id' => $crew->id]);
    $snap = ($this->snap)();
    $e = ($this->wahl)($snap)['Crew Baukasten'];

    expect($e['art'])->toBe('baukasten')
        ->and(array_map(fn ($x) => [$x['t'], $x['n'], $x['z']], $e['g']))->toBe([['Salat Basic', 1, false], ['Hauptgang Fleisch', 1, false], ['Dessert', 1, true]])
        ->and(array_map(fn ($w) => [$w[1], $w[2]], $e['g'][0]['w']))->toBe([['Kartoffelsalat', 0.0], ['Coleslaw', 0.0], ['Quinoasalat', 1.0]])
        ->and($e['g'][2]['w'][0][2])->toBe(3.5);

    $nr = fn (string $name) => collect($e['g'])->flatMap(fn ($x) => $x['w'])->firstWhere(1, $name)[0];
    $gerichte = function (array $wahl) use ($snap, $e, $nr) {
        $z = PraesentationsBaukasten::ziele($snap, $e['id'] . ':' . implode('.', array_map($nr, $wahl)), 80);
        $blatt = app(\Platform\FoodAlchemist\Services\Planung\PlanungsblattService::class)->produktionsblattFuerZiele($this->rootTeam, $z);

        return collect($blatt['rezepte'])->mapWithKeys(fn ($r) => [$r['name'] => (int) round((float) $r['portionen'])])->sortKeys()->all();
    };
    // Jeder Gast bekommt die volle Portion der gewählten Speise, nicht ein Fünftel; Brot gehört fest zum Salat
    expect($gerichte(['Coleslaw', 'Curry']))->toBe(['Brot' => 80, 'Coleslaw' => 80, 'Curry' => 80])
        ->and($gerichte(['Quinoasalat', 'Köfte', 'Pudding']))->toBe(['Brot' => 80, 'Köfte' => 80, 'Pudding' => 80, 'Quinoasalat' => 80])
        ->and(array_keys($gerichte(['Kartoffelsalat', 'Coleslaw', 'Curry'])))->toHaveCount(3);   // zwei Salate bei „1 aus“: nur einer zählt
});

it('Heißt ein Konzept Baukasten ohne Wahlgruppen, sind seine Pakete einzeln buchbar statt der Summe', function () {
    $markt = ($this->konzept)('Streetfood Baukasten');
    foreach ([['Texas', 14.5], ['Seaside', 12.5]] as $i => [$n, $p]) {
        $this->makeConceptSlot($markt, ['type' => 'paket', 'recipe_id' => null, 'position' => $i + 1,
            'embedded_concept_id' => ($this->paket)($n, $p, [[($this->gericht)("Gericht {$n}", $p), 1]])->id]);
    }
    ($this->insBuch)('Markt', ['type' => 'concept_ref', 'concept_id' => $markt->id]);
    $wahl = ($this->wahl)(($this->snap)());

    expect(array_map(fn ($e) => [$e['art'], $e['p']], $wahl))->toBe(['Texas' => ['paket', 14.5], 'Seaside' => ['paket', 12.5]]);
});

it('Selbstkosten der Auswahl: nur mit Schalter, ohne Login, nur Angebotenes; Finder und Baukasten geben sich nicht gegenseitig frei', function () {
    $menue = ($this->konzept)('Menü');
    $this->makeConceptSlot($menue, ['recipe_id' => ($this->gericht)('Suppe', 20.0)->id, 'position' => 1]);
    ($this->insBuch)('Lunch', ['type' => 'concept_ref', 'concept_id' => $menue->id]);
    $link = function (array $style) {
        ($this->snap)($style);

        return $this->pres->publish($this->rootTeam, 'foodbook', $this->fb->id, ['design' => $this->design, 'expires_at' => now()->addDays(30)->toDateString()])['token'];
    };
    $token = $link([]);
    $this->get("/p/foodbook/{$token}/auswahl-kalkulation?auswahl=0-0&pax=80")->assertNotFound();
    $this->get('/p/foodbook/' . $token)->assertOk()->assertSee('data-pt-baukasten', false)->assertDontSee('auswahl-kalkulation', false);

    $token = $link(['selbstkosten' => true]);
    auth()->logout();
    $k = $this->getJson("/p/foodbook/{$token}/auswahl-kalkulation?auswahl=0-0&pax=80")->assertOk()->json();
    expect(array_keys($k))->toBe(['pax', 'selbstkosten', 'zeilen', 'gerichte'])->and($k['gerichte'][0]['portionen'])->toBe(80);
    foreach (['', '7-7', '0-0-99', 'x', '0-0%27'] as $falsch) {
        $this->get("/p/foodbook/{$token}/auswahl-kalkulation?pax=80&auswahl={$falsch}")->assertNotFound();
    }
    $this->get("/p/foodbook/{$token}/kalkulation?ziel=pt-fund-0-0&pax=80")->assertNotFound();
});

it('Eine Auswahl aus einem Konzept kostet dasselbe wie das Konzept allein', function () {
    $menue = ($this->konzept)('Menü');
    foreach (['Suppe', 'Hauptgang'] as $i => $n) {
        $this->makeConceptSlot($menue, ['recipe_id' => ($this->gericht)($n, 10.0)->id, 'position' => $i + 1]);
    }
    $dienst = app(OrderCostingService::class);
    $a = $dienst->costConcept($this->rootTeam, $menue->fresh(), 80);
    $b = $dienst->costAuswahl($this->rootTeam, [['concept_id' => $menue->id, 'persons' => 80, 'ohne_optionale' => true]], 80);

    expect($b['hk2'])->toBe($a['hk2'])->and($b['fek'])->toBe($a['fek'])->and(count($b['gerichte']))->toBe(2);
});

it('Ohne den Block bleibt der Snapshot frei von Wahlgruppen, ohne Preise bleibt der Reiter weg', function () {
    $menue = ($this->konzept)('Menü');
    $this->makeConceptSlot($menue, ['recipe_id' => ($this->gericht)('Suppe', 20.0)->id, 'position' => 1]);
    ($this->insBuch)('Lunch', ['type' => 'concept_ref', 'concept_id' => $menue->id]);
    expect(json_encode($this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => 'editorial'])))->not->toContain('"gruppen"');

    ($this->snap)();
    $ohne = $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => $this->design, 'price_display' => false]);
    expect(view('foodalchemist::presentation.show', ['snapshot' => $ohne])->render())->not->toContain('id="pt-baukasten"');
});

it('Budget je Gast steht in der Filterzeile und lässt sich in der Vorlage abschalten', function () {
    $menue = ($this->konzept)('Menü');
    $this->makeConceptSlot($menue, ['recipe_id' => ($this->gericht)('Suppe', 20.0)->id, 'position' => 1]);
    ($this->insBuch)('Lunch', ['type' => 'concept_ref', 'concept_id' => $menue->id]);
    $daten = function (array $style): array {
        preg_match('/data-pt-baukasten[^>]*>\s*<script[^>]*>(.*?)<\/script>/s', view('foodalchemist::presentation.show', ['snapshot' => ($this->snap)($style)])->render(), $m);

        return json_decode($m[1], true);
    };
    expect($daten([])['budget'])->toBeTrue()->and($daten(['show_budget' => false])['budget'])->toBeFalse();
});
