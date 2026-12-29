<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbook;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbookKapitel;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Plattform\BildVorlageService;
use Platform\FoodAlchemist\Tools\Concerns\RezeptFotoZugriff;

/**
 * Bilder per MCP ohne Plattform-KI: liefert den fertigen Bild-Prompt im Hausstil und den passenden Upload-Aufruf. Das Bild erzeugt
 * der MCP-Client mit seinem eigenen Bildwerkzeug und lädt es über den genannten Aufruf hoch. Schreibt nichts, ruft keine KI.
 */
class BilderVorlageTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    use RezeptFotoZugriff;

    /** Seitenverhältnis je Ziel — angelehnt an den Zuschnitt in der Präsentation (layouts/presentation.blade.php). */
    private const FORMATE = [
        'gericht_foto' => '4:3',
        'schritt_foto' => '1:1',
        'konzept_bild' => '4:3',
        'konzept_galerie' => '4:3',
        'foodbook_cover' => '16:9',
        'kapitel_bild' => '16:9',
        'kapitel_galerie' => '4:3',
    ];

    /** Pixelmaße dazu: durch 16 teilbar und höchstens 2048, das nehmen die gängigen Bildmodelle an. */
    private const PIXEL = ['4:3' => [1600, 1200], '16:9' => [2048, 1152], '1:1' => [1200, 1200]];

    public function getName(): string
    {
        return 'foodalchemist.bilder.VORLAGE';
    }

    public function getDescription(): string
    {
        return 'Bildvorgabe, um ein Bild SELBST zu erzeugen statt über die Plattform-KI: fertiger Prompt im Hausstil (Bildstil-Dossier), '
            . 'Seitenverhältnis und der passende Upload-Aufruf. ziel: gericht_foto (id = Gericht/Rezept), schritt_foto (id = Rezept, step_id), '
            . 'konzept_bild / konzept_galerie (id = Konzept), foodbook_cover (id = Foodbook), kapitel_bild / kapitel_galerie (id = Foodbook, kapitel_id). '
            . 'Ablauf: 1. VORLAGE holen, 2. Bild mit dem eigenen Bildwerkzeug erzeugen, 3. Bild dem Nutzer zeigen, '
            . '4. upload.tool mit upload.arguments aufrufen, datei.url = Link des Bilds. Liest nur, keine KI-Kosten auf der Plattform.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'ziel' => ['type' => 'string', 'enum' => array_keys(self::FORMATE), 'description' => 'Wofür das Bild ist.'],
                'id' => ['type' => 'integer', 'description' => 'Id von Gericht/Rezept, Konzept oder Foodbook.'],
                'step_id' => ['type' => 'integer', 'description' => 'Nur schritt_foto: Schritt des Rezepts (aus recipe_steps.GET).'],
                'kapitel_id' => ['type' => 'integer', 'description' => 'Nur kapitel_bild/kapitel_galerie: Kapitel dieses Foodbooks.'],
            ],
            'required' => ['ziel', 'id'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $ziel = (string) ($arguments['ziel'] ?? '');
        if (! isset(self::FORMATE[$ziel])) {
            return ToolResult::error('ziel muss eines von ' . implode('|', array_keys(self::FORMATE)) . ' sein.', 'VALIDATION_ERROR');
        }
        $id = (int) ($arguments['id'] ?? 0);

        $teil = match ($ziel) {
            'gericht_foto' => $this->gericht($team, $id),
            'schritt_foto' => $this->schritt($team, $id, (int) ($arguments['step_id'] ?? 0)),
            'konzept_bild', 'konzept_galerie' => $this->konzept($team, $id, $ziel),
            'foodbook_cover' => $this->foodbook($team, $id),
            'kapitel_bild', 'kapitel_galerie' => $this->kapitel($team, $id, (int) ($arguments['kapitel_id'] ?? 0), $ziel),
        };
        if ($teil instanceof ToolResult) {
            return $teil;
        }
        [$vorlage, $tool, $uploadArgumente, $vorhanden] = $teil;
        $ersetzt = $vorhanden && ! in_array($ziel, ['konzept_galerie', 'kapitel_galerie', 'schritt_foto'], true);

        return ToolResult::success([
            'ziel' => $ziel,
            'id' => $id,
            'prompt' => $vorlage['prompt'],
            'seitenverhaeltnis' => self::FORMATE[$ziel],
            'breite' => self::PIXEL[self::FORMATE[$ziel]][0],
            'hoehe' => self::PIXEL[self::FORMATE[$ziel]][1],
            'stil_dossiers' => $vorlage['stil_dossiers'],
            'bild_vorhanden' => $vorhanden,
            'upload' => [
                'tool' => $tool,
                'arguments' => $uploadArgumente + ['datei' => ['url' => '<Link zum erzeugten Bild>']],
            ],
            'hinweis' => 'Bild mit dem eigenen Bildwerkzeug erzeugen (JPG, PNG oder WebP, höchstens 14 MB), dem Nutzer zeigen, dann hochladen. '
                . 'datei.url muss öffentlich abrufbar sein; base64 nur für sehr kleine Bilder.'
                . ($ersetzt ? ' Achtung: Hier liegt schon ein Bild, der Upload ersetzt es. Vorher beim Nutzer nachfragen.' : ''),
        ]);
    }

    /** @return array{0:array{prompt:string, stil_dossiers:list<string>}, 1:string, 2:array<string,mixed>, 3:bool}|ToolResult */
    private function gericht(Team $team, int $id): array|ToolResult
    {
        if (($guard = $this->guardOwned($team, FoodAlchemistRecipe::class, $id, 'Gericht')) !== null) {
            return $guard;
        }
        $recipe = FoodAlchemistRecipe::visibleToTeam($team)->findOrFail($id);

        return [app(BildVorlageService::class)->gericht($team, $recipe), 'foodalchemist.bilder.UPLOAD',
            ['ziel' => 'gericht_foto', 'id' => $id], $this->hatBild($recipe)];
    }

    /** Gleiche Riegel wie der Upload (Besitzer-Team, nur stub/draft): sonst entstünde ein Bild, das sich nicht ablegen lässt. */
    private function schritt(Team $team, int $id, int $stepId): array|ToolResult
    {
        $recipe = $this->fotoRezept($team, $id);
        if ($recipe instanceof ToolResult) {
            return $recipe;
        }
        $schritt = $this->fotoSchritt($recipe, $stepId);
        if ($schritt === null) {
            return ToolResult::error('Schritt gehört nicht zu diesem Rezept (step_id aus recipe_steps.GET).', 'NOT_FOUND');
        }
        if (trim((string) $schritt->text) === '') {
            return ToolResult::error('Der Schritt hat keinen Text, daraus lässt sich kein Bild ableiten.', 'VALIDATION_ERROR');
        }

        return [app(BildVorlageService::class)->schritt($team, $recipe, $schritt), 'foodalchemist.recipe_steps.PHOTO_UPLOAD',
            ['recipe_id' => $id, 'step_id' => $stepId], $schritt->photos()->exists()];
    }

    private function konzept(Team $team, int $id, string $ziel): array|ToolResult
    {
        if (($guard = $this->guardOwned($team, FoodAlchemistConcept::class, $id, 'Konzept')) !== null) {
            return $guard;
        }
        $konzept = FoodAlchemistConcept::visibleToTeam($team)->findOrFail($id);

        return [app(BildVorlageService::class)->konzept($team, $konzept), 'foodalchemist.bilder.UPLOAD', ['ziel' => $ziel, 'id' => $id],
            $ziel === 'konzept_galerie' ? $konzept->images()->exists() : $this->hatBild($konzept)];
    }

    private function foodbook(Team $team, int $id): array|ToolResult
    {
        if (($guard = $this->guardOwned($team, FoodAlchemistFoodbook::class, $id, 'Foodbook')) !== null) {
            return $guard;
        }
        $foodbook = FoodAlchemistFoodbook::visibleToTeam($team)->findOrFail($id);

        return [app(BildVorlageService::class)->foodbook($team, $foodbook), 'foodalchemist.foodbooks.IMAGE',
            ['id' => $id, 'ziel' => 'cover', 'aktion' => 'setzen'],
            $foodbook->cover_context_file_id !== null || trim((string) $foodbook->cover_image_path) !== ''];
    }

    private function kapitel(Team $team, int $id, int $kapitelId, string $ziel): array|ToolResult
    {
        if (($guard = $this->guardOwned($team, FoodAlchemistFoodbook::class, $id, 'Foodbook')) !== null) {
            return $guard;
        }
        $kapitel = FoodAlchemistFoodbookKapitel::visibleToTeam($team)->where('foodbook_id', $id)->whereKey($kapitelId)->first();
        if ($kapitel === null) {
            return ToolResult::error("Kapitel {$kapitelId} gehört nicht zu Foodbook {$id} (kapitel_id angeben).", 'NOT_FOUND');
        }

        return [app(BildVorlageService::class)->kapitel($team, $kapitel), 'foodalchemist.foodbooks.IMAGE',
            ['id' => $id, 'ziel' => $ziel, 'aktion' => 'setzen', 'kapitel_id' => $kapitelId],
            $ziel === 'kapitel_galerie' ? $kapitel->images()->exists() : $this->hatBild($kapitel)];
    }

    private function hatBild(FoodAlchemistRecipe|FoodAlchemistConcept|FoodAlchemistFoodbookKapitel $modell): bool
    {
        return $modell->image_context_file_id !== null || trim((string) $modell->image_path) !== '';
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'query',
            'tags' => ['foodalchemist', 'bild', 'foto', 'prompt', 'vorlage', 'gericht', 'konzept', 'foodbook', 'cover', 'kapitel', 'ki'],
            'read_only' => true, 'idempotent' => true, 'risk_level' => 'safe',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => [],
            'related_tools' => ['foodalchemist.bilder.UPLOAD', 'foodalchemist.foodbooks.IMAGE', 'foodalchemist.recipe_steps.PHOTO_UPLOAD', 'foodalchemist.bilder.FOKUS'],
            'examples' => ['Erzeuge ein Foto für Gericht 4711.', 'Mach ein Titelbild für Konzept 12.', 'Erzeuge ein Kapitelbild für Kapitel 14 in Foodbook 5.'],
        ];
    }
}
