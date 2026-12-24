<?php

use Livewire\Livewire;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Livewire\Foodbooks\Index;
use Platform\FoodAlchemist\Models\FoodAlchemistImageFocus;
use Platform\FoodAlchemist\Services\Ausgabe\HandbuchService;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationDesignService;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationService;
use Platform\FoodAlchemist\Services\Foodbook\FoodbookService;
use Platform\FoodAlchemist\Services\Plattform\BildFokusService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Foodbook-Kundenansicht (Dominique 24.12.2026): Kapitel für Kunden ausblenden, Konzeptbilder zeigen, Bildausschnitt wählen,
 * dazu vier Fehler: tote Menüpunkte, Preissumme im Foodbook, einzelner Punkt auf dem Titel, nicht leerbare Titelzeile.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam, 'Kundenansicht');
    $this->actingAs($this->user);
    $this->pres = app(PresentationService::class);
    $this->svc = app(FoodbookService::class);

    $this->fb = $this->makeFoodbook($this->rootTeam, 'Katalog', ['personen' => 10, 'jahr' => 2026, 'status' => 'entwurf']);
    $this->kapitel = [];
    $this->konzepte = [];
    foreach (['Vorspeisen' => 10.0, 'Hauptgänge' => 20.0, 'Desserts' => 5.0] as $titel => $preis) {
        $pos = count($this->kapitel) + 1;
        $konzept = $this->makeConcept($this->rootTeam, "Konzept {$titel}", ['kind' => 'concept', 'consumer_name' => "Konzept {$titel}"]);
        $gericht = $this->makeRecipe($this->rootTeam, "Gericht {$titel}", ['is_sales_recipe' => true]);
        $this->makeStandardDarreichung($gericht, $preis);
        $this->makeConceptSlot($konzept, ['recipe_id' => $gericht->id, 'wording' => "Gericht {$titel}", 'position' => 1]);
        $k = $this->makeChapter($this->fb, ['title' => $titel, 'position' => $pos]);
        $this->makeFoodbookBlock($k, ['type' => 'concept_ref', 'concept_id' => $konzept->id, 'position' => 1]);
        $this->kapitel[$titel] = $k;
        $this->konzepte[$titel] = $konzept;
    }
    $this->snap = fn (array $settings = []) => $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', $settings + ['design' => 'editorial', 'price_display' => true]);
    $this->html = fn (array $snapshot) => view('foodalchemist::presentation.show', ['snapshot' => $this->pres->hydrateImages($snapshot)])->render();
    $this->design = function (array $layout) {
        $d = app(PresentationDesignService::class)->create($this->rootTeam, ['name' => 'Eigenes', 'base_slug' => 'editorial', 'layout_json' => $layout,
            'tokens_json' => ['nav' => 'anchor']]);

        return 'design:' . $d->id;
    };
});

// ── Kapitel ausblenden ──

it('ausgeblendetes Kapitel fehlt samt Unterkapitel in Präsentation und Kundenpreis, intern und im Küchen-Handbuch steht es', function () {
    $this->makeChapter($this->fb, ['title' => 'Unterkapitel Haupt', 'position' => 9, 'parent_id' => $this->kapitel['Hauptgänge']->id]);
    $voll = $this->svc->dokumentDaten($this->rootTeam, $this->fb->fresh())['gesamt']['vk_pro_person'];
    $kapVk = $this->svc->kapitelAggregat($this->rootTeam, $this->kapitel['Hauptgänge']->fresh())['vk_pro_person'];
    expect($kapVk)->toBeGreaterThan(0.0);

    $this->svc->updateKapitel($this->rootTeam, $this->kapitel['Hauptgänge']->id, ['hidden_for_customers' => true]);

    $snap = ($this->snap)();
    expect(array_column($snap['content']['sections'], 'title'))->toBe(['Vorspeisen', 'Desserts']);
    $dok = $this->svc->dokumentDaten($this->rootTeam, $this->fb->fresh());
    expect($dok['gesamt']['vk_pro_person'])->toBe(round($voll - $kapVk, 2))
        ->and(array_column($dok['alle_kapitel'], 'title'))->not->toContain('Hauptgänge');

    $intern = $this->svc->dokumentDaten($this->rootTeam, $this->fb->fresh(), true);
    expect(array_column($intern['kapitel'], 'title'))->toContain('Hauptgänge', 'Unterkapitel Haupt')
        ->and($intern['gesamt']['vk_pro_person'])->toBe($voll);

    $handbuch = app(HandbuchService::class)->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook');
    expect(array_column($handbuch['sections'], 'title'))->toContain('Hauptgänge');
});

it('interne Vorschau mit EK zeigt ebenfalls die Kundensicht ohne ausgeblendetes Kapitel', function () {
    $this->kapitel['Desserts']->update(['hidden_for_customers' => true]);
    $snap = $this->pres->previewData($this->rootTeam, 'foodbook', $this->fb->id, 'editorial', true);
    expect(array_column($snap['content']['sections'], 'title'))->toBe(['Vorspeisen', 'Hauptgänge']);
});

it('ausgeblendetes Unterkapitel zählt nicht in den Preis des Hauptkapitels', function () {
    $unter = $this->makeChapter($this->fb, ['title' => 'Extra', 'position' => 9, 'parent_id' => $this->kapitel['Vorspeisen']->id]);
    $this->makeFoodbookBlock($unter, ['type' => 'concept_ref', 'concept_id' => $this->konzepte['Hauptgänge']->id, 'position' => 1]);
    $preis = fn () => collect($this->svc->dokumentDaten($this->rootTeam, $this->fb->fresh())['kapitel'])->firstWhere('title', 'Vorspeisen')['vk_pro_person'];
    $mit = $preis();
    $unter->update(['hidden_for_customers' => true]);
    expect($preis())->toBeLessThan($mit);
});

it('Schalter im Editor, im MCP-Werkzeug und in der Kopie', function () {
    Livewire::test(Index::class)
        ->call('waehle', $this->fb->id)
        ->call('kapitelWaehle', $this->kapitel['Desserts']->id)
        ->set('kapitelForm.hidden_for_customers', true)
        ->call('kapitelSpeichern');
    expect($this->kapitel['Desserts']->fresh()->hidden_for_customers)->toBeTrue();

    $kopie = $this->svc->dupliziere($this->rootTeam, $this->fb->id);
    expect($kopie->chapters()->where('title', 'Desserts')->first()->hidden_for_customers)->toBeTrue();

    $res = app(ToolRegistry::class)->get('foodalchemist.foodbook_kapitel.PUT')
        ->execute(['kapitel_id' => $this->kapitel['Desserts']->id, 'hidden_for_customers' => false], new ToolContext($this->user, $this->rootTeam));
    expect($res->success)->toBeTrue()->and($res->data['kapitel']['hidden_for_customers'])->toBeFalse();
});

// ── Menü, Preissumme, Titelseite ──

it('Menü zeigt nur Kapitel, die das Design zeigt', function () {
    $design = ($this->design)([
        ['block_type' => 'cover', 'style' => []],
        ['block_type' => 'chapter_loop', 'style' => ['kapitel_auswahl' => 'bereich', 'kapitel_von' => 1, 'kapitel_bis' => 2]],
    ]);
    $html = ($this->html)(($this->snap)(['design' => $design]));

    expect($html)->toContain('data-pt-navlink="k' . $this->kapitel['Vorspeisen']->id . '"')
        ->toContain('data-pt-navlink="k' . $this->kapitel['Hauptgänge']->id . '"')
        ->not->toContain('data-pt-navlink="k' . $this->kapitel['Desserts']->id . '"');
});

it('mitgelieferte Designs zeigen im Foodbook keine Preissumme, eigene Designs auf Wunsch schon', function () {
    foreach (['editorial', 'navigator'] as $slug) {
        $typen = array_column(($this->snap)(['design' => $slug])['resolved_design']['layout'], 'block_type');
        expect($typen)->toContain('chapter_loop')->not->toContain('price_summary')->not->toContain('preis_aufschluesselung');
    }
    $design = ($this->design)([['block_type' => 'chapter_loop', 'style' => []], ['block_type' => 'preis_aufschluesselung', 'style' => []]]);
    expect(array_column(($this->snap)(['design' => $design])['resolved_design']['layout'], 'block_type'))->toContain('preis_aufschluesselung');
});

it('Titelseite: kein einzelner Punkt ohne Kundennamen, mit Namen steht er dazwischen', function () {
    $snap = ($this->snap)();
    $meta = fn (string $html) => trim(preg_replace('/\s+/', ' ', strip_tags(preg_match('/pt-hero-meta">(.*?)<\/div>/s', $html, $m) ? $m[1] : 'FEHLT')));
    expect($meta(($this->html)($snap)))->toBe('2026');

    $snap['meta']['customer'] = 'Muster GmbH';
    expect($meta(($this->html)($snap)))->toBe('Muster GmbH · 2026');
});

it('Zeile über dem Titel lässt sich ausschalten, ohne Angabe bleibt der Standardtext', function () {
    $snap = ($this->snap)();
    expect(($this->html)($snap))->toContain('<div class="pt-kicker">Kulinarisches Angebot</div>');
    $snap['resolved_design']['layout'][0]['style']['show_kicker'] = false;
    expect(($this->html)($snap))->not->toContain('<div class="pt-kicker">Kulinarisches Angebot</div>');
});

// ── Konzeptbilder ──

it('mehrere Konzepte mit Bild: jedes zeigt sein Bild am Konzept statt nur das erste als Kapitelbild', function () {
    $this->konzepte['Vorspeisen']->update(['image_path' => 'fa/a.jpg']);
    $this->konzepte['Hauptgänge']->update(['image_path' => 'fa/b.jpg']);
    $this->makeFoodbookBlock($this->kapitel['Vorspeisen'], ['type' => 'concept_ref', 'concept_id' => $this->konzepte['Hauptgänge']->id, 'position' => 2]);

    $snap = ($this->snap)();
    $sek = $snap['content']['sections'][0];
    expect($sek['blocks'][0]['images'][0]['path'])->toBe('fa/a.jpg')
        ->and($sek['blocks'][1]['images'][0]['path'])->toBe('fa/b.jpg')
        ->and($sek['blocks'][0])->not->toHaveKey('concept_id');   // Allowlist: keine internen Ids im Kundenlink

    $html = ($this->html)(['content' => ['sections' => [$sek]] + $snap['content']] + $snap);
    expect(substr_count($html, 'class="pt-concept-img '))->toBe(2)
        ->and(substr_count($html, 'class="pt-section-img '))->toBe(0);   // nicht zusätzlich als Kapitelbild
});

it('nur ein Konzept mit Bild und kein Kapitelbild: bleibt wie bisher Kapitelbild, nicht doppelt', function () {
    $this->konzepte['Vorspeisen']->update(['image_path' => 'fa/a.jpg']);
    $sek = ($this->snap)()['content']['sections'][0];
    expect($sek['image']['path'])->toBe('fa/a.jpg')->and($sek['blocks'][0])->not->toHaveKey('images');
});

it('eigenes Kapitelbild und Konzeptbild erscheinen beide', function () {
    $this->kapitel['Vorspeisen']->update(['image_path' => 'fa/kapitel.jpg']);
    $this->konzepte['Vorspeisen']->update(['image_path' => 'fa/a.jpg']);
    $sek = ($this->snap)()['content']['sections'][0];
    expect($sek['image']['path'])->toBe('fa/kapitel.jpg')->and($sek['blocks'][0]['images'][0]['path'])->toBe('fa/a.jpg');
});

it('eigene Designs ohne den Schalter bleiben, wie sie waren', function () {
    $this->kapitel['Vorspeisen']->update(['image_path' => 'fa/kapitel.jpg']);
    $this->konzepte['Vorspeisen']->update(['image_path' => 'fa/a.jpg']);
    $design = ($this->design)([['block_type' => 'chapter_loop', 'style' => []]]);
    expect(($this->html)(($this->snap)(['design' => $design])))->not->toContain('class="pt-concept-img ');
});

// ── Bildausschnitt ──

it('Bildausschnitt friert mit ein und steuert den Zuschnitt', function () {
    $this->kapitel['Vorspeisen']->update(['image_path' => 'fa/kapitel.jpg']);
    $ohne = ($this->html)(($this->snap)());
    expect($ohne)->not->toContain('object-position: 20% 80%');

    app(BildFokusService::class)->setze($this->rootTeam, 'kapitel_bild', $this->kapitel['Vorspeisen']->id, 20, 80);
    $snap = ($this->snap)();
    expect($snap['content']['sections'][0]['image']['fokus'])->toBe(['x' => 20, 'y' => 80])
        ->and(($this->html)($snap))->toContain('style="object-position: 20% 80%;"');
});

it('Bildausschnitt: MCP-Werkzeug, Grenzen, fehlendes Bild und fremdes Team', function () {
    $tool = app(ToolRegistry::class)->get('foodalchemist.bilder.FOKUS');
    $kontext = new ToolContext($this->user, $this->rootTeam);
    $args = ['ziel' => 'konzept_bild', 'id' => $this->konzepte['Vorspeisen']->id, 'x' => 30, 'y' => 60];
    expect($tool->execute($args, $kontext)->success)->toBeFalse();   // noch kein Bild

    $this->konzepte['Vorspeisen']->update(['image_path' => 'fa/a.jpg']);
    expect($tool->execute($args, $kontext)->data['fokus'])->toBe(['x' => 30, 'y' => 60])
        ->and($tool->execute(['x' => 101] + $args, $kontext)->success)->toBeFalse()
        ->and(app(BildFokusService::class)->fuer(null, 'fa/a.jpg'))->toBe(['x' => 30, 'y' => 60]);

    // Kind-Team sieht das geerbte Konzept, darf den Ausschnitt aber nicht ändern
    expect(fn () => app(BildFokusService::class)->setze($this->childA, 'konzept_bild', $this->konzepte['Vorspeisen']->id, 1, 1))
        ->toThrow(\RuntimeException::class, 'anderen Team');
    expect(FoodAlchemistImageFocus::query()->ohneTeamSicht('verweis')->count())->toBe(1);
});

it('Klick ins Bild im Editor speichert den Ausschnitt', function () {
    $this->kapitel['Vorspeisen']->update(['image_path' => 'fa/kapitel.jpg']);
    Livewire::test(Index::class)
        ->call('waehle', $this->fb->id)
        ->call('kapitelWaehle', $this->kapitel['Vorspeisen']->id)
        ->call('bildFokusSetzen', 'kapitel_bild', $this->kapitel['Vorspeisen']->id, 10, 90)
        ->assertSet('bildFokusFehler', null);
    expect(app(BildFokusService::class)->fuer(null, 'fa/kapitel.jpg'))->toBe(['x' => 10, 'y' => 90]);
});
