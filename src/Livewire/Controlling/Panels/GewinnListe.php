<?php

namespace Platform\FoodAlchemist\Livewire\Controlling\Panels;

use Livewire\Component;
use Platform\FoodAlchemist\Services\Preis\GewinnListeService;

/**
 * Preise gegen Vollkosten (Dominique 20.12.2026): Gewinn nach Vollkosten je Darreichung, Festpreise zuerst im Blick —
 * „Welche Festpreise liegen unter Ziel oder im Verlust?“. Nur lesend, Quelle {@see GewinnListeService}.
 */
class GewinnListe extends Component
{
    use \Platform\FoodAlchemist\Livewire\Controlling\Concerns\ControllingTeam;

    public string $modus = 'fixed';

    public string $ampel = '';

    public int $limit = 100;

    public function updated(string $feld): void
    {
        if (in_array($feld, ['modus', 'ampel'], true)) {
            $this->limit = 100;
        }
    }

    public function mehr(): void
    {
        $this->limit += 100;
    }

    public function render(GewinnListeService $svc)
    {
        $team = $this->team();
        $modus = in_array($this->modus, ['fixed', 'auto', 'alle'], true) ? $this->modus : 'fixed';
        $ampel = in_array($this->ampel, ['rot', 'gelb', 'gruen', 'offen', 'ohne_vk'], true) ? $this->ampel : null;

        return view('foodalchemist::livewire.controlling.panels.gewinn-liste', [
            'daten' => $team !== null ? $svc->liste($team, $modus, $ampel, [], 0, $this->limit) : null,
        ]);
    }
}
