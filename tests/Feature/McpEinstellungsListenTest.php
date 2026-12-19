<?php

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Services\Einstellungen\EinstellungsListenService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Einstellungen per MCP (Dominique 17.12.2026): einfache Einstellungslisten über einen Zugang pflegen —
 * GET/POST/PUT/TOGGLE, kein Delete, dieselben Regeln wie die Einstellungsseite.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    config(['foodalchemist.master_team_id' => $this->rootTeam->id]);
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $this->registry = app(ToolRegistry::class);
    $this->kontext = new ToolContext($this->user, $this->rootTeam);
    $this->kindKontext = new ToolContext($this->makeUser($this->childA), $this->childA);
    $this->run = fn (string $verb, array $a, ?ToolContext $k = null) => $this->registry->get("foodalchemist.einstellungs_listen.{$verb}")->execute($a, $k ?? $this->kontext);
});

it('registriert GET/POST/PUT/TOGGLE mit type=object und ohne DELETE', function () {
    foreach (['GET', 'POST', 'PUT', 'TOGGLE'] as $verb) {
        $tool = $this->registry->get("foodalchemist.einstellungs_listen.{$verb}");
        expect($tool)->not->toBeNull($verb)
            ->and($tool->getSchema()['type'])->toBe('object');
    }
    expect($this->registry->get('foodalchemist.einstellungs_listen.DELETE'))->toBeNull();
});

it('GET ohne liste nennt alle Listen, unbekannte Liste ist ein Fehler', function () {
    $r = ($this->run)('GET', []);
    expect($r->success)->toBeTrue()
        ->and(array_column($r->data['listen'], 'liste'))->toBe(array_keys(EinstellungsListenService::LISTEN));

    $f = ($this->run)('GET', ['liste' => 'gibtsnicht']);
    expect($f->success)->toBeFalse()->and($f->error)->toContain('Unbekannte Liste');
});

it('Koch-Equipment: anlegen, Dublette abgelehnt, lesen, deaktivieren idempotent, Ändern gibt es nicht', function () {
    $post = ($this->run)('POST', ['liste' => 'equipment', 'felder' => ['name' => 'Pacojet', 'group_name' => 'Geräte']]);
    expect($post->success)->toBeTrue('post: '.($post->error ?? ''));
    $id = $post->data['id'];
    expect(DB::table('foodalchemist_vocab_kitchen_equipment')->find($id))
        ->team_id->toBe($this->rootTeam->id)
        ->slug->toBe('pacojet');

    $dup = ($this->run)('POST', ['liste' => 'equipment', 'felder' => ['name' => 'Pacojet']]);
    expect($dup->success)->toBeFalse()->and($dup->error)->toContain('existiert schon');

    $zeile = collect(($this->run)('GET', ['liste' => 'equipment'])->data['eintraege'])->firstWhere('id', $id);
    expect($zeile)->toMatchArray(['name' => 'Pacojet', 'gruppe' => 'Geräte', 'aktiv' => true, 'eigen' => true]);

    $aus = ($this->run)('TOGGLE', ['liste' => 'equipment', 'id' => $id, 'aktiv' => false]);
    expect($aus->data['geaendert'])->toBeTrue();
    expect(($this->run)('TOGGLE', ['liste' => 'equipment', 'id' => $id, 'aktiv' => false])->data['geaendert'])->toBeFalse();
    expect((bool) DB::table('foodalchemist_vocab_kitchen_equipment')->where('id', $id)->value('is_inactive'))->toBeTrue();

    $put = ($this->run)('PUT', ['liste' => 'equipment', 'id' => $id, 'felder' => ['name' => 'Pacojet 4']]);
    expect($put->success)->toBeFalse()->and($put->error)->toContain('Ändern gibt es dafür nicht');
});

it('Kind-Team darf geerbtes Equipment nicht schalten', function () {
    $id = ($this->run)('POST', ['liste' => 'equipment', 'felder' => ['name' => 'Räucherpistole']])->data['id'];

    $r = ($this->run)('TOGGLE', ['liste' => 'equipment', 'id' => $id, 'aktiv' => false], $this->kindKontext);
    expect($r->success)->toBeFalse()->and($r->errorCode)->toBe('ACCESS_DENIED');
    expect((bool) DB::table('foodalchemist_vocab_kitchen_equipment')->where('id', $id)->value('is_inactive'))->toBeFalse();
});

it('Schreibstil: anlegen und nur ein Feld ändern, der Rest bleibt', function () {
    $id = ($this->run)('POST', ['liste' => 'schreibstile', 'felder' => ['name' => 'Bistro locker', 'sprach_duktus' => 'kurz, frech']])->data['id'];
    $put = ($this->run)('PUT', ['liste' => 'schreibstile', 'id' => $id, 'felder' => ['beispiele_md' => 'Knusper trifft Sahne.']]);
    expect($put->success)->toBeTrue('put: '.($put->error ?? ''));
    expect(DB::table('foodalchemist_writing_styles')->find($id))
        ->name->toBe('Bistro locker')
        ->sprach_duktus->toBe('kurz, frech')
        ->beispiele_md->toBe('Knusper trifft Sahne.');
});

it('Preisklasse: anlegen, Faktor ändern, Bezeichnung bleibt', function () {
    $post = ($this->run)('POST', ['liste' => 'preisklassen', 'felder' => ['code' => 'pr', 'label' => 'Premium', 'class_factor_pct' => '130']]);
    expect($post->success)->toBeTrue('post: '.($post->error ?? ''));
    $id = $post->data['id'];

    $put = ($this->run)('PUT', ['liste' => 'preisklassen', 'id' => $id, 'felder' => ['class_factor_pct' => '135,5']]);
    expect($put->success)->toBeTrue('put: '.($put->error ?? ''));
    expect(DB::table('foodalchemist_markup_classes')->find($id))
        ->code->toBe('PR')
        ->label->toBe('Premium')
        ->and((float) DB::table('foodalchemist_markup_classes')->where('id', $id)->value('class_factor_pct'))->toBe(135.5);
});

it('Preisklassen lesbar: Faktor, Service inkludiert, MwSt.-Profil, Rundung, aktiv (19.12.2026)', function () {
    $id = ($this->run)('POST', ['liste' => 'preisklassen', 'felder' => ['code' => 'res', 'label' => 'Restaurant', 'class_factor_pct' => '100',
        'service_inkludiert' => true, 'vat_profile_key' => 'regulaer', 'rounding_decimals' => '1', 'rounding_mode' => 'up']])->data['id'];
    $std = ($this->run)('POST', ['liste' => 'preisklassen', 'felder' => ['code' => 'std', 'label' => 'Standard', 'class_factor_pct' => '100']])->data['id'];

    $zeilen = collect(($this->run)('GET', ['liste' => 'preisklassen'])->data['eintraege']);
    $res = $zeilen->firstWhere('id', $id);
    $s = $zeilen->firstWhere('id', $std);
    expect($res)->toMatchArray(['code' => 'RES', 'class_factor_pct' => 100.0, 'service_inkludiert' => true, 'vat_profile_key' => 'regulaer',
        'rounding_decimals' => 1, 'aktiv' => true])
        ->and($s)->toHaveKeys(['vat_profile_key', 'rounding_decimals', 'rounding_mode'])
        ->and($s['service_inkludiert'])->toBeFalse()->and($s['vat_profile_key'])->toBeNull();

    // Faktor ändern lässt den Service-Schalter stehen; ausdrücklich umschalten geht
    ($this->run)('PUT', ['liste' => 'preisklassen', 'id' => $id, 'felder' => ['class_factor_pct' => '110']]);
    expect((bool) DB::table('foodalchemist_markup_classes')->where('id', $id)->value('service_inkludiert'))->toBeTrue();
    ($this->run)('PUT', ['liste' => 'preisklassen', 'id' => $id, 'felder' => ['service_inkludiert' => false]]);
    expect((bool) DB::table('foodalchemist_markup_classes')->where('id', $id)->value('service_inkludiert'))->toBeFalse();
});

it('Küchenrolle: Stundensatz ändern; Konzept-Merkmal und Wissens-Kategorie anlegen', function () {
    $id = ($this->run)('POST', ['liste' => 'kuechenrollen', 'felder' => ['name' => 'Patissier', 'satz' => '38']])->data['id'];
    expect(($this->run)('PUT', ['liste' => 'kuechenrollen', 'id' => $id, 'felder' => ['satz' => '42,50']])->success)->toBeTrue();
    expect((float) DB::table('foodalchemist_kitchen_roles')->where('id', $id)->value('stundensatz_eur'))->toBe(42.5);

    $saison = ($this->run)('POST', ['liste' => 'saisons', 'felder' => ['name' => 'Spargelzeit']]);
    expect($saison->success)->toBeTrue('saison: '.($saison->error ?? ''))->and($saison->data['id'])->toBeInt();

    $wk = ($this->run)('POST', ['liste' => 'wissenskategorien', 'felder' => ['label' => 'Fermentation']]);
    expect($wk->success)->toBeTrue('wk: '.($wk->error ?? ''))->and($wk->data['id'])->toBeGreaterThan(0);
    expect(($this->run)('TOGGLE', ['liste' => 'wissenskategorien', 'id' => $wk->data['id'], 'aktiv' => false])->data['geaendert'])->toBeTrue();
    expect((bool) DB::table('foodalchemist_knowledge_categories')->where('id', $wk->data['id'])->value('active'))->toBeFalse();
});
