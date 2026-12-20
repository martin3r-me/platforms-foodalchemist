<?php

namespace Platform\FoodAlchemist\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Services\PricingCascadeService;

/**
 * Team-Preiskaskade (Darreichungen, Konzepte, Auto-Angebote) nach einer Kalkulations-Einstellung oder Preisklassen-Umstellung.
 *
 * Vorher lief die Kaskade als `dispatch(fn)->afterResponse()` im Web-Prozess. Mit VK nach Vollkosten (Lohn je Darreichung, 20.12.2026)
 * dauert sie länger als das Request-Zeitlimit: der Lauf brach nach ~150 von 1.104 Darreichungen still ab. Jetzt als Queue-Job mit
 * eigenem Zeitlimit; ohne echte Queue (Sync, Sandbox/Tests) direkt im Auftragsteam.
 */
class PreiseTeamNeuJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 3600;

    public int $tries = 2;

    public int $uniqueFor = 3600;

    public function __construct(public int $teamId) {}

    public function uniqueId(): string
    {
        return (string) $this->teamId;
    }

    public static function versenden(int $teamId): void
    {
        $job = new self($teamId);
        if (app('queue') instanceof \Illuminate\Support\Testing\Fakes\QueueFake || config('queue.connections.'.config('queue.default').'.driver') !== 'sync') {
            dispatch($job)->afterCommit();

            return;
        }
        app()->call([$job, 'handle']);
    }

    public function handle(PricingCascadeService $kaskade): void
    {
        \Platform\FoodAlchemist\Support\FaTeam::imTeam($this->teamId, fn () => $kaskade->recomputeTeam(Team::findOrFail($this->teamId)));
    }
}
