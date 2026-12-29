<?php

use Illuminate\Support\Facades\Storage;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Services\ImageGenerationService;
use Platform\Core\Tools\ToolRegistry;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep;
use Platform\FoodAlchemist\Services\Rezept\RecipeImageService;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Bilder per MCP ohne Plattform-KI (Dominique 29.12.2026): bilder.VORLAGE liefert Prompt + Upload-Aufruf, das Bild kommt vom
 * Client. Geprüft wird der ganze Weg je Ziel: Der genannte Upload-Aufruf funktioniert genau so, wie die Vorlage ihn nennt.
 */
function bvtPng(): string
{
    $bild = imagecreatetruecolor(16, 9);
    ob_start();
    imagepng($bild);

    return base64_encode((string) ob_get_clean());
}

beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->user = $this->makeUser($this->rootTeam);
    $this->actingAs($this->user);
    Storage::fake('public');
    $this->mock(ImageGenerationService::class, fn ($m) => $m->shouldNotReceive('generateAndStore'));   // nie die Plattform-KI

    $this->dish = $this->makeRecipe($this->rootTeam, 'Lachs mit Fenchel', ['is_sales_recipe' => true]);
    $this->concept = $this->makeConcept($this->rootTeam, 'Intern K1', ['kind' => 'concept', 'consumer_name' => 'Nordischer Abend', 'note' => 'GEHEIM-Notiz']);
    $this->makeConceptSlot($this->concept, ['recipe_id' => $this->dish->id, 'wording' => 'Lachs', 'position' => 1]);
    $this->fb = $this->makeFoodbook($this->rootTeam, 'Katalog', ['description' => 'GEHEIM-Beschreibung', 'note' => 'GEHEIM-Notiz']);
    $this->kap = $this->makeChapter($this->fb, ['title' => 'Intern', 'consumer_title' => 'Aus dem Meer', 'position' => 1]);
    $this->makeFoodbookBlock($this->kap, ['type' => 'concept_ref', 'concept_id' => $this->concept->id, 'position' => 1]);

    $this->ruf = fn (string $tool, array $args) => app(ToolRegistry::class)->get($tool)->execute($args, new ToolContext($this->user, $this->rootTeam));
    $this->hochladen = function (array $upload) {
        $args = $upload['arguments'];
        $args['datei'] = ['base64' => bvtPng(), 'name' => 'bild.png'];

        return ($this->ruf)($upload['tool'], $args);
    };
});

it('Vorlage → Upload klappt für Gericht, Konzept, Konzeptgalerie, Foodbook-Cover, Kapitelbild und Kapitelgalerie', function (string $ziel, bool $galerie) {
    $args = match (true) {
        $ziel === 'gericht_foto' => ['ziel' => $ziel, 'id' => $this->dish->id],
        str_starts_with($ziel, 'konzept') => ['ziel' => $ziel, 'id' => $this->concept->id],
        $ziel === 'foodbook_cover' => ['ziel' => $ziel, 'id' => $this->fb->id],
        default => ['ziel' => $ziel, 'id' => $this->fb->id, 'kapitel_id' => $this->kap->id],
    };
    $vorlage = ($this->ruf)('foodalchemist.bilder.VORLAGE', $args);
    expect($vorlage->success)->toBeTrue()
        ->and($vorlage->data['prompt'])->toContain('Lachs mit Fenchel')->not->toContain('GEHEIM')
        ->and($vorlage->data['bild_vorhanden'])->toBeFalse()
        ->and($vorlage->data['breite'])->toBeGreaterThan($vorlage->data['hoehe']);

    $upload = ($this->hochladen)($vorlage->data['upload']);
    expect($upload->success)->toBeTrue((string) json_encode($upload->error ?? null));

    // zweiter Abruf: Bild ist da; nur wo der Upload ersetzt, warnt die Vorlage
    $danach = ($this->ruf)('foodalchemist.bilder.VORLAGE', $args);
    expect($danach->data['bild_vorhanden'])->toBeTrue()
        ->and(str_contains($danach->data['hinweis'], 'ersetzt es'))->toBe(! $galerie);
})->with([
    'Gericht' => ['gericht_foto', false],
    'Konzept' => ['konzept_bild', false],
    'Konzeptgalerie' => ['konzept_galerie', true],
    'Foodbook-Cover' => ['foodbook_cover', false],
    'Kapitelbild' => ['kapitel_bild', false],
    'Kapitelgalerie' => ['kapitel_galerie', true],
]);

it('Schrittfoto: gleicher Prompt wie die Plattform, Upload hängt am Schritt; freigegebenes Rezept ist gesperrt', function () {
    $rezept = $this->makeRecipe($this->rootTeam, 'Fenchelsud', ['status' => 'draft']);
    $schritt = FoodAlchemistRecipeStep::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $rezept->id, 'position' => 1, 'text' => 'Fenchel anschwitzen']);
    $args = ['ziel' => 'schritt_foto', 'id' => $rezept->id, 'step_id' => $schritt->id];

    $vorlage = ($this->ruf)('foodalchemist.bilder.VORLAGE', $args);
    expect($vorlage->success)->toBeTrue()
        ->and($vorlage->data['prompt'])->toBe(app(RecipeImageService::class)->schrittPrompt($this->rootTeam, $rezept->refresh(), $schritt));
    expect(($this->hochladen)($vorlage->data['upload'])->success)->toBeTrue()
        ->and($schritt->photos()->count())->toBe(1);

    $rezept->update(['status' => 'approved']);
    expect(($this->ruf)('foodalchemist.bilder.VORLAGE', $args)->errorCode)->toBe('ACCESS_DENIED');
});

it('Konzeptgalerie fügt hinzu, statt zu ersetzen', function () {
    foreach ([1, 2] as $anzahl) {
        $res = ($this->ruf)('foodalchemist.bilder.UPLOAD', ['ziel' => 'konzept_galerie', 'id' => $this->concept->id, 'datei' => ['base64' => bvtPng(), 'name' => 'g.png']]);
        expect($res->success)->toBeTrue()->and($res->data['image_id'])->toBeInt()
            ->and($this->concept->images()->count())->toBe($anzahl);
    }
});

it('verborgene Kapitel und unsichtbare Blöcke kommen nicht in den Prompt', function () {
    $geheim = $this->makeRecipe($this->rootTeam, 'Trüffelpraline', ['is_sales_recipe' => true]);
    $zu = $this->makeChapter($this->fb, ['title' => 'Zu', 'position' => 2, 'hidden_for_customers' => true]);
    $this->makeFoodbookBlock($zu, ['type' => 'recipe_ref', 'recipe_id' => $geheim->id, 'position' => 1]);
    $this->makeFoodbookBlock($this->kap, ['type' => 'recipe_ref', 'recipe_id' => $geheim->id, 'position' => 2, 'visible' => false]);

    $res = ($this->ruf)('foodalchemist.bilder.VORLAGE', ['ziel' => 'foodbook_cover', 'id' => $this->fb->id]);
    expect($res->data['prompt'])->toContain('Lachs mit Fenchel')->not->toContain('Trüffelpraline');
});

it('Riegel: fremdes Team, fremdes Kapitel, falsches Ziel', function () {
    $fremd = $this->makeRecipe($this->childB, 'Fremd', []);
    $anderes = $this->makeFoodbook($this->rootTeam, 'Anderes');

    expect(($this->ruf)('foodalchemist.bilder.VORLAGE', ['ziel' => 'gericht_foto', 'id' => $fremd->id])->errorCode)->toBe('NOT_FOUND')
        ->and(($this->ruf)('foodalchemist.bilder.VORLAGE', ['ziel' => 'kapitel_bild', 'id' => $anderes->id, 'kapitel_id' => $this->kap->id])->errorCode)->toBe('NOT_FOUND')
        ->and(($this->ruf)('foodalchemist.bilder.VORLAGE', ['ziel' => 'quatsch', 'id' => 1])->success)->toBeFalse();
});
