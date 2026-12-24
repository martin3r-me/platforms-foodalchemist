<?php

use Platform\FoodAlchemist\Services\Ausgabe\PresentationService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Spec 43 (Punkt 3) — Navigation (Anker-Sprungmenü / Sidebar) + Lightbox in der Präsentation.
 * Nav lohnt erst ab 2 Kapiteln; Design-Token `nav` steuert die Variante.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->pres = app(PresentationService::class);
    $this->actingAs($this->makeUser($this->rootTeam, 'Nav'));

    $this->baueMitKapiteln = function ($team, int $n) {
        $fb = $this->makeFoodbook($team, 'Nav-Katalog', ['personen' => 4]);
        for ($i = 1; $i <= $n; $i++) {
            $c = $this->makeConcept($team, "Menü {$i}", ['kind' => 'concept', 'consumer_name' => "Gang {$i}"]);
            $dish = $this->makeRecipe($team, "Gericht {$i}", ['is_sales_recipe' => true, 'sales_net' => 10.0]);
            $this->makeConceptSlot($c, ['recipe_id' => $dish->id, 'wording' => "Gericht {$i}", 'position' => 1]);
            $kap = $this->makeChapter($fb, ['title' => "Kapitel {$i}", 'consumer_title' => "Kapitel {$i}", 'position' => $i]);
            $this->makeFoodbookBlock($kap, ['type' => 'concept_ref', 'concept_id' => $c->id, 'position' => 1]);
        }

        return $fb;
    };

    $this->baum = function (): array {
        $team = $this->rootTeam;
        $fb = $this->makeFoodbook($team, 'Baum');
        $a = $this->makeChapter($fb, ['title' => 'Partner', 'position' => 1]);
        $a1 = $this->makeChapter($fb, ['title' => 'Partner Eins', 'position' => 1, 'parent_id' => $a->id]);
        $a11 = $this->makeChapter($fb, ['title' => 'Dritte Ebene', 'position' => 1, 'parent_id' => $a1->id]);
        $b = $this->makeChapter($fb, ['title' => 'Flying', 'position' => 2]);
        $c = $this->makeChapter($fb, ['title' => 'Crew', 'position' => 3]);
        $c1 = $this->makeChapter($fb, ['title' => 'Crew Eins', 'position' => 1, 'parent_id' => $c->id]);
        $snap = $this->pres->buildSnapshot($team, $fb->fresh(), 'foodbook', ['design' => 'navigator']);

        return [$snap, compact('a', 'a1', 'a11', 'b', 'c', 'c1')];
    };
    $this->rendern = function (array $snap, array $tokens = []): string {
        $snap['resolved_design']['tokens'] = $tokens + $snap['resolved_design']['tokens'];

        return view('foodalchemist::presentation.show', ['snapshot' => $snap])->render();
    };
    $this->menue = function (string $html): array {
        preg_match_all('/data-pt-navlink="([^"]+)" class="(pt-d\d)/', $html, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => $x[1] . ':' . $x[2], $m);
    };
});

it('editorial (default) rendert Anker-Sprungmenü + Lightbox ab 2 Kapiteln', function () {
    $fb = ($this->baueMitKapiteln)($this->rootTeam, 2);
    $res = $this->pres->publish($this->rootTeam, 'foodbook', $fb->id, ['expires_at' => now()->addDays(30)->toDateString()]);

    $this->get('/p/foodbook/' . $res['token'])
        ->assertOk()
        ->assertSee('pt-nav-anchor', false)
        ->assertSee('data-pt-toc', false)
        ->assertSee('data-pt-lightbox', false)
        ->assertSee('data-pt-navlink="', false);
});

it('navigator-Design rendert die feste Sidebar', function () {
    $fb = ($this->baueMitKapiteln)($this->rootTeam, 2);
    $res = $this->pres->publish($this->rootTeam, 'foodbook', $fb->id, [
        'design' => 'navigator',
        'expires_at' => now()->addDays(30)->toDateString(),
    ]);

    $this->get('/p/foodbook/' . $res['token'])
        ->assertOk()
        ->assertSee('pt-nav-sidebar', false)
        ->assertSee('class="pt-sidebar"', false)
        ->assertSee('data-pt-drawer', false);
});

it('unter 2 Kapiteln bleibt die Navigation aus (pt-nav-none)', function () {
    $fb = ($this->baueMitKapiteln)($this->rootTeam, 1);
    $res = $this->pres->publish($this->rootTeam, 'foodbook', $fb->id, ['expires_at' => now()->addDays(30)->toDateString()]);

    $this->get('/p/foodbook/' . $res['token'])
        ->assertOk()
        ->assertSee('pt-nav-none', false)
        ->assertDontSee('<div class="pt-toc"', false)   // Anker-Markup fehlt (JS referenziert den Selektor immer)
        ->assertDontSee('class="pt-sidebar"', false);
});

// ── Kapitelbaum (Token nav_aufklappen, 24.12.2026) ──

it('ohne Schalter bleibt das Menü flach, mit Schalter dieselben Einträge in derselben Reihenfolge als Gruppen', function () {
    [$snap, $k] = ($this->baum)();
    foreach (['sidebar', 'anchor'] as $nav) {
        $flach = ($this->rendern)($snap, ['nav' => $nav]);
        $gruppen = ($this->rendern)($snap, ['nav' => $nav, 'nav_aufklappen' => true]);
        expect($flach)->not->toContain('<div class="pt-nav-gruppe"')
            ->and(($this->menue)($gruppen))->toBe(($this->menue)($flach))
            ->and(($this->menue)($flach))->toHaveCount(6)->toContain("k{$k['a11']->id}:pt-d2")
            ->and(substr_count($gruppen, '<div class="pt-nav-gruppe"'))->toBe(3)
            ->and(substr_count($gruppen, ' data-pt-falt="'))->toBe(2)     // „Flying“ ohne Unterkapitel: kein Pfeil
            ->and(substr_count($gruppen, '<svg class="pt-nav-pfeil"'))->toBe(2);
        // ohne JavaScript normale Links
        expect($gruppen)->toContain('<a href="#k' . $k['a']->id . '" data-pt-navlink')->toContain('<a href="#k' . $k['c1']->id . '" data-pt-navlink');
    }
});

it('ein vom Design ausgelassenes Hauptkapitel erscheint nicht, auch nicht als leere Gruppe', function () {
    [$snap, $k] = ($this->baum)();
    $snap['resolved_design']['layout'] = [['block_type' => 'chapter_loop', 'style' => ['kapitel_auswahl' => 'bereich', 'kapitel_von' => 2, 'kapitel_bis' => 3]]];
    $html = ($this->rendern)($snap, ['nav_aufklappen' => true]);
    expect(substr_count($html, '<div class="pt-nav-gruppe"'))->toBe(2)
        ->and($html)->not->toContain('data-pt-navlink="k' . $k['a']->id . '"')->not->toContain('data-pt-navlink="k' . $k['a1']->id . '"');
});

it('Foodbook ohne Unterkapitel: Gruppen ohne Pfeile', function () {
    $fb = ($this->baueMitKapiteln)($this->rootTeam, 3);
    $html = ($this->rendern)($this->pres->buildSnapshot($this->rootTeam, $fb, 'foodbook', ['design' => 'navigator']), ['nav_aufklappen' => true]);
    expect(substr_count($html, '<div class="pt-nav-gruppe"'))->toBe(3)->and($html)->not->toContain('<svg class="pt-nav-pfeil"')->not->toContain(' data-pt-falt="');
});

it('Pakete stehen als Unterpunkte in der Gruppe ihres Kapitels', function () {
    $fb = ($this->baueMitKapiteln)($this->rootTeam, 2);
    $snap = $this->pres->buildSnapshot($this->rootTeam, $fb, 'foodbook', ['design' => 'navigator']);
    $snap['content']['sections'][0]['blocks'][0]['items'][] = ['kind' => 'paket', 'label' => 'ITALIEN', 'indent' => 0, 'price' => null, 'codes' => [], 'image' => null];
    $html = ($this->rendern)($snap, ['nav_umfang' => 'pakete', 'nav_aufklappen' => true]);
    expect($html)->toMatch('/<div class="pt-nav-falt" id="pt-falt-0">.*?class="pt-d1">ITALIEN</s');
});

it('Schalter: Prüfung, Speichern über das Design und Haken in den Einstellungen', function () {
    $svc = app(\Platform\FoodAlchemist\Services\Ausgabe\PresentationDesignService::class);
    expect(fn () => $svc->create($this->rootTeam, ['name' => 'X', 'base_slug' => 'navigator', 'tokens_json' => ['nav_aufklappen' => 'ja']]))
        ->toThrow(\RuntimeException::class, 'nav_aufklappen');

    $d = $svc->create($this->rootTeam, ['name' => 'Baum', 'base_slug' => 'navigator', 'tokens_json' => ['nav' => 'sidebar', 'nav_aufklappen' => true]]);
    expect($svc->resolveTokens('design:' . $d->id, $this->rootTeam)['nav_aufklappen'])->toBeTrue()
        ->and($svc->resolveTokens('navigator', $this->rootTeam))->not->toHaveKey('nav_aufklappen')
        ->and($svc::tokensVocabDoc())->toContain('nav_aufklappen:bool');

    \Livewire\Livewire::test(\Platform\FoodAlchemist\Livewire\Settings\PraesentationsDesigns::class)
        ->call('neuAusBuiltin', 'navigator')->assertSeeHtml('data-fa-nav-aufklappen')
        ->set('tokens.nav', 'none')->assertDontSeeHtml('data-fa-nav-aufklappen');
});
