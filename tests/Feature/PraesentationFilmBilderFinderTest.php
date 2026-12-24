<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Platform\FoodAlchemist\Livewire\Settings\PraesentationsDesigns;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationDesignService;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationService;
use Platform\FoodAlchemist\Services\Plattform\FoodAlchemistMediaService;
use Platform\FoodAlchemist\Support\FilmUpload;
use Platform\FoodAlchemist\Support\PraesentationsFinder;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/** Film-Loop im Titel, Bilder rechts neben den Speisen, Finder (Dominique 24.12.2026) — alles Einstellungen der Vorlage. */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->actingAs($this->makeUser($this->rootTeam, 'Vorlagen'));
    Storage::fake('public');
    $this->pres = app(PresentationService::class);
    $this->designs = app(PresentationDesignService::class);
    // Kleinster Kopf, den fileinfo als MP4 erkennt. echt() = Erkennung am Inhalt wie live (fake() rät nach dem Namen).
    $this->kopf = "\x00\x00\x00\x18ftypisom\x00\x00\x02\x00isomiso2" . str_repeat("\0", 64);
    $this->mp4 = fn () => UploadedFile::fake()->createWithContent('loop.mp4', $this->kopf)->mimeType('video/mp4');
    $this->echt = function (string $name, string $inhalt): UploadedFile {
        file_put_contents($pfad = (string) tempnam(sys_get_temp_dir(), 'fa-film-'), $inhalt);

        return new UploadedFile($pfad, $name, null, null, true);
    };

    $this->fb = $this->makeFoodbook($this->rootTeam, 'Katalog', ['personen' => 4]);
    foreach ([['Lunch', 20.0], ['Dinner', 45.0]] as $i => [$titel, $preis]) {
        $c = $this->makeConcept($this->rootTeam, "Menü {$titel}", ['kind' => 'concept', 'consumer_name' => "Menü {$titel}"]);
        $dish = $this->makeRecipe($this->rootTeam, "Gericht {$titel}", ['is_sales_recipe' => true]);
        $this->makeStandardDarreichung($dish, $preis);
        $this->makeConceptSlot($c, ['recipe_id' => $dish->id, 'wording' => "Gericht {$titel}", 'position' => 1]);
        $kap = $this->makeChapter($this->fb, ['title' => $titel, 'consumer_title' => $titel, 'position' => $i + 1]);
        $this->makeFoodbookBlock($kap, ['type' => 'concept_ref', 'concept_id' => $c->id, 'position' => 1]);
    }
    $this->html = function (array $layout, ?Closure $aendern = null, array $settings = []): string {
        $d = $this->designs->create($this->rootTeam, ['name' => 'Vorlage', 'base_slug' => 'editorial', 'layout_json' => $layout]);
        $snap = $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => 'design:' . $d->id] + $settings);
        $snap = $this->pres->hydrateImages($snap);

        return view('foodalchemist::presentation.show', ['snapshot' => $aendern ? $aendern($snap) : $snap])->render();
    };
    $this->gruppen = fn (string $html) => preg_match('/data-pt-finder-tags="([^"]*)"/', $html, $m) ? array_column(json_decode(html_entity_decode($m[1]), true), 'tags', 'key') : [];
    $this->funde = function (string $html): array {
        return preg_match('/data-pt-finder="([^"]*)"/', $html, $m) ? json_decode(html_entity_decode($m[1]), true) : [];
    };
});

it('Film-Loop: hochladen im Editor, liegt in der Titelseite und lässt sich entfernen', function () {
    $lw = Livewire::test(PraesentationsDesigns::class)
        ->call('blockWaehlen', 0)
        ->set('filmUpload', ($this->mp4)())
        ->assertHasNoErrors()
        ->assertSet('ungespeichert', true)
        ->assertSee('Film hinterlegt');
    expect($lw->get('layout')[0]['style']['film']['path'])->toEndWith('.mp4');

    $lw->call('filmEntfernen', 0);
    expect($lw->get('layout')[0]['style'])->not->toHaveKey('film');
});

it('Film-Loop: falsche Dateien werden mit deutscher Meldung abgelehnt', function () {
    Livewire::test(PraesentationsDesigns::class)
        ->call('blockWaehlen', 0)
        ->set('filmUpload', UploadedFile::fake()->image('foto.jpg'))
        ->assertHasErrors('filmUpload')
        ->assertSee('Bitte einen Film als MP4 oder WebM wählen.');

    expect(FilmUpload::fehler(($this->echt)('loop.mp4', $this->kopf)))->toBeNull()
        ->and(FilmUpload::fehler(($this->echt)('loop.html', $this->kopf)))->toContain('MP4 oder WebM')   // Endung zählt mit
        ->and(FilmUpload::fehler(($this->echt)('loop.mp4', '<html></html>')))->toContain('MP4 oder WebM');
});

it('Film-Loop: Link zeigt den Film mit frischer Adresse, die Datei ist gegen Löschen geschützt', function () {
    $film = $this->designs->storeBlockFilm($this->rootTeam, ($this->mp4)());
    $html = ($this->html)([['block_type' => 'cover', 'style' => ['film' => $film]], ['block_type' => 'chapter_loop', 'style' => []]]);

    expect($html)->toMatch('/<video class="pt-hero-film" src="[^"]*\.mp4[^"]*"[^>]*muted loop playsinline/')
        ->toContain('has-media');
    expect(app(FoodAlchemistMediaService::class)->wirdGenutzt($film['context_file_id'], $film['path']))->toBeTrue();
});

it('Bilder rechts: Kapitelbilder werden zur Spalte, ohne Schalter bleibt alles wie bisher', function () {
    $mitBild = function (array $snap): array {
        $snap['content']['sections'][0]['images'] = [['url' => 'https://x.test/a.jpg'], ['url' => 'https://x.test/b.jpg']];

        return $snap;
    };
    $an = ($this->html)([['block_type' => 'chapter_loop', 'style' => ['bilder_rechts' => true]]], $mitBild);
    $aus = ($this->html)([['block_type' => 'chapter_loop', 'style' => []]], $mitBild);

    expect($an)->toContain('<div class="pt-wide pt-mit-spalte">')->toContain('<div class="pt-bildspalte" data-count="2">')
        ->not->toContain('<div class="pt-section-gallery"')
        ->and($aus)->toContain('<div class="pt-section-gallery"')->not->toContain('<div class="pt-bildspalte"')->not->toContain(' pt-mit-spalte"');
});

it('Bilder rechts: Konzeptbilder stehen neben ihrem Konzept, das Kapitelbild bleibt im Kopf', function () {
    $html = ($this->html)([['block_type' => 'chapter_loop', 'style' => ['bilder_rechts' => true, 'show_concept_images' => true]]], function (array $snap): array {
        $snap['content']['sections'][0]['images'] = [['url' => 'https://x.test/kapitel.jpg']];
        $snap['content']['sections'][0]['blocks'][0]['images'] = [['url' => 'https://x.test/konzept.jpg']];

        return $snap;
    });

    expect($html)->toContain('class="pt-block pt-mit-spalte')
        ->toMatch('/pt-bildspalte" data-count="1">\s*<img[^>]*konzept\.jpg/')
        ->toMatch('/<figure class="pt-section-aside"><img[^>]*kapitel\.jpg/')
        ->not->toContain('<div class="pt-concept-images"');
});

it('Finder: Konzepte mit Preis pro Person, Bereich und Sprungziel', function () {
    $html = ($this->html)([['block_type' => 'finder', 'style' => ['titel' => 'Ihr Event', 'gaeste' => 120]], ['block_type' => 'chapter_loop', 'style' => []]]);
    $funde = ($this->funde)($html);

    expect(array_column($funde, 'bereich'))->toBe(['Lunch', 'Dinner'])
        ->and(array_column($funde, 'name'))->toBe(['Menü Lunch', 'Menü Dinner'])
        ->and($funde[0]['pp'])->toBeGreaterThan(0)
        ->and($html)->toContain('Ihr Event')->toContain('value="120"');
    foreach ($funde as $f) {
        expect(substr_count($html, 'id="' . $f['ziel'] . '"'))->toBe(1);
    }
});

it('Finder: ohne Preise im Link kein Finder und kein Preis im Quelltext, ohne Block keine Sprungziele', function () {
    $ohnePreise = ($this->html)([['block_type' => 'finder', 'style' => []], ['block_type' => 'chapter_loop', 'style' => []]], null, ['price_display' => false]);
    $ohneBlock = ($this->html)([['block_type' => 'chapter_loop', 'style' => []]]);

    expect($ohnePreise)->not->toContain('<section class="pt-finder"')
        ->and($ohneBlock)->not->toContain('id="pt-fund-')->not->toContain('<section class="pt-finder"');
});

it('Finder: Einzelgericht, Pauschale und Konzept ohne Preis zählen nicht; Budget-Stufen grenzen immer etwas ein', function () {
    $b = fn (string $kind, ?float $pp, ?string $unit) => ['kind' => $kind, 'label' => 'X', 'price' => $pp === null ? null : ['pp' => $pp, 'unit' => $unit]];
    $s = PraesentationsFinder::ankern([['title' => 'A', 'depth' => 0, 'blocks' => [
        $b('concept_ref', 18.0, 'gast'), $b('recipe_ref', 4.5, 'position'), $b('concept_ref', 300.0, 'pauschal'), $b('concept_ref', 0.0, 'gast'), $b('concept_ref', null, null),
        $b('concept_ref', 40.0, 'gast'),
    ]]]);
    $e = PraesentationsFinder::eintraege($s);

    expect(array_column($e, 'pp'))->toBe([18.0, 40.0])
        ->and(PraesentationsFinder::stufen($e))->toBe(['von' => [20, 25, 30, 35, 40], 'bis' => [20, 25, 30, 35]])
        ->and(PraesentationsFinder::stufen([]))->toBe(['von' => [], 'bis' => []]);
});

it('Werte werden geprüft und sind für MCP dokumentiert', function () {
    foreach ([
        [['block_type' => 'chapter_loop', 'style' => ['bilder_rechts' => 'ja']], 'bilder_rechts'],
        [['block_type' => 'finder', 'style' => ['gaeste' => 0]], 'gaeste'],
        [['block_type' => 'cover', 'style' => ['film' => 'https://x.test/film.mp4']], 'film'],
    ] as [$block, $wort]) {
        expect(fn () => $this->designs->create($this->rootTeam, ['name' => 'X', 'layout_json' => [$block]]))->toThrow(RuntimeException::class, $wort);
    }
    expect(PresentationDesignService::layoutVocabDoc())->toContain('bilder_rechts:bool')->toContain('finder{')->toContain('design_film');
});

it('Duplizieren übernimmt alles: Aufbau, Werte, eigenes CSS und „Gilt für“', function () {
    $o = $this->designs->create($this->rootTeam, ['name' => 'Original', 'base_slug' => 'menu', 'output_types' => ['foodbook'], 'custom_css' => '.pt-hero { color: red; }',
        'layout_json' => [['block_type' => 'finder', 'style' => ['gaeste' => 50]]], 'tokens_json' => ['nav' => 'sidebar']]);
    $k = $this->designs->duplicate($this->rootTeam, 'design:' . $o->id);

    $felder = ['base_slug', 'output_types', 'layout_json', 'tokens_json', 'custom_css'];
    expect($k->id)->not->toBe($o->id)->and($k->fresh()->only($felder))->toBe($o->fresh()->only($felder));
});

it('Finder-Tags: kommen aus den Konzeptfeldern, frieren als Namen ein und lassen sich je Gruppe abschalten', function () {
    [$lunch, $dinner] = \Platform\FoodAlchemist\Models\FoodAlchemistConcept::whereIn('name', ['Menü Lunch', 'Menü Dinner'])->orderByDesc('name')->get()->all();
    $moment = fn (string $n) => \Platform\FoodAlchemist\Models\FoodAlchemistEinsatzmoment::create(['team_id' => $this->rootTeam->id, 'name' => $n]);
    $lunch->update(['level' => 'klassisch']);
    $dinner->update(['level' => 'gehoben']);
    $abend = $moment('Dinner');
    $lunch->serviceMoments()->attach($moment('Lunch'));
    $dinner->serviceMoments()->attach($abend);
    $saison = \Platform\FoodAlchemist\Models\FoodAlchemistSaison::create(['team_id' => $this->rootTeam->id, 'name' => 'ganzjährig']);
    $dinner->seasons()->attach($saison);

    $loop = ['block_type' => 'chapter_loop', 'style' => []];
    $html = ($this->html)([['block_type' => 'finder', 'style' => []], $loop]);
    expect(array_column(($this->funde)($html), 'tags'))->toBe([['moment' => ['Lunch'], 'stil' => ['Klassisch']], ['moment' => ['Dinner'], 'stil' => ['Gehoben']]])
        ->and(($this->gruppen)($html))->toBe(['moment' => ['Lunch', 'Dinner'], 'stil' => ['Klassisch', 'Gehoben']])   // eine Gruppe ohne Auswahl entfällt
        ->and($html)->not->toContain('Ganzjährig');
    expect(($this->gruppen)(($this->html)([['block_type' => 'finder', 'style' => ['tag_stil' => false]], $loop])))->toHaveKeys(['moment'])->not->toHaveKey('stil');
    $snap = $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => 'editorial']);
    expect(json_encode($snap['content']))->not->toContain('"tags"');   // ohne Finder bleibt der Snapshot wie bisher
});

it('Einzelgericht mit Preisbasis „pauschal“ zeigt seinen Preis statt 0,00 €; ältere Links bleiben, wie sie sind', function () {
    $block = ['kind' => 'recipe_ref', 'label' => 'Gulaschsuppe', 'price' => ['pp' => 0.0, 'pauschal' => 4.5, 'unit' => 'position'], 'items' => []];
    $loop = [['block_type' => 'chapter_loop', 'style' => ['konzept_preis' => 'betont']]];
    $mit = fn (int $schema) => ($this->html)($loop, function (array $s) use ($block, $schema) {
        $s['schema_version'] = $schema;
        $s['content']['sections'][0]['blocks'] = [$block];

        return $s;
    });
    expect($mit(2))->toContain('<span class="pt-line-price">4,50 €')->not->toContain('0,00 €')->and($mit(1))->toContain('0,00 €');
});

// ── Reiter, Kalkulation, Allergen-Knopf (Dominique 24.12.2026) ──

it('Selbstkosten: nur mit Schalter in der veröffentlichten Vorlage, sonst 404 und keine Spur im Link', function () {
    $veroeffentliche = function (array $finder): string {
        $d = $this->designs->create($this->rootTeam, ['name' => 'V', 'base_slug' => 'editorial', 'output_types' => ['foodbook'],
            'layout_json' => [['block_type' => 'finder', 'style' => $finder], ['block_type' => 'chapter_loop', 'style' => []]]]);

        return $this->pres->publish($this->rootTeam, 'foodbook', $this->fb->id, ['design' => 'design:' . $d->id, 'expires_at' => now()->addDays(30)->toDateString()])['token'];
    };
    $url = fn (string $t, string $ziel = 'pt-fund-0-0') => "/p/foodbook/{$t}/kalkulation?ziel={$ziel}&pax=80";

    foreach ([[], ['kalkulation' => true], ['selbstkosten' => true]] as $ohne) {
        $token = $veroeffentliche($ohne);
        $this->get($url($token))->assertNotFound();
        $this->get('/p/foodbook/' . $token)->assertOk()->assertDontSee('/kalkulation', false);
    }

    $token = $veroeffentliche(['kalkulation' => true, 'selbstkosten' => true]);
    auth()->logout();   // Projektleitung ohne Login
    $k = $this->getJson($url($token))->assertOk()->json();
    expect($k['pax'])->toBe(80)->and($k['selbstkosten'])->toBeGreaterThanOrEqual(0)->and(collect($k['zeilen'])->last()['stufe'])->toBe('total')
        ->and(array_keys($k))->toBe(['pax', 'selbstkosten', 'zeilen', 'gerichte']);
    $this->get('/p/foodbook/' . $token)->assertOk()->assertSee('kalkulation', false);
    // Küchenlohn ist eine Zeile, die „davon“-Zeilen des Konzepters bleiben draußen
    $auszug = new ReflectionMethod(\Platform\FoodAlchemist\Services\Ausgabe\PraesentationsKalkulation::class, 'auszug');
    $z = $auszug->invoke(null, ['pax' => 80, 'hk2' => 30.0, 'gerichte' => [], 'complete' => true, 'warnings' => [],
        'cost_breakdown' => [['label' => 'Lohn Küche (FEK)', 'amount' => 30.0, 'stage' => 'cost'], ['label' => 'davon Anrichten', 'amount' => 30.0, 'stage' => 'detail'], ['label' => 'HK2', 'amount' => 30.0, 'stage' => 'total']]])['zeilen'];
    expect(array_column($z, 'label'))->toBe(['Lohn Küche', 'HK2']);
    // Im Link steht, was es ist, nicht wofür; die Beträge bleiben. Zwei Gemeinkosten-Zeilen behalten ihren Unterschied
    $namen = fn (array $labels) => array_column($auszug->invoke(null, ['pax' => 80, 'hk2' => 30.0, 'gerichte' => [],
        'cost_breakdown' => [...array_map(fn ($l) => ['label' => $l, 'amount' => 12.345, 'stage' => 'surcharge'], $labels), ['label' => 'HK2 (Vollkosten)', 'amount' => 30.0, 'stage' => 'total']]])['zeilen'], 'betrag', 'label');
    expect($namen(['Wareneinsatz (MEK)', 'Schwund (auf Wareneinsatz)', 'Material-Gemeinkosten (Einkauf/Lager/Warenannahme)', 'Herstellkosten (HK)', 'Verwaltung & Vertrieb']))
        ->toBe(['Wareneinsatz' => 12.35, 'Schwund' => 12.35, 'Gemeinkosten' => 12.35, 'Herstellkosten' => 12.35, 'Verwaltung & Vertrieb' => 12.35, 'HK2 (Vollkosten)' => 30.0])
        ->and(array_keys($namen(['Material-Gemeinkosten (Einkauf)', 'Fertigungs-Gemeinkosten (Spüle)'])))->toBe(['Material-Gemeinkosten', 'Fertigungs-Gemeinkosten', 'HK2 (Vollkosten)']);
    // Kosten stehen nie im Snapshot, und nur Konzepte aus dem Finder sind abrufbar
    expect(json_encode($this->fb->fresh()->presentation_snapshot_json))->not->toContain('hk2');
    foreach (['pt-fund-9-9', 'pt-fund-0', '12', 'pt-fund-0-0%27'] as $falsch) {
        $this->get($url($token, $falsch))->assertNotFound();
    }
    $this->get('/p/foodbook/gibtsnicht/kalkulation?ziel=pt-fund-0-0&pax=80')->assertNotFound();

    $this->pres->withdraw($this->rootTeam, 'foodbook', $this->fb->id);
    $this->get($url($token))->assertNotFound();   // zurückgezogener Link gibt nichts mehr her
});

it('Reiter und Kalkulation sind Schalter; ohne sie bleibt der Finder wie bisher', function () {
    $loop = ['block_type' => 'chapter_loop', 'style' => []];
    $an = ($this->html)([['block_type' => 'finder', 'style' => ['ansicht' => 'reiter', 'kalkulation' => true]], $loop]);
    $aus = ($this->html)([['block_type' => 'finder', 'style' => []], $loop]);

    expect($an)->toMatch('/<section class="pt-finder"[^>]*data-pt-reiter/')->toMatch('/<section class="pt-finder"[^>]*data-pt-finder-kalk="/')
        ->and($aus)->not->toMatch('/<section class="pt-finder"[^>]*data-pt-(reiter|finder-kalk)/');
    expect(fn () => $this->designs->create($this->rootTeam, ['name' => 'X', 'layout_json' => [['block_type' => 'finder', 'style' => ['ansicht' => 'oben']]]]))
        ->toThrow(RuntimeException::class, 'ansicht');
});

it('Allergen-Knopf: nimmt die Kennzeichen mit, auch wenn sie sonst aus sind', function () {
    $d = $this->designs->create($this->rootTeam, ['name' => 'A', 'layout_json' => [['block_type' => 'chapter_loop', 'style' => ['show_codes' => false]]], 'tokens_json' => ['allergene_knopf' => true]]);
    $snap = $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => 'design:' . $d->id, 'declaration' => false]);
    expect($snap['settings']['declaration'])->toBeTrue();

    $snap['content']['sections'][0]['blocks'][0]['items'][0]['codes'] = ['A', 'G'];
    $snap['content']['legend'] = ['allergene' => [['code' => 'A', 'label' => 'Gluten']], 'zusatzstoffe' => []];
    $html = view('foodalchemist::presentation.show', ['snapshot' => $snap])->render();
    expect($html)->toContain(' pt-allergenknopf"')->toContain('<span class="pt-codes">A G</span>')->toContain('<template data-pt-legende>');

    $snap['resolved_design']['tokens']['allergene_knopf'] = false;
    expect(view('foodalchemist::presentation.show', ['snapshot' => $snap])->render())->not->toContain('<span class="pt-codes">')->not->toContain('<template data-pt-legende>');
});

it('Fehlende Kalkulationsdaten werden EIN Signal je Dokument und verschwinden, sobald nichts mehr fehlt', function () {
    $signal = fn () => \Platform\FoodAlchemist\Models\FoodAlchemistSignal::where('type', 'kalkulation_luecken')->first();
    $veroeffentliche = function (array $finder) {
        $d = $this->designs->create($this->rootTeam, ['name' => 'V', 'output_types' => ['foodbook'], 'layout_json' => [['block_type' => 'finder', 'style' => $finder], ['block_type' => 'chapter_loop', 'style' => []]]]);
        $this->pres->publish($this->rootTeam, 'foodbook', $this->fb->id, ['design' => 'design:' . $d->id, 'expires_at' => now()->addDays(30)->toDateString()]);
    };
    $luecke = ['Einkaufspreis fehlt: Baiserchip.'];
    $dienst = Mockery::mock(\Platform\FoodAlchemist\Services\Pruefung\KalkulationLueckenService::class, [app(\Platform\FoodAlchemist\Services\Bestellung\OrderCostingService::class), app(\Platform\FoodAlchemist\Services\Pruefung\SignalService::class)])->makePartial();
    $dienst->shouldReceive('ursachen')->andReturnUsing(function () use (&$luecke) { return $luecke; });
    app()->instance(\Platform\FoodAlchemist\Services\Pruefung\KalkulationLueckenService::class, $dienst);

    $veroeffentliche(['kalkulation' => true]);
    expect($signal())->toBeNull();   // ohne Selbstkosten keine Prüfung

    $veroeffentliche(['kalkulation' => true, 'selbstkosten' => true]);
    expect($signal()->title)->toContain('Daten fehlen bei 2 Angeboten')->and($signal()->payload['beispiele'])->toBe(['Einkaufspreis fehlt: Baiserchip. (2 Angebote)'])
        ->and($signal()->status->value ?? $signal()->status)->toBe('offen');

    $luecke = [];
    app(\Platform\FoodAlchemist\Services\Pruefung\SignalDetektorService::class)->kalkulationLuecken($this->rootTeam);
    expect(\Platform\FoodAlchemist\Models\FoodAlchemistSignal::where('type', 'kalkulation_luecken')->count())->toBe(1)
        ->and($signal()->fresh()->status->value ?? $signal()->status)->toBe('erledigt');
});

it('Leitungswasser ist keine Preislücke, ein Artikel ohne Preis schon und wird beim Namen genannt', function () {
    $wasser = $this->makeGp($this->rootTeam, 'Leitungswasser (neutral)');
    $wasser->forceFill(['is_platzhalter' => true, 'requires_la' => false])->save();
    $dish = \Platform\FoodAlchemist\Models\FoodAlchemistRecipe::where('name', 'Gericht Lunch')->first();
    $this->makeIngredient($dish, 'Wasser', $wasser);
    $concept = \Platform\FoodAlchemist\Models\FoodAlchemistConcept::where('name', 'Menü Lunch')->first();
    $rechne = fn () => implode(' ', app(\Platform\FoodAlchemist\Services\Bestellung\OrderCostingService::class)->costConcept($this->rootTeam, $concept, 80)['warnings']);
    expect($rechne())->not->toContain('Einkaufspreis fehlt');

    $this->makeIngredient($dish, 'Baiserchip', $this->makeGp($this->rootTeam, 'Baiserchip'), '100', 2);
    expect($rechne())->toContain('Einkaufspreis fehlt: Baiserchip.');
});
