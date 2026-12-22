<?php

use Platform\FoodAlchemist\Exceptions\FaRechtFehltException;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionOrderLine as Line;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation as Station;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService;
use Platform\FoodAlchemist\Services\Produktion\ProductionOrderService;
use Platform\FoodAlchemist\Services\Produktion\ProductionPlanService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class, \Platform\FoodAlchemist\Tests\Support\GeraeteWelt::class);

/**
 * Stufe 4 Auto-Produktionsplaner · Haltbarmachung am Basisrezept (Dominique 22.12.2026).
 *
 * Szenario: Warme Küche 480 min/Tag. Liefertag 10.08. mit Chutney (300 min) + Salat (300 min) = Überlast.
 * Am 09.08. liegt schon ein frischer Salat (300 min), dort passt das Chutney nicht mehr hin. Ohne Haltbarmachung
 * darf das Chutney nur 1 Tag vor (max_vorlauf_tage = 1) und bleibt hängen. Vakuumiert (14 Tage) kann es auf den 08.08.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->mensch = $this->makeUser($this->rootTeam, 'Küchenchef');
    $this->actingAs($this->mensch);
    $this->svc = app(ProductionOrderService::class);
    $this->plan = app(ProductionPlanService::class);
    $this->haltbar = app(HaltbarmachungService::class);

    $this->wk = Station::create([
        'team_id' => $this->rootTeam->id, 'slug' => 'wk', 'name' => 'Warme Küche', 'kapazitaet_min_pro_tag' => 480,
    ]);
    $this->chutney = FoodAlchemistRecipe::create([
        'team_id' => $this->rootTeam->id, 'recipe_key' => 'chutney', 'name' => 'Chutney: Schalotte-Rotwein',
        'status' => 'approved', 'is_sales_recipe' => false, 'yield_kg' => 4.0, 'work_time_min' => 300,
        'default_station_id' => $this->wk->id, 'max_vorlauf_tage' => 1, 'shelf_life_chilled_days' => 3,
    ]);
    $this->salat = FoodAlchemistRecipe::create([
        'team_id' => $this->rootTeam->id, 'recipe_key' => 'salat', 'name' => 'Blattsalat',
        'status' => 'approved', 'is_sales_recipe' => false, 'yield_kg' => 4.0, 'work_time_min' => 300,
        'default_station_id' => $this->wk->id, 'max_vorlauf_tage' => 0,
    ]);
    $this->svc->saveNew($this->rootTeam, '2026-08-09', 'Mittag', [
        ['source_ref' => 'r:salat', 'recipe_id' => $this->salat->id, 'amount_kg' => 4.0],
    ]);
    $this->svc->saveNew($this->rootTeam, '2026-08-10', 'Bankett', [
        ['source_ref' => 'r:chutney', 'recipe_id' => $this->chutney->id, 'amount_kg' => 4.0],
        ['source_ref' => 'r:salat', 'recipe_id' => $this->salat->id, 'amount_kg' => 4.0],
    ]);

    $this->vakuum = $this->haltbar->verfahrenSpeichern($this->rootTeam, [
        'name' => 'Vakuumiert und sous-vide gegart', 'lagerart' => 'gekuehlt', 'max_temp_c' => 4, 'max_haltbarkeit_tage' => 14,
        'quelle' => 'hygiene_haccp--sous-vide-lagerung, Entscheid Dominique 14.09.2026',
    ]);
    $this->chutneyZeile = fn () => Line::where('recipe_id', $this->chutney->id)->firstOrFail();
    $this->chutneyVorschlag = fn () => collect($this->plan->schlage($this->rootTeam, '2026-08-01', '2026-08-12')['vorschlag'])
        ->first(fn ($v) => $v['rezept'] === 'Chutney: Schalotte-Rotwein');
});

it('neues Verfahren startet als Entwurf, die Variante ist dann nicht nutzbar und der Planer ignoriert sie', function () {
    expect($this->vakuum->status)->toBe('entwurf');

    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'zusatz_min_je_ansatz' => 20]);
    expect($v['nutzbar'])->toBeFalse()->and($v['nicht_nutzbar_weil'])->toBe('Verfahren ist nicht freigegeben')
        ->and($v['haltbarkeit_tage'])->toBe(14);   // leer = Grenze des Verfahrens

    $c = ($this->chutneyVorschlag)();
    expect($c['plan_date'])->toBe('2026-08-10')->and($c['haltbarmachung'])->toBeNull()
        ->and($c['moegliche_haltbarmachungen'])->toBe([]);
});

it('freigegeben zieht der Planer das Chutney vakuumiert vor und rechnet die Zusatzzeit ein', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'zusatz_min_je_ansatz' => 20]);

    $e = $this->plan->schlage($this->rootTeam, '2026-08-01', '2026-08-12');
    $c = collect($e['vorschlag'])->first(fn ($v) => $v['rezept'] === 'Chutney: Schalotte-Rotwein');

    expect($c['plan_date'])->toBe('2026-08-08')
        ->and($c['vorlauf_tage'])->toBe(2)
        ->and($c['haltbarmachung'])->toBe('Vakuumiert und sous-vide gegart')
        ->and($c['zusatz_min'])->toBe(20)
        ->and($c['moegliche_haltbarmachungen'][0]['vorlauf_tage'])->toBe(13);   // 14 Tage − 1 Tag Rest

    // Zusatzzeit belastet den Produktionstag
    expect($e['last']['2026-08-08'][$this->wk->id]['geplant'])->toBe(320);
});

it('nimmt ohne Haltbarmachung, wenn der Tag davor reicht (geringster Aufwand zuerst)', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'zusatz_min_je_ansatz' => 20]);
    Line::where('recipe_id', $this->salat->id)->whereHas('productionOrder', fn ($q) => $q->where('name', 'Mittag'))->update(['is_struck' => true]);

    $c = ($this->chutneyVorschlag)();
    expect($c['plan_date'])->toBe('2026-08-09')->and($c['haltbarmachung'])->toBeNull()->and($c['zusatz_min'])->toBe(0);
});

it('übernimmt Haltbarmachung und Vorlauf in die Auftragszeile', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'zusatz_min_je_ansatz' => 20]);

    $e = $this->plan->schlage($this->rootTeam, '2026-08-01', '2026-08-12');
    $this->plan->uebernehmen($this->rootTeam, $e['vorschlag']);

    $z = ($this->chutneyZeile)();
    expect($z->vorlauf_tage)->toBe(2)->and($z->plan_date->toDateString())->toBe('2026-08-08')
        ->and((int) $z->recipe_preservation_id)->toBeGreaterThan(0);
});

it('lehnt 20 Tage Haltbarkeit beim 14-Tage-Verfahren verständlich ab, kürzer geht', function () {
    expect(fn () => $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'haltbarkeit_tage' => 20]))
        ->toThrow(\InvalidArgumentException::class, 'Höchstens 14 Tage beim Verfahren „Vakuumiert und sous-vide gegart“');

    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'haltbarkeit_tage' => 10]);
    expect($v['haltbarkeit_tage'])->toBe(10)->and($v['vorlauf_tage'])->toBe(9);
});

it('dry_run prüft und speichert nichts', function () {
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id], dryRun: true);
    expect($v['dry_run'])->toBeTrue()->and($this->chutney->haltbarmachungen()->count())->toBe(0);
});

it('Haltbarmachung gibt es nur am Basisrezept', function () {
    $gericht = FoodAlchemistRecipe::create([
        'team_id' => $this->rootTeam->id, 'recipe_key' => 'g', 'name' => 'Gericht', 'status' => 'approved', 'is_sales_recipe' => true,
    ]);
    expect(fn () => $this->haltbar->varianteSpeichern($this->rootTeam, $gericht->id, ['verfahren_id' => $this->vakuum->id]))
        ->toThrow(\InvalidArgumentException::class, 'nur an Basisrezepten');
});

it('pH-Pflicht: ohne Messung unter dem Grenzwert bleibt die Variante gesperrt', function () {
    $glas = $this->haltbar->verfahrenSpeichern($this->rootTeam, [
        'name' => 'Halbkonserve im Glas', 'max_haltbarkeit_tage' => 180, 'ph_pflicht' => true, 'ph_grenzwert' => 4.5,
    ]);
    $this->haltbar->freigeben($this->rootTeam, $glas->id, $this->mensch);

    $ohne = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $glas->id]);
    expect($ohne['nutzbar'])->toBeFalse()->and($ohne['nicht_nutzbar_weil'])->toBe('pH-Messung fehlt');

    $zuHoch = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $glas->id, 'ph_wert' => 4.6]);
    expect($zuHoch['nutzbar'])->toBeFalse();

    $gut = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $glas->id, 'ph_wert' => 4.1, 'ph_gemessen_am' => '2026-08-01', 'ph_gemessen_von' => 'Küchenchef']);
    expect($gut['nutzbar'])->toBeTrue();
});

it('Freigeben braucht die FA-Stufe „freigeben“: Kuratieren reicht nicht', function () {
    $koch = $this->makeUser($this->rootTeam, 'Koch', 'member');
    expect(fn () => $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $koch))->toThrow(FaRechtFehltException::class);
    expect(fn () => $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, null))->toThrow(FaRechtFehltException::class);
});

it('Grenze an einem freigegebenen Verfahren geändert: zurück auf Entwurf, Varianten darüber werden gekappt', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id]);

    $neu = $this->haltbar->verfahrenSpeichern($this->rootTeam, ['max_haltbarkeit_tage' => 10], $this->vakuum->id);
    expect($neu->status)->toBe('entwurf');

    $b = $this->haltbar->betroffene($this->rootTeam, $this->vakuum->id);
    expect($b['rezepte'][0]['ueber_grenze'])->toBeTrue();

    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $v = $this->haltbar->variantenFuerRezept($this->rootTeam, $this->chutney->id)[0];
    expect($v['haltbarkeit_tage'])->toBe(14)->and($v['haltbarkeit_wirksam_tage'])->toBe(10)->and($v['vorlauf_tage'])->toBe(9);
});

it('Auftragszeile: mit Haltbarmachung mehr als 14 Tage Vorlauf, aber nie über deren Haltbarkeit', function () {
    $tk = $this->haltbar->verfahrenSpeichern($this->rootTeam, ['name' => 'Tiefgekühlt', 'lagerart' => 'tiefgekuehlt', 'max_haltbarkeit_tage' => 90, 'auftau_tage' => 1]);
    $this->haltbar->freigeben($this->rootTeam, $tk->id, $this->mensch);
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $tk->id, 'zusatz_min_je_ansatz' => 10]);
    $z = ($this->chutneyZeile)();

    $neu = $this->svc->assignLine($this->rootTeam, $z->id, ['recipe_preservation_id' => $v['id'], 'vorlauf_tage' => 30]);
    expect($neu->vorlauf_tage)->toBe(30);

    expect(fn () => $this->svc->assignLine($this->rootTeam, $z->id, ['vorlauf_tage' => 95]))
        ->toThrow(\RuntimeException::class, 'höchstens 89 Tage Vorlauf');

    // ohne Haltbarmachung gilt die alte Kappung auf 14 Tage
    $ohne = $this->svc->assignLine($this->rootTeam, $z->id, ['recipe_preservation_id' => null, 'vorlauf_tage' => 30]);
    expect($ohne->vorlauf_tage)->toBe(ProductionOrderService::MAX_VORLAUF_TAGE);

    // Der Planer zeigt den Auftautermin
    $this->svc->assignLine($this->rootTeam, $z->id, ['recipe_preservation_id' => $v['id'], 'vorlauf_tage' => 0]);
    $c = ($this->chutneyVorschlag)();
    expect($c['haltbarmachung'])->toBe('Tiefgekühlt')->and($c['auftauen_am'])->toBe('2026-08-09');
});

it('Auftragszeile: Verfahren im Entwurf lässt sich nicht wählen', function () {
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id]);
    $z = ($this->chutneyZeile)();

    expect(fn () => $this->svc->assignLine($this->rootTeam, $z->id, ['recipe_preservation_id' => $v['id']]))
        ->toThrow(\RuntimeException::class, 'nicht nutzbar: Verfahren ist nicht freigegeben');
});

it('die gewählte Haltbarmachung der Zeile überlebt den Recompute', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id]);
    $z = ($this->chutneyZeile)();
    $this->svc->assignLine($this->rootTeam, $z->id, ['recipe_preservation_id' => $v['id'], 'vorlauf_tage' => 5]);

    $order = $z->productionOrder;
    $this->svc->replaceTargets($this->rootTeam, $order->id, [
        ['source_ref' => 'r:chutney', 'recipe_id' => $this->chutney->id, 'amount_kg' => 8.0],
    ]);

    $neu = ($this->chutneyZeile)();
    expect((int) $neu->recipe_preservation_id)->toBe($v['id'])->and($neu->vorlauf_tage)->toBe(5);
});

it('Einstellungen: Verfahren anlegen ist Entwurf, Freigeben nur mit Recht, Sperren zeigt die Betroffenen', function () {
    \Livewire\Livewire::test(\Platform\FoodAlchemist\Livewire\Settings\Haltbarmachung::class)
        ->set('form.name', 'Tiefgekühlt')->set('form.lagerart', 'tiefgekuehlt')->set('form.max_haltbarkeit_tage', '90')
        ->call('speichern')
        ->assertSee('Entwurf')
        ->call('freigeben', $this->vakuum->id)
        ->assertSet('fehler', null)
        ->call('sperren', $this->vakuum->id)
        ->assertSee('Offene Auftragszeilen ab heute');

    expect($this->vakuum->fresh()->status)->toBe('gesperrt');

    $koch = $this->makeUser($this->rootTeam, 'Koch', 'member');
    $this->actingAs($koch);
    $tk = \Platform\FoodAlchemist\Models\FoodAlchemistPreservationMethod::where('name', 'Tiefgekühlt')->firstOrFail();
    \Livewire\Livewire::test(\Platform\FoodAlchemist\Livewire\Settings\Haltbarmachung::class)
        ->assertDontSee('data-verfahren-freigeben', false)
        ->call('freigeben', $tk->id)
        ->assertDispatched('fa-saved');   // Einstellungen schreiben nur Inhaber und Admins; der Service prüft zusätzlich „freigeben“
    expect($tk->fresh()->status)->toBe('entwurf');
});

it('MCP: Agent legt Entwurf an, kann nicht freigeben, Variante mit dry_run, Zeile per LINE_ASSIGN', function () {
    $ctx = new \Platform\Core\Contracts\ToolContext($this->mensch, $this->rootTeam);

    $r = (new \Platform\FoodAlchemist\Tools\HaltbarmachungVerfahrenPostTool)->execute(
        ['name' => 'Pasteurisiert im Kombidämpfer', 'max_haltbarkeit_tage' => 90, 'max_temp_c' => 3, 'quelle' => 'rational--pasteurisieren'], $ctx);
    expect($r->success)->toBeTrue()->and($r->data['verfahren']['status'])->toBe('entwurf');

    $schema = (new \Platform\FoodAlchemist\Tools\HaltbarmachungVerfahrenPostTool)->getSchema();
    expect(array_keys($schema['properties']))->not->toContain('status');

    $put = new \Platform\FoodAlchemist\Tools\RecipeHaltbarmachungenPutTool;
    $zuLang = $put->execute(['recipe_id' => $this->chutney->id, 'verfahren_id' => $this->vakuum->id, 'haltbarkeit_tage' => 20], $ctx);
    expect($zuLang->success)->toBeFalse()->and($zuLang->error)->toContain('Höchstens 14 Tage');

    $probe = $put->execute(['recipe_id' => $this->chutney->id, 'verfahren_id' => $this->vakuum->id, 'dry_run' => true], $ctx);
    expect($probe->success)->toBeTrue()->and($this->chutney->haltbarmachungen()->count())->toBe(0);

    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $echt = $put->execute(['recipe_id' => $this->chutney->id, 'verfahren_id' => $this->vakuum->id, 'zusatz_min_je_ansatz' => 20], $ctx);
    $vid = $echt->data['haltbarmachung']['id'];

    $get = (new \Platform\FoodAlchemist\Tools\RecipeHaltbarmachungenGetTool)->execute(['recipe_id' => $this->chutney->id], $ctx);
    expect($get->data['haltbarmachungen'][0]['vorlauf_tage'])->toBe(13);

    $z = ($this->chutneyZeile)();
    $a = (new \Platform\FoodAlchemist\Tools\ProductionOrdersLineAssignTool)->execute(['line_id' => $z->id, 'haltbarmachung_id' => $vid, 'vorlauf_tage' => 10], $ctx);
    expect($a->success)->toBeTrue()->and($a->data['haltbarmachung_id'])->toBe($vid)->and($a->data['vorlauf_tage'])->toBe(10);

    $liste = (new \Platform\FoodAlchemist\Tools\HaltbarmachungVerfahrenGetTool)->execute(['id' => $this->vakuum->id], $ctx);
    expect($liste->data['auftragszeilen'])->toHaveCount(0);   // Liefertag 2026 liegt in der Vergangenheit
});

it('Tagesplan: Vorschlag nennt die Haltbarmachung, die Zeile lässt sie wählen', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'zusatz_min_je_ansatz' => 20]);
    $z = ($this->chutneyZeile)();

    $lw = \Livewire\Livewire::test(\Platform\FoodAlchemist\Livewire\Produktion\Tagesplan::class)
        ->set('von', '2026-08-01')->set('bis', '2026-08-12')
        ->call('vorschlagen')
        ->assertSee('Vakuumiert und sous-vide gegart, +20 min');

    $lw->call('vorschlagVerwerfen')->call('haltbarmachungSetzen', $z->id, (string) $v['id'])->assertSet('fehler', null);
    expect((int) ($this->chutneyZeile)()->recipe_preservation_id)->toBe($v['id']);
    $lw->assertSee('data-tagesplan-haltbar', false);
});

it('gesperrtes Verfahren: Vorlauf mit ihm geht nicht mehr, Posten bleibt änderbar, der Planer fällt auf frisch zurück', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id]);
    $z = ($this->chutneyZeile)();
    $this->svc->assignLine($this->rootTeam, $z->id, ['recipe_preservation_id' => $v['id'], 'vorlauf_tage' => 5]);

    $this->haltbar->sperren($this->rootTeam, $this->vakuum->id);

    expect(fn () => $this->svc->assignLine($this->rootTeam, $z->id, ['vorlauf_tage' => 6]))->toThrow(\RuntimeException::class, 'nicht nutzbar');
    expect($this->svc->assignLine($this->rootTeam, $z->id, ['assignee' => 'Marco'])->assignee)->toBe('Marco');

    $c = ($this->chutneyVorschlag)();
    expect($c['haltbarmachung'])->toBeNull()->and($c['vorlauf_tage'])->toBeLessThanOrEqual(1);
});

it('Schritte: Zusatzzeit kommt aus den aktiven Schritten, passive belasten den Posten nicht', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'zusatz_min_je_ansatz' => 99]);

    $r = $this->haltbar->schritteSetzen($this->rootTeam, $v['id'], [
        ['text' => 'In Beutel portionieren', 'zeit_art' => 'je_durchgang', 'zeit_min' => 5, 'zeit_je_kg_min' => 2],
        ['text' => 'Vakuumieren', 'zeit_art' => 'je_durchgang', 'zeit_min' => 8],
        ['text' => 'Nachgaren bei 85 °C, Kern 72 °C, 10 min', 'zeit_art' => 'passiv', 'zeit_min' => 30],
        ['text' => 'Im Eiswasser abkühlen', 'zeit_art' => 'passiv', 'zeit_min' => 20],
        ['text' => 'Etikettieren', 'zeit_art' => 'einmal', 'zeit_min' => 3],
    ]);
    expect($r['zeit'])->toBe(['einmal_min' => 3.0, 'je_ansatz_min' => 13.0, 'je_kg_min' => 2.0, 'quelle' => 'schritte'])
        ->and($r['schritte'])->toHaveCount(5)->and($r['schritte'][2]['nr'])->toBe(3);

    // 1 Ansatz, 4 kg: 3 + 13 × 1 + 2 × 4 = 24 min (statt pauschal 99)
    $c = ($this->chutneyVorschlag)();
    expect($c['haltbarmachung'])->toBe('Vakuumiert und sous-vide gegart')->and($c['zusatz_min'])->toBe(24);

    expect(fn () => $this->haltbar->schritteSetzen($this->rootTeam, $v['id'], [['text' => '']]))
        ->toThrow(\InvalidArgumentException::class, 'Schritt 1: Text fehlt');
    expect(fn () => $this->haltbar->schritteSetzen($this->rootTeam, $v['id'], [['text' => 'x', 'zeit_art' => 'irgendwie']]))
        ->toThrow(\InvalidArgumentException::class, 'zeit_art');
});

it('Standard: der Planer geht von der Standard-Haltbarmachung aus statt von frisch', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id,
        ['verfahren_id' => $this->vakuum->id, 'zusatz_min_je_ansatz' => 20, 'is_standard' => true]);
    // Mittag am 09.08. weg: frisch würde einen Tag vorher reichen, der Standard gilt trotzdem
    Line::where('recipe_id', $this->salat->id)->whereHas('productionOrder', fn ($q) => $q->where('name', 'Mittag'))->update(['is_struck' => true]);

    $c = ($this->chutneyVorschlag)();
    expect($c['haltbarmachung'])->toBe('Vakuumiert und sous-vide gegart')
        ->and($c['zusatz_min'])->toBe(20)
        ->and($c['plan_date'])->toBe('2026-08-09');
});

it('Standard nicht nutzbar: das Rezept fällt auf frisch zurück', function () {
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'is_standard' => true]);   // Entwurf

    $c = ($this->chutneyVorschlag)();
    expect($c['haltbarmachung'])->toBeNull()->and($c['zusatz_min'])->toBe(0);
});

it('höchstens ein Standard je Rezept', function () {
    $tk = $this->haltbar->verfahrenSpeichern($this->rootTeam, ['name' => 'Tiefgekühlt', 'lagerart' => 'tiefgekuehlt', 'max_haltbarkeit_tage' => 90]);
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id, 'is_standard' => true]);
    $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $tk->id, 'is_standard' => true]);

    $liste = $this->haltbar->variantenFuerRezept($this->rootTeam, $this->chutney->id);
    expect(collect($liste)->where('is_standard', true)->pluck('verfahren')->all())->toBe(['Tiefgekühlt']);
});

it('Produktionsauftrag zeigt Haltbarmachung, Lagerung und ihre Schritte', function () {
    $this->haltbar->freigeben($this->rootTeam, $this->vakuum->id, $this->mensch);
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $this->vakuum->id]);
    $this->haltbar->schritteSetzen($this->rootTeam, $v['id'], [['text' => 'Vakuumieren', 'zeit_min' => 8], ['text' => 'Etikettieren', 'zeit_art' => 'einmal', 'zeit_min' => 3]]);
    $z = ($this->chutneyZeile)();
    $this->svc->assignLine($this->rootTeam, $z->id, ['recipe_preservation_id' => $v['id']]);

    $dok = $this->svc->dokument($this->rootTeam, $z->production_order_id);
    $zeile = collect($dok['zeilen'])->first(fn ($x) => ($x['haltbarmachung'] ?? null) !== null);
    expect($zeile['haltbarmachung']['name'])->toBe('Vakuumiert und sous-vide gegart')
        ->and($zeile['haltbarmachung']['haltbarkeit_tage'])->toBe(14)
        ->and(array_column($zeile['haltbarmachung']['schritte'], 'text'))->toBe(['Vakuumieren', 'Etikettieren']);

    $html = view('foodalchemist::dokumente.produktionsauftrag', ['dok' => $dok, 'istPdf' => false])->render();
    expect($html)->toContain('Haltbarmachung: Vakuumiert und sous-vide gegart')->toContain('höchstens 4 °C')->toContain('Etikettieren');
});

it('MCP: Schritte über recipe_haltbarmachungen.PUT', function () {
    $ctx = new \Platform\Core\Contracts\ToolContext($this->mensch, $this->rootTeam);
    $r = (new \Platform\FoodAlchemist\Tools\RecipeHaltbarmachungenPutTool)->execute([
        'recipe_id' => $this->chutney->id, 'verfahren_id' => $this->vakuum->id, 'is_standard' => true,
        'schritte' => [['text' => 'Vakuumieren', 'zeit_min' => 8], ['text' => 'Abkühlen', 'zeit_art' => 'passiv', 'zeit_min' => 30]],
    ], $ctx);
    expect($r->success)->toBeTrue()
        ->and($r->data['haltbarmachung']['schritte'])->toHaveCount(2)
        ->and($r->data['haltbarmachung']['is_standard'])->toBeTrue()
        ->and($r->data['haltbarmachung']['zeit']['je_ansatz_min'])->toBe(8.0);
});

it('Variante nennt Lagerung und Auftautage ihres Verfahrens', function () {
    $tk = $this->haltbar->verfahrenSpeichern($this->rootTeam, ['name' => 'Tiefgekühlt', 'lagerart' => 'tiefgekuehlt', 'max_temp_c' => -18, 'max_haltbarkeit_tage' => 180, 'auftau_tage' => 1, 'nach_oeffnen_tage' => 2]);
    $v = $this->haltbar->varianteSpeichern($this->rootTeam, $this->chutney->id, ['verfahren_id' => $tk->id]);

    expect($v['auftau_tage'])->toBe(1)->and($v['lagerart'])->toBe('tiefgekuehlt')->and($v['max_temp_c'])->toBe(-18.0)
        ->and($v['nach_oeffnen_tage'])->toBe(2)->and($v['verfahren_status'])->toBe('entwurf');
});

it('MCP: status oder freigeben im POST wird klar abgelehnt', function () {
    $ctx = new \Platform\Core\Contracts\ToolContext($this->mensch, $this->rootTeam);
    $r = (new \Platform\FoodAlchemist\Tools\HaltbarmachungVerfahrenPostTool)->execute(['id' => $this->vakuum->id, 'status' => 'freigegeben'], $ctx);
    expect($r->success)->toBeFalse()->and($r->errorCode)->toBe('FORBIDDEN');
    expect($this->vakuum->refresh()->status)->toBe('entwurf');
});
