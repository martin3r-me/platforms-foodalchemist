<?php

use Livewire\Livewire;
use Platform\FoodAlchemist\Livewire\Concepter\Editor;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichungDelta;
use Platform\FoodAlchemist\Models\FoodAlchemistServierform;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabEinheit;
use Platform\FoodAlchemist\Services\Concepter\ConceptService;
use Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * 04.12.2026 (Dominique): Darreichung an einer Konzept-Position wechseln (Live-Station → Buffet)
 * änderte die aufgeklappten Zutaten nicht — dort standen immer die Rohmengen des Rezepts.
 * Jetzt: Gramm je Portion der gewählten Darreichung (eigene Mengen, Weglassen). Und der
 * Konzept-Cache rechnet nach dem Wechsel neu (wie bei Menge/Einheit).
 *
 * Gericht = 100 g Creme + 20 g Kompott (Ansatz 120 g). Standard „Live" 120 g, „Buffet" mit
 * eigenen Mengen 150 g Creme / 30 g Kompott, „Ohne Kompott" lässt das Kompott weg.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->actingAs($this->makeUser($this->rootTeam));
    $this->concepts = app(ConceptService::class);
    $g = FoodAlchemistVocabEinheit::create(['team_id' => $this->rootTeam->id, 'slug' => 'g', 'display_de' => 'Gramm', 'dimension' => 'mass', 'default_in_g' => 1]);

    $creme = $this->makeGp($this->rootTeam, 'Creme');
    $kompott = $this->makeGp($this->rootTeam, 'Kompott');
    $this->gericht = FoodAlchemistRecipe::create([
        'team_id' => $this->rootTeam->id, 'recipe_key' => 'creme', 'name' => 'Nougat-Creme',
        'status' => 'approved', 'is_sales_recipe' => true,
    ]);
    $this->cremeZeile = $this->gericht->ingredients()->create(['team_id' => $this->rootTeam->id, 'position' => 0, 'gp_id' => $creme->id, 'raw_text' => 'Creme', 'quantity' => 100, 'unit_vocab_id' => $g->id, 'match_method' => 'manual', 'trimming_loss_pct' => 0, 'cooking_loss_pct' => 0]);
    $this->kompottZeile = $this->gericht->ingredients()->create(['team_id' => $this->rootTeam->id, 'position' => 1, 'gp_id' => $kompott->id, 'raw_text' => 'Kompott', 'quantity' => 20, 'unit_vocab_id' => $g->id, 'match_method' => 'manual', 'trimming_loss_pct' => 0, 'cooking_loss_pct' => 0]);
    app(RecipeRecomputeService::class)->recomputePipeline($this->gericht->id);

    $form = fn (string $code) => FoodAlchemistServierform::create(['team_id' => $this->rootTeam->id, 'code' => $code, 'label' => ucfirst($code)]);
    $this->live = FoodAlchemistRecipeDarreichung::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $this->gericht->id, 'serving_form_id' => $form('live')->id, 'is_standard' => true, 'quantity_per_unit_g' => 120, 'unit_count' => 1, 'price_mode' => 'auto']);
    $this->buffet = FoodAlchemistRecipeDarreichung::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $this->gericht->id, 'serving_form_id' => $form('buffet')->id, 'is_standard' => false, 'quantity_per_unit_g' => 180, 'unit_count' => 1, 'price_mode' => 'auto']);
    FoodAlchemistRecipeDarreichungDelta::create(['team_id' => $this->rootTeam->id, 'presentation_id' => $this->buffet->id, 'recipe_ingredient_id' => $this->cremeZeile->id, 'quantity_override_g' => 150, 'omitted' => false]);
    FoodAlchemistRecipeDarreichungDelta::create(['team_id' => $this->rootTeam->id, 'presentation_id' => $this->buffet->id, 'recipe_ingredient_id' => $this->kompottZeile->id, 'quantity_override_g' => 30, 'omitted' => false]);
    $this->ohne = FoodAlchemistRecipeDarreichung::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $this->gericht->id, 'serving_form_id' => $form('ohne')->id, 'is_standard' => false, 'quantity_per_unit_g' => 100, 'unit_count' => 1, 'price_mode' => 'auto']);
    FoodAlchemistRecipeDarreichungDelta::create(['team_id' => $this->rootTeam->id, 'presentation_id' => $this->ohne->id, 'recipe_ingredient_id' => $this->kompottZeile->id, 'omitted' => true]);

    $this->konzept = $this->concepts->create($this->rootTeam, ['name' => 'Dessert-Konzept']);
    $slot = $this->concepts->addSlot($this->rootTeam, $this->konzept->id, ['role' => 'Dessert']);
    $this->slot = $this->concepts->fillSlot($this->rootTeam, $slot->id, ['recipe_id' => $this->gericht->id]);

    $this->zutaten = fn () => collect(
        Livewire::test(Editor::class)->call('oeffnen', 'concepts', $this->konzept->id)
            ->call('zutatenToggle', $this->slot->id)->viewData('slotZutaten')
    )->pluck('menge', 'name')->all();
});

it('zeigt ohne gewählte Darreichung die Mengen der Standard-Darreichung je Portion', function () {
    expect(($this->zutaten)())->toBe(['Creme' => '100 g', 'Kompott' => '20 g']);
});

it('zeigt nach Wechsel auf Buffet die eigenen Mengen dieser Darreichung', function () {
    $this->concepts->setSlotDarreichung($this->rootTeam, $this->slot->id, $this->buffet->id);

    expect(($this->zutaten)())->toBe(['Creme' => '150 g', 'Kompott' => '30 g']);
});

it('markiert weggelassene Komponenten der Darreichung', function () {
    $this->concepts->setSlotDarreichung($this->rootTeam, $this->slot->id, $this->ohne->id);

    expect(($this->zutaten)())->toMatchArray(['Kompott' => 'weggelassen']);
});

it('rechnet den Konzept-Cache nach dem Darreichungswechsel neu', function () {
    $this->buffet->update(['ek_portion' => 1.50]);
    $this->live->update(['ek_portion' => 0.80]);
    $this->concepts->setSlotDarreichung($this->rootTeam, $this->slot->id, $this->live->id);
    $vorher = $this->konzept->refresh()->ek_per_person_cache;

    $this->concepts->setSlotDarreichung($this->rootTeam, $this->slot->id, $this->buffet->id);

    expect((float) $this->konzept->refresh()->ek_per_person_cache)->toBeGreaterThan((float) $vorher);
});

/**
 * 04.12.2026 (Dominique): Menge „0,33" mit deutschem Komma ergab „Menge muss größer als 0 sein" ((float) "0,33" = 0),
 * und die Meldung blieb nach der korrigierten Eingabe stehen.
 */
it('speichert eine Menge mit deutschem Komma und räumt eine alte Meldung ab', function () {
    $feld = "slotForm.{$this->slot->id}.unit_vocab_id";
    $lw = Livewire::test(Editor::class)->call('oeffnen', 'concepts', $this->konzept->id)
        ->set("slotForm.{$this->slot->id}.quantity", '0')->call('mengeSpeichern', $this->slot->id)
        ->assertHasErrors($feld);

    $lw->set("slotForm.{$this->slot->id}.quantity", '0,33')->call('mengeSpeichern', $this->slot->id)
        ->assertHasNoErrors($feld)->assertDontSee('Menge muss größer als 0 sein.');

    expect((float) $this->slot->fresh()->quantity)->toBe(0.33);
});

it('meldet Text statt Zahl als „keine Zahl", nicht als „größer als 0"', function () {
    Livewire::test(Editor::class)->call('oeffnen', 'concepts', $this->konzept->id)
        ->set("slotForm.{$this->slot->id}.quantity", 'abc')->call('mengeSpeichern', $this->slot->id)
        ->assertHasErrors("slotForm.{$this->slot->id}.unit_vocab_id")->assertSee('Menge muss eine Zahl sein.');
});
