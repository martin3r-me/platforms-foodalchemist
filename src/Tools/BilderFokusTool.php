<?php

namespace Platform\FoodAlchemist\Tools;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Plattform\BildFokusService;

/** Bildausschnitt eines vorhandenen Bilds setzen: welcher Punkt beim Zuschneiden in der Präsentation sichtbar bleibt. */
class BilderFokusTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.bilder.FOKUS';
    }

    public function getDescription(): string
    {
        return 'Setzt den Bildausschnitt (Fokuspunkt) eines vorhandenen Bilds: der Punkt, der beim Zuschneiden in der Präsentation sichtbar bleibt. '
            . 'x/y in Prozent von links/oben (50/50 = Mitte). ziel mit id: foodbook_cover (Foodbook), kapitel_bild (Foodbook-Kapitel), '
            . 'kapitel_galerie (Galeriebild, image_id aus foodbooks.IMAGE), konzept_bild (Konzept), konzept_galerie (Galeriebild), gericht_foto (Gericht). '
            . 'Gilt je Bilddatei; ein neu hochgeladenes Bild startet wieder in der Mitte.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'ziel' => ['type' => 'string', 'enum' => array_keys(BildFokusService::ZIELE), 'description' => 'Wo das Bild hängt.'],
                'id' => ['type' => 'integer', 'description' => 'Id des Objekts bzw. bei Galerien die Id des Galeriebilds.'],
                'x' => ['type' => 'integer', 'description' => 'Prozent von links, 0–100.'],
                'y' => ['type' => 'integer', 'description' => 'Prozent von oben, 0–100.'],
            ],
            'required' => ['ziel', 'id', 'x', 'y'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        foreach (['x', 'y'] as $achse) {
            if (! is_numeric($arguments[$achse] ?? null)) {
                return ToolResult::error('x und y (0–100) sind Pflicht.', 'VALIDATION_ERROR');
            }
        }
        $ziel = (string) ($arguments['ziel'] ?? '');
        $id = (int) ($arguments['id'] ?? 0);
        try {
            $fokus = app(BildFokusService::class)->setze($team, $ziel, $id, (int) $arguments['x'], (int) $arguments['y']);
        } catch (ModelNotFoundException) {
            return ToolResult::error('Ziel nicht gefunden.', 'NOT_FOUND');
        } catch (\RuntimeException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }

        return ToolResult::success(['ziel' => $ziel, 'id' => $id, 'fokus' => $fokus,
            'hinweis' => 'Im öffentlichen Link sichtbar nach erneutem Veröffentlichen der Präsentation.']);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'bild', 'ausschnitt', 'fokus', 'foodbook', 'praesentation', 'write'],
            'read_only' => false, 'idempotent' => true, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['creates', 'updates'],
            'related_tools' => ['foodalchemist.bilder.UPLOAD', 'foodalchemist.foodbooks.IMAGE', 'foodalchemist.foodbook_presentation.PUBLISH'],
            'examples' => ['Setze beim Titelbild von Konzept 169 den Ausschnitt auf 30 % von links und 60 % von oben.'],
        ];
    }
}
