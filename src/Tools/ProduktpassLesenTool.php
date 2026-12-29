<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Exceptions\FaRechtFehltException;
use Platform\FoodAlchemist\Models\FoodAlchemistProduktpass;
use Platform\FoodAlchemist\Services\Produktpass\ProduktpassService;

/** Schon hochgeladene Produktpässe (noch einmal) lesen lassen — z. B. nach einem Fehler oder wenn ein KI-Auftrag abgelaufen ist. */
class ProduktpassLesenTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public const MAX = 50;

    public function getName(): string
    {
        return 'foodalchemist.produktpass.LESEN';
    }

    public function getDescription(): string
    {
        return 'Lässt schon hochgeladene Produktpässe (noch einmal) lesen, bis '.self::MAX.' je Aufruf: nach Status „fehler“, wenn ein KI-Auftrag abgelaufen ist '
            .'oder mit gelesene_neu=true auch schon gelesene (z. B. leere Lesung). Per MCP liest du selbst: je Pass entsteht im Hintergrund ein KI-Auftrag '
            .'`produktpass.extract` (foodalchemist.ki_auftraege.GET), die Datei holst du mit foodalchemist.produktpass.DATEI, die Antwort geht an '
            .'foodalchemist.ki_auftraege.ANTWORT. Pässe mit bestätigter Kennzeichnung werden nicht neu gelesen; dafür eine neue Version hochladen (foodalchemist.produktpass.POST).';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'produktpass_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'maxItems' => self::MAX, 'description' => 'IDs der Versionen (foodalchemist.produktpass.GET → versionen[].id)'],
                'gelesene_neu' => ['type' => 'boolean', 'description' => 'Optional: auch schon gelesene Versionen neu lesen (der alte Extrakt wird ersetzt), Standard false'],
            ],
            'required' => ['produktpass_ids'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $ids = array_values(array_unique(array_map('intval', (array) ($arguments['produktpass_ids'] ?? []))));
        if ($ids === [] || count($ids) > self::MAX) {
            return ToolResult::error('produktpass_ids: 1 bis '.self::MAX.' IDs.', 'VALIDATION_ERROR');
        }
        $svc = app(ProduktpassService::class);
        $ergebnisse = [];
        $gestartet = 0;
        foreach ($ids as $id) {
            $pass = FoodAlchemistProduktpass::visibleToTeam($team)->find($id);
            $grund = match (true) {
                $pass === null => 'Produktpass nicht gefunden.',
                $pass->status === 'verworfen' => 'Diese Version ist verworfen.',
                $pass->allergene_status === 'bestaetigt' => 'Die Kennzeichnung ist schon bestätigt. Für einen neuen Stand eine neue Version hochladen.',
                $pass->status === 'gelesen' && ! ($arguments['gelesene_neu'] ?? false) => 'Schon gelesen. Mit gelesene_neu=true trotzdem neu lesen.',
                default => null,
            };
            if ($grund === null) {
                try {
                    $svc->erneutLesen($team, $pass, $context->user?->id);
                    $gestartet++;
                } catch (FaRechtFehltException|\RuntimeException $e) {
                    $grund = $e->getMessage();
                }
            }
            $ergebnisse[] = ['produktpass_id' => $id, 'status' => $grund === null ? 'gestartet' : 'abgelehnt'] + ($grund === null ? [] : ['grund' => $grund]);
        }

        return ToolResult::success(['gestartet' => $gestartet, 'abgelehnt' => count($ids) - $gestartet, 'ergebnisse' => $ergebnisse]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action', 'tags' => ['foodalchemist', 'produktpass', 'lieferantenartikel', 'auslesen', 'write'],
            'read_only' => false, 'idempotent' => false, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'ai_call', 'side_effects' => ['updates', 'queues'],
            'related_tools' => ['foodalchemist.ki_auftraege.GET', 'foodalchemist.produktpass.DATEI', 'foodalchemist.produktpass.GET'],
            'examples' => ['Lies die Produktpässe 12, 13 und 14 noch einmal.'],
        ];
    }
}
