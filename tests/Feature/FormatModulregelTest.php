<?php

use Livewire\Livewire;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Livewire\Formate\Editor;
use Platform\FoodAlchemist\Models\FoodAlchemistFormat;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationDesignService;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationService;
use Platform\FoodAlchemist\Services\Bestellung\OrderCostingService;
use Platform\FoodAlchemist\Services\Concepter\FormatService;
use Platform\FoodAlchemist\Support\PraesentationsBaukasten;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/** Tauschregel am Format (Dominique 24.12.2026): fest, frei ab einer Mindestzahl (TASTE & FLY) oder je Gang eines (IL PASTAIO). */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam, 'Regel');
    $this->actingAs($this->user);
    $this->formate = app(FormatService::class);
    $this->fb = $this->makeFoodbook($this->rootTeam, 'Katalog', ['personen' => null]);
    $this->format = $this->formate->create($this->rootTeam, ['name' => 'TASTE & FLY']);
    /** @param array<string, array{0: float, 1: string}> $pakete Name ⇒ [Preis, Gang] */
    $this->edition = function (string $name, array $pakete, array $attrs = []) {
        $c = $this->makeConcept($this->rootTeam, $name, ['kind' => 'concept', 'consumer_name' => $name] + $attrs);
        $pos = 0;
        foreach ($pakete as $n => [$preis, $gang]) {
            $r = $this->makeRecipe($this->rootTeam, "Gericht {$name} {$n}", ['is_sales_recipe' => true]);
            $this->makeStandardDarreichung($r, $preis);
            $this->makeIngredient($r, 'Zutat', $this->makeGp($this->rootTeam, "GP {$name} {$n}"));
            $p = $this->makeConcept($this->rootTeam, "{$name} {$n}", ['kind' => 'paket', 'consumer_name' => $n, 'price_mode' => 'fixed', 'price_per_person_manual' => $preis, 'price_per_person_cache' => $preis, 'price_override_reason' => 'Test']);
            $this->makeConceptSlot($p, ['recipe_id' => $r->id, 'position' => 1, 'quantity' => 1, 'wording' => $r->name]);
            $this->makeConceptSlot($c, ['type' => 'paket', 'recipe_id' => null, 'embedded_concept_id' => $p->id, 'role' => $gang, 'position' => ++$pos]);
        }
        $c->update(['price_per_person_cache' => ($attrs['price_display'] ?? '') === 'einzel' ? null : array_sum(array_column($pakete, 0))]);
        $this->formate->slotConceptEinfuegen($this->rootTeam, $this->format->id, $c->id);

        return $c;
    };
    $this->snap = function (array $tokens = []): array {
        if ($this->fb->chapters()->count() === 0) {
            $this->makeChapter($this->fb, ['title' => 'TASTE & FLY', 'consumer_title' => 'TASTE & FLY', 'position' => 1, 'format_id' => $this->format->id]);
        }
        $d = app(PresentationDesignService::class)->create($this->rootTeam, ['name' => 'V', 'output_types' => ['foodbook'], 'tokens_json' => $tokens,
            'layout_json' => [['block_type' => 'baukasten', 'style' => []], ['block_type' => 'chapter_loop', 'style' => []]]]);

        return app(PresentationService::class)->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => 'design:' . $d->id]);
    };
    $this->wahl = fn (array $snap) => array_column(PraesentationsBaukasten::eintraege($snap['content']['sections']), null, 'n');
    $this->laender = function () {
        $this->a = ($this->edition)('TASTE & FLY 01 – Favourites', ['ITALIEN' => [7.0, 'station'], 'DEUTSCHLAND' => [12.0, 'station'], 'ASIEN' => [9.5, 'station']]);
        ($this->edition)('TASTE & FLY – Flughafen', ['TASTE & FLY Flughafen · Asien' => [9.0, 'station'], 'TASTE & FLY Flughafen · USA' => [12.0, 'station']], ['price_display' => 'einzel']);
    };
});

it('fest ist der Standard: kein „Eigenes …“, alles wie bisher', function () {
    ($this->laender)();
    $snap = ($this->snap)();
    expect($snap['content']['sections'][0])->not->toHaveKey('module')
        ->and(array_keys(($this->wahl)($snap)))->toBe(['TASTE & FLY 01 – Favourites', 'TASTE & FLY Flughafen · Asien', 'TASTE & FLY Flughafen · USA']);
});

it('frei: Pakete aller Editionen mischen, erst ab der Mindestzahl zählt die Auswahl', function () {
    ($this->laender)();
    $this->formate->update($this->rootTeam, $this->format->id, ['module_rule' => 'frei', 'module_min' => 3]);
    $snap = ($this->snap)();
    $wahl = ($this->wahl)($snap);
    // Einzeln gäbe es die Flughafen-Pakete sonst auch unter drei
    expect(array_keys($wahl))->toBe(['Eigenes TASTE & FLY', 'TASTE & FLY 01 – Favourites']);
    $e = $wahl['Eigenes TASTE & FLY'];
    expect($e['art'])->toBe('module')->and($e['min'])->toBe(3)->and($e['p'])->toBe(25.5)   // 7 + 9 + 9,50
        ->and(array_map(fn ($w) => [$w[1], $w[2], $w[3]], $e['g'][0]['w']))->toBe([
            ['ITALIEN', 7.0, '01 – Favourites'], ['DEUTSCHLAND', 12.0, '01 – Favourites'], ['ASIEN (01 – Favourites)', 9.5, '01 – Favourites'],
            ['Asien (Flughafen)', 9.0, 'Flughafen'], ['USA', 12.0, 'Flughafen']]);

    $nr = array_column($e['g'][0]['w'], 0);
    $ziele = fn (array $n) => PraesentationsBaukasten::ziele($snap, $e['id'] . ':' . implode('.', $n), 80);
    expect($ziele([$nr[0], $nr[1]]))->toBe([])->and($ziele([$nr[0], $nr[0], $nr[0]]))->toBe([])->and($ziele([$nr[0], $nr[1], 99999]))->toBe([])
        ->and($ziele([$nr[0], $nr[3], $nr[4]]))->toHaveCount(3)->and($ziele($nr))->toHaveCount(5);

    // Die drei Pakete einer Edition kosten zusammen dasselbe wie die Edition
    $dienst = app(OrderCostingService::class);
    $eigen = $dienst->costAuswahl($this->rootTeam, $ziele(array_slice($nr, 0, 3)), 80);
    $fertig = $dienst->costConcept($this->rootTeam, $this->a->fresh(), 80);
    expect($eigen['hk2'])->toBe($fertig['hk2'])->and(count($eigen['gerichte']))->toBe(3);

    // Was in einem Paket steckt, steht dabei: an der Wahl und an der fertigen Edition
    expect($e['g'][0]['w'][0][4])->toBe(['Gericht TASTE & FLY 01 – Favourites ITALIEN'])
        ->and($wahl['TASTE & FLY 01 – Favourites']['d'][1])->toBe(['DEUTSCHLAND', ['Gericht TASTE & FLY 01 – Favourites DEUTSCHLAND']]);

    // Ohne Mindestzahl bleiben die Pakete zusätzlich einzeln buchbar
    $this->formate->update($this->rootTeam, $this->format->id, ['module_min' => 0]);
    expect($this->format->fresh()->module_min)->toBeNull()->and(array_keys(($this->wahl)(($this->snap)())))->toContain('Eigenes TASTE & FLY', 'TASTE & FLY Flughafen · USA');
});

it('je Gang: ein Paket pro Gang aus einer der Editionen, jeder Gang muss besetzt sein', function () {
    ($this->edition)('Classico', ['Aperitivo A' => [6.9, 'vorspeise'], 'Gusto A' => [21.5, 'hauptgang'], 'Dolce A' => [4.5, 'dessert']]);
    ($this->edition)('Moderno', ['Aperitivo B' => [6.0, 'vorspeise'], 'Gusto B' => [23.5, 'hauptgang'], 'Dolce B' => [4.5, 'dessert']]);
    $this->formate->update($this->rootTeam, $this->format->id, ['module_rule' => 'je_gang', 'module_min' => 3]);
    expect($this->format->fresh()->module_min)->toBeNull();   // Mindestzahl gehört nur zu „frei“
    $snap = ($this->snap)();
    $e = ($this->wahl)($snap)['Eigenes TASTE & FLY'];

    expect(array_map(fn ($g) => [$g['t'], $g['n'], $g['z'], array_column($g['w'], 1)], $e['g']))->toBe([
        ['Vorspeise', 1, false, ['Aperitivo A', 'Aperitivo B']], ['Hauptgang', 1, false, ['Gusto A', 'Gusto B']], ['Dessert', 1, false, ['Dolce A', 'Dolce B']]])
        ->and($e['p'])->toBe(32.0);
    $nr = collect($e['g'])->flatMap(fn ($g) => $g['w'])->mapWithKeys(fn ($w) => [$w[1] => $w[0]]);
    $ziele = fn (string ...$n) => PraesentationsBaukasten::ziele($snap, $e['id'] . ':' . implode('.', array_map(fn ($x) => $nr[$x], $n)), 80);
    expect($ziele('Aperitivo A', 'Gusto B', 'Dolce A'))->toHaveCount(3)
        ->and($ziele('Aperitivo A', 'Gusto B'))->toBe([])
        ->and($ziele('Aperitivo A', 'Aperitivo B', 'Gusto B', 'Dolce A'))->toHaveCount(3);   // zwei Vorspeisen: nur eine zählt
});

it('Regel pflegen: Editor und MCP, Unsinn wird abgewiesen', function () {
    Livewire::test(Editor::class)->call('oeffnen', $this->format->id)->assertSeeHtml('data-formate-modulregel')
        ->assertSet('form.module_rule', 'fest')->set('form.module_rule', 'frei')->set('form.module_min', '3')->call('bearbeitungSpeichern')->assertSet('fehler', null);
    expect($this->format->fresh()->only(['module_rule', 'module_min']))->toBe(['module_rule' => 'frei', 'module_min' => 3]);

    $tool = fn (string $name, array $a) => app(ToolRegistry::class)->get($name)->execute(['format_id' => $this->format->id] + $a, new ToolContext($this->user, $this->rootTeam));
    expect($tool('foodalchemist.formats.GET', [])->data['format'])->toMatchArray(['module_rule' => 'frei', 'module_min' => 3])
        ->and($tool('foodalchemist.formats.PUT', ['module_rule' => 'wild'])->success)->toBeFalse()
        ->and($tool('foodalchemist.formats.PUT', ['module_min' => 99])->success)->toBeFalse()
        ->and($tool('foodalchemist.formats.PUT', ['story' => 'Neu'])->data['format'])->toMatchArray(['module_rule' => 'frei', 'module_min' => 3])   // unberührt
        ->and($tool('foodalchemist.formats.PUT', ['module_rule' => 'fest'])->success)->toBeTrue();
    expect(FoodAlchemistFormat::find($this->format->id)->only(['module_rule', 'module_min']))->toBe(['module_rule' => null, 'module_min' => null]);
});

it('Kapitelbaum: mehrere Konzepte stehen im Menü und führen zu ihrem Block, ohne die Einstellung nicht', function () {
    ($this->laender)();
    $this->makeChapter($this->fb, ['title' => 'Partner', 'consumer_title' => 'Partner', 'position' => 2]);
    $this->makeChapter($this->fb, ['title' => 'TASTE & FLY', 'consumer_title' => 'TASTE & FLY', 'position' => 1, 'format_id' => $this->format->id]);
    $html = fn (array $t) => view('foodalchemist::presentation.show', ['snapshot' => ($this->snap)($t)])->render();
    $an = $html(['nav' => 'sidebar', 'nav_aufklappen' => true]);

    expect($an)->toContain('data-pt-navlink="pt-fund-0-0"')->toContain('>01 – Favourites</a>')->toContain('>Flughafen</a>')
        ->and(substr_count($an, 'id="pt-fund-0-0"'))->toBe(1)
        ->and($html(['nav' => 'sidebar']))->not->toContain('pt-fund-0-0');
});

it('Lange Beschreibung: erster Satz als Einleitung, Wortlaut bleibt vollständig, kurze Hinweise und Vorlagen ohne Schalter unverändert', function () {
    $lang = 'Buon Giorno! Wir leben die italienische Tradition und lieben z. B. Pasta. Als Traditionsunternehmen in Düsseldorf sind wir seit 2020 Teil der Familie. ' . str_repeat('Unser Anspruch ist Frische. ', 6);
    $t = \Platform\FoodAlchemist\Support\PraesentationsText::einleitung($lang);
    expect($t['satz'])->toBe('Buon Giorno! Wir leben die italienische Tradition und lieben z. B. Pasta.')->and($t['satz'] . ' ' . $t['rest'])->toBe(trim($lang))
        ->and(\Platform\FoodAlchemist\Support\PraesentationsText::einleitung('Serviert auf dem Teller.'))->toBeNull()
        ->and(\Platform\FoodAlchemist\Support\PraesentationsText::einleitung(str_repeat('ohne Punkt ', 60)))->toBeNull();

    $html = fn (array $style) => view('foodalchemist::presentation.show', ['snapshot' => ['type' => 'foodbook', 'schema_version' => 2, 'title' => 'B', 'meta' => [], 'settings' => [], 'branding' => [],
        'content' => ['sections' => [['title' => 'K', 'text' => $lang, 'depth' => 0, 'anker' => 'k1', 'blocks' => []]]],
        'resolved_design' => ['layout' => [['block_type' => 'chapter_loop', 'style' => $style]], 'tokens' => []]]])->render();
    expect($html(['text_einleitung' => true]))->toContain('<p class="pt-einleitung-satz">Buon Giorno!')
        ->and($html([]))->toContain('<p class="pt-section-text">Buon Giorno!')->not->toContain('<div class="pt-einleitung"');
});

it('Reiter-Leiste und Menü halten am iPhone Abstand zu Uhrzeit und Akku', function () {
    ($this->laender)();
    expect(view('foodalchemist::presentation.show', ['snapshot' => ($this->snap)(['nav' => 'sidebar'])])->render())
        ->toContain('--pt-oben: env(safe-area-inset-top, 0px)')->toContain('padding: var(--pt-oben) clamp(')->toContain('viewport-fit=cover');
});
