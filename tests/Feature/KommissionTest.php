<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Livewire\Produktion\Kommissionen;
use Platform\FoodAlchemist\Livewire\Produktion\Tagesplan;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeIngredient;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment;
use Platform\FoodAlchemist\Services\Produktion\GefaessKostenartService;
use Platform\FoodAlchemist\Services\Produktion\KommissionService;
use Platform\FoodAlchemist\Services\Produktion\ProductionCapacityService;
use Platform\FoodAlchemist\Services\Regeln\RegelBuch;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Packliste je Veranstaltung (Dominique 01.01.2027). Welt: 100 Personen; Nougatcreme im Glas (Küche füllt ab, Leihglas), dazu zwei
 * Hauptgerichte, die sich dieselbe Sauce teilen; die Sauce braucht einen Fond, der nicht auf die Liste gehört.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->travelTo('2027-02-14 10:00:00');
    RegelBuch::vergessen();
    $this->actingAs($this->user = $this->makeUser($this->rootTeam));
    $this->svc = app(KommissionService::class);
    $teil = fn (FoodAlchemistRecipe $r, FoodAlchemistRecipe $sub, string $g, int $pos = 1) => FoodAlchemistRecipeIngredient::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $r->id,
        'referenced_recipe_id' => $sub->id, 'raw_text' => $sub->name, 'display_name' => $sub->name, 'quantity' => $g, 'unit_vocab_id' => $this->unitG($this->rootTeam)->id, 'position' => $pos]);
    $basis = function (string $name, array $a) {
        $r = $this->makeRecipe($this->rootTeam, $name, $a);
        $this->makeIngredient($r, 'Zutat '.$name, $this->makeGp($this->rootTeam, 'GP '.$name), '1000', 9);

        return $r;
    };
    $gericht = function (string $name, float $kg, array $dar) {
        $g = $this->makeRecipe($this->rootTeam, $name, ['is_sales_recipe' => true, 'yield_pieces' => 1, 'yield_kg' => $kg]);

        return [$g, $this->makeStandardDarreichung($g, 5.0, $dar)];
    };
    $this->fond = $basis('Fond: Kalb', ['storage_type' => 'gekuehlt']);
    $this->sauce = $basis('Sauce: Kapern', ['storage_type' => 'gekuehlt', 'temperature' => 'warm']);
    $teil($this->sauce, $this->fond, '500');
    $this->creme = $basis('Creme: Nougat', ['storage_type' => 'gekuehlt', 'temperature' => 'kalt']);
    $this->pueree = $basis('Püree: Kartoffel', ['temperature' => 'warm']);   // Lagerart bewusst nicht gepflegt
    $this->glas = $this->makeGp($this->rootTeam, 'Achenbachglas');
    $this->glas->forceFill(['commodity_group_code' => '16'])->save();
    app(GefaessKostenartService::class)->setzen($this->rootTeam, $this->glas->id, GefaessKostenartService::EXTERN, 0.3);
    [$dessert] = $gericht('[DES] Nougat', 0.1, ['vessel_gp_id' => $this->glas->id, 'arbeitszeiten' => [['use_case' => 'abfuellen', 'basis' => 'einheit', 'ort' => 'kueche', 'wert' => 0.5]]]);
    $teil($dessert, $this->creme, '100');
    [$klopse] = $gericht('[HG] Klopse', 0.25, []);
    $teil($klopse, $this->sauce, '100');
    $teil($klopse, $this->pueree, '150', 2);
    [$pasta] = $gericht('[HG] Pasta', 0.05, []);
    $teil($pasta, $this->sauce, '50');
    $this->konzept = $this->makeConcept($this->rootTeam, 'TASTE');
    foreach ([$dessert, $klopse, $pasta] as $i => $g) {
        $this->makeConceptSlot($this->konzept, ['recipe_id' => $g->id, 'position' => $i + 1, 'quantity' => 1]);
    }
    $this->anlegen = fn (int $pers = 100, array $mehr = []) => $this->svc->anlegen($this->rootTeam, $mehr + ['name' => 'Gala', 'datum' => '2027-02-14', 'concept_id' => $this->konzept->id, 'persons' => $pers], $this->user->id);
    $this->z = fn ($k) => collect($this->svc->zeigen($this->rootTeam, $k->id)['positionen'])->keyBy('name');
    $this->frei = function ($k = null, string $art = 'heiss') {
        $k ??= ($this->anlegen)();
        $this->svc->aendern($this->rootTeam, $k->id, ['lieferart' => $art], $this->user->id);
        $this->svc->positionAendern($this->rootTeam, $k->id, ($this->z)($k)['Püree: Kartoffel']['id'], ['zone' => $art === 'heiss' ? 'heiss' : 'gekuehlt'], $this->user->id);

        return $this->svc->status($this->rootTeam, $k->id, 'freigegeben', $this->user->id);
    };
    $this->tool = fn (string $n, array $a, $team = null) => app(ToolRegistry::class)->get('foodalchemist.'.$n)
        ->execute($a, new ToolContext($team === null ? $this->user : $this->makeUser($team, 'Anders'), $team ?? $this->rootTeam));
});

it('rechnet Gläser als Stück, Komponenten zusammengefasst als Bedarf und ohne Vorprodukte', function () {
    $k = ($this->anlegen)();
    $z = ($this->z)($k);

    expect($z->keys()->sort()->values()->all())->toBe(['Püree: Kartoffel', 'Sauce: Kapern', '[DES] Nougat'])
        ->and($z['[DES] Nougat'])->toMatchArray(['art' => 'glas', 'soll' => 100.0, 'einheit' => 'Stück', 'verbrauch_kg' => 10.0, 'ruecklauf_stueck' => 100.0, 'gefaess' => 'Achenbachglas', 'zone' => 'gekuehlt'])
        ->and($z['Sauce: Kapern'])->toMatchArray(['soll' => 15.0, 'einheit' => 'kg', 'zone' => null])
        ->and($z['Püree: Kartoffel']['soll'])->toBe(15.0)
        ->and($this->svc->zeigen($this->rootTeam, $k->id)['ruecklauf'])->toHaveCount(1);
});

it('trennt zwei Veranstaltungen am selben Tag', function () {
    $a = ($this->anlegen)();
    $b = ($this->anlegen)(40, ['name' => 'Lunch']);
    expect(($this->z)($a)['Sauce: Kapern']['soll'])->toBe(15.0)->and(($this->z)($b)['Sauce: Kapern']['soll'])->toBe(6.0);
});

it('zeigt eine Zutat ohne Gewicht als Lücke und sperrt die Freigabe', function () {
    FoodAlchemistRecipeIngredient::where('referenced_recipe_id', $this->pueree->id)->update(['unit_vocab_id' => \Platform\FoodAlchemist\Models\FoodAlchemistVocabEinheit::create(
        ['team_id' => $this->rootTeam->id, 'slug' => 'bund', 'display_de' => 'Bund', 'dimension' => 'count'])->id]);
    $k = ($this->anlegen)();
    expect(($this->z)($k)['Püree: Kartoffel']['soll'])->toBeNull();
    $this->svc->aendern($this->rootTeam, $k->id, ['lieferart' => 'kalt']);
    expect(fn () => $this->svc->status($this->rootTeam, $k->id, 'freigegeben'))->toThrow(RuntimeException::class, 'Menge fehlt: Püree: Kartoffel');
});

it('verlangt Lieferart und Zone vor der Freigabe; die Ausnahme je Komponente wirkt', function () {
    $k = ($this->anlegen)();
    expect(fn () => $this->svc->status($this->rootTeam, $k->id, 'freigegeben'))->toThrow(RuntimeException::class, 'Lieferart wählen');
    $this->svc->aendern($this->rootTeam, $k->id, ['lieferart' => 'heiss']);
    $z = ($this->z)($k);
    expect($z['Sauce: Kapern']['zone'])->toBe('heiss')->and($z['Püree: Kartoffel']['zone'])->toBe('heiss')->and($z['[DES] Nougat']['zone'])->toBe('gekuehlt');
    $this->svc->positionAendern($this->rootTeam, $k->id, $z['Sauce: Kapern']['id'], ['lieferart' => 'kalt']);
    expect(($this->z)($k)['Sauce: Kapern']['zone'])->toBe('gekuehlt');
    $this->svc->aendern($this->rootTeam, $k->id, ['lieferart' => 'kalt']);
    expect(($this->z)($k)['Püree: Kartoffel']['zone'])->toBeNull()
        ->and(fn () => $this->svc->status($this->rootTeam, $k->id, 'freigegeben'))->toThrow(RuntimeException::class, 'Zone fehlt: Püree: Kartoffel');
});

it('ganze Stücke: Menge von Hand, Verbrauch in kg bleibt sichtbar und übersteht das Neurechnen', function () {
    $k = ($this->anlegen)();
    $id = ($this->z)($k)['Püree: Kartoffel']['id'];
    $this->svc->positionAendern($this->rootTeam, $k->id, $id, ['soll' => '0,5', 'einheit' => 'Laib']);
    $this->svc->neuRechnen($this->rootTeam, $k->id);
    expect(($this->z)($k)['Püree: Kartoffel'])->toMatchArray(['soll' => 0.5, 'einheit' => 'Laib', 'verbrauch_kg' => 15.0, 'soll_berechnet' => 15.0]);
    $this->svc->positionAendern($this->rootTeam, $k->id, $id, ['soll' => null]);
    expect(($this->z)($k)['Püree: Kartoffel'])->toMatchArray(['soll' => 15.0, 'einheit' => 'kg']);
});

it('friert Mengen mit der Freigabe ein; mehr Gäste werden ein Nachtrag, weniger nur ein Hinweis', function () {
    $k = ($this->frei)();
    $sauce = ($this->z)($k)['Sauce: Kapern']['id'];
    expect(fn () => $this->svc->positionAendern($this->rootTeam, $k->id, $sauce, ['soll' => 20]))->toThrow(RuntimeException::class, 'stehen seit der Freigabe fest');
    $this->svc->aendern($this->rootTeam, $k->id, ['concept_id' => $this->konzept->id, 'persons' => 120]);
    $zeilen = collect($this->svc->zeigen($this->rootTeam, $k->id)['positionen'])->where('name', 'Sauce: Kapern')->values();
    expect($zeilen->pluck('soll')->all())->toBe([15.0, 3.0])->and($zeilen[1]['nachtrag'])->toBeTrue();
    $this->svc->neuRechnen($this->rootTeam, $k->id);   // kein zweiter Nachtrag
    expect($this->svc->finde($this->rootTeam, $k->id)->positionen)->toHaveCount(6);
    $this->svc->aendern($this->rootTeam, $k->id, ['concept_id' => $this->konzept->id, 'persons' => 50]);
    $d = $this->svc->zeigen($this->rootTeam, $k->id);
    expect($d['positionen'])->toHaveCount(6)->and(implode(' ', $d['warnungen']))->toContain('weniger gebraucht');
});

it('schließt das Packen nur ab, wenn alles gepackt oder die Fehlmenge begründet ist', function () {
    $k = ($this->frei)();
    $z = ($this->z)($k);
    expect(fn () => $this->svc->status($this->rootTeam, $k->id, 'kommissioniert'))->toThrow(RuntimeException::class, 'Noch nicht gepackt')
        ->and(fn () => $this->svc->positionAendern($this->rootTeam, $k->id, $z['[DES] Nougat']['id'], ['gepackt' => 98]))->toThrow(RuntimeException::class, 'Es fehlen 2 Stück');
    $this->svc->positionAendern($this->rootTeam, $k->id, $z['[DES] Nougat']['id'], ['gepackt' => 98, 'fehl_grund' => 'zwei Gläser zerbrochen']);
    $this->svc->positionAendern($this->rootTeam, $k->id, $z['Sauce: Kapern']['id'], ['gepackt' => 15]);
    $this->svc->positionAendern($this->rootTeam, $k->id, $z['Püree: Kartoffel']['id'], ['gepackt' => 16]);
    foreach (['kommissioniert', 'verladen', 'uebergeben', 'zurueck'] as $s) {
        expect($this->svc->status($this->rootTeam, $k->id, $s)->status)->toBe($s);
    }
    expect(($this->z)($k)['[DES] Nougat'])->toMatchArray(['fehlmenge' => 2.0, 'fehl_grund' => 'zwei Gläser zerbrochen'])
        ->and(fn () => $this->svc->status($this->rootTeam, $k->id, 'geplant'))->toThrow(RuntimeException::class);
});

it('sperrt bei falscher Temperatur; eine gute zweite Messung hebt das nicht auf, nur ein Mensch mit Grund', function () {
    $k = ($this->frei)();
    $sauce = ($this->z)($k)['Sauce: Kapern']['id'];
    $mess = fn ($grad, $pos = null) => $this->svc->temperatur($this->rootTeam, $k->id, $pos ?? $sauce, ['temperatur_c' => $grad, 'gemessen_von' => 'Lea'], $this->user->id);
    $mess('64,9');
    $mess(70);
    $p = ($this->z)($k)['Sauce: Kapern'];
    expect($p['gesperrt'])->toBeTrue()->and($p['sperr_grund'])->toContain('64,9 °C')->and(array_column($p['temperaturen'], 'in_ordnung'))->toBe([false, true])
        ->and(fn () => $this->svc->positionAendern($this->rootTeam, $k->id, $sauce, ['gepackt' => 15]))->toThrow(RuntimeException::class, 'Gesperrte Position')
        ->and(fn () => $this->svc->sperreEntscheiden($this->rootTeam, $k->id, $sauce, 'freigeben', 'Lea', ' ', $this->user->id))->toThrow(RuntimeException::class, 'Name und Grund');
    $this->svc->sperreEntscheiden($this->rootTeam, $k->id, $sauce, 'verwerfen', 'Lea', 'zu lange gestanden', $this->user->id);
    $p = ($this->z)($k)['Sauce: Kapern'];
    expect($p['gesperrt'])->toBeFalse()->and($p['gepackt'])->toBe(0.0)->and($p['fehl_grund'])->toContain('Verworfen')
        ->and(collect($this->svc->zeigen($this->rootTeam, $k->id)['protokoll'])->firstWhere('art', 'verworfen')['daten'])->toMatchArray(['name' => 'Lea', 'grund' => 'zu lange gestanden']);

    $creme = ($this->z)($k)['[DES] Nougat']['id'];
    $mess(5, $creme);   // über Kühlziel, aber in der Kühlkette
    expect(($this->z)($k)['[DES] Nougat'])->toMatchArray(['gesperrt' => false])->and(implode(' ', ($this->z)($k)['[DES] Nougat']['hinweise']))->toContain('Zwischen 4 und 7 °C');
    $mess(7.1, $creme);
    expect(($this->z)($k)['[DES] Nougat']['gesperrt'])->toBeTrue();
});

it('bewertet Tiefgekühltes nicht, weil es keine Regel gibt', function () {
    $k = ($this->anlegen)();
    $this->svc->aendern($this->rootTeam, $k->id, ['lieferart' => 'heiss']);
    $id = ($this->z)($k)['Püree: Kartoffel']['id'];
    $this->svc->positionAendern($this->rootTeam, $k->id, $id, ['zone' => 'tiefgekuehlt']);
    $this->svc->status($this->rootTeam, $k->id, 'freigegeben');
    $this->svc->temperatur($this->rootTeam, $k->id, $id, ['temperatur_c' => -3, 'gemessen_von' => 'Lea']);
    $p = ($this->z)($k)['Püree: Kartoffel'];
    expect($p['gesperrt'])->toBeFalse()->and($p['temperaturen'][0]['in_ordnung'])->toBeNull();
});

it('Lebensmittel lassen sich nicht als Geschirr ergänzen und umgekehrt', function () {
    $k = ($this->anlegen)();
    $brot = $this->makeGp($this->rootTeam, 'Brot');
    expect(fn () => $this->svc->positionHinzu($this->rootTeam, $k->id, ['art' => 'geschirr', 'gp_id' => $brot->id, 'soll' => 1]))->toThrow(RuntimeException::class, 'Lebensmittel')
        ->and(fn () => $this->svc->positionHinzu($this->rootTeam, $k->id, ['art' => 'grundprodukt', 'gp_id' => $this->glas->id, 'soll' => 1]))->toThrow(RuntimeException::class, 'Non-Food');
});

it('Gerät aus dem Gerätepark: Warnung bei fehlender oder zu kleiner Anzahl', function () {
    $g = FoodAlchemistVocabKochequipment::create(['team_id' => null, 'slug' => 'chafing', 'name' => 'Chafing Dish']);
    DB::table('foodalchemist_team_profile_equipment')->insert(['team_id' => $this->rootTeam->id, 'standort_id' => 0, 'equipment_id' => $g->id, 'status' => 'vorhanden', 'uuid' => (string) Str::uuid7()]);
    $k = ($this->anlegen)();
    $this->svc->positionHinzu($this->rootTeam, $k->id, ['art' => 'equipment', 'equipment_id' => $g->id, 'soll' => 4]);
    expect(($this->z)($k)['Chafing Dish']['hinweise'])->toBe(['Anzahl im Gerätepark nicht gepflegt.']);
    DB::table('foodalchemist_team_profile_equipment')->update(['anzahl' => 2]);
    expect(($this->z)($k)['Chafing Dish']['hinweise'])->toBe(['Im Gerätepark stehen nur 2.']);
});

it('belegt den Posten mit der zusätzlichen Packzeit und steht im Tagesplan, erst ab der Freigabe', function () {
    $posten = FoodAlchemistProductionStation::create(['team_id' => $this->rootTeam->id, 'name' => 'Kalte Küche', 'slug' => 'kalte-kueche']);
    $k = ($this->anlegen)(100, ['station_id' => $posten->id, 'arbeitszeit_min' => 45]);
    $last = fn () => app(ProductionCapacityService::class)->auslastung($this->rootTeam, '2027-02-14', '2027-02-14');
    expect($last())->toBe([]);
    ($this->frei)($k);
    expect($last()['2027-02-14'][0])->toMatchArray(['station_id' => $posten->id, 'geplant_min' => 45, 'packlisten' => 1, 'zeilen' => 0]);
    Livewire::test(Tagesplan::class)->assertOk()->set('modus', 'editor')->assertSeeHtml('data-tagesplan-packlisten')->assertSee('Gala');
});

it('ein fremdes Team sieht und ändert nichts', function () {
    $k = ($this->anlegen)();
    foreach ([$this->childA] as $fremd) {
        expect($this->svc->liste($fremd))->toHaveCount(0)
            ->and(fn () => $this->svc->zeigen($fremd, $k->id))->toThrow(RuntimeException::class, 'nicht gefunden')
            ->and(($this->tool)('kommissionen.GET', ['id' => $k->id], $fremd)->success)->toBeFalse();
    }
});

it('Werkzeuge: ganzer Weg bis gepackt, gleiche Zahlen wie Seite und Druck, keine Freigabe einer Sperre', function () {
    $d = ($this->tool)('kommissionen.POST', ['name' => 'Gala', 'datum' => '2027-02-14', 'concept_id' => $this->konzept->id, 'persons' => 100])->data['packliste'];
    $id = $d['id'];
    $pos = collect($d['positionen'])->keyBy('name');
    ($this->tool)('kommissionen.PUT', ['id' => $id, 'lieferart' => 'heiss', 'status' => 'freigegeben']);
    foreach ($pos as $p) {
        $r = ($this->tool)('kommission_positionen.PUT', ['id' => $id, 'position_id' => $p['id'], 'gepackt' => $p['soll']]);
        expect($r->success)->toBeTrue();
    }
    ($this->tool)('kommission_positionen.POST', ['id' => $id, 'art' => 'frei', 'name' => 'Servietten', 'soll' => 1]);
    ($this->tool)('kommission_temperaturen.POST', ['id' => $id, 'position_id' => $pos['Sauce: Kapern']['id'], 'temperatur_c' => 68, 'gemessen_von' => 'Lea']);
    $d = ($this->tool)('kommissionen.GET', ['id' => $id])->data['packliste'];
    expect($d['status'])->toBe('freigegeben')->and($d['gepackt'])->toBe(3)->and($d['gesamt'])->toBe(4)
        ->and(($this->tool)('kommissionen.PUT', ['id' => $id, 'status' => 'kommissioniert'])->error)->not->toBeNull()
        ->and(($this->tool)('kommissionen.GET', [])->data['packlisten'])->toHaveCount(1)
        ->and(collect(app(ToolRegistry::class)->all())->keys()->filter(fn ($n) => str_contains((string) $n, 'kommission')))->toHaveCount(6);
    Livewire::test(Kommissionen::class, ['listeId' => $id])->assertSee('Sauce: Kapern')->assertSee('15 kg')->assertSee('100 Stück')->assertSee('Testbetrieb');
    $this->get(route('foodalchemist.produktion.kommissionen.dokument', ['kommission' => $id]))->assertOk()->assertSee('15 kg')->assertSee('100 Stück');
});

it('Seite: anlegen, freigeben, abhaken, Sperre entscheiden', function () {
    Livewire::test(Kommissionen::class)->set('anlegenOffen', true)
        ->set('neu', ['name' => 'Gala', 'datum' => '2027-02-14', 'concept_id' => $this->konzept->id, 'persons' => '100'])->call('anlegen')->assertSet('fehler', null)->assertSee('Lieferart wählen');
    $k = $this->svc->liste($this->rootTeam)->first();
    $sauce = ($this->z)($k)['Sauce: Kapern']['id'];
    $seite = Livewire::test(Kommissionen::class, ['listeId' => $k->id])->set('kopf.lieferart', 'heiss')->call('kopfSpeichern')->call('statusSetzen', 'freigegeben')->assertSet('fehler', null)
        ->call('abhaken', $sauce)->assertSet('fehler', null);
    expect(($this->z)($k)['Sauce: Kapern']['gepackt'])->toBe(15.0);
    $seite->set("eingabe.{$sauce}.temp", '40')->call('temperaturSpeichern', $sauce)->assertSee('Gesperrt')
        ->set("eingabe.{$sauce}.entscheid_grund", 'Fühler defekt, nachgemessen')->call('sperre', $sauce, 'freigeben')->assertSet('fehler', null);
    expect(($this->z)($k)['Sauce: Kapern']['gesperrt'])->toBeFalse();
});

it('Betrachter dürfen nur lesen', function () {
    $k = ($this->anlegen)();
    $this->actingAs($this->makeUser($this->rootTeam, 'Gast', 'viewer'));
    expect(fn () => $this->svc->neuRechnen($this->rootTeam, $k->id))->toThrow(\Platform\FoodAlchemist\Exceptions\FaRechtFehltException::class);
    Livewire::test(Kommissionen::class, ['listeId' => $k->id])->assertSee('Sauce: Kapern')->assertDontSee('Mengen neu berechnen');
});

it('ändert weder Preis noch Produktionsaufträge; die Migration geht hin, zurück und wieder hin', function () {
    $vorher = [DB::table('foodalchemist_recipe_presentations')->get()->toJson(), DB::table('foodalchemist_production_orders')->count()];
    ($this->frei)();
    expect([DB::table('foodalchemist_recipe_presentations')->get()->toJson(), DB::table('foodalchemist_production_orders')->count()])->toBe($vorher);
    $m = require dirname(__DIR__, 2).'/database/migrations/2027_02_08_100000_kommissionen.php';
    $m->down();
    expect(Schema::hasTable('foodalchemist_kommissionen'))->toBeFalse();
    $m->up();
    $m->up();
    expect(Schema::hasTable('foodalchemist_kommission_ereignisse'))->toBeTrue();
});

it('am Handy führt ein Knopf in der Produktion zu den Packlisten', function () {
    request()->headers->set(\Platform\FoodAlchemist\Support\HandyLesemodus::KOPFZEILE, '1');
    Livewire::withHeaders([\Platform\FoodAlchemist\Support\HandyLesemodus::KOPFZEILE => '1'])
        ->test(\Platform\FoodAlchemist\Livewire\Produktion\Browser::class)->assertSeeHtml('data-handy-packlisten');
});
