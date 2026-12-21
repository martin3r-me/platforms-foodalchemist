<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistPrice;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplier;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItem;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItemStructure;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabEinheit;
use Platform\FoodAlchemist\Services\Ausgabe\ReportExportService;
use Platform\FoodAlchemist\Services\Rezept\RecipeService;
use Platform\FoodAlchemist\Tests\Support\GeraeteWelt;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class, GeraeteWelt::class);

/**
 * Basisrezept #2865 (Dominique 21.12.2026): (1) Platzhalter-GP ohne Preis (Leitungswasser) geht mit 0 € ein und ist keine Lücke;
 * (2) das Basisrezept-PDF mit Preisen zeigt „Produktion & Lohn für Zielmenge" aus produktionszeit.PREVIEW.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->g = FoodAlchemistVocabEinheit::firstOrCreate(['team_id' => $this->rootTeam->id, 'slug' => 'g'],
        ['display_de' => 'Gramm', 'dimension' => 'mass', 'default_in_g' => 1]);
    $this->get = fn (int $id) => app(ToolRegistry::class)->get('foodalchemist.recipes.GET')
        ->execute(['id' => $id], new ToolContext($this->user, $this->rootTeam))->data;
});

it('Platzhalter ohne Preis zählt mit 0 € als bepreist: EK vollständig, kein Fehl-Anteil, Basis bleibt', function () {
    $supplier = FoodAlchemistSupplier::create(['team_id' => $this->rootTeam->id, 'name' => 'Chefs Culinar']);
    $linsen = $this->makeGp($this->rootTeam, 'Berglinsen: trocken');
    $la = FoodAlchemistSupplierItem::create(['team_id' => $this->rootTeam->id, 'supplier_id' => $supplier->id,
        'designation' => 'Berglinsen', 'qty' => 1.0, 'unit_code' => 'kg']);
    FoodAlchemistSupplierItemStructure::create(['team_id' => $this->rootTeam->id, 'supplier_item_id' => $la->id, 'gp_id' => $linsen->id]);
    FoodAlchemistPrice::create(['team_id' => $this->rootTeam->id, 'supplier_item_id' => $la->id, 'price' => 10.0, 'status' => '0']);
    $linsen->update(['lead_la_supplier_item_id' => $la->id]);
    $wasser = $this->makeGp($this->rootTeam, 'Leitungswasser (neutral)');
    $wasser->update(['is_platzhalter' => true, 'requires_la' => false]);

    $svc = app(RecipeService::class);
    $rezept = $svc->create($this->rootTeam, ['name' => 'Linsen gekocht']);
    $svc->syncIngredients($this->rootTeam, $rezept->id, [
        ['id' => null, 'gp_id' => $linsen->id, 'raw_text' => '1000 g', 'quantity' => '1000', 'unit_vocab_id' => $this->g->id],
        ['id' => null, 'gp_id' => $wasser->id, 'raw_text' => '2000 g', 'quantity' => '2000', 'unit_vocab_id' => $this->g->id],
    ]);

    $r = $rezept->fresh();
    $d = ($this->get)($rezept->id);
    expect($r->ek_n_ingredients_total)->toBe(2)->and($r->ek_n_ingredients_priced)->toBe(2)
        ->and((float) $r->ek_total_eur)->toBe(10.0)
        ->and($d['ek_vollstaendig'])->toBeTrue()
        ->and($d['ek_fehlend_anteil_anzahl'])->toBe(0.0)
        ->and($d['ek_fehlende_zutaten'])->toBe([])
        ->and($d['ek_price_basis'])->toBe('lead');   // der Platzhalter verwässert die Basis nicht

    // Team-Sicht (Kosten-Cache) rechnet gleich: keine Lücke
    $k = app(\Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService::class)->kostenFuerTeam($rezept->id, $this->rootTeam);
    expect($k['vollstaendig'])->toBeTrue()->and($k['fehlende'])->toBe([])->and($k['masse_fehlend'])->toBe(0.0);
});

it('Basisrezept-PDF mit Preisen: Block Produktion & Lohn für die Zielmenge wie PREVIEW; ohne Preise kein Block', function () {
    $this->geraeteTeam($this->rootTeam);
    $gulasch = $this->gulasch($this->rootTeam);
    $report = app(ReportExportService::class);
    $preview = app(ToolRegistry::class)->get('foodalchemist.produktionszeit.PREVIEW')
        ->execute(['recipe_id' => $gulasch->id, 'menge_kg' => 120], new ToolContext($this->user, $this->rootTeam))->data;

    $mit = $report->rezeptDaten($this->rootTeam, $gulasch->id, $report->optionen(['profil' => 'voll', 'preise' => true, 'ziel_kg' => 120], 'recipe'));
    $pl = $mit['produktionLohn'];
    expect($pl['menge_kg'])->toBe(120.0)
        ->and($pl['lohnzeit_min'])->toBe($preview['lohnzeit_min'])->toBe(202.0)
        ->and($pl['durchgaenge'])->toBe(1)->and($pl['variante'])->toBe('iVario 150 l')
        ->and($pl['lohn_eur'])->toBe($preview['lohn_eur'])
        ->and($pl['lohn_je_kg_eur'])->toBe($preview['lohn_je_kg_eur'])
        ->and($pl['lohn_je_rolle'])->toBe($preview['lohn_je_rolle']);

    $html = view('foodalchemist::dokumente.report', $mit + ['istPdf' => true])->render();
    expect($html)->toContain('data-produktion-lohn')->toContain('Produktion &amp; Lohn für 120 kg')->toContain('iVario 150 l');

    $ohne = $report->rezeptDaten($this->rootTeam, $gulasch->id, $report->optionen(['profil' => 'voll', 'preise' => false, 'ziel_kg' => 120], 'recipe'));
    expect($ohne['produktionLohn'])->toBeNull()
        ->and(view('foodalchemist::dokumente.report', $ohne + ['istPdf' => true])->render())->not->toContain('data-produktion-lohn');
});

it('Einmal-Job rechnet Rezepte mit Platzhalter neu (Altstand: Wasser als Lücke gezählt)', function () {
    $wasser = $this->makeGp($this->rootTeam, 'Leitungswasser (neutral)');
    $wasser->update(['is_platzhalter' => true, 'requires_la' => false]);
    $svc = app(RecipeService::class);
    $rezept = $svc->create($this->rootTeam, ['name' => 'Fond: Test']);
    $svc->syncIngredients($this->rootTeam, $rezept->id, [
        ['id' => null, 'gp_id' => $wasser->id, 'raw_text' => '2000 g', 'quantity' => '2000', 'unit_vocab_id' => $this->g->id],
    ]);
    \Illuminate\Support\Facades\DB::table('foodalchemist_recipes')->where('id', $rezept->id)->update(['ek_n_ingredients_priced' => 0]);

    (new \Platform\FoodAlchemist\Jobs\RecomputePlatzhalterRezepteJob)->handle(
        app(\Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService::class), app(\Platform\FoodAlchemist\Services\Rezept\KostenCacheService::class));
    expect($rezept->fresh()->ek_n_ingredients_priced)->toBe(1);
});
