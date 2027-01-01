<?php

namespace Platform\FoodAlchemist\Livewire\Produktion;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Platform\FoodAlchemist\Enums\FaRolle;
use Platform\FoodAlchemist\Exceptions\FaRechtFehltException;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment;
use Platform\FoodAlchemist\Services\FaRechte;
use Platform\FoodAlchemist\Services\Produktion\KommissionService;
use Platform\FoodAlchemist\Support\FaShell;
use Platform\FoodAlchemist\Support\Profiltraeger;
use Platform\FoodAlchemist\Support\Suche;

/** Packlisten je Veranstaltung: anlegen, freigeben, auf dem Handy abhaken ({@see KommissionService}). */
class Kommissionen extends Component
{
    #[Url(as: 'liste')]
    public ?int $listeId = null;

    #[Url(as: 'status')]
    public string $statusFilter = '';

    public bool $anlegenOffen = false;

    public string $konzeptSuche = '';

    /** @var array<string,mixed> */
    public array $neu = [];

    /** @var array<string,mixed> */
    public array $kopf = [];

    /** @var array<int|string,array<string,mixed>> je Position: gepackt, grund, temp, moment, soll, einheit, entscheid_grund */
    public array $eingabe = [];

    public string $messer = '';

    /** @var array<string,mixed> */
    public array $zusatz = ['art' => 'equipment'];

    public ?string $fehler = null;

    public function mount(): void
    {
        $this->messer = (string) (Auth::user()?->name ?? '');
        $this->kopfLaden();
    }

    public function oeffnen(int $id): void
    {
        $this->listeId = $id;
        $this->reset('eingabe', 'fehler', 'anlegenOffen');
        $this->kopfLaden();
    }

    public function schliessen(): void
    {
        $this->reset('listeId', 'eingabe', 'kopf', 'fehler');
    }

    public function anlegen(): void
    {
        $this->tue(function (KommissionService $svc, $team, $uid) {
            $k = $svc->anlegen($team, array_filter($this->neu, fn ($v) => $v !== null && $v !== ''), $uid);
            $this->reset('neu', 'konzeptSuche');
            $this->oeffnen((int) $k->id);
        });
    }

    public function kopfSpeichern(): void
    {
        $this->tue(fn (KommissionService $svc, $team, $uid) => $svc->aendern($team, (int) $this->listeId, $this->kopf, $uid));
        $this->fehler === null && $this->kopfLaden();
    }

    public function neuRechnen(): void
    {
        $this->tue(fn (KommissionService $svc, $team, $uid) => $svc->neuRechnen($team, (int) $this->listeId, $uid));
    }

    public function statusSetzen(string $status): void
    {
        $this->tue(fn (KommissionService $svc, $team, $uid) => $svc->status($team, (int) $this->listeId, $status, $uid));
    }

    /** Ein Tipp = volle Menge gepackt; noch ein Tipp nimmt es zurück. */
    public function abhaken(int $posId): void
    {
        $this->tue(function (KommissionService $svc, $team, $uid) use ($posId) {
            $p = $svc->finde($team, (int) $this->listeId)->positionen->firstWhere('id', $posId) ?? throw new \RuntimeException('Position nicht gefunden.');
            $svc->positionAendern($team, (int) $this->listeId, $posId, ['gepackt' => $p->gepackt === null ? $p->soll : null], $uid);
        });
    }

    public function teilmenge(int $posId): void
    {
        $e = $this->eingabe[$posId] ?? [];
        $this->position($posId, ['gepackt' => $e['gepackt'] ?? null, 'fehl_grund' => $e['grund'] ?? null]);
    }

    public function sollSetzen(int $posId): void
    {
        $e = $this->eingabe[$posId] ?? [];
        $this->position($posId, ['soll' => $e['soll'] ?? null] + (trim((string) ($e['einheit'] ?? '')) !== '' ? ['einheit' => $e['einheit']] : []));
    }

    public function zoneSetzen(int $posId, string $zone): void
    {
        $this->position($posId, ['zone' => $zone]);
    }

    public function lieferartSetzen(int $posId, string $lieferart): void
    {
        $this->position($posId, ['lieferart' => $lieferart]);
    }

    public function streichen(int $posId, bool $gestrichen): void
    {
        $this->position($posId, ['gestrichen' => $gestrichen]);
    }

    public function temperaturSpeichern(int $posId): void
    {
        $e = $this->eingabe[$posId] ?? [];
        $this->tue(function (KommissionService $svc, $team, $uid) use ($posId, $e) {
            $svc->temperatur($team, (int) $this->listeId, $posId, ['temperatur_c' => $e['temp'] ?? null, 'moment' => ($e['moment'] ?? '') ?: 'packen', 'gemessen_von' => $this->messer], $uid);
            unset($this->eingabe[$posId]);
        });
    }

    public function sperre(int $posId, string $entscheidung): void
    {
        $grund = (string) ($this->eingabe[$posId]['entscheid_grund'] ?? '');
        $this->tue(function (KommissionService $svc, $team, $uid) use ($posId, $entscheidung, $grund) {
            $svc->sperreEntscheiden($team, (int) $this->listeId, $posId, $entscheidung, $this->messer, $grund, (int) $uid);
            unset($this->eingabe[$posId]);
        });
    }

    public function zusatzHinzu(): void
    {
        $this->tue(function (KommissionService $svc, $team, $uid) {
            $svc->positionHinzu($team, (int) $this->listeId, $this->zusatz, $uid);
            $this->zusatz = ['art' => $this->zusatz['art'] ?? 'equipment'];
        });
    }

    public function render(KommissionService $svc)
    {
        $team = Auth::user()?->currentTeamRelation;
        $detail = null;
        if ($team !== null && $this->listeId !== null) {
            try {
                $detail = $svc->zeigen($team, $this->listeId);
            } catch (\RuntimeException $e) {
                $this->listeId = null;
                $this->fehler = $e->getMessage();
            }
        }

        return view('foodalchemist::livewire.produktion.kommissionen', [
            'team' => $team,
            'd' => $detail,
            'listen' => $team !== null && $detail === null ? $svc->liste($team, $this->statusFilter ?: null)->map(fn ($k) => KommissionService::kopfzeile($k)) : collect(),
            'konzepte' => $team !== null && $this->anlegenOffen ? FoodAlchemistConcept::visibleToTeam($team)
                ->when(trim($this->konzeptSuche) !== '', fn ($q) => Suche::like($q, 'name', $this->konzeptSuche))->orderBy('name')->limit(50)->get(['id', 'name']) : collect(),
            'posten' => $team !== null && $detail !== null ? FoodAlchemistProductionStation::visibleToTeam($team)->where('is_inactive', false)->orderBy('name')->get(['id', 'name']) : collect(),
            'geraete' => $team !== null && $detail !== null ? $this->geraete($team) : collect(),
            'schreibbar' => $team !== null && app(FaRechte::class)->darf(Auth::user(), $team, FaRolle::Kuratieren),
        ])->layout(FaShell::layout());
    }

    private function geraete($team)
    {
        return FoodAlchemistVocabKochequipment::visibleToTeam($team)
            ->whereIn('id', \Illuminate\Support\Facades\DB::table('foodalchemist_team_profile_equipment')->where(Profiltraeger::team($team)->schluessel())
                ->whereNull('deleted_at')->where('status', 'vorhanden')->select('equipment_id'))
            ->orderBy('name')->get(['id', 'name']);
    }

    private function position(int $posId, array $daten): void
    {
        $this->tue(function (KommissionService $svc, $team, $uid) use ($posId, $daten) {
            $svc->positionAendern($team, (int) $this->listeId, $posId, $daten, $uid);
            unset($this->eingabe[$posId]);
        });
    }

    private function kopfLaden(): void
    {
        $team = Auth::user()?->currentTeamRelation;
        if ($team === null || $this->listeId === null) {
            return;
        }
        try {
            $k = app(KommissionService::class)->finde($team, $this->listeId);
        } catch (\RuntimeException) {
            return;
        }
        $this->kopf = $k->only(['ort', 'ausgabe_zeit', 'abfahrt_zeit', 'aufbau_zeit', 'station_id', 'verantwortlich', 'arbeitszeit_min', 'notiz', 'lieferart'])
            + ['plan_date' => $k->plan_date?->toDateString()];
    }

    private function tue(callable $fn): void
    {
        $this->fehler = null;
        $team = Auth::user()?->currentTeamRelation;
        if ($team === null) {
            return;
        }
        try {
            $fn(app(KommissionService::class), $team, Auth::id());
        } catch (FaRechtFehltException|\RuntimeException $e) {
            $this->fehler = $e->getMessage();
        }
    }
}
