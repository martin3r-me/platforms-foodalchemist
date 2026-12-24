<?php

namespace Platform\FoodAlchemist\Livewire\Concerns;

use Platform\FoodAlchemist\Services\Plattform\BildFokusService;

/** Bildausschnitt per Klick ins Bild ({@see BildFokusService}); Ansicht: x-fa::bild-fokus. Braucht `team()`. */
trait SetztBildFokus
{
    public ?string $bildFokusFehler = null;

    public function bildFokusSetzen(string $ziel, int $id, int $x, int $y): void
    {
        $this->bildFokusFehler = null;
        try {
            app(BildFokusService::class)->setze($this->team(), $ziel, $id, $x, $y);
        } catch (\RuntimeException $e) {
            $this->bildFokusFehler = $e->getMessage();
        }
    }

    /** @return array{x:int, y:int} */
    private function bildFokus(mixed $contextFileId, mixed $pfad): array
    {
        return app(BildFokusService::class)->fuer($contextFileId, $pfad);
    }
}
