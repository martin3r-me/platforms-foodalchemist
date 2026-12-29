<?php

namespace Platform\FoodAlchemist\Services\Plattform;

use Illuminate\Support\Collection;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbook;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbookKapitel;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep;
use Platform\FoodAlchemist\Services\Ai\KnowledgeContextService;
use Platform\FoodAlchemist\Services\Rezept\RecipeImageService;

/**
 * Bildvorgabe für Bilder, die der MCP-Client mit SEINEM Bildwerkzeug erzeugt (statt über den Core-Bilddienst der Plattform).
 * Rezeptbilder nehmen denselben Prompt wie {@see RecipeImageService}; Konzept- und Foodbookbilder dasselbe Bildstil-Dossier.
 *
 * Der Prompt verlässt die Plattform: Konzept- und Foodbookbilder nennen nur Titel, Claim und Gerichte — keine Kundenfelder,
 * Notizen, internen Beschreibungen oder Preise.
 */
class BildVorlageService
{
    /** Höchstzahl der Gerichte im Prompt — mehr macht das Motiv beliebig. */
    private const MAX_GERICHTE = 6;

    private const OHNE = 'No people, no hands, no text, no labels, no logos, no packaging.';

    private const STIL_FALLBACK = 'Style rules: realistic food photography, soft daylight, calm neutral background, matte tableware, '
        .'natural colours, shallow but readable depth of field.';

    /** @return array{prompt:string, stil_dossiers:list<string>} */
    public function gericht(Team $team, FoodAlchemistRecipe $recipe): array
    {
        $dossiers = [];
        $prompt = app(RecipeImageService::class)->produktPrompt($team, $recipe, $dossiers);

        return ['prompt' => $prompt, 'stil_dossiers' => $dossiers];
    }

    /** @return array{prompt:string, stil_dossiers:list<string>} */
    public function schritt(Team $team, FoodAlchemistRecipe $recipe, FoodAlchemistRecipeStep $step): array
    {
        $dossiers = [];
        $prompt = app(RecipeImageService::class)->schrittPrompt($team, $recipe, $step, $dossiers);

        return ['prompt' => $prompt, 'stil_dossiers' => $dossiers];
    }

    /** @return array{prompt:string, stil_dossiers:list<string>} */
    public function konzept(Team $team, FoodAlchemistConcept $concept): array
    {
        $titel = trim((string) $concept->consumer_name) ?: (string) $concept->name;

        return $this->stimmung($team, 'catering concept', $titel, null, $this->auswahl($this->ausKonzept($concept)));
    }

    /** @return array{prompt:string, stil_dossiers:list<string>} */
    public function foodbook(Team $team, FoodAlchemistFoodbook $foodbook): array
    {
        $ids = FoodAlchemistFoodbookKapitel::where('foodbook_id', $foodbook->id)->where('hidden_for_customers', false)->pluck('id')->all();

        return $this->stimmung($team, 'cover of a catering food book', (string) $foodbook->label, null, $this->ausKapiteln($ids));
    }

    /** @return array{prompt:string, stil_dossiers:list<string>} */
    public function kapitel(Team $team, FoodAlchemistFoodbookKapitel $kapitel): array
    {
        $ids = [$kapitel->id, ...$kapitel->children()->where('hidden_for_customers', false)->pluck('id')->all()];
        $titel = trim((string) $kapitel->consumer_title) ?: (string) $kapitel->title;

        return $this->stimmung($team, 'chapter of a catering food book', $titel, $kapitel->claim, $this->ausKapiteln($ids));
    }

    /**
     * @param  list<string>  $gerichte
     * @return array{prompt:string, stil_dossiers:list<string>}
     */
    private function stimmung(Team $team, string $wofuer, string $titel, ?string $claim, array $gerichte): array
    {
        $kanon = app(KnowledgeContextService::class)->kanonTextFuer($team, RecipeImageService::FEATURE_PRODUKTFOTO);
        $stil = $kanon['text'] !== null ? RecipeImageService::kappeStil($kanon['text']) : self::STIL_FALLBACK;
        $claim = trim((string) $claim);

        $prompt = "Photorealistic professional food photo for the {$wofuer} «{$titel}»."
            .($claim !== '' ? ' Mood: '.mb_strimwidth($claim, 0, 200).'.' : '')
            .($gerichte !== []
                ? "\nShow a natural arrangement of one to three of these dishes, true to their names: ".implode('; ', $gerichte).'.'
                : "\nShow a dish or table scene that fits this title.")
            ."\nThe title is context only, never render it as text."
            ."\n\n".$stil
            ."\n\nLandscape format, main subject in the centre with room for cropping. ".self::OHNE;

        return ['prompt' => $prompt, 'stil_dossiers' => $kanon['files_used']];
    }

    /**
     * @param  list<int>  $kapitelIds
     * @return list<string>
     */
    private function ausKapiteln(array $kapitelIds): array
    {
        $namen = [];
        $kapitel = FoodAlchemistFoodbookKapitel::whereIn('id', $kapitelIds)->orderBy('position')->get();
        foreach ($kapitel as $k) {
            foreach ($k->blocks()->where('visible', true)->with(['dish', 'concept'])->get() as $block) {
                $namen[] = $block->dish?->name;
                if ($block->concept !== null) {
                    array_push($namen, ...$this->ausKonzept($block->concept));
                }
            }
        }

        return $this->auswahl($namen);
    }

    /** @return list<?string> Gerichte des Konzepts, eingebettete Pakete eine Ebene tief. */
    private function ausKonzept(FoodAlchemistConcept $konzept): array
    {
        $namen = [];
        foreach ($konzept->slots()->with(['dish', 'embeddedConcept.slots.dish'])->get() as $slot) {
            $namen[] = $slot->dish?->name;
            foreach ($slot->embeddedConcept?->slots ?? [] as $unterSlot) {
                $namen[] = $unterSlot->dish?->name;
            }
        }

        return $namen;
    }

    /**
     * @param  list<?string>  $namen
     * @return list<string>
     */
    private function auswahl(array $namen): array
    {
        return Collection::make($namen)->map(fn ($n) => trim((string) $n))->filter()->unique()->take(self::MAX_GERICHTE)->values()->all();
    }
}
