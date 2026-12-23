<?php

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Preis\KalkulationService;
use Platform\FoodAlchemist\Services\Produktion\ProductionTimeService;
use Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService;
use Platform\FoodAlchemist\Services\Rezept\RecipeService;
use Platform\FoodAlchemist\Services\TeamSettingsService;
use Platform\FoodAlchemist\Tests\Support\GeraeteWelt;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class, GeraeteWelt::class);

/**
 * Spec „Geräte, Ansatz und Arbeitszeit je Arbeitsschritt" §11 — Gulasch, Teamprofil Topf 10/50 l, iVario 150 l, Kipper 290 l,
 * Kombi 20-1/1. Schritte: Rüsten 15 min, 1,1 min/kg, 55 min je Durchgang, 120 min passiv.
 *   Lohnzeit = 15 + kg × 1,1 + Durchgänge × 55 · Durchlauf = Lohnzeit + Durchgänge × 120
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->geraeteTeam($this->rootTeam);
    $this->pts = app(ProductionTimeService::class);
    $this->gulasch = $this->gulasch($this->rootTeam);
    $this->preview = fn (array $a) => app(ToolRegistry::class)->get('foodalchemist.produktionszeit.PREVIEW')
        ->execute($a, new ToolContext($this->user, $this->rootTeam));
});

it('rechnet die Lohnzeit aus Gerät und Schrittzeiten: 10 kg → 81, 120 kg → 202, 600 kg → 840', function (float $kg, string $variante, int $dg, float $lohn, float $durchlauf) {
    $c = $this->pts->calculate($this->rootTeam, $this->gulasch, $kg, 'kg');
    expect($c['geraet']['variante'])->toBe($variante)
        ->and($c['operations'])->toBe($dg)
        ->and($c['active_person_minutes'])->toBe($lohn)
        ->and($c['elapsed_minutes'])->toBe($durchlauf)
        ->and($c['zeiten_quelle'])->toBe('schritte');
})->with([
    'Topf 50 l' => [10.0, 'Topf 50 l', 1, 81.0, 201.0],
    'iVario 150 l (Klickdummy)' => [120.0, 'iVario 150 l', 1, 202.0, 322.0],
    'Kipper 290 l, 3 Durchgänge' => [600.0, 'Kippbratpfanne 290 l', 3, 840.0, 1200.0],
]);

it('Lohnzeit je Art: einmal je Auftrag, je Durchgang, passiv getrennt', function () {
    $c = $this->pts->calculate($this->rootTeam, $this->gulasch, 120, 'kg');
    // einmal: 15 + (0,8 + 0,05) × 120 = 117 · je Durchgang: 55 + (0,1 + 0,15) × 120 = 85 · passiv: 120
    expect($c['minuten_je_art'])->toBe(['einmal' => 117.0, 'je_durchgang' => 85.0, 'passiv' => 120.0]);
});

it('Zuschlag je Durchgang am Gerätetyp: 600 kg im Kipper mit 15 min → 885', function () {
    DB::table('foodalchemist_vocab_kitchen_equipment')->where('id', $this->typId('Kippbratpfanne'))->update(['zuschlag_je_durchgang_min' => 15]);
    app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->vergiss();

    expect($this->pts->calculate($this->rootTeam, $this->gulasch->fresh(), 600, 'kg')['active_person_minutes'])->toBe(885.0);
});

it('600 kg im Auftrag: 3 statt 30 Durchgänge (der Team-Topf-Deckel 20 kg zählt nicht mehr)', function () {
    app(TeamSettingsService::class)->update($this->rootTeam, ['default_batch_max_kg' => 20]);
    $c = $this->pts->calculateForBatches($this->rootTeam, $this->gulasch, 60);   // 60 Ansätze × 10 kg
    expect($c['quantity'])->toBe(600.0)->and($c['operations'])->toBe(3)->and($c['active_person_minutes'])->toBe(840.0);
});

it('Summen am Rezept aus den Schritten (§5.5)', function () {
    $s = app(RezeptZeitenService::class)->summen($this->gulasch);
    $r = $this->gulasch->fresh();
    expect(round($s['setup'], 2))->toBe(15.0)
        ->and(round($s['je_kg'], 3))->toBe(1.1)
        ->and(round($s['je_durchgang'], 2))->toBe(55.0)
        ->and(round($s['passiv'], 2))->toBe(120.0)
        ->and($r->setup_time_min)->toBe(15)
        ->and((float) $r->variable_work_time_min)->toBe(1.1)
        ->and($r->variable_work_time_basis)->toBe('kg')
        ->and($r->work_time_min)->toBe(55)
        ->and($r->standzeit_min)->toBe(120)
        ->and($r->zeiten_quelle)->toBe('schritte');
});

it('von Hand gesetzte Zeit gewinnt, mit Hinweis „weichen ab“; zurück auf Schritte rechnet neu', function () {
    app(RecipeService::class)->update($this->rootTeam, $this->gulasch->id, ['setup_time_min' => 30]);
    $r = $this->gulasch->fresh();
    expect($r->zeiten_quelle)->toBe('manuell')
        ->and($r->setup_time_min)->toBe(30)
        ->and(app(RezeptZeitenService::class)->abweichung($r))->not->toBe([])
        ->and($this->pts->calculate($this->rootTeam, $r, 10, 'kg')['zeiten_quelle'])->toBe('manuell');

    // Eine Schrittänderung überschreibt die manuelle Zeit nicht
    $step = $r->steps()->first();
    app(RezeptZeitenService::class)->setzeSchrittZeiten($r, [['id' => $step->id, 'zeit_fix_min' => 20]]);
    expect($r->fresh()->setup_time_min)->toBe(30);

    app(RecipeService::class)->update($this->rootTeam, $r->id, ['zeiten_quelle' => 'schritte']);
    expect($r->fresh()->setup_time_min)->toBe(25)->and($r->fresh()->zeiten_quelle)->toBe('schritte');
});

it('ohne Schrittzeiten bleiben die Felder unverändert und rechnen wie bisher', function () {
    $r = $this->gulasch($this->rootTeam, ['setup_time_min' => 20, 'work_time_min' => 40, 'variable_work_time_min' => 2, 'variable_work_time_basis' => 'kg', 'standzeit_min' => 60], false);
    app(RezeptZeitenService::class)->aktualisiere($r);
    $r = $r->fresh();
    $c = $this->pts->calculate($this->rootTeam, $r, 120, 'kg');
    expect($r->setup_time_min)->toBe(20)->and($r->zeiten_quelle)->toBeNull()
        ->and($c['zeiten_quelle'])->toBe('felder')
        ->and($c['active_person_minutes'])->toBe(300.0);   // 20 + 2 × 120 + 1 × 40
});

it('bündelt Aufträge zu einem Lauf: 200 + 250 + 150 kg → 600 kg, 840 min, Anteile 280/350/210', function () {
    $lauf = $this->pts->lauf($this->rootTeam, $this->gulasch, ['a' => 200, 'b' => 250, 'c' => 150]);
    expect($lauf['menge_kg'])->toBe(600.0)
        ->and($lauf['gesamt']['active_person_minutes'])->toBe(840.0)
        ->and($lauf['gesamt']['operations'])->toBe(3)
        ->and(array_map(fn ($a) => $a['lohnzeit_min'], $lauf['anteile']))->toBe(['a' => 280.0, 'b' => 350.0, 'c' => 210.0]);
});

it('Rundungsrest der Verteilung geht an den größten Anteil', function () {
    $lauf = $this->pts->lauf($this->rootTeam, $this->gulasch, [1 => 1, 2 => 1, 3 => 1]);   // 3 kg: 15 + 3,3 + 55 = 73,3
    $summe = array_sum(array_column($lauf['anteile'], 'lohnzeit_min'));
    expect(round($summe, 1))->toBe(73.3);
});

it('Standardlohn: Lohnzeit EINES Standardansatzes ÷ 60 × Stundensatz × (1 + LNK), je kg; recipeHk bleibt', function () {
    $kalk = app(KalkulationService::class);
    $vorher = $kalk->recipeHk($this->rootTeam, $this->gulasch);
    $l = $kalk->standardLohn($this->rootTeam, $this->gulasch);

    $settings = app(TeamSettingsService::class);
    $satz = $settings->stundensatz($this->rootTeam) * (1 + $settings->lohnnebenkostenPct($this->rootTeam) / 100);
    // Kipper 290 l × 80 % × 1,0 = 232 kg · 15 + 232 × 1,1 + 55 = 325,2 min
    expect($l['geraet'])->toBe('Kippbratpfanne 290 l')
        ->and($l['ansatz_kg'])->toBe(232.0)
        ->and($l['quelle'])->toBe('teamprofil')
        ->and($l['lohnzeit_min'])->toBe(325.2)
        ->and($l['lohn_je_kg'])->toBe(round(325.2 / 60 * $satz / 232, 2))
        ->and($l['text'])->toStartWith('Produktionslohn bei Standardansatz (Kippbratpfanne 290 l, 232 kg): ')
        ->and($kalk->recipeHk($this->rootTeam, $this->gulasch->fresh()))->toEqual($vorher);
});

it('Gerichte und Stück-Rezepte rechnen wie bisher (kein Gerät, kein Standardlohn)', function () {
    $gericht = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'g-'.uniqid(), 'name' => 'Teller Gulasch',
        'is_sales_recipe' => true, 'status' => 'draft', 'yield_kg' => 0.3]);
    $stueck = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 's-'.uniqid(), 'name' => 'Frikadelle',
        'is_sales_recipe' => false, 'status' => 'draft', 'yield_pieces' => 10, 'work_time_min' => 30, 'batch_max_pieces' => 50]);

    $g = $this->pts->calculate($this->rootTeam, $gericht, 50, 'portion');
    $s = $this->pts->calculate($this->rootTeam, $stueck, 120, 'piece');
    expect($g['geraet'])->toBeNull()->and($g['operations'])->toBe(1)
        ->and($s['geraet'])->toBeNull()->and($s['operations'])->toBe(3)
        ->and(app(KalkulationService::class)->standardLohn($this->rootTeam, $gericht))->toBeNull();
});

it('MCP produktionszeit.PREVIEW: 10 / 120 / 600 kg mit Gerät, Durchgängen, Lohnzeit und Lohn', function () {
    $werte = [];
    foreach ([10, 120, 600] as $kg) {
        $res = ($this->preview)(['recipe_id' => $this->gulasch->id, 'menge_kg' => $kg]);
        expect($res->success)->toBeTrue($res->error ?? '');
        $werte[$kg] = [$res->data['variante'], $res->data['durchgaenge'], $res->data['lohnzeit_min'], $res->data['durchlauf_min']];
    }
    expect($werte)->toBe([
        10 => ['Topf 50 l', 1, 81.0, 201.0],
        120 => ['iVario 150 l', 1, 202.0, 322.0],
        600 => ['Kippbratpfanne 290 l', 3, 840.0, 1200.0],
    ]);
    $r = ($this->preview)(['recipe_id' => $this->gulasch->id, 'menge_kg' => 120])->data;
    expect($r['ansatz_kg'])->toBe(120.0)->and($r['min_je_kg'])->toBe(1.68)
        ->and($r['lohn_eur'])->toBe(round(202 / 60 * $r['stundensatz_inkl_lnk'], 2))
        ->and($r['ablauf'])->toBe('nacheinander, ohne Parallelbetrieb');
});

it('MCP produktionszeit.PREVIEW: mengen_kg bündelt, Gericht wird abgelehnt, ohne Menge gilt der Standardansatz', function () {
    $b = ($this->preview)(['recipe_id' => $this->gulasch->id, 'mengen_kg' => [200, 250, 150]]);
    expect($b->data['menge_kg'])->toBe(600.0)->and($b->data['sicht'])->toBe('vor')
        ->and(array_column($b->data['auftraege'], 'lohnzeit_min'))->toBe([280.0, 350.0, 210.0]);

    $std = ($this->preview)(['recipe_id' => $this->gulasch->id]);
    expect($std->data['menge_kg'])->toBe(232.0)->and($std->data['variante'])->toBe('Kippbratpfanne 290 l');

    $gericht = FoodAlchemistRecipe::create(['team_id' => $this->rootTeam->id, 'recipe_key' => 'g2-'.uniqid(), 'name' => 'Teller',
        'is_sales_recipe' => true, 'status' => 'draft']);
    expect(($this->preview)(['recipe_id' => $gericht->id, 'menge_kg' => 5])->success)->toBeFalse();
});

it('MCP recipe_steps.PUT zeiten: Teil-Update je Schritt-id, dry_run speichert nichts', function () {
    $tool = app(ToolRegistry::class)->get('foodalchemist.recipe_steps.PUT');
    $kontext = new ToolContext($this->user, $this->rootTeam);
    $step = $this->gulasch->steps()->orderBy('position')->first();

    $trocken = $tool->execute(['recipe_id' => $this->gulasch->id, 'zeiten' => [['id' => $step->id, 'zeit_fix_min' => 25]], 'dry_run' => true], $kontext);
    expect($trocken->success)->toBeTrue($trocken->error ?? '')
        ->and($trocken->data['zeiten']['summen']['setup_min'])->toBe(30.0)
        ->and((float) $step->fresh()->zeit_fix_min)->toBe(10.0);

    $echt = $tool->execute(['recipe_id' => $this->gulasch->id, 'zeiten' => [['id' => $step->id, 'zeit_fix_min' => 25]]], $kontext);
    expect($echt->data['gesetzt'])->toBe(1)->and($this->gulasch->fresh()->setup_time_min)->toBe(30)
        ->and($this->gulasch->steps()->count())->toBe(8);
});

it('MCP recipes.PUT geraete: Füllgrad und Standard, höchstens ein Standard; recipes.GET zeigt Geräte, Summen und Standardlohn', function () {
    $kontext = new ToolContext($this->user, $this->rootTeam);
    $put = app(ToolRegistry::class)->get('foodalchemist.recipes.PUT');
    $doppelt = $put->execute(['id' => $this->gulasch->id, 'geraete' => [
        ['equipment_id' => $this->typId('Topf'), 'ist_standard' => true], ['equipment_id' => $this->typId('iVario'), 'ist_standard' => true],
    ]], $kontext);
    expect($doppelt->success)->toBeFalse();

    $ok = $put->execute(['id' => $this->gulasch->id, 'geraete' => [
        ['equipment_id' => $this->typId('Topf'), 'fuellgrad_pct' => 90], ['equipment_id' => $this->typId('iVario'), 'fuellgrad_pct' => 90, 'ist_standard' => true],
    ]], $kontext);
    expect($ok->success)->toBeTrue($ok->error ?? '');

    $get = app(ToolRegistry::class)->get('foodalchemist.recipes.GET')->execute(['id' => $this->gulasch->id], $kontext)->data;
    expect(collect($get['geraete'])->firstWhere('ist_standard', true)['name'])->toBe('iVario')
        ->and(collect($get['geraete'])->pluck('fuellgrad_pct')->all())->toBe([90, 90])
        ->and($get['schritt_summen']['je_durchgang_min'])->toBe(55.0)
        ->and($get['standard_lohn']['geraet'])->toBe('iVario 150 l')
        ->and($get['standard_lohn']['ansatz_kg'])->toBe(135.0);   // 150 l × 90 % × 1,0
});

it('REIFE: Gerätetyp, Standardgerät, Schrittzeiten, Kombi-Behälter und Abweichung als Lücken', function () {
    $reife = app(\Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter::class);
    $codes = fn (FoodAlchemistRecipe $r) => array_column($reife->messe($this->rootTeam, $r->id)['luecken'], 'schwere', 'code');

    // Gulasch: Typen mit Standard, alle Schritte mit Zeit → keine der fünf Lücken
    $g = $codes($this->gulasch);
    foreach (['geraetetyp', 'standardgeraet', 'schrittzeiten', 'kombi_behaelter', 'schrittzeiten_abweichung'] as $c) {
        expect($g)->not->toHaveKey($c);
    }

    // Ohne Gerät, Schritte ohne Zeit
    $nackt = $this->gulasch($this->rootTeam, [], false);
    DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $nackt->id)->delete();
    \Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $nackt->id,
        'ebene' => 'produktion', 'position' => 1, 'text' => 'Schneiden']);
    expect($codes($nackt))->toMatchArray(['geraetetyp' => 'wichtig', 'schrittzeiten' => 'wichtig']);

    // Kombidämpfer ohne Behälter, kein Standard
    DB::table('foodalchemist_recipe_equipment')->insert(['recipe_id' => $nackt->id, 'equipment_id' => $this->typId('Kombidämpfer'),
        'source' => 'manual', 'created_at' => now(), 'updated_at' => now()]);
    expect($codes($nackt->fresh()))->toMatchArray(['kombi_behaelter' => 'wichtig', 'standardgeraet' => 'hinweis']);
    $this->gnBehaelter($this->rootTeam, $nackt, 'garen');
    expect($codes($nackt->fresh()))->not->toHaveKey('kombi_behaelter');

    // Manuelle Zeit weicht ab
    app(RecipeService::class)->update($this->rootTeam, $this->gulasch->id, ['work_time_min' => 90]);
    expect($codes($this->gulasch->fresh()))->toMatchArray(['schrittzeiten_abweichung' => 'hinweis']);
});

it('Produktionsauftrag mit drei Zielen: eine Zeile, ein Lauf (600 kg, 3 Durchgänge, 840 min); Nachkalkulation 280/350/210', function () {
    $svc = app(\Platform\FoodAlchemist\Services\Produktion\ProductionOrderService::class);
    $auftrag = $svc->saveNew($this->rootTeam, '2027-01-20', 'Gulasch Woche 3', [
        ['source_ref' => 'a', 'recipe_id' => $this->gulasch->id, 'amount_kg' => 200.0],
        ['source_ref' => 'b', 'recipe_id' => $this->gulasch->id, 'amount_kg' => 250.0],
        ['source_ref' => 'c', 'recipe_id' => $this->gulasch->id, 'amount_kg' => 150.0],
    ]);
    $line = $auftrag->lines()->where('recipe_id', $this->gulasch->id)->firstOrFail();
    expect((float) $line->produzierte_menge_kg)->toBe(600.0)->and((int) $line->arbeitszeit_min)->toBe(840);

    $nach = app(\Platform\FoodAlchemist\Services\Bestellung\OrderCostingService::class)->nachkalkulation($this->rootTeam, $auftrag->fresh());
    expect($nach['sicht'])->toBe('nach')
        ->and(collect($nach['ziele'])->pluck('lohnzeit_min', 'source_ref')->all())->toBe(['a' => 280.0, 'b' => 350.0, 'c' => 210.0]);
});

it('Testbefund 19.12.2026: REIFE meldet „keine Zeit je kg" ohne Schritte; PREVIEW nennt die Herkunft der Dichte; ohne Gerät ein Durchgang', function () {
    $reife = app(\Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter::class);
    $codes = fn (FoodAlchemistRecipe $r) => array_column($reife->messe($this->rootTeam, $r->id)['luecken'], 'was', 'code');

    // ohne Schritte und ohne Zeit je kg → wichtig; mit Zeit je kg → erfüllt
    $leer = $this->gulasch($this->rootTeam, ['name' => 'Ohne Schritte'], false);
    expect($codes($leer))->toHaveKey('schrittzeiten')
        ->and($codes($leer)['schrittzeiten'])->toContain('Keine Zeit je kg');
    $leer->forceFill(['variable_work_time_min' => 1.2, 'variable_work_time_basis' => 'kg'])->save();
    expect($codes($leer->fresh()))->not->toHaveKey('schrittzeiten');

    // Dichte: Herkunft in der Kapazitätsangabe; ohne Dichteklasse Hinweis + 1,0
    $mit = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->waehle($this->rootTeam, $this->gulasch, 120);
    expect($mit['kapazitaet_info'])->toContain('Dichteklasse fluessig');
    $ohneDichte = $this->gulasch($this->rootTeam, ['name' => 'Ohne Dichte', 'dichteklasse' => null], false);
    $o = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->waehle($this->rootTeam, $ohneDichte, 120);
    expect($o['kapazitaet_info'])->toContain('ohne Dichteklasse')
        ->and(implode(' ', $o['hinweise']))->toContain('Dichte fehlt');

    // ohne Gerät: 600 kg bei 1,1 kg Ertrag = 1 Durchgang (vorher 540)
    $nackt = $this->gulasch($this->rootTeam, ['name' => 'Ohne Gerät', 'yield_kg' => 1.112], false);
    DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $nackt->id)->delete();
    $n = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->waehle($this->rootTeam, $nackt->fresh(), 600);
    expect($n['durchgaenge'])->toBe(1)->and(implode(' ', $n['hinweise']))->toContain('Gerät fehlt');

    // recipes.GET zeigt die Dichteklasse
    $get = app(ToolRegistry::class)->get('foodalchemist.recipes.GET')->execute(['id' => $this->gulasch->id], new ToolContext($this->user, $this->rootTeam))->data;
    expect($get['dichteklasse'] ?? null)->toBe('fluessig');
});

it('Testbefund 19.12.2026 (2): Zukaufware ohne Gerät, Deckel und Durchgänge; Duplizieren übernimmt Geräte, Schritte und Dichte', function () {
    $zukauf = $this->gulasch($this->rootTeam, ['name' => 'Hackbällchen (Zukauf)', 'production_depth' => 'convenience', 'batch_max_kg' => 5.0], false);
    DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $zukauf->id)->delete();
    $z = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->waehle($this->rootTeam, $zukauf->fresh(), 15);
    expect($z['durchgaenge'])->toBe(1)->and($z['quelle'])->toBe('zukauf')->and($z['hinweise'])->toBe([]);
    $codes = array_column(app(\Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter::class)->messe($this->rootTeam, $zukauf->id)['luecken'], 'schwere', 'code');
    expect($codes)->not->toHaveKey('geraetetyp');
    // nur der Namenszusatz, keine Fertigungstiefe (Bestand)
    $nurName = $this->gulasch($this->rootTeam, ['name' => 'Pudding: Schokolade (Zukauf)', 'production_depth' => null], false);
    DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $nurName->id)->delete();
    expect(app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->waehle($this->rootTeam, $nurName->fresh(), 28)['quelle'])->toBe('zukauf');

    $kopie = app(RecipeService::class)->duplicate($this->rootTeam, $this->gulasch->id, 'Gulasch Kopie');
    $geraete = fn (int $id) => DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $id)->orderBy('equipment_id')
        ->get(['equipment_id', 'fuellgrad_pct', 'ist_standard'])->map(fn ($g) => (array) $g)->all();
    $schritte = fn (int $id) => \Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::where('recipe_id', $id)->orderBy('position')
        ->get(['ebene', 'position', 'text', 'zeit_art', 'zeit_fix_min', 'zeit_je_kg_min'])->toArray();
    expect($geraete($kopie->id))->toBe($geraete($this->gulasch->id))->not->toBe([])
        ->and($schritte($kopie->id))->toBe($schritte($this->gulasch->id))
        ->and($kopie->dichteklasse)->toBe($this->gulasch->fresh()->dichteklasse);
    $a = $this->pts->calculate($this->rootTeam, $this->gulasch->fresh(), 600, 'kg');
    $b = $this->pts->calculate($this->rootTeam, $kopie->fresh(), 600, 'kg');
    expect($b['geraet']['variante'] ?? null)->toBe($a['geraet']['variante'] ?? null);
});

it('Testbefund 19.12.2026 (3): Zukauf = „Zukauf“ im Namen oder convenience mit höchstens einer Zutat; Reife ohne Dichte- und Je-kg-Lücke', function () {
    $ist = fn ($r) => \Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::istZukauf($r->fresh());

    // Bavarois: Convenience-Pulver + Sahne + Wasser, wird aufgeschlagen → KEIN Zukauf
    $bav = $this->makeRecipe($this->rootTeam, 'Bavarois: Klassisch TEST', ['production_depth' => 'convenience']);
    foreach (['Pulver', 'Sahne', 'Wasser'] as $i => $z) {
        $this->makeIngredient($bav, $z, null, '100', $i + 1);
    }
    expect($ist($bav))->toBeFalse();

    // convenience mit einer Zutat → Zukauf
    $eine = $this->makeRecipe($this->rootTeam, 'Crumble: Nachochips TEST', ['production_depth' => 'convenience']);
    $this->makeIngredient($eine, 'Nachochips');
    expect($ist($eine))->toBeTrue();

    // „(TK, Zukauf)“ im Namen, ohne Fertigungstiefe → Zukauf; „Zukaufware“ als Wortteil nicht
    expect($ist($this->makeRecipe($this->rootTeam, 'Brot: Brötchen, 70 g (TK, Zukauf)', ['production_depth' => null])))->toBeTrue()
        ->and($ist($this->makeRecipe($this->rootTeam, 'Zukaufware-Test hausgemacht', ['production_depth' => null])))->toBeFalse();

    // Reife: Zukauf ohne Dichteklasse und ohne Zeit je kg → keine Lücke dafür
    $z = $this->makeRecipe($this->rootTeam, 'Hackbällchen REIFE (Zukauf)', ['production_depth' => 'convenience', 'dichteklasse' => null, 'variable_work_time_min' => null]);
    $codes = array_column(app(\Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter::class)->messe($this->rootTeam, $z->id)['luecken'], 'schwere', 'code');
    expect($codes)->not->toHaveKey('dichteklasse')->not->toHaveKey('schrittzeiten')->not->toHaveKey('geraetetyp');
});

it('Teil-Zukauf 23.12.2026: „(Teil-Zukauf)“ ist kein Zukauf — Gerät, Durchgänge und Reife-Lücken wie selbst gemacht', function () {
    $teil = $this->gulasch($this->rootTeam, ['name' => 'Béarnaise: Estragon-Kerbel (Teil-Zukauf)', 'production_depth' => 'teilfertig'], false);
    $z = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->waehle($this->rootTeam, $teil->fresh(), 28);
    expect(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::istZukauf($teil->fresh()))->toBeFalse()
        ->and($z['quelle'])->not->toBe('zukauf')
        ->and(app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->waehle($this->rootTeam, $teil->fresh(), 600)['durchgaenge'])
        ->toBe(app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->waehle($this->rootTeam, $this->gulasch->fresh(), 600)['durchgaenge'])
        ->toBeGreaterThan(1);   // wie das selbst gekochte Gulasch: 600 kg in mehreren Durchgängen

    DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $teil->id)->delete();
    $teil->forceFill(['dichteklasse' => null])->save();
    $codes = array_column(app(\Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter::class)->messe($this->rootTeam, $teil->id)['luecken'], 'schwere', 'code');
    expect($codes)->toHaveKey('geraetetyp')->toHaveKey('dichteklasse')
        ->and(app(\Platform\FoodAlchemist\Services\Produktion\MindestmengeService::class)->fuer($this->rootTeam, $teil->fresh())['zukauf'] ?? false)->toBeFalse();
});

it('Plausibilitätstest 19.12.2026 (2): kalte Küche ohne Gerät → nur Hinweis; warme Küche ohne Gerät → wichtig', function () {
    $schwere = fn ($r) => array_column(app(\Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter::class)->messe($this->rootTeam, $r->id)['luecken'], 'schwere', 'code')['geraetetyp'] ?? null;
    $ohneGeraet = function (array $attrs, array $texte) {
        $r = $this->gulasch($this->rootTeam, $attrs, false);
        DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $r->id)->delete();
        foreach ($texte as $i => $t) {
            \Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $r->id,
                'ebene' => 'produktion', 'position' => $i + 1, 'text' => $t, 'zeit_art' => 'einmal', 'zeit_fix_min' => 5]);
        }

        return $r->fresh();
    };

    expect($schwere($ohneGeraet(['name' => 'Krautsalat TEST', 'temperature' => 'kalt'], [])))->toBe('hinweis')
        ->and($schwere($ohneGeraet(['name' => 'Krautsalat 2 TEST'], ['Weißkohl fein hobeln.', 'Mit Essig und Öl in der Schüssel marinieren.'])))->toBe('hinweis')
        ->and($schwere($ohneGeraet(['name' => 'Suppe TEST', 'temperature' => 'warm oder kalt'], ['Gemüse anschwitzen.', 'Aufkochen und 20 min garen.'])))->toBe('wichtig')
        ->and($schwere($ohneGeraet(['name' => 'Unbekannt TEST'], [])))->toBe('wichtig');
});

it('Plausibilitätstest 19.12.2026 (3): REIFE „Topfgrenze deckelt Gerät“, wenn batch_max_kg kleiner als der Standardansatz ist', function () {
    $luecken = fn ($r) => array_column(app(\Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter::class)->messe($this->rootTeam, $r->id)['luecken'], null, 'code');

    expect($luecken($this->gulasch))->not->toHaveKey('topfgrenze_deckelt_geraet');

    $this->gulasch->forceFill(['batch_max_kg' => 80])->saveQuietly();
    app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->vergiss();
    $l = $luecken($this->gulasch->fresh());
    expect($l)->toHaveKey('topfgrenze_deckelt_geraet')
        ->and($l['topfgrenze_deckelt_geraet']['schwere'])->toBe('wichtig')
        ->and($l['topfgrenze_deckelt_geraet']['was'])->toContain('80 kg')->toContain('Kippbratpfanne 290 l');

    // Topfgrenze größer als das Gerät deckelt nichts
    $this->gulasch->forceFill(['batch_max_kg' => 500])->saveQuietly();
    app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->vergiss();
    expect($luecken($this->gulasch->fresh()))->not->toHaveKey('topfgrenze_deckelt_geraet');
});

it('Plausibilitätstest 19.12.2026 (1): passive Zeit je Durchgang nur, wenn sie das Gerät belegt (Kühlen einmal je Lauf)', function () {
    // Gulasch: „Schmoren 2 h“ belegt den Kipper → 600 kg = 3 × 120 (unverändert)
    expect($this->pts->calculate($this->rootTeam, $this->gulasch, 600, 'kg')['passive_minutes'])->toBe(360.0);

    // Zusätzlicher Schritt „Abkühlen 3 h“ läuft parallel → +180 einmal, nicht × 3
    $kuehlen = \Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $this->gulasch->id,
        'ebene' => 'produktion', 'position' => 99, 'text' => 'Im Kühlraum abkühlen lassen', 'zeit_art' => 'passiv', 'zeit_fix_min' => 180]);
    expect($kuehlen->belegtGeraet())->toBeFalse();
    $c = $this->pts->calculate($this->rootTeam, $this->gulasch->fresh(), 600, 'kg');
    expect($c['passive_minutes'])->toBe(540.0)->and($c['minuten_je_art']['passiv'])->toBe(540.0);

    // Von Hand umgestellt: belegt das Gerät → × 3; per recipe_steps.PUT (zeiten)
    $put = app(\Platform\Core\Tools\ToolRegistry::class)->get('foodalchemist.recipe_steps.PUT')
        ->execute(['recipe_id' => $this->gulasch->id, 'zeiten' => [['id' => $kuehlen->id, 'belegt_geraet' => true]]], new ToolContext($this->user, $this->rootTeam));
    expect($put->success)->toBeTrue();
    expect($this->pts->calculate($this->rootTeam, $this->gulasch->fresh(), 600, 'kg')['passive_minutes'])->toBe(900.0);

    // GET zeigt den wirksamen Wert
    $get = app(\Platform\Core\Tools\ToolRegistry::class)->get('foodalchemist.recipe_steps.GET')
        ->execute(['recipe_id' => $this->gulasch->id], new ToolContext($this->user, $this->rootTeam));
    $nachText = collect($get->data['steps'])->pluck('belegt_geraet', 'text');
    expect($nachText['Schmoren 2 h'])->toBeTrue()->and($nachText['Im Kühlraum abkühlen lassen'])->toBeTrue()
        ->and($nachText['Rindfleisch würfeln'])->toBeNull();
});

it('19.12.2026: Typ vorhanden, aber keine Größe angehakt → Standardgröße des Typs; Typ unbekannt → „Gerät fehlt“', function () {
    $typ = DB::table('foodalchemist_vocab_kitchen_equipment')->insertGetId(['uuid' => (string) \Illuminate\Support\Str::uuid7(), 'team_id' => null,
        'slug' => 'kuechenmaschine-t', 'name' => 'Küchenmaschine / Planetenrührwerk', 'kapazitaet_art' => 'volumen', 'is_standard' => false,
        'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
    foreach ([10, 20, 30] as $l) {
        DB::table('foodalchemist_vocab_kitchen_equipment')->insert(['uuid' => (string) \Illuminate\Support\Str::uuid7(), 'team_id' => null,
            'slug' => "pr-{$l}-t", 'name' => "Planetenrührwerk {$l} l", 'parent_id' => $typ, 'volumen_l' => $l, 'is_standard' => true,
            'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }
    $r = $this->gulasch($this->rootTeam, ['name' => 'Bavarois TEST'], false);
    DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $r->id)->delete();
    DB::table('foodalchemist_recipe_equipment')->insert(['recipe_id' => $r->id, 'equipment_id' => $typ, 'ist_standard' => true,
        'source' => 'manual', 'created_at' => now(), 'updated_at' => now()]);
    $svc = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class);

    // Typ unbekannt (nicht Standard, nicht im Profil): wie bisher
    $svc->vergiss();
    $w = $svc->waehle($this->rootTeam, $r->fresh(), 50);
    expect($w['durchgaenge'])->toBe(1)->and($w['variante'])->toBeNull()->and(implode(' ', $w['hinweise']))->toContain('Gerät fehlt');

    // Typ ist Standardausstattung (wirksam vorhanden), keine Größe angehakt → Planetenrührwerk 20 l (Standardgröße)
    DB::table('foodalchemist_vocab_kitchen_equipment')->where('id', $typ)->update(['is_standard' => true]);
    $svc->vergiss();
    $w = $svc->waehle($this->rootTeam, $r->fresh(), 50);
    expect($w['variante'])->toBe('Planetenrührwerk 20 l')->and($w['durchgaenge'])->toBeGreaterThan(1)
        ->and(implode(' ', $w['hinweise']))->toContain('Standardgröße Planetenrührwerk 20 l');
});

it('19.12.2026 Füllfaktor: das Gerät fasst die Rohmasse, nicht den Ertrag (Brühe ≈ Faktor 5)', function () {
    // Gulasch-Fixture als Brühe: 1.000 g Wasser (70 % verkocht) + 500 g Knochen (100 % verworfen) → Rohmasse 1,5 kg, Ertrag 0,3 kg
    $r = $this->gulasch($this->rootTeam, ['name' => 'Brühe TEST'], false);
    $this->makeIngredient($r, 'Wasser', null, '1000', 1)->update(['cooking_loss_pct' => 70]);
    $this->makeIngredient($r, 'Knochen', null, '500', 2)->update(['cooking_loss_pct' => 100]);
    $recompute = app(\Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService::class);
    $recompute->recomputePipeline($r->id);
    expect((float) $r->fresh()->rohmasse_kg)->toBe(1.5)->and((float) $r->fresh()->yield_kg)->toBe(0.3)
        ->and($recompute->rohmasseKg($r->fresh()))->toBe(1.5);
    $svc = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class);
    $svc->vergiss();

    // 10 kg: Topf 50 l fasst 40 kg Füllung = 8 kg Ertrag → zu klein; iVario 150 l (120 kg Füllung = 24 kg Ertrag), 50 kg Füllmenge
    $w = $svc->waehle($this->rootTeam, $r->fresh(), 10);
    expect($w['variante'])->toBe('iVario 150 l')->and($w['durchgaenge'])->toBe(1)
        ->and($w['fuellfaktor'])->toBe(5.0)->and($w['fuellmenge_kg'])->toBe(50.0)
        ->and($w['kapazitaet_info'])->toContain('÷ 5 Füllfaktor');

    // 100 kg: Kipper 290 l × 80 % = 232 kg Füllung = 46,4 kg Ertrag → 3 Durchgänge
    $w = $svc->waehle($this->rootTeam, $r->fresh(), 100);
    expect($w['variante'])->toBe('Kippbratpfanne 290 l')->and($w['ansatz_kg'])->toBe(46.4)->and($w['durchgaenge'])->toBe(3);

    // Topfgrenze 20 kg (Ertrag) deckelt danach wie bisher
    $r->forceFill(['batch_max_kg' => 20])->saveQuietly();
    $w = $svc->waehle($this->rootTeam, $r->fresh(), 100);
    expect($w['ansatz_kg'])->toBe(20.0)->and($w['durchgaenge'])->toBe(5)->and($w['fuellmenge_kg'])->toBe(100.0);

    // Manueller Ertrag zählt: 0,5 kg gemessen → Faktor 3
    $r->forceFill(['batch_max_kg' => null, 'yield_kg_manual' => 0.5])->saveQuietly();
    expect($svc->waehle($this->rootTeam, $r->fresh(), 10)['fuellfaktor'])->toBe(3.0);

    // Zutat ohne Gewicht → Rohmasse NULL, Faktor 1, Hinweis „Füllmenge unsicher“
    $r->fresh()->forceFill(['rohmasse_kg' => null, 'yield_kg_manual' => null])->saveQuietly();
    $w = $svc->waehle($this->rootTeam, $r->fresh(), 10);
    expect($w['fuellfaktor'])->toBe(1.0)->and(implode(' ', $w['hinweise']))->toContain('Füllmenge unsicher');
});

it('Vorschau = Kalkulation: gleiche Menge ergibt in calculateForBatches (Konzept/Auftrag) und PREVIEW dieselben Durchgänge und Minuten', function (float $ansaetze) {
    $kalk = $this->pts->calculateForBatches($this->rootTeam, $this->gulasch, $ansaetze);   // Gulasch: 1 Ansatz = 10 kg
    $prev = ($this->preview)(['recipe_id' => $this->gulasch->id, 'menge_kg' => $kalk['quantity']])->data;
    expect($prev['menge_kg'])->toEqual($kalk['quantity'])
        ->and($prev['durchgaenge'])->toBe($kalk['operations'])
        ->and($prev['ansatz_kg'])->toEqual($kalk['geraet']['ansatz_kg'])
        ->and((float) $prev['lohnzeit_min'])->toEqual($kalk['active_person_minutes']);
})->with(['1 Ansatz' => 1.0, '12 Ansätze' => 12.0, '29 Ansätze (Kipper knapp voll)' => 29.0, '29,1 Ansätze (knapp über Kipper)' => 29.1, '60 Ansätze' => 60.0]);
