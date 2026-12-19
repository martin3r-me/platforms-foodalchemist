<?php

use Platform\FoodAlchemist\Enums\SignalTyp;
use Platform\FoodAlchemist\Models\FoodAlchemistSignal;
use Platform\FoodAlchemist\Services\Preis\KalkulationService;
use Platform\FoodAlchemist\Services\Pruefung\SignalDetektorService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Dominique 19.12.2026: „Marge unter Ziel“ vergleicht den Deckungsbeitrag (% vom VK) mit dem in DB umgerechneten
 * Aufschlag m / (1 + m) — wer zum VK-Vorschlag (HK2 × (1 + m)) verkauft, bekommt kein Signal.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->gericht = $this->makeRecipe($this->rootTeam, 'Schraubglas-Dessert SCHWELLE', ['is_sales_recipe' => true, 'ek_total_eur' => 10.0, 'ek_n_ingredients_total' => 1, 'ek_n_ingredients_priced' => 1]);
    $this->dar = $this->makeStandardDarreichung($this->gericht, 100.0);
    $this->hk = app(KalkulationService::class)->recipeHk($this->rootTeam, $this->gericht->fresh());
});

$signale = fn (int $teamId) => FoodAlchemistSignal::where('team_id', $teamId)->where('type', SignalTyp::MargeUnterZiel->value)->count();

it('VK zwischen Ziel-DB und Aufschlag (z. B. 18 % DB bei 20 % Aufschlag) erzeugt kein Signal', function () use ($signale) {
    $m = (float) $this->hk['marge_pct'];
    $vk = round($this->hk['hk2_pro_portion'] * (1 + $m / 100) * 1.02, 2);   // knapp über dem VK-Vorschlag
    $this->dar->forceFill(['sales_net' => $vk])->save();
    $db = app(KalkulationService::class)->recipeHk($this->rootTeam, $this->gericht->fresh())['db_pct'];
    expect($db)->not->toBeNull()->and($db)->toBeLessThan($m);   // früher hätte das angeschlagen

    app(SignalDetektorService::class)->margeUnterZiel($this->rootTeam);
    expect($signale($this->rootTeam->id))->toBe(0);
});

it('VK klar unter dem Vorschlag erzeugt das Signal mit Ziel-DB und Aufschlag im Titel', function () use ($signale) {
    $m = (float) $this->hk['marge_pct'];
    $this->dar->forceFill(['sales_net' => round($this->hk['hk2_pro_portion'] * 1.05, 2)])->save();

    $n = app(SignalDetektorService::class)->margeUnterZiel($this->rootTeam);
    $hk = app(KalkulationService::class)->recipeHk($this->rootTeam, $this->gericht->fresh());
    expect($n)->toBe(1, json_encode(['db' => $hk['db_pct'], 'vk' => $hk['sales_net'], 'hk2' => $hk['hk2_pro_portion'], 'm' => $m, 'alle' => FoodAlchemistSignal::count()]));
    $s = FoodAlchemistSignal::where('team_id', $this->rootTeam->id)->where('type', SignalTyp::MargeUnterZiel->value)->first();
    $ziel = number_format(round($m / (100 + $m) * 100, 1), 1, ',', '.');
    expect($signale($this->rootTeam->id))->toBe(1)->and($s->title)->toContain('Ziel ' . $ziel . ' %')->and($s->title)->toContain('Aufschlag');
});
