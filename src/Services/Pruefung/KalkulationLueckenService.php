<?php

namespace Platform\FoodAlchemist\Services\Pruefung;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Enums\SignalSeverity;
use Platform\FoodAlchemist\Enums\SignalTyp;
use Platform\FoodAlchemist\Models\FoodAlchemistAngebot;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbook;
use Platform\FoodAlchemist\Services\Bestellung\OrderCostingService;
use Platform\FoodAlchemist\Support\PraesentationsFinder;

/**
 * Fehlende Daten hinter den Selbstkosten eines Links als Signal statt als Hinweis beim Leser (Dominique 24.12.2026).
 *
 * Geprüft werden nur Links, deren Vorlage Selbstkosten zeigt. EIN Signal je Dokument, darin jede Ursache einmal mit der Zahl
 * der betroffenen Angebote. Es schließt sich selbst, sobald eine Prüfung nichts mehr findet.
 */
class KalkulationLueckenService
{
    /** Gerechnet wird mit einer festen Gästezahl; die Lücken hängen an den Stammdaten, nicht an der Zahl. */
    private const PAX = 100;

    private const MAX_URSACHEN = 60;

    /** Folge- und Erklärtexte, die keine eigene Lücke benennen. */
    private const KEINE_LUECKE = ['Auftragsexplosion unvollständig', 'Konzept ohne Gesamtpreis'];

    public function __construct(private OrderCostingService $costing, private SignalService $signals) {}

    /** @return list<class-string> */
    public static function dokumente(): array
    {
        return ['foodbook' => FoodAlchemistFoodbook::class, 'angebot' => FoodAlchemistAngebot::class];
    }

    /** Konzept-Ids des Finders, wenn der veröffentlichte Link Selbstkosten zeigt; sonst leer. @return list<int> */
    public function konzepte(string $type, int $id): array
    {
        $doc = $this->dokument($type, $id);
        $snap = $doc !== null && $doc->isPresentationLive() ? $doc->presentation_snapshot_json : null;

        return is_array($snap) && PraesentationsFinder::selbstkosten($snap['resolved_design']['layout'] ?? []) ? PraesentationsFinder::konzeptIds($snap) : [];
    }

    /** @return list<string> Ursachen eines Konzepts */
    public function ursachen(Team $team, int $conceptId): array
    {
        $concept = FoodAlchemistConcept::visibleToTeam($team)->find($conceptId);
        $k = $concept !== null ? $this->costing->costConcept($team, $concept, self::PAX) : ['complete' => true, 'warnings' => []];

        return $k['complete'] ? [] : array_values(array_filter($k['warnings'], fn ($w) => ! \Illuminate\Support\Str::startsWith($w, self::KEINE_LUECKE)));
    }

    /** @param  array<string, int>  $ursachen  Ursache ⇒ Zahl der Angebote */
    public function melde(string $type, int $id, array $ursachen, int $angebote): void
    {
        $doc = $this->dokument($type, $id);
        $team = $doc !== null ? Team::find($doc->team_id) : null;
        if ($team === null) {
            return;
        }
        $key = "kalkulation-luecken-{$type}-{$id}";
        if ($ursachen === []) {
            $this->signals->schliesseGemessen($team, SignalTyp::KalkulationLuecken, $key, 'detektor', 'Kalkulation vollständig');

            return;
        }
        arsort($ursachen);
        $zeilen = [];
        foreach (array_slice($ursachen, 0, self::MAX_URSACHEN, true) as $text => $n) {
            $zeilen[] = $text . ' (' . $n . ($n === 1 ? ' Angebot)' : ' Angebote)');
        }
        $this->signals->erzeuge($team, SignalTyp::KalkulationLuecken, SignalSeverity::Warnung,
            'Selbstkosten in „' . ($doc->label ?? $doc->name ?? $doc->title ?? $type) . '“: Daten fehlen bei ' . $angebote . ($angebote === 1 ? ' Angebot' : ' Angeboten'),
            ['dedup_key' => $key, 'ref_type' => $type, 'ref_id' => $id,
                'description' => "Diese Lücken machen die Selbstkosten im Link ungenau:\n" . implode("\n", array_slice($zeilen, 0, 15))
                    . (count($ursachen) > 15 ? "\n… und " . (count($ursachen) - 15) . ' weitere' : ''),
                'payload' => ['anzahl' => count($ursachen), 'angebote' => $angebote, 'beispiele' => $zeilen]]);
    }

    private function dokument(string $type, int $id): ?\Illuminate\Database\Eloquent\Model
    {
        return isset(self::dokumente()[$type]) ? self::dokumente()[$type]::query()->find($id) : null;
    }
}
