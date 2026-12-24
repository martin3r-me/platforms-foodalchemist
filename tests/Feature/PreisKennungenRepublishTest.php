<?php

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbook;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbookBlock;
use Platform\FoodAlchemist\Services\Ausgabe\PresentationService;
use Platform\FoodAlchemist\Services\Foodbook\FoodbookService;
use Platform\FoodAlchemist\Support\PreisKennungen;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Coding-Auftrag 24.12.2026 „Fehler in der Foodbook-Präsentation“. Fehler 1: in Foodbook 7 standen nach dem erneuten
 * Veröffentlichen bei drei gleichnamigen Paketen („TOPPINGS ADD ON“) vertauschte Preise im Kundenlink, weil davor Textzeilen
 * dazugekommen waren. Dazu Fehler 2 bis 5 (Einblendung, Menü, Preis am Einzelgericht, Titelseite).
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam, 'Preise');
    $this->actingAs($this->user);
    $this->pres = app(PresentationService::class);
    $team = $this->rootTeam;

    $this->fb = $this->makeFoodbook($team, 'Hub', ['status' => 'entwurf']);
    $this->kap = $this->makeChapter($this->fb, ['title' => 'URBAN FUSION.HUB', 'position' => 1]);
    $this->konzept = $this->makeConcept($team, 'Bowls', ['kind' => 'concept', 'consumer_name' => 'Bowls']);
    $this->slots = [];
    foreach ([2.5, 2.0, 1.5] as $i => $preis) {
        $paket = $this->makeConcept($team, "Paket {$i}", ['kind' => 'paket', 'consumer_name' => 'TOPPINGS ADD ON']);
        $paket->forceFill(['price_per_person_cache' => $preis])->saveQuietly();
        $this->slots[] = $this->makeConceptSlot($this->konzept, ['type' => 'paket', 'embedded_concept_id' => $paket->id, 'position' => ($i + 1) * 10]);
    }
    $this->block = $this->makeFoodbookBlock($this->kap, ['type' => 'concept_ref', 'concept_id' => $this->konzept->id, 'position' => 1]);

    $this->publish = fn (array $s = []) => $this->pres->publish($team, 'foodbook', $this->fb->id, $s + ['price_display' => true, 'expires_at' => now()->addDays(30)->toDateString()]);
    $this->gespeichert = fn () => FoodAlchemistFoodbook::find($this->fb->id)->presentation_snapshot_json;
    $this->preise = fn () => collect(($this->gespeichert)()['content']['sections'][0]['blocks'][0]['items'])
        ->where('label', 'TOPPINGS ADD ON')->pluck('price')->map(fn ($p) => (float) $p)->values()->all();
    $this->text = fn (int $position) => $this->makeConceptSlot($this->konzept, ['type' => 'text', 'text_content' => 'serviert im Schraubglas', 'position' => $position]);
});

it('Fehler 1: gleichnamige Pakete behalten ihren Preis, wenn davor Textzeilen dazukommen', function () {
    ($this->publish)();
    expect(($this->preise)())->toBe([2.5, 2.0, 1.5]);

    ($this->text)(5);
    ($this->text)(15);
    ($this->publish)();
    expect(($this->preise)())->toBe([2.5, 2.0, 1.5]);
});

it('Fehler 1: auch nach Umsortieren und nach Löschen, und der eingefrorene Preis bleibt trotz neuem Live-Preis', function () {
    ($this->publish)();
    $this->slots[0]->update(['position' => 99]);   // 2,50 ans Ende
    ($this->publish)();
    expect(($this->preise)())->toBe([2.0, 1.5, 2.5]);

    $this->slots[1]->delete();
    $this->slots[2]->embeddedConcept->forceFill(['price_per_person_cache' => 9.9])->saveQuietly();
    ($this->publish)();
    expect(($this->preise)())->toBe([1.5, 2.5]);

    ($this->publish)(['price_mode' => 'auto']);
    expect(($this->preise)())->toBe([9.9, 2.5]);
});

it('Fehler 1: anderes Paket auf demselben Platz bekommt den aktuellen, nicht den alten Preis', function () {
    ($this->publish)();
    $neu = $this->makeConcept($this->rootTeam, 'Ersatz', ['kind' => 'paket', 'consumer_name' => 'TOPPINGS ADD ON']);
    $neu->forceFill(['price_per_person_cache' => 7.0])->saveQuietly();
    $this->slots[1]->update(['embedded_concept_id' => $neu->id]);
    ($this->publish)();
    expect(($this->preise)())->toBe([2.5, 7.0, 1.5]);
});

it('Fehler 1: verschobener Block nimmt seinen Preis und seinen Merker „vorläufig“ mit', function () {
    $zweites = $this->makeConcept($this->rootTeam, 'Bowls', ['kind' => 'concept', 'consumer_name' => 'Bowls']);
    $gericht = $this->makeRecipe($this->rootTeam, 'Suppe', ['is_sales_recipe' => true]);
    $this->makeStandardDarreichung($gericht, 12.0);
    $this->makeConceptSlot($zweites, ['recipe_id' => $gericht->id, 'position' => 1]);
    $b2 = $this->makeFoodbookBlock($this->kap, ['type' => 'concept_ref', 'concept_id' => $zweites->id, 'position' => 2]);
    ($this->publish)();
    $alt = ($this->gespeichert)()['content']['sections'][0]['blocks'];

    app(FoodbookService::class)->reorderBlocks($this->rootTeam, $this->kap->id, [$b2->id, $this->block->id]);
    ($this->publish)();
    $neu = ($this->gespeichert)()['content']['sections'][0]['blocks'];
    expect($neu[0]['price'])->toBe($alt[1]['price'])->and($neu[1]['price'])->toBe($alt[0]['price']);
});

it('Fehler 1: alter Snapshot ohne Kennungen übernimmt nur eindeutige Namen, sonst den aktuellen Preis', function () {
    $einzeln = $this->makeConcept($this->rootTeam, 'Solo', ['kind' => 'paket', 'consumer_name' => 'BASIC BOWL']);
    $einzeln->forceFill(['price_per_person_cache' => 5.0])->saveQuietly();
    $this->makeConceptSlot($this->konzept, ['type' => 'paket', 'embedded_concept_id' => $einzeln->id, 'position' => 50]);
    ($this->publish)();
    $alt = ($this->gespeichert)();
    unset($alt['preis_kennungen']);
    $this->fb->forceFill(['presentation_snapshot_json' => $alt])->save();

    $einzeln->forceFill(['price_per_person_cache' => 6.0])->saveQuietly();
    $this->slots[0]->embeddedConcept->forceFill(['price_per_person_cache' => 3.0])->saveQuietly();
    ($this->text)(5);
    ($this->publish)();

    expect(($this->preise)())->toBe([3.0, 2.0, 1.5]);   // mehrdeutig → aktuell
    $solo = collect(($this->gespeichert)()['content']['sections'][0]['blocks'][0]['items'])->firstWhere('label', 'BASIC BOWL');
    expect((float) $solo['price'])->toBe(5.0);   // eindeutig → eingefroren
});

it('Fehler 1: Kennungen stehen neben dem Inhalt und nie in der Kundenseite', function () {
    $res = ($this->publish)();
    $snap = ($this->gespeichert)();
    expect($snap['preis_kennungen'])->toContain('b' . $this->block->id . ':c' . $this->konzept->id)
        ->and(json_encode($snap['content']))->not->toContain('"_ref"')
        ->and($this->pres->resolveByToken('foodbook', $res['token']))->not->toHaveKey('preis_kennungen');
});

it('Fehler 1: Speisekarte ordnet gleichnamige Positionen über ihre Kennung zu', function () {
    $reg = app(ToolRegistry::class);
    $ktx = new ToolContext($this->user, $this->rootTeam);
    $karte = $reg->get('foodalchemist.speisekarten.POST')->execute(['name' => 'Karte'], $ktx)->data['speisekarte']['id'];
    $rubrik = $reg->get('foodalchemist.speisekarte_rubrik.POST')->execute(['speisekarte_id' => $karte, 'title' => 'Extras', 'art' => 'speisen'], $ktx)->data['rubrik']['id'];
    $pos = [];
    foreach ([4.0, 3.0] as $preis) {
        $g = $this->makeRecipe($this->rootTeam, 'Topping', ['is_sales_recipe' => true, 'slug' => 'topping-' . $preis]);
        $this->makeStandardDarreichung($g, $preis);
        $pos[] = $reg->get('foodalchemist.speisekarte_positionen.POST')->execute(['rubrik_id' => $rubrik, 'type' => 'gericht_ref', 'recipe_id' => $g->id], $ktx)->data['position']['id'] ?? null;
    }
    $pub = fn () => $this->pres->publish($this->rootTeam, 'speisekarte', $karte, ['price_display' => true, 'expires_at' => now()->addDays(9)->toDateString()]);
    $lies = fn () => collect(\Platform\FoodAlchemist\Models\FoodAlchemistSpeisekarte::find($karte)->presentation_snapshot_json['content']['sections'][0]['blocks'][0]['items'])->pluck('price')->all();
    $pub();
    $vorher = $lies();
    expect($vorher[0])->toBeGreaterThan($vorher[1]);

    \Platform\FoodAlchemist\Models\FoodAlchemistSpeisekartePosition::whereKey($pos[0])->update(['position' => 99]);
    $pub();
    expect($lies())->toBe(array_reverse($vorher));
});

it('Fehler 1: Zuordnung im Speiseplan-Raster und über mehrere Kapitel mit demselben Format', function () {
    $plan = fn (array $zellen) => ['grid' => ['lines' => [['name' => 'Menü 1', 'cells' => ['2026-12-24' => $zellen]]]]];
    $bau = function (array $body) {
        [$inhalt, $k] = PreisKennungen::trenne($body);

        return ['content' => $inhalt, 'preis_kennungen' => $k];
    };
    $alt = $bau($plan([['label' => 'Suppe', 'price' => '3,00 €', '_ref' => 'e1:r5'], ['label' => 'Suppe', 'price' => '4,00 €', '_ref' => 'e2:r6']]));
    $neu = $bau($plan([['label' => 'Suppe', 'price' => '4,50 €', '_ref' => 'e2:r6'], ['label' => 'Suppe', 'price' => '3,50 €', '_ref' => 'e1:r5']]));
    $pfade = fn (array $s) => array_keys($this->pres->preisPfade($s));
    expect(PreisKennungen::zuordnung($alt, $neu, $pfade($alt), $pfade($neu)))
        ->toBe(['g0.2026-12-24.0' => 'g0.2026-12-24.1', 'g0.2026-12-24.1' => 'g0.2026-12-24.0']);

    $kap = fn (string $anker, float $p) => ['anker' => $anker, 'title' => 'X', 'blocks' => [['kind' => 'concept_ref', 'label' => 'E', 'price' => ['pp' => $p], 'items' => [], '_ref' => 'f1:c2']]];
    $alt = $bau(['sections' => [$kap('k1', 1.0), $kap('k2', 2.0)]]);
    $neu = $bau(['sections' => [$kap('k2', 2.0), $kap('k1', 1.0)]]);
    expect(PreisKennungen::zuordnung($alt, $neu, $pfade($alt), $pfade($neu)))->toBe(['s0.b0.pp' => 's1.b0.pp', 's1.b0.pp' => 's0.b0.pp']);
});

// ── Fehler 2, 3, 5 und Wunsch B5 ──

it('Fehler 2: Einblendung ohne Mindestanteil, ohne JavaScript bleibt alles sichtbar', function () {
    $res = ($this->publish)();
    $html = $this->get($this->pres->resolveByToken('foodbook', $res['token']) ? parse_url($res['url'], PHP_URL_PATH) : '/')->assertOk()->getContent();
    expect($html)->toContain("rootMargin: '0px 0px -8% 0px', threshold: 0 }")->not->toContain('threshold: 0.06')
        ->toContain('.pt-js .pt-reveal { opacity: 0')
        ->toContain("document.documentElement.classList.add('pt-js')")
        ->and(preg_match('/^\s*\.pt-reveal \{ opacity: 0/m', $html))->toBe(0);
});

it('Fehler 3: Bereiche 1–1 und 4–99, Kapitel 2 und 3 samt Unterkapiteln fehlen in Seitenmenü und Kapitelknopf', function () {
    $ids = [1 => $this->kap->id];
    foreach ([2, 3, 4, 5] as $nr) {
        $ids[$nr] = $this->makeChapter($this->fb, ['title' => "Kapitel {$nr}", 'position' => $nr])->id;
    }
    $unter = $this->makeChapter($this->fb, ['title' => 'Unter 2', 'position' => 9, 'parent_id' => $ids[2]])->id;
    $snap = $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => 'editorial', 'price_display' => true]);
    $bereich = fn (int $von, int $bis) => ['block_type' => 'chapter_loop', 'style' => ['kapitel_auswahl' => 'bereich', 'kapitel_von' => $von, 'kapitel_bis' => $bis]];
    $snap['resolved_design']['layout'] = [$bereich(1, 1), $bereich(4, 99)];
    foreach (['sidebar', 'anchor'] as $nav) {
        $snap['resolved_design']['tokens']['nav'] = $nav;
        preg_match_all('/data-pt-navlink="k(\d+)"/', view('foodalchemist::presentation.show', ['snapshot' => $snap])->render(), $m);
        expect(array_map('intval', $m[1]))->toBe([$ids[1], $ids[4], $ids[5]])->not->toContain($unter);
    }

    // bereits veröffentlichte Links (Schema 1) behalten ihr Menü
    $snap['schema_version'] = 1;
    expect(view('foodalchemist::presentation.show', ['snapshot' => $snap])->render())->toContain('data-pt-navlink="k' . $ids[2] . '"');
});

it('Wunsch B5: betonter Preis nur für Konzepte, das Einzelgericht bleibt eine Zeile', function () {
    $g = $this->makeRecipe($this->rootTeam, 'Suppe', ['is_sales_recipe' => true]);
    $this->makeStandardDarreichung($g, 12.0);
    $this->makeFoodbookBlock($this->kap, ['type' => 'recipe_ref', 'recipe_id' => $g->id, 'position' => 3]);
    $snap = $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => 'editorial', 'price_display' => true]);
    $snap['resolved_design']['layout'] = [['block_type' => 'chapter_loop', 'style' => ['konzept_preis' => 'betont']]];
    $html = fn (int $schema) => view('foodalchemist::presentation.show', ['snapshot' => ['schema_version' => $schema] + $snap])->render();
    expect(substr_count($html(1), 'data-pt-konzept-preis') - substr_count($html(2), 'data-pt-konzept-preis'))->toBe(1);
});

// ── Fehler 4 ──

it('Fehler 4: eigener Preis am Einzelgericht wird abgelehnt, GET zeigt denselben Preis wie die Ausgabe', function () {
    $g = $this->makeRecipe($this->rootTeam, 'Suppe', ['is_sales_recipe' => true]);
    $this->makeStandardDarreichung($g, 12.0);
    $reg = app(ToolRegistry::class);
    $ktx = new ToolContext($this->user, $this->rootTeam);
    $post = fn (array $a) => $reg->get('foodalchemist.foodbook_blocks.POST')->execute(['chapter_id' => $this->kap->id, 'type' => 'recipe_ref', 'recipe_id' => $g->id] + $a, $ktx);

    $nein = $post(['price_value' => 8.5]);
    expect($nein->success)->toBeFalse()->and($nein->error)->toContain('Standard-Darreichung');

    $ok = $post(['wording' => 'Suppe des Tages', 'customer_text' => 'mit frischem Brot']);
    expect($ok->success)->toBeTrue();
    $id = $ok->data['block']['id'];
    expect($reg->get('foodalchemist.foodbook_blocks.PUT')->execute(['block_id' => $id, 'felder' => ['price_value' => 3]], $ktx)->success)->toBeFalse();

    FoodAlchemistFoodbookBlock::whereKey($id)->update(['price_value' => 8.5]);   // Altbestand
    expect($reg->get('foodalchemist.foodbook_blocks.PUT')->execute(['block_id' => $id, 'felder' => ['price_value' => 8.5, 'customer_text' => 'mit Brot']], $ktx)->success)->toBeTrue();

    $snap = $this->pres->buildSnapshot($this->rootTeam, $this->fb->fresh(), 'foodbook', ['design' => 'editorial', 'price_display' => true]);
    $aus = collect($snap['content']['sections'][0]['blocks'])->firstWhere('kind', 'recipe_ref');
    expect($aus['label'])->toBe('Suppe des Tages')->and($aus['subtitle'])->toBe('mit Brot');   // Text steht unter dem Namen
    $get = $reg->get('foodalchemist.foodbook.GET')->execute(['id' => $this->fb->id, 'foodbook_id' => $this->fb->id], $ktx);
    $zeile = collect($get->data['kapitel'][0]['blocks'] ?? $get->data['foodbook']['kapitel'][0]['blocks'])->firstWhere('id', $id);
    expect((float) $zeile['price_per_person'])->toBe((float) $aus['price']['pp'])->toBe(12.0);
});
