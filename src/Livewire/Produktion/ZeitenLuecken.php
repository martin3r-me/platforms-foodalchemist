<?php

namespace Platform\FoodAlchemist\Livewire\Produktion;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Platform\FoodAlchemist\Services\Produktion\ZeitenLueckenService;

/** Arbeitsliste „Zeiten und Behälter nachtragen“ ({@see ZeitenLueckenService}). Liest nur. */
class ZeitenLuecken extends Component
{
    private const JE_SEITE = 50;

    #[Url(as: 'luecke')]
    public string $luecke = '';

    #[Url(as: 'seite')]
    public int $seite = 1;

    public function waehle(string $code): void
    {
        $this->luecke = $this->luecke === $code ? '' : $code;
        $this->seite = 1;
    }

    public function blaettern(int $schritt): void
    {
        $this->seite = max(1, $this->seite + $schritt);
    }

    public function render(ZeitenLueckenService $svc)
    {
        if (! isset(ZeitenLueckenService::LUECKEN[$this->luecke])) {
            $this->luecke = '';
        }
        $team = Auth::user()?->currentTeamRelation;
        $this->seite = max(1, $this->seite);

        return view('foodalchemist::livewire.produktion.zeiten-luecken', [
            'bericht' => $team !== null ? $svc->bericht($team, null, $this->luecke ?: null, self::JE_SEITE, ($this->seite - 1) * self::JE_SEITE) : null,
            'jeSeite' => self::JE_SEITE,
        ])->layout(\Platform\FoodAlchemist\Support\FaShell::layout());
    }
}
