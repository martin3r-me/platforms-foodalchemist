<?php

namespace Platform\FoodAlchemist\Tools\Concerns;

use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Import\ExternalRefService;

/**
 * Übergabe A1.2 (18.12.2026): `external_ref` an den Anlage-Tools (recipes.POST, verkaufsrezepte.POST, concepts.POST, pakete.POST).
 * Mit Schlüssel ist die Anlage idempotent: ein zweiter Aufruf liefert das bestehende Objekt, legt nichts an.
 */
trait ExternalRefAnlage
{
    /** @return array<string, array<string, string>> */
    protected function externalRefSchema(): array
    {
        return ['external_ref' => ['type' => 'string', 'description' => 'Optionaler Fremdschlüssel aus dem Import, z. B. "necta:9183493" (max. 191 Zeichen). '
            .'Gibt es im Team schon ein Objekt mit diesem Schlüssel, wird nichts angelegt und das bestehende zurückgegeben (bereits_vorhanden=true).']];
    }

    /**
     * Prüft den Schlüssel vor der Anlage.
     *
     * @return array{0: ?string, 1: ?ToolResult} [normalisierter Schlüssel, fertige Antwort bei Fehler oder Treffer]
     */
    protected function externalRefVorab(Team $team, string $objekt, array $arguments): array
    {
        try {
            $ref = ExternalRefService::normalisiere($arguments['external_ref'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return [null, ToolResult::error($e->getMessage(), 'VALIDATION_ERROR')];
        }
        if ($ref === null) {
            return [null, null];
        }
        $id = app(ExternalRefService::class)->finde($team, $objekt, $ref);

        return [$ref, $id !== null ? $this->externalRefTreffer($objekt, $ref, $id) : null];
    }

    /** Merkt den Schlüssel; gibt die Id zurück, die ihn hält (bei parallelem Lauf die des Erstangelegten). */
    protected function externalRefMerken(Team $team, string $objekt, ?string $ref, int $id): int
    {
        return $ref === null ? $id : app(ExternalRefService::class)->merke($team, $objekt, $ref, $id);
    }

    protected function externalRefTreffer(string $objekt, string $ref, int $id): ToolResult
    {
        $model = $objekt === 'recipe' ? FoodAlchemistRecipe::class : FoodAlchemistConcept::class;
        $zeile = $model::query()->whereKey($id)->first(['id', 'name']);

        return ToolResult::success([
            'bereits_vorhanden' => true,
            'external_ref' => $ref,
            'id' => $id,
            'name' => $zeile?->name,
            'note' => 'Zu diesem external_ref gibt es im Team schon ein Objekt — nichts neu angelegt. Änderungen über das passende PUT.',
        ]);
    }
}
