<?php

namespace Platform\FoodAlchemist\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\Pruefung\KalkulationLueckenService;

/**
 * Rechnet die Angebote eines Links mit Selbstkosten durch und meldet fehlende Daten als ein Signal. In Etappen von rund 30 s
 * (ein Angebot kann über 10 s brauchen, die Queue vergibt Jobs nach 90 s neu); der Zwischenstand reist im nächsten Job mit.
 */
class KalkulationLueckenJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 80;

    public int $tries = 1;

    private const ETAPPE_S = 30;

    /**
     * @param  list<int>|null  $offen  null = Anfang, dann die noch nicht gerechneten Konzepte
     * @param  array<string, int>  $ursachen
     */
    public function __construct(public string $type, public int $id, public ?array $offen = null, public array $ursachen = [], public int $angebote = 0) {}

    public function handle(KalkulationLueckenService $service): void
    {
        $offen = $this->offen ?? $service->konzepte($this->type, $this->id);
        $klasse = KalkulationLueckenService::dokumente()[$this->type] ?? null;
        $team = $klasse !== null ? Team::find($klasse::query()->whereKey($this->id)->value('team_id')) : null;
        if ($team === null || ($offen === [] && $this->offen === null)) {
            return;   // Link zeigt keine Selbstkosten (mehr)
        }
        $start = microtime(true);
        while ($offen !== [] && microtime(true) - $start < self::ETAPPE_S) {
            $conceptId = (int) array_shift($offen);
            try {
                $gefunden = $service->ursachen($team, $conceptId);
            } catch (\Throwable $e) {
                Log::warning('Kalkulations-Prüfung übersprungen', ['concept_id' => $conceptId, 'fehler' => $e->getMessage()]);

                continue;
            }
            $this->angebote += $gefunden !== [] ? 1 : 0;
            foreach ($gefunden as $u) {
                $this->ursachen[$u] = ($this->ursachen[$u] ?? 0) + 1;
            }
        }
        if ($offen !== []) {
            self::dispatch($this->type, $this->id, $offen, $this->ursachen, $this->angebote);

            return;
        }
        $service->melde($this->type, $this->id, $this->ursachen, $this->angebote);
    }
}
