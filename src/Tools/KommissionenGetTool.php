<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Produktion\KommissionService;

/** Packliste je Veranstaltung ({@see KommissionService}). */
class KommissionenGetTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.kommissionen.GET';
    }

    public function getDescription(): string
    {
        return 'Packlisten je Veranstaltung (Kommissionierung). Ohne id: Liste mit Status und Fortschritt. Mit id: alle Positionen (Soll, Verbrauch in kg, Zone, gepackt, Fehlmenge, Temperaturen, Sperre), Rücklauf, Hindernisse für den nächsten Schritt und Protokoll. soll = null heißt Lücke, nicht 0. '.KommissionService::HYGIENE_HINWEIS;
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer'],
            'status' => ['type' => 'string', 'enum' => array_keys(KommissionService::STATUS)],
            'von' => ['type' => 'string', 'description' => 'JJJJ-MM-TT'],
            'bis' => ['type' => 'string', 'description' => 'JJJJ-MM-TT'],
            'limit' => ['type' => 'integer', 'description' => 'Standard 50, höchstens 200'],
        ], 'required' => []];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $svc = app(KommissionService::class);
            if (! empty($a['id'])) {
                return ['packliste' => $svc->zeigen($team, (int) $a['id'])];
            }

            return ['packlisten' => $svc->liste($team, $a['status'] ?? null, $a['von'] ?? null, $a['bis'] ?? null, (int) ($a['limit'] ?? 50))
                ->map(fn ($k) => KommissionService::kopfzeile($k))->values()->all()];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(false, ['produktion'], ['Welche Packlisten stehen diese Woche an?'], ['foodalchemist.kommissionen.POST', 'foodalchemist.kommissionen.PUT', 'foodalchemist.kommission_positionen.POST', 'foodalchemist.kommission_positionen.PUT', 'foodalchemist.kommission_temperaturen.POST']), [
            'tags' => ['foodalchemist', 'produktion', 'packliste', 'kommissionierung'],
        ]);
    }
}
