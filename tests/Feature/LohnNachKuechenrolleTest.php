<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep;
use Platform\FoodAlchemist\Services\Preis\KalkulationService;
use Platform\FoodAlchemist\Services\TeamSettingsService;
use Platform\FoodAlchemist\Tests\Support\GeraeteWelt;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class, GeraeteWelt::class);

/**
 * Lohn nach Küchenrolle je Arbeitsschritt (Auftrag Dominique 19.12.2026). Team 35 €, Koch 35 €, Küchenhilfe 25 €, LNK 10 %.
 * Brühe: Rüsten 10 min, je kg 0,55 min, je Durchgang 50 min, passiv 270 min (belegt Gerät); 10 kg im Topf, 1 Durchgang.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->geraeteTeam($this->rootTeam);
    app(TeamSettingsService::class)->update($this->rootTeam, ['stundensatz_eur' => 35, 'labor_overhead_pct' => 10]);
    $this->koch = FoodAlchemistKitchenRole::create(['team_id' => $this->rootTeam->id, 'slug' => 'koch', 'name' => 'Koch', 'stundensatz_eur' => 35]);
    $this->hilfe = FoodAlchemistKitchenRole::create(['team_id' => $this->rootTeam->id, 'slug' => 'kuechenhilfe', 'name' => 'Küchenhilfe', 'stundensatz_eur' => 25]);
    $this->bruehe = $this->gulasch($this->rootTeam, ['name' => 'Brühe'], false);
    $this->s = [];
    foreach ([['Gemüse rüsten', 'einmal', 10, null], ['Abwiegen', 'einmal', null, 0.55], ['Ansetzen und abschäumen', 'je_durchgang', 50, null],
        ['Simmern lassen', 'passiv', 270, null]] as $i => [$text, $art, $fix, $kg]) {
        $this->s[$i] = FoodAlchemistRecipeStep::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $this->bruehe->id, 'ebene' => 'produktion',
            'position' => $i + 1, 'text' => $text, 'zeit_art' => $art, 'zeit_fix_min' => $fix, 'zeit_je_kg_min' => $kg, 'zeit_quelle' => 'manual',
            'belegt_geraet' => $art === 'passiv' ? true : null]);
    }
    $this->kontext = new ToolContext($this->user, $this->rootTeam);
    $this->tool = fn (string $name, array $a) => app(ToolRegistry::class)->get($name)->execute($a, $this->kontext);
    $this->preview = fn () => ($this->tool)('foodalchemist.produktionszeit.PREVIEW', ['recipe_id' => $this->bruehe->id, 'menge_kg' => 10])->data;
    $this->zeiten = fn (array $zeilen) => expect(($this->tool)('foodalchemist.recipe_steps.PUT', ['recipe_id' => $this->bruehe->id, 'zeiten' => $zeilen])->success)->toBeTrue();
});

it('ohne Rollen: 65,5 min, 42,03 € wie bisher', function () {
    $p = ($this->preview)();
    expect($p['variante'])->toStartWith('Topf')->and($p['durchgaenge'])->toBe(1)
        ->and($p['lohnzeit_min'])->toBe(65.5)->and($p['lohn_eur'])->toBe(42.03)->and($p['aufsicht_min'])->toBe(0.0)
        ->and($p['lohn_je_rolle'])->toHaveCount(1)->and($p['lohn_je_rolle'][0]['satz_quelle'])->toBe('team');
});

it('Rüsten und je kg Küchenhilfe, Durchgang Koch: 39,18 €; dazu Aufsicht 10 %: 51,56 €; Personen 2: 71,27 €', function () {
    ($this->zeiten)([['id' => $this->s[0]->id, 'rolle_id' => $this->hilfe->id], ['id' => $this->s[1]->id, 'rolle_id' => $this->hilfe->id],
        ['id' => $this->s[2]->id, 'rolle_id' => $this->koch->id]]);
    $p = ($this->preview)();
    $je = collect($p['lohn_je_rolle'])->keyBy('rolle');
    expect($je['Küchenhilfe']['minuten'])->toBe(15.5)->and($je['Küchenhilfe']['eur'])->toBe(7.10)
        ->and($je['Koch']['minuten'])->toBe(50.0)->and($je['Koch']['eur'])->toBe(32.08)
        ->and($je['Koch']['satz_quelle'])->toBe('schritt')->and($p['lohn_eur'])->toBe(39.18)->and($p['lohnzeit_min'])->toBe(65.5);

    ($this->zeiten)([['id' => $this->s[3]->id, 'aufsicht_pct' => 10, 'aufsicht_rolle_id' => $this->hilfe->id]]);
    $p = ($this->preview)();
    $auf = collect($p['lohn_je_rolle'])->firstWhere('art', 'aufsicht');
    expect($p['aufsicht_min'])->toBe(27.0)->and($auf['eur'])->toBe(12.38)->and($p['lohn_eur'])->toBe(51.56)
        ->and($p['lohnzeit_min'])->toBe(65.5);

    ($this->zeiten)([['id' => $this->s[3]->id, 'aufsicht_pct' => 0], ['id' => $this->s[2]->id, 'personen' => 2]]);
    $p = ($this->preview)();
    expect(collect($p['lohn_je_rolle'])->firstWhere('rolle', 'Koch')['minuten'])->toBe(100.0)
        ->and(collect($p['lohn_je_rolle'])->firstWhere('rolle', 'Koch')['eur'])->toBe(64.17)
        ->and($p['lohn_eur'])->toBe(71.27)
        ->and($p['durchlauf_min'])->toBe(335.5);   // Uhrzeit: 65,5 + 270, zwei Personen verdoppeln nicht die Dauer

    $get = ($this->tool)('foodalchemist.recipe_steps.GET', ['recipe_id' => $this->bruehe->id]);
    expect(collect($get->data['steps'])->firstWhere('id', $this->s[2]->id))->toMatchArray(['rolle_id' => $this->koch->id, 'personen' => 2.0]);
});

it('ohne Rolle am Schritt rechnet die Standardrolle des Postens; Standardlohn und Kalkulation nehmen dieselbe Rechnung', function () {
    app(TeamSettingsService::class)->update($this->rootTeam, ['stundensatz_eur' => 30]);
    $posten = FoodAlchemistProductionStation::create(['team_id' => $this->rootTeam->id, 'slug' => 'patissier', 'name' => 'Pâtissier']);
    $this->bruehe->forceFill(['default_station_id' => $posten->id])->saveQuietly();
    $put = ($this->tool)('foodalchemist.production_stations.PUT', ['id' => $posten->id, 'standard_rolle_id' => $this->koch->id]);
    expect($put->success)->toBeTrue($put->error ?? '')->and($put->data['posten']['standard_rolle'])->toBe('Koch');

    $p = ($this->preview)();
    expect($p['lohn_je_rolle'])->toHaveCount(1)->and($p['lohn_je_rolle'][0]['rolle'])->toBe('Koch')
        ->and($p['lohn_je_rolle'][0]['satz_quelle'])->toBe('posten')->and($p['lohn_eur'])->toBe(42.03);   // 65,5 min × 35 € (nicht Team 30 €)

    $l = app(KalkulationService::class)->standardLohn($this->rootTeam, $this->bruehe->fresh());
    expect($l['lohn_je_rolle'][0]['satz_quelle'])->toBe('posten')
        ->and($l['lohn_eur'])->toBe(round($l['lohnzeit_min'] / 60 * 35 * 1.1, 2));
});

it('Einstellungslisten zeigen den Satz; Gerätezuschlag rechnet mit der Rolle am Gerätetyp', function () {
    $liste = ($this->tool)('foodalchemist.einstellungs_listen.GET', ['liste' => 'kuechenrollen']);
    expect(collect($liste->data['eintraege'] ?? $liste->data)->firstWhere('name', 'Küchenhilfe')['satz'] ?? null)->toBe(25.0);

    \Illuminate\Support\Facades\DB::table('foodalchemist_vocab_kitchen_equipment')->where('id', $this->typId('Topf'))
        ->update(['zuschlag_je_durchgang_min' => 6, 'zuschlag_rolle_id' => $this->hilfe->id]);
    app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->vergiss();
    $p = ($this->preview)();
    $hilfe = collect($p['lohn_je_rolle'])->firstWhere('rolle', 'Küchenhilfe');
    expect($p['lohnzeit_min'])->toBe(71.5)->and($hilfe['minuten'])->toBe(6.0)->and($hilfe['satz_quelle'])->toBe('geraet')
        ->and($p['lohn_eur'])->toBe(round(65.5 / 60 * 38.5, 2) + round(6 / 60 * 27.5, 2));
});

it('Stilllegen einer Rolle, die noch in Schritten steckt, nur mit Ersatzrolle — alle Verweise gehen über', function () {
    ($this->zeiten)([['id' => $this->s[0]->id, 'rolle_id' => $this->hilfe->id], ['id' => $this->s[3]->id, 'aufsicht_pct' => 10, 'aufsicht_rolle_id' => $this->hilfe->id]]);
    $posten = FoodAlchemistProductionStation::create(['team_id' => $this->rootTeam->id, 'slug' => 'kalt', 'name' => 'Kalte Küche', 'standard_rolle_id' => $this->hilfe->id]);

    $ohne = ($this->tool)('foodalchemist.einstellungs_listen.TOGGLE', ['liste' => 'kuechenrollen', 'id' => $this->hilfe->id, 'aktiv' => false]);
    expect($ohne->success)->toBeFalse()->and($ohne->error)->toContain('Ersatzrolle');

    $neu = FoodAlchemistKitchenRole::create(['team_id' => $this->rootTeam->id, 'slug' => 'spueler', 'name' => 'Spüler', 'stundensatz_eur' => 22]);
    $mit = ($this->tool)('foodalchemist.einstellungs_listen.TOGGLE', ['liste' => 'kuechenrollen', 'id' => $this->hilfe->id, 'aktiv' => false, 'ersatz_rolle_id' => $neu->id]);
    expect($mit->success)->toBeTrue($mit->error ?? '')
        ->and($this->s[0]->fresh()->rolle_id)->toBe($neu->id)->and($this->s[3]->fresh()->aufsicht_rolle_id)->toBe($neu->id)
        ->and($posten->fresh()->standard_rolle_id)->toBe($neu->id)->and($this->hilfe->fresh()->is_inactive)->toBeTrue();

    // stillgelegte Rolle lässt sich nicht neu zuordnen
    $falsch = ($this->tool)('foodalchemist.recipe_steps.PUT', ['recipe_id' => $this->bruehe->id, 'zeiten' => [['id' => $this->s[1]->id, 'rolle_id' => $this->hilfe->id]]]);
    expect($falsch->success)->toBeFalse();
});

it('Vorschau, standard_lohn und Kalkulation nehmen denselben Grundsatz: Besetzung des Postens, ohne Posten Team-Satz', function () {
    // ohne Posten: Team 35 € × 1,1 = 38,50 €/h
    $p = ($this->preview)();
    expect($p['stundensatz_inkl_lnk'])->toBe(38.5)->and($p['stundensatz_quelle'])->toBe('team')->and($p['posten'])->toBeNull();

    // Modus station_roles, Posten Saucier mit Koch 1 + Küchenhilfe 1 → Mischsatz 30 € → 33 €/h
    app(TeamSettingsService::class)->update($this->rootTeam, ['labor_cost_source' => 'station_roles']);
    $posten = FoodAlchemistProductionStation::create(['team_id' => $this->rootTeam->id, 'slug' => 'saucier', 'name' => 'Saucier',
        'besetzung' => [(string) $this->koch->id => 1, (string) $this->hilfe->id => 1]]);
    $this->bruehe->forceFill(['default_station_id' => $posten->id])->saveQuietly();

    $p = ($this->preview)();
    expect($p['stundensatz_inkl_lnk'])->toBe(33.0)->and($p['stundensatz_quelle'])->toBe('posten')->and($p['posten'])->toBe('Saucier')
        ->and($p['lohn_eur'])->toBe(round(65.5 / 60 * 33, 2))
        ->and($p['lohn_je_rolle'][0]['satz_quelle'])->toBe('posten_besetzung');

    $l = app(KalkulationService::class)->standardLohn($this->rootTeam, $this->bruehe->fresh());
    expect($l['stundensatz'])->toBe(30.0)->and($l['stundensatz_quelle'])->toBe('posten')
        ->and($l['lohn_eur'])->toBe(round($l['lohnzeit_min'] / 60 * 33, 2));

    $get = ($this->tool)('foodalchemist.production_stations.GET', []);
    $s = collect($get->data['posten'])->firstWhere('name', 'Saucier');
    expect($s['mischsatz'])->toBe(30.0)->and(collect($s['besetzung'])->pluck('anzahl', 'rolle')->all())->toBe(['Koch' => 1, 'Küchenhilfe' => 1]);
});
