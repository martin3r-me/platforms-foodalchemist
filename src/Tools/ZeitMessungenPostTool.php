<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistZeitMessung;
use Platform\FoodAlchemist\Services\Produktion\ZeitMessungService;

/** Gemessene Zeiten ({@see ZeitMessungService}). */
class ZeitMessungenPostTool extends WareneingangTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.zeitmessungen.POST';
    }

    public function getDescription(): string
    {
        return 'Eine mit der Uhr gemessene Zeit speichern. Ändert KEIN Rezept und keinen Preis. taetigkeit schritt (Standard, Basisrezept, mit step_id): einheit kg (nur der Teil, der mit den kg wächst) | durchgang | auftrag. taetigkeit abfuellen | packen | anrichten (Gericht): einheit behaelter | glas | portion | auftrag. minuten = gestoppte Dauer in Minuten, NICHT mal Personen und nicht als Faktor; personen = wie viele gleichzeitig (Standard 1); menge = wie viel in dieser Zeit geschafft wurde. Ab '.ZeitMessungService::AB_MESSUNGEN.' Messungen nennt zeitmessungen.GET einen Vorschlag.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'recipe_id' => ['type' => 'integer'],
            'step_id' => ['type' => 'integer', 'description' => 'Produktionsschritt, Pflicht bei taetigkeit schritt (recipe_steps.GET)'],
            'taetigkeit' => ['type' => 'string', 'enum' => ZeitMessungService::TAETIGKEITEN, 'description' => 'Standard schritt'],
            'menge' => ['type' => 'number', 'description' => 'Menge in der Einheit, > 0'],
            'einheit' => ['type' => 'string', 'enum' => array_values(array_unique([...ZeitMessungService::EINHEITEN_SCHRITT, ...ZeitMessungService::EINHEITEN_DARREICHUNG]))],
            'minuten' => ['type' => 'number', 'description' => 'Gestoppte Dauer in Minuten, > 0'],
            'personen' => ['type' => 'number', 'description' => 'Personen gleichzeitig (Standard 1)'],
            'gemessen_am' => ['type' => 'string', 'description' => 'JJJJ-MM-TT (Standard heute)'],
            'notiz' => ['type' => 'string'],
        ], 'required' => ['recipe_id', 'menge', 'einheit', 'minuten']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return $this->ausfuehren($context, function (Team $team, ?int $userId) use ($arguments) {
            $a = $arguments;
            $id = (int) ($a['recipe_id'] ?? 0);
            $svc = app(ZeitMessungService::class);
            $m = $svc->erfassen($team, $id, $a, $userId);

            return ['messung' => self::zeile($m), 'auswertung' => $svc->auswertung($team, $id), 'rezept_geaendert' => false];
        });
    }

    /** @return array<string,mixed> */
    public static function zeile(FoodAlchemistZeitMessung $m): array
    {
        return ['id' => (int) $m->id, 'taetigkeit' => $m->taetigkeit, 'step_id' => $m->step_id, 'bezug' => $m->bezug_text, 'menge' => $m->menge, 'einheit' => $m->einheit,
            'minuten' => $m->minuten, 'personen' => $m->personen, 'gemessen_am' => $m->gemessen_am?->toDateString(), 'notiz' => $m->notiz];
    }

    public function getMetadata(): array
    {
        return array_merge($this->metadaten(true, ['produktion'], ['Zwiebeln schneiden: 10 kg in 42 Minuten, eine Person.'], ['foodalchemist.zeitmessungen.DELETE', 'foodalchemist.zeitmessungen.GET', 'foodalchemist.recipe_steps.GET', 'foodalchemist.recipe_steps.PUT']), [
            'tags' => ['foodalchemist', 'produktion', 'arbeitszeit', 'messung'],
            'side_effects' => ['creates'],
        ]);
    }
}
