<?php

namespace Platform\FoodAlchemist\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Platform\Core\Models\User;
use Platform\FoodAlchemist\Models\FoodAlchemistHandbuch;
use Platform\FoodAlchemist\Services\Ausgabe\HandbuchService;

/**
 * Baut den Handbuch-Snapshot im Hintergrund (Coding-Auftrag 24.12.2026: Foodbook 7 mit 68 Kapiteln brach im
 * Web-Aufruf nach rund 47 s ab). Erst wenn der Snapshot vollständig ist, wird er zum veröffentlichten Stand;
 * vorher zeigt ein vorhandener Link den alten Stand. Sync-Queue (Sandbox/Tests) ⇒ läuft inline.
 */
class HandbuchErstellenJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public int $handbuchId, public ?int $userId = null)
    {
    }

    public function handle(HandbuchService $service): void
    {
        $hb = FoodAlchemistHandbuch::find($this->handbuchId);
        if ($hb === null || $hb->erstellung_status !== HandbuchService::ERSTELLUNG_IN_ARBEIT) {
            return;   // inzwischen zurückgezogen oder gelöscht
        }
        $user = $this->userId !== null ? User::find($this->userId) : null;
        if ($user !== null) {
            Auth::login($user);   // freigabe.by und Team-Kontext wie im Web-Aufruf
        }
        try {
            $service->erstelle($hb);
        } catch (\Throwable $e) {
            Log::warning('Handbuch-Erstellung fehlgeschlagen', ['handbuch_id' => $this->handbuchId, 'fehler' => $e->getMessage()]);
            $service->erstellungFehlgeschlagen($hb, $e);
        }
    }

    /** Abbruch von außen (Zeitlimit, Speicher): Status nicht auf „in Arbeit“ hängen lassen. */
    public function failed(\Throwable $e): void
    {
        $hb = FoodAlchemistHandbuch::find($this->handbuchId);
        if ($hb !== null) {
            app(HandbuchService::class)->erstellungFehlgeschlagen($hb, $e);
        }
    }
}
