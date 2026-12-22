<?php

namespace Platform\FoodAlchemist\Livewire\Settings;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\FoodAlchemist\Enums\FaRolle;
use Platform\FoodAlchemist\Exceptions\FaRechtFehltException;
use Platform\FoodAlchemist\Exceptions\GeerbtNurLesenException;
use Platform\FoodAlchemist\Exceptions\NichtGefundenException;
use Platform\FoodAlchemist\Services\FaRechte;
use Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService;

/**
 * Stufe 4 Auto-Produktionsplaner · Verfahren der Haltbarmachung pflegen und freigeben.
 *
 * Hier und nur hier gibt ein Mensch ein Verfahren frei (FA-Stufe „freigeben“). Agenten legen über MCP höchstens Entwürfe
 * an. Erst freigegebene Verfahren wirken im Produktionsplaner. Wer Grenzen ändert, setzt das Verfahren zurück auf Entwurf.
 */
class Haltbarmachung extends Component
{
    use Concerns\MitEinstellungsSperre;

    protected function sperrBereich(): string
    {
        return 'haltbarmachung';
    }

    private const LEER = ['name' => '', 'lagerart' => 'gekuehlt', 'max_temp_c' => '', 'max_haltbarkeit_tage' => '', 'nach_oeffnen_tage' => '',
        'auftau_tage' => '', 'erhitzung' => '', 'ph_pflicht' => false, 'ph_grenzwert' => '', 'quelle' => '', 'vorlage_schritte' => []];

    /** @var array<string, mixed> */
    public array $form = self::LEER;

    public ?int $bearbeitenId = null;

    public ?int $betroffenId = null;

    public ?string $fehler = null;

    public ?string $meldung = null;

    public function speichern(): void
    {
        $this->fehler = $this->meldung = null;
        $form = $this->form;
        // leere Zeilen (nichts eingetragen) still verwerfen, statt mit „Text fehlt“ zu scheitern
        $form['vorlage_schritte'] = array_values(array_filter((array) ($form['vorlage_schritte'] ?? []),
            fn ($r) => trim((string) ($r['text'] ?? '')) !== '' || ($r['zeit_min'] ?? '') !== ''));
        $v = $this->versuche(fn ($svc, $team) => $svc->verfahrenSpeichern($team, $form, $this->bearbeitenId));
        if ($v !== null) {
            $this->meldung = $v->status === 'entwurf'
                ? "„{$v->name}“ gespeichert. Es ist ein Entwurf und wirkt erst nach der Freigabe."
                : "„{$v->name}“ gespeichert.";
            $this->abbrechen();
        }
    }

    public function bearbeiten(int $id): void
    {
        $team = Auth::user()?->currentTeamRelation;
        $v = $team !== null ? app(HaltbarmachungService::class)->verfahren($team)->firstWhere('id', $id) : null;
        if ($v === null) {
            return;
        }
        $this->bearbeitenId = $id;
        $this->form = array_merge(self::LEER, array_map(fn ($x) => $x ?? '', $v->only(array_keys(self::LEER))));
        $this->form['ph_pflicht'] = (bool) $v->ph_pflicht;
        $this->form['vorlage_schritte'] = array_map(fn ($r) => [
            'text' => (string) ($r['text'] ?? ''), 'zeit_art' => (string) ($r['zeit_art'] ?? 'je_durchgang'),
            'zeit_min' => $r['zeit_min'] ?? '', 'zeit_je_kg_min' => $r['zeit_je_kg_min'] ?? '',
        ], array_values((array) ($v->vorlage_schritte ?? [])));
    }

    public function vorlageHinzufuegen(): void
    {
        $this->form['vorlage_schritte'][] = ['text' => '', 'zeit_art' => 'je_durchgang', 'zeit_min' => '', 'zeit_je_kg_min' => ''];
    }

    public function vorlageEntfernen(int $i): void
    {
        unset($this->form['vorlage_schritte'][$i]);
        $this->form['vorlage_schritte'] = array_values($this->form['vorlage_schritte']);
    }

    public function vorlageHoch(int $i): void
    {
        if ($i > 0 && isset($this->form['vorlage_schritte'][$i])) {
            $l = $this->form['vorlage_schritte'];
            [$l[$i - 1], $l[$i]] = [$l[$i], $l[$i - 1]];
            $this->form['vorlage_schritte'] = $l;
        }
    }

    public function abbrechen(): void
    {
        $this->bearbeitenId = null;
        $this->form = self::LEER;
    }

    public function freigeben(int $id): void
    {
        $this->fehler = $this->meldung = null;
        $v = $this->versuche(fn ($svc, $team) => $svc->freigeben($team, $id, Auth::user()));
        if ($v !== null) {
            $this->meldung = "„{$v->name}“ ist freigegeben. Der Produktionsplaner nutzt es ab jetzt.";
        }
    }

    public function sperren(int $id): void
    {
        $this->fehler = $this->meldung = null;
        $v = $this->versuche(fn ($svc, $team) => $svc->sperren($team, $id));
        if ($v !== null) {
            $this->meldung = "„{$v->name}“ ist gesperrt. Der Planer nutzt es nicht mehr.";
            $this->betroffenId = $id;   // Regel 5: sofort zeigen, was daran hängt
        }
    }

    public function betroffeneZeigen(?int $id): void
    {
        $this->betroffenId = $this->betroffenId === $id ? null : $id;
    }

    private function versuche(callable $aktion): mixed
    {
        $team = Auth::user()?->currentTeamRelation;
        if ($team === null) {
            $this->fehler = 'Kein Team.';

            return null;
        }
        try {
            return $aktion(app(HaltbarmachungService::class), $team);
        } catch (FaRechtFehltException $e) {
            $this->fehler = 'Freigeben darf nur, wer in diesem Team das Recht „freigeben“ hat.';
        } catch (GeerbtNurLesenException $e) {
            $this->fehler = 'Dieses Verfahren kommt aus dem Oberteam und ist hier nur lesbar.';
        } catch (NichtGefundenException|\InvalidArgumentException $e) {
            $this->fehler = $e->getMessage();
        }

        return null;
    }

    public function render()
    {
        $team = Auth::user()?->currentTeamRelation;
        $svc = app(HaltbarmachungService::class);

        return view('foodalchemist::livewire.settings.haltbarmachung', [
            'sperr' => $this->sperrZustand(),
            'verfahren' => $team !== null ? $svc->verfahren($team) : collect(),
            'eigenesTeamId' => $team?->id,
            'darfFreigeben' => $team !== null && app(FaRechte::class)->darf(Auth::user(), $team, FaRolle::Freigeben),
            'betroffen' => $team !== null && $this->betroffenId !== null ? $svc->betroffene($team, $this->betroffenId) : null,
            'lagerarten' => ['gekuehlt' => 'Gekühlt', 'tiefgekuehlt' => 'Tiefgekühlt', 'trocken' => 'Ungekühlt (trocken)'],
        ]);
    }
}
