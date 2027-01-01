<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Planung\PlanungsblattService;
use Platform\FoodAlchemist\Services\Produktion\ZeitenLueckenService;

/** Lückenbericht Zeiten und Behälter: Arbeitsliste zum Nachtragen ({@see ZeitenLueckenService}). Nur lesen. */
class ZeitenLueckenGetTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.zeiten_luecken.GET';
    }

    public function getDescription(): string
    {
        return 'Lückenbericht Zeiten und Behälter (nur lesen): zählt über ALLE eigenen Rezepte des Teams, wo Angaben für Produktion, Packen und '
            .'Preis fehlen, und nennt die Rezepte mit Lücke. Basisrezept: '.$this->codes('basisrezept').'. Gericht (Standard-Darreichung): '
            .$this->codes('gericht').'. Dazu schritte (Zahl der Arbeitsschritte je Zeitquelle ki|manual|gemessen) und geraete (Teamprofil ohne Anzahl). '
            .'concept_id begrenzt auf Gerichte und Basisrezepte eines Konzepts, luecke auf eine Lücke. fuellen_mit nennt das Werkzeug zum Nachtragen.';
    }

    private function codes(string $ebene): string
    {
        return implode(', ', array_keys(array_filter(ZeitenLueckenService::LUECKEN, fn ($l) => $l[0] === $ebene)));
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'concept_id' => ['type' => 'integer', 'description' => 'Optional: nur Rezepte dieses Konzepts'],
            'recipe_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Optional: nur diese Rezepte (nicht mit concept_id)'],
            'luecke' => ['type' => 'string', 'enum' => array_keys(ZeitenLueckenService::LUECKEN), 'description' => 'Optional: nur Rezepte mit dieser Lücke auflisten'],
            'limit' => ['type' => 'integer', 'description' => 'Rezepte in der Liste, 1–200 (Standard 50)'],
            'offset' => ['type' => 'integer', 'description' => 'Ab welcher Stelle (Standard 0)'],
        ]];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, fn (Team $team) => app(ZeitenLueckenService::class)->bericht($team, self::rezeptIds($team, $arguments),
            ($arguments['luecke'] ?? null) ?: null, min(200, max(1, (int) ($arguments['limit'] ?? 50))), max(0, (int) ($arguments['offset'] ?? 0))));
    }

    /** concept_id (alle Rezepte des Produktionsblatts) oder recipe_ids; null = alle. @return list<int>|null */
    public static function rezeptIds(Team $team, array $arguments): ?array
    {
        if (! empty($arguments['concept_id'])) {
            $blatt = app(PlanungsblattService::class)->produktionsblatt($team, ['concept_id' => (int) $arguments['concept_id'], 'persons' => 100]);
            $ids = array_values(array_unique(array_map(fn ($z) => (int) $z['recipe_id'], $blatt['rezepte'] ?? [])));
            if ($ids === []) {
                throw new \RuntimeException('Konzept nicht gefunden oder ohne Gerichte.');
            }

            return $ids;
        }

        return ! empty($arguments['recipe_ids']) ? array_values(array_map('intval', (array) $arguments['recipe_ids'])) : null;
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(false, ['produktion'], ['Wo fehlen Zeiten und Behälter in TASTE & FLY?', 'Welche Gerichte haben noch keine Packzeit?'],
            ['foodalchemist.recipe_steps.PUT', 'foodalchemist.recipe_container.PUT', 'foodalchemist.recipe_darreichung.PUT', 'foodalchemist.packzeit_preise.PREVIEW']), [
            'tags' => ['foodalchemist', 'produktion', 'arbeitszeit', 'packen', 'behaelter', 'luecken'],
        ]);
    }
}
