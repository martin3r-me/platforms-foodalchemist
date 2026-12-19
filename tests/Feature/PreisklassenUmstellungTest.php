<?php

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass;
use Platform\FoodAlchemist\Services\Rezept\RecipeOneShotService;
use Platform\FoodAlchemist\Services\TeamSettingsService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Preisklassen neu (Auftrag Dominique 19.12.2026): Margen-Stufe plus Service inkludiert. Alte Klassen umhängen, MwSt. bleibt je Darreichung gleich,
 * alte Klassen weg (soft). Ohne gesetzte Klasse gilt der Team-Standard: keine REIFE-Lücke, Cockpit nennt Klasse und Quelle.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    $t = $this->rootTeam->id;
    $this->alc = FoodAlchemistMarkupClass::create(['team_id' => $t, 'code' => 'ALC', 'label' => 'A la Carte', 'class_factor_pct' => 200, 'vat_profile_key' => 'regulaer']);
    $this->buf = FoodAlchemistMarkupClass::create(['team_id' => $t, 'code' => 'BUF', 'label' => 'Buffet', 'class_factor_pct' => 150, 'vat_profile_key' => 'regulaer']);
    $this->taw = FoodAlchemistMarkupClass::create(['team_id' => $t, 'code' => 'TAW', 'label' => 'Take-away', 'class_factor_pct' => 130, 'vat_profile_key' => 'ermaessigt']);
    $this->mav = FoodAlchemistMarkupClass::create(['team_id' => $t, 'code' => 'MAV', 'label' => 'Mitarbeiter', 'class_factor_pct' => 90]);

    $this->gericht = fn (string $name, ?FoodAlchemistMarkupClass $k) => tap($this->makeRecipe($this->rootTeam, $name, ['is_sales_recipe' => true]),
        fn ($r) => $this->makeStandardDarreichung($r, null, ['markup_class_id' => $k?->id]));
    $this->neu = [
        ['code' => 'KOS', 'label' => 'Kostendeckend', 'class_factor_pct' => 91, 'service_inkludiert' => false],
        ['code' => 'STD', 'label' => 'Standard', 'class_factor_pct' => 100, 'service_inkludiert' => false],
        ['code' => 'PRE', 'label' => 'Premium', 'class_factor_pct' => 115, 'service_inkludiert' => false],
        ['code' => 'RES', 'label' => 'Restaurant', 'class_factor_pct' => 100, 'service_inkludiert' => true],
    ];
    $this->mapping = ['MAV' => 'KOS', 'ALC' => 'RES', 'BUF' => 'STD', 'TAW' => 'STD'];
    $this->tool = fn (array $args) => app(ToolRegistry::class)->get('foodalchemist.preisklassen.UMSTELLEN')->execute($args, new ToolContext($this->user, $this->rootTeam));
});

it('Probelauf zählt je Mapping und ändert nichts', function () {
    ($this->gericht)('Mousse', $this->alc);
    ($this->gericht)('Lasagne', $this->buf);
    ($this->gericht)('Wrap', $this->taw);

    $r = ($this->tool)(['neu' => $this->neu, 'mapping' => $this->mapping]);
    expect($r->success)->toBeTrue('dry: '.($r->error ?? ''))
        ->and($r->data['angewendet'])->toBeFalse();
    $z = collect($r->data['mapping'])->keyBy('von');
    expect($z['ALC']['verweise']['foodalchemist_recipe_presentations.markup_class_id'])->toBe(1)
        ->and($z['TAW']['mwst_festgeschrieben'])->toBe(1)   // ermäßigt → Standard (regulär): Profil wird festgeschrieben
        ->and(FoodAlchemistMarkupClass::where('code', 'STD')->exists())->toBeFalse();
});

it('Anwenden: neue Klassen, umgehängt, MwSt. je Darreichung unverändert, alte Klassen weg', function () {
    $mousse = ($this->gericht)('Mousse', $this->alc);
    $wrap = ($this->gericht)('Wrap', $this->taw);
    app(TeamSettingsService::class)->update($this->rootTeam, ['default_markup_class_id' => $this->buf->id]);

    $r = ($this->tool)(['neu' => $this->neu, 'mapping' => $this->mapping, 'anwenden' => true]);
    expect($r->success)->toBeTrue('apply: '.($r->error ?? ''));

    $std = FoodAlchemistMarkupClass::where('code', 'STD')->first();
    $res = FoodAlchemistMarkupClass::where('code', 'RES')->first();
    expect($std->service_inkludiert)->toBeFalse()->and($res->service_inkludiert)->toBeTrue()
        ->and((float) $std->class_factor_pct)->toBe(100.0)
        ->and($std->vat_profile_key)->toBe('regulaer');   // von Buffet (erste alte Klasse auf STD)

    $dWrap = DB::table('foodalchemist_recipe_presentations')->where('recipe_id', $wrap->id)->first();
    expect((int) $dWrap->markup_class_id)->toBe($std->id)->and($dWrap->vat_profile_key)->toBe('ermaessigt');
    expect((int) DB::table('foodalchemist_recipe_presentations')->where('recipe_id', $mousse->id)->value('markup_class_id'))->toBe($res->id);
    expect(app(TeamSettingsService::class)->defaultMarkupClassId($this->rootTeam))->toBe($std->id);

    expect(FoodAlchemistMarkupClass::whereIn('code', ['ALC', 'BUF', 'TAW', 'MAV'])->count())->toBe(0)
        ->and(FoodAlchemistMarkupClass::withTrashed()->whereIn('code', ['ALC', 'BUF', 'TAW', 'MAV'])->count())->toBe(4);
});

it('Gericht ohne Klasse: Team-Standard, Quelle team, keine REIFE-Lücke; Cockpit nennt Klasse und Quelle', function () {
    $std = FoodAlchemistMarkupClass::create(['team_id' => $this->rootTeam->id, 'code' => 'STD', 'label' => 'Standard', 'class_factor_pct' => 100]);
    app(TeamSettingsService::class)->update($this->rootTeam, ['default_markup_class_id' => $std->id]);
    $g = ($this->gericht)('Salat', null);

    $vb = app(RecipeOneShotService::class)->vkVorbedingungen($this->rootTeam, $g->fresh());
    expect($vb['aufschlagsklasse_quelle'])->toBe('team');
    $codes = collect(app(\Platform\FoodAlchemist\Services\Reife\RecipeReifeAdapter::class)->messe($this->rootTeam, $g->id)['luecken'])->pluck('code');
    expect($codes)->not->toContain('aufschlagsklasse');

    $cockpit = app(\Platform\FoodAlchemist\Services\Rezept\SalesRecipeService::class)->cockpit($g->fresh(), $this->rootTeam);
    $pk = $cockpit['vk']['preisklasse'] ?? data_get($cockpit, 'preisklasse');
    expect($pk)->not->toBeNull()->and($pk['code'])->toBe('STD')->and($pk['quelle'])->toBe('team')->and($pk['class_factor_pct'])->toBe(100.0);

    // am Gericht gesetzt gewinnt
    $pre = FoodAlchemistMarkupClass::create(['team_id' => $this->rootTeam->id, 'code' => 'PRE', 'label' => 'Premium', 'class_factor_pct' => 115]);
    DB::table('foodalchemist_recipe_presentations')->where('recipe_id', $g->id)->update(['markup_class_id' => $pre->id]);
    $pk2 = data_get(app(\Platform\FoodAlchemist\Services\Rezept\SalesRecipeService::class)->cockpit($g->fresh(), $this->rootTeam), 'vk.preisklasse');
    expect($pk2['code'])->toBe('PRE')->and($pk2['quelle'])->toBe('gericht');
});
