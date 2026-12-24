<?php

namespace Platform\FoodAlchemist\Services\Ausgabe;

use Illuminate\Support\Facades\Cache;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistOutlet;
use Platform\FoodAlchemist\Services\Bestellung\OrderCostingService;
use Platform\FoodAlchemist\Support\PraesentationsBaukasten;
use Platform\FoodAlchemist\Support\PraesentationsFinder;

/**
 * Selbstkosten eines Finder-Konzepts für eine Gästezahl, abrufbar über den veröffentlichten Link (Dominique 24.12.2026).
 *
 * Nur wenn die VERÖFFENTLICHTE Vorlage den Schalter `finder.selbstkosten` trägt: gedacht für Links an die Projektleitung.
 * Bewusste Entscheidung wie bei `ek_im_link`: jeder mit dem Link sieht die Kosten; Endkunden bekommen eine Vorlage ohne den
 * Schalter. Das Konzept kommt aus dem Snapshot (Sprungziel des Finders), nie als Id von außen. Die Kosten rechnen live mit
 * demselben Dienst wie der Konzepter, sie stehen nicht im Snapshot.
 */
class PraesentationsKalkulation
{
    public const MAX_PAX = 5000;

    public function __construct(
        private PresentationService $presentations,
        private OrderCostingService $costing,
    ) {}

    /** @return array<string,mixed>|null null = Link, Schalter oder Konzept passt nicht (→ 404) */
    public function rechne(string $type, string $token, string $ziel, int $pax): ?array
    {
        $quelle = $this->presentations->liveQuelle($type, $token);
        if ($quelle === null || ! PraesentationsFinder::selbstkosten($quelle['snapshot']['resolved_design']['layout'] ?? [], ['finder'])) {
            return null;
        }
        $conceptId = PraesentationsFinder::konzeptId($quelle['snapshot'], $ziel);
        $team = Team::find($quelle['team_id']);
        $concept = $conceptId !== null && $team !== null ? FoodAlchemistConcept::visibleToTeam($team)->find($conceptId) : null;
        if ($concept === null) {
            return null;
        }
        $outlet = $quelle['outlet_id'] !== null ? FoodAlchemistOutlet::visibleToTeam($team)->find($quelle['outlet_id']) : null;
        $pax = max(1, min(self::MAX_PAX, $pax));

        return Cache::remember("fa:link-kalkulation:{$team->id}:{$concept->id}:" . ($outlet?->id ?? 0) . ":{$pax}", 300,
            fn () => self::auszug($this->costing->costConcept($team, $concept, $pax, $outlet)));
    }

    /** Baukasten: Selbstkosten einer frei zusammengestellten Auswahl. @return array<string,mixed>|null */
    public function auswahl(string $type, string $token, string $auswahl, int $pax): ?array
    {
        $quelle = $this->presentations->liveQuelle($type, $token);
        $team = $quelle !== null ? Team::find($quelle['team_id']) : null;
        if ($team === null || ! PraesentationsFinder::selbstkosten($quelle['snapshot']['resolved_design']['layout'] ?? [], ['baukasten'])) {
            return null;
        }
        $pax = max(1, min(self::MAX_PAX, $pax));
        $ziele = PraesentationsBaukasten::ziele($quelle['snapshot'], $auswahl, $pax);
        if ($ziele === []) {
            return null;
        }
        $outlet = $quelle['outlet_id'] !== null ? FoodAlchemistOutlet::visibleToTeam($team)->find($quelle['outlet_id']) : null;

        return Cache::remember('fa:link-auswahl:' . $team->id . ':' . ($outlet?->id ?? 0) . ':' . $pax . ':' . md5((string) json_encode($ziele)), 300,
            fn () => self::auszug($this->costing->costAuswahl($team, $ziele, $pax, $outlet)));
    }

    /** Lohn bleibt EINE Zeile, ohne „davon“-Aufschlüsselung (Dominique 24.12.2026). Nur Summen und Kostenzeilen; keine Rezepturen, Mengen oder Lieferanten.
     * Fehlende Daten meldet ein Signal ({@see \Platform\FoodAlchemist\Services\Pruefung\KalkulationLueckenService}), nicht der Link. */
    private static function auszug(array $k): array
    {
        return [
            'pax' => (int) $k['pax'],
            'selbstkosten' => round((float) $k['hk2'], 2),
            'zeilen' => array_values(array_map(fn ($z) => ['label' => (string) $z['label'], 'betrag' => round((float) $z['amount'], 2), 'stufe' => (string) $z['stage']],
                array_filter($k['cost_breakdown'], fn ($z) => ! in_array($z['stage'] ?? '', ['separat', 'detail'], true) && (($z['stage'] ?? '') === 'total' || abs((float) $z['amount']) >= 0.005)))),
            'gerichte' => array_values(array_map(fn ($g) => ['name' => (string) $g['gericht'], 'portionen' => $g['portionen'], 'betrag' => (float) $g['hk2']], $k['gerichte'])),
        ];
    }
}
