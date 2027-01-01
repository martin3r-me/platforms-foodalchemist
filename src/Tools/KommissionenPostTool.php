<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Produktion\KommissionService;

/** Packliste je Veranstaltung ({@see KommissionService}). */
class KommissionenPostTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.kommissionen.POST';
    }

    public function getDescription(): string
    {
        return 'Packliste für eine Veranstaltung anlegen: concept_id + persons, ziele[] oder offer_id. Die Mengen kommen aus den Rezepten: in der Küche abgefüllte Gerichte als Stück, sonst der Bedarf je Komponente in kg; Vorprodukte stehen nicht darauf. Ändert keinen Produktionsauftrag, keinen Bestand und keinen Preis. Status danach: geplant.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'name' => ['type' => 'string'],
            'datum' => ['type' => 'string', 'description' => 'Tag der Veranstaltung, JJJJ-MM-TT'],
            'concept_id' => ['type' => 'integer', 'description' => 'Konzept, zusammen mit persons'],
            'persons' => ['type' => 'integer'],
            'ziele' => ['type' => 'array', 'description' => 'Mehrere Ziele: {concept_id, persons} oder {recipe_id, portions}', 'items' => ['type' => 'object', 'properties' => ['concept_id' => ['type' => 'integer'], 'persons' => ['type' => 'integer'], 'recipe_id' => ['type' => 'integer'], 'portions' => ['type' => 'number']]]],
            'offer_id' => ['type' => 'integer', 'description' => 'Angebot: nimmt dessen Konzepte und Personenzahl'],
            'ort' => ['type' => 'string'],
            'ausgabe_zeit' => ['type' => 'string', 'description' => 'HH:MM'],
            'abfahrt_zeit' => ['type' => 'string', 'description' => 'HH:MM'],
            'aufbau_zeit' => ['type' => 'string', 'description' => 'HH:MM'],
            'lieferart' => ['type' => 'string', 'enum' => array_keys(KommissionService::LIEFERARTEN), 'description' => 'heiss | kalt, kein Standard; vor der Freigabe Pflicht'],
            'plan_date' => ['type' => 'string', 'description' => 'Tag, an dem die Küche packt (Standard: Tag der Veranstaltung)'],
            'station_id' => ['type' => 'integer', 'description' => 'Posten in der Küche'],
            'verantwortlich' => ['type' => 'string'],
            'arbeitszeit_min' => ['type' => 'integer', 'description' => 'Zusätzliche Minuten fürs Packen, die NICHT schon als Packzeit am Gericht stehen. Zählt in der Auslastung, nie im Preis.'],
            'notiz' => ['type' => 'string'],
        ], 'required' => []];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $svc = app(KommissionService::class);
            return ['packliste' => $svc->zeigen($team, (int) $svc->anlegen($team, $a, $userId)->id)];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(true, ['produktion'], ['Packliste für Konzept 65, 200 Personen, am 14.02.2027.'], ['foodalchemist.kommissionen.GET', 'foodalchemist.kommissionen.PUT', 'foodalchemist.kommission_positionen.POST', 'foodalchemist.kommission_positionen.PUT', 'foodalchemist.kommission_temperaturen.POST']), [
            'tags' => ['foodalchemist', 'produktion', 'packliste', 'kommissionierung'],
            'side_effects' => ['creates'],
        ]);
    }
}
