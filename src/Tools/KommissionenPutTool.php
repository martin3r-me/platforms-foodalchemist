<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Produktion\KommissionService;

/** Packliste je Veranstaltung ({@see KommissionService}). */
class KommissionenPutTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.kommissionen.PUT';
    }

    public function getDescription(): string
    {
        return 'Packliste ändern: Kopfdaten, Ziele (neue Personenzahl immer mit concept_id bzw. ziele[]), neu_rechnen oder status. Ablauf: geplant → freigegeben (Lieferart, Mengen und Zonen Pflicht, Mengen danach fest) → kommissioniert (alles gepackt oder Fehlmenge mit Grund, nichts gesperrt) → verladen → uebergeben → zurueck; storniert vor dem Verladen. Mehrbedarf nach der Freigabe wird eine Nachtrag-Position. Immer nur ein status je Aufruf, erst nach den übrigen Änderungen wirksam.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer', 'description' => 'Packliste (kommissionen.GET)'],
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
            'neu_rechnen' => ['type' => 'boolean', 'description' => 'Mengen neu aus den Rezepten holen'],
            'status' => ['type' => 'string', 'enum' => array_keys(KommissionService::STATUS)],
        ], 'required' => ['id']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $svc = app(KommissionService::class);
            $id = (int) ($a['id'] ?? 0);
            \Illuminate\Support\Facades\DB::transaction(function () use ($svc, $team, $id, $a, $userId) {
                $felder = array_diff_key($a, array_flip(['id', 'status', 'neu_rechnen']));
                if ($felder !== []) {
                    $svc->aendern($team, $id, $felder, $userId);
                }
                if (($a['neu_rechnen'] ?? false) === true) {
                    $svc->neuRechnen($team, $id, $userId);
                }
                if (! empty($a['status'])) {
                    $svc->status($team, $id, (string) $a['status'], $userId);
                }
            });

            return ['packliste' => $svc->zeigen($team, $id)];
        });
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(true, ['produktion'], ['Gib die Packliste 12 als kalte Lieferung frei.'], ['foodalchemist.kommissionen.GET', 'foodalchemist.kommissionen.POST', 'foodalchemist.kommission_positionen.POST', 'foodalchemist.kommission_positionen.PUT', 'foodalchemist.kommission_temperaturen.POST']), [
            'tags' => ['foodalchemist', 'produktion', 'packliste', 'kommissionierung'],
            'side_effects' => ['updates'],
        ]);
    }
}
