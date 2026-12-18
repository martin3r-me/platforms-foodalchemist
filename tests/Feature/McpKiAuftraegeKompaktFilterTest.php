<?php

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Coding-Übergabe 18.12.2026, B3/B4: ki_auftraege.GET filtert serverseitig nach features, auftrag_ids, lauf und ziel, lehnt
 * unbekannte Parameter ab (statt sie still zu ignorieren) und liefert mit compact=true gleiche Prompt-Teile nur einmal.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->kontext = new ToolContext($this->user, $this->rootTeam);
    $this->get = fn (array $a) => app(ToolRegistry::class)->get('foodalchemist.ki_auftraege.GET')->execute($a, $this->kontext);

    $this->kanon = str_repeat('Wissens-Kanon Sensorik. ', 60);   // ~1.400 Zeichen, bei allen Aufträgen gleich
    $this->auftrag = function (string $uuid, string $feature, ?string $lauf, ?int $rezept, string $frage) {
        DB::table('foodalchemist_ki_auftraege')->insert([
            'uuid' => $uuid, 'team_id' => $this->rootTeam->id, 'feature' => $feature, 'messages_hash' => $uuid,
            'messages' => json_encode([['role' => 'system', 'content' => $this->kanon], ['role' => 'user', 'content' => $frage]]),
            'lauf_key' => $lauf, 'target_table' => $rezept ? 'foodalchemist_recipes' : null, 'target_id' => $rezept,
            'status' => 'offen', 'laeuft_ab_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    };
    ($this->auftrag)('a1', 'recipe.sensorik', 'recipe-enrich:1:10', 10, 'Rezept 10');
    ($this->auftrag)('a2', 'recipe.sensorik', 'recipe-enrich:1:11', 11, 'Rezept 11');
    ($this->auftrag)('a3', 'recipe.description', 'recipe-enrich:1:10', 10, 'Rezept 10 Text');
    ($this->auftrag)('b1', 'gp.anker', 'gp-anker:1:500', null, 'GP 500');   // fremder Lauf
    $this->ids = fn ($r) => array_column($r->data['auftraege'], 'auftrag_id');
});

it('B4: unbekannter Parameter wird abgelehnt statt still ignoriert', function () {
    $r = ($this->get)(['lauff' => 'recipe-enrich:1:']);

    expect($r->success)->toBeFalse()->and($r->errorCode)->toBe('VALIDATION_ERROR')->and($r->error)->toContain('lauff');
});

it('B4: lauf filtert nach Präfix des Lauf-Schlüssels — keine fremden Aufträge', function () {
    $r = ($this->get)(['lauf' => 'recipe-enrich:1:', 'nur_kopf' => true]);

    expect(($this->ids)($r))->toBe(['a1', 'a2', 'a3'])->and($r->data['offen_gesamt'])->toBe(3);
});

it('B4: ziel_recipe_ids, features und auftrag_ids filtern und lassen sich kombinieren', function () {
    expect(($this->ids)(($this->get)(['ziel_recipe_ids' => [10], 'nur_kopf' => true])))->toBe(['a1', 'a3'])
        ->and(($this->ids)(($this->get)(['features' => ['recipe.sensorik'], 'nur_kopf' => true])))->toBe(['a1', 'a2'])
        ->and(($this->ids)(($this->get)(['auftrag_ids' => ['a2', 'b1'], 'nur_kopf' => true])))->toBe(['a2', 'b1'])
        ->and(($this->ids)(($this->get)(['features' => ['recipe.sensorik'], 'ziel_recipe_ids' => [11], 'nur_kopf' => true])))->toBe(['a2']);
});

it('B4: ziel ohne tabelle ist ein Fehler', function () {
    $r = ($this->get)(['ziel' => ['ids' => [10]]]);

    expect($r->success)->toBeFalse()->and($r->errorCode)->toBe('VALIDATION_ERROR');
});

it('B3: compact liefert den gemeinsamen Kanon einmal als Vorlage, kurze Teile bleiben am Auftrag', function () {
    $voll = ($this->get)(['lauf' => 'recipe-enrich:1:']);
    $kompakt = ($this->get)(['lauf' => 'recipe-enrich:1:', 'compact' => true]);

    $vorlagen = $kompakt->data['vorlagen'];
    $erste = $kompakt->data['auftraege'][0]['messages'];

    expect($kompakt->success)->toBeTrue()
        ->and($vorlagen)->toHaveCount(1)
        ->and(array_values($vorlagen)[0]['content'])->toBe($this->kanon)
        ->and($erste[0])->toBe(['nr' => 1, 'role' => 'system', 'vorlage' => array_key_first($vorlagen)])
        ->and($erste[1])->toBe(['nr' => 2, 'role' => 'user', 'content' => 'Rezept 10'])
        ->and(mb_strlen(json_encode($kompakt->data)))->toBeLessThan(mb_strlen(json_encode($voll->data)) - 1.5 * mb_strlen($this->kanon));   // drei Aufträge: Kanon einmal statt dreimal (abzüglich Verweise und Hinweis)
});

it('B3: compact ist verlustfrei — Vorlagen wieder eingesetzt ergeben die vollen messages', function () {
    $voll = ($this->get)(['lauf' => 'recipe-enrich:1:']);
    $kompakt = ($this->get)(['lauf' => 'recipe-enrich:1:', 'compact' => true]);

    $zurueck = array_map(fn ($a) => array_map(
        fn ($m) => ['role' => $m['role'], 'content' => isset($m['vorlage']) ? $kompakt->data['vorlagen'][$m['vorlage']]['content'] : $m['content']],
        $a['messages']), $kompakt->data['auftraege']);

    expect($zurueck)->toBe(array_column($voll->data['auftraege'], 'messages'));
});

it('ohne neue Parameter bleibt die Antwort wie bisher (alle offenen, volle messages, keine vorlagen)', function () {
    $r = ($this->get)([]);

    expect($r->success)->toBeTrue()
        ->and(($this->ids)($r))->toBe(['a1', 'a2', 'a3', 'b1'])
        ->and($r->data)->not->toHaveKey('vorlagen')
        ->and($r->data['auftraege'][0]['messages'][0]['content'])->toBe($this->kanon);
});

it('B3: Auswahllisten im Kontext (Kategorien) kommen je Paket nur einmal, rezeptbezogene Werte bleiben am Auftrag', function () {
    $kategorien = [];
    for ($i = 1; $i <= 120; $i++) {
        $kategorien[$i] = "Kategorie Nummer {$i}";
    }
    $anweisung = str_repeat('Wähle die passende Kategorie aus der Liste. ', 8);
    foreach (['k1' => 'Creme: Meerrettich-Schmand', 'k2' => 'Jus: Kalb'] as $uuid => $name) {
        DB::table('foodalchemist_ki_auftraege')->insert([
            'uuid' => $uuid, 'team_id' => $this->rootTeam->id, 'feature' => 'recipe.category', 'messages_hash' => $uuid,
            'messages' => json_encode([['role' => 'system', 'content' => $this->kanon],
                ['role' => 'user', 'content' => $anweisung."\n\nKontext:\n".json_encode(['name' => $name, 'category_id' => null, 'kategorien' => $kategorien], JSON_UNESCAPED_UNICODE)]]),
            'lauf_key' => 'recipe-enrich:1:k', 'status' => 'offen', 'laeuft_ab_at' => now()->addHour(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    $voll = ($this->get)(['features' => ['recipe.category']]);
    $kompakt = ($this->get)(['features' => ['recipe.category'], 'compact' => true]);
    $v = $kompakt->data['vorlagen'];
    $listen = array_filter($v, fn ($x) => ($x['role'] ?? '') === 'kontext');

    expect($listen)->toHaveCount(1)
        ->and(array_values($listen)[0]['schluessel'])->toBe('kategorien')
        ->and($v)->toHaveCount(3)                                                   // Kanon, Anweisung, Liste — je einmal
        ->and($kompakt->data['auftraege'][0]['messages'][1]['kontext']['name'])->toBe('Creme: Meerrettich-Schmand')
        ->and($kompakt->data['auftraege'][1]['messages'][1]['kontext']['name'])->toBe('Jus: Kalb')
        ->and($kompakt->data['auftraege'][1]['messages'][1]['kontext']['kategorien'])->toBe('@vorlage:'.array_key_first($listen))
        ->and(mb_strlen(json_encode($kompakt->data)))->toBeLessThan(mb_strlen(json_encode($voll->data)) * 0.6);

    // inhaltlich verlustfrei: Anweisung + Kontext mit eingesetzter Liste = Original
    foreach ($kompakt->data['auftraege'] as $n => $a) {
        $m = $a['messages'][1];
        $kontext = array_map(fn ($w) => is_string($w) && str_starts_with($w, '@vorlage:') ? json_decode($v[substr($w, 9)]['content'], true) : $w, $m['kontext']);
        $original = $voll->data['auftraege'][$n]['messages'][1]['content'];
        [$kopf, $json] = explode("\n\nKontext:\n", $original, 2);
        expect($v[$m['vorlage']]['content'])->toBe($kopf)->and($kontext)->toBe(json_decode($json, true));
    }
});

it('Nachtest #1041: ziel_recipe_ids findet auch Aufträge, die unter Schritte/Equipment/Eignung geführt werden', function () {
    ($this->auftrag)('s1', 'recipe.steps', 'recipe-enrich:1:10', 10, 'Schritte 10');
    ($this->auftrag)('e1', 'recipe.equipment', 'recipe-enrich:1:10', 10, 'Equipment 10');
    ($this->auftrag)('x1', 'recipe.steps', 'recipe-enrich:1:11', 11, 'Schritte 11');
    \Illuminate\Support\Facades\DB::table('foodalchemist_ki_auftraege')->where('uuid', 's1')->update(['target_table' => 'foodalchemist_recipe_steps']);
    \Illuminate\Support\Facades\DB::table('foodalchemist_ki_auftraege')->where('uuid', 'e1')->update(['target_table' => 'foodalchemist_recipe_equipment']);
    \Illuminate\Support\Facades\DB::table('foodalchemist_ki_auftraege')->where('uuid', 'x1')->update(['target_table' => 'foodalchemist_recipe_steps']);

    expect(($this->ids)(($this->get)(['ziel_recipe_ids' => [10], 'nur_kopf' => true])))->toBe(['a1', 'a3', 's1', 'e1'])
        ->and(($this->ids)(($this->get)(['ziel' => ['tabelle' => 'foodalchemist_recipes', 'ids' => [10]], 'nur_kopf' => true])))->toBe(['a1', 'a3']);
});
