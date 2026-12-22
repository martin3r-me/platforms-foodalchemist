<?php

namespace Platform\FoodAlchemist\Livewire\Recipes;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService;

/**
 * Stufe 4 · Block „Haltbarmachung“ im Basisrezept-Editor: Varianten (Verfahren, Haltbarkeit, Standard) und die Schritte nach
 * der Herstellung. Teilt sich die Bearbeitungssperre des Rezept-Editors (Ziel 'recipe'), schreibt nur über den HaltbarmachungService.
 */
class HaltbarmachungEditor extends Component
{
    use \Platform\FoodAlchemist\Livewire\Concerns\MitBearbeitungssperre;

    public ?int $recipeId = null;

    public ?string $fehler = null;

    public ?string $neuesVerfahren = null;

    /** variante_id → Tage (Puffer fürs Eingabefeld) */
    public array $tage = [];

    /** variante_id → list<{text, zeit_art, zeit_min, zeit_je_kg_min}> (Puffer der Schritte) */
    public array $schritte = [];

    protected function sperrZiel(): ?array
    {
        return $this->recipeId !== null ? ['recipe', $this->recipeId] : null;
    }

    protected function sperrFreiExtra(): array
    {
        return ['neuLaden'];
    }

    public function mount(?int $recipeId = null): void
    {
        $this->recipeId = $recipeId;
        $this->neuLaden();
    }

    public function neuLaden(): void
    {
        if ($this->recipeId === null || ($team = $this->team()) === null) {
            return;
        }
        $this->tage = [];
        $this->schritte = [];
        try {
            foreach ($this->svc()->variantenFuerRezept($team, $this->recipeId) as $v) {
                $this->tage[$v['id']] = $v['haltbarkeit_tage'];
                $this->schritte[$v['id']] = collect($v['schritte'])->map(fn ($s) => [
                    'text' => $s['text'], 'zeit_art' => $s['zeit_art'], 'zeit_min' => $s['zeit_min'], 'zeit_je_kg_min' => $s['zeit_je_kg_min'],
                ])->all();
            }
        } catch (\Throwable $e) {
            $this->fehler = $e->getMessage();
        }
    }

    public function hinzufuegen(): void
    {
        if (! $this->neuesVerfahren) {
            $this->fehler = 'Bitte ein Verfahren wählen.';

            return;
        }
        $this->tun(fn ($team) => $this->svc()->varianteSpeichern($team, (int) $this->recipeId, ['verfahren_id' => (int) $this->neuesVerfahren]));
        $this->neuesVerfahren = null;
    }

    public function tageSpeichern(int $varianteId): void
    {
        $this->tun(fn ($team) => $this->svc()->varianteSpeichern($team, (int) $this->recipeId,
            ['verfahren_id' => $this->verfahrenId($varianteId), 'haltbarkeit_tage' => $this->tage[$varianteId] ?? null]));
    }

    public function standardSetzen(int $varianteId): void
    {
        $this->tun(fn ($team) => $this->svc()->varianteSpeichern($team, (int) $this->recipeId,
            ['verfahren_id' => $this->verfahrenId($varianteId), 'is_standard' => true]));
    }

    public function entfernen(int $varianteId): void
    {
        $this->tun(fn ($team) => $this->svc()->varianteEntfernen($team, $varianteId));
    }

    public function schrittHinzufuegen(int $varianteId): void
    {
        $this->schritte[$varianteId][] = ['text' => '', 'zeit_art' => 'je_durchgang', 'zeit_min' => null, 'zeit_je_kg_min' => null];
    }

    public function schrittEntfernen(int $varianteId, int $index): void
    {
        unset($this->schritte[$varianteId][$index]);
        $this->schritte[$varianteId] = array_values($this->schritte[$varianteId]);
    }

    public function schritteSpeichern(int $varianteId): void
    {
        $rows = collect($this->schritte[$varianteId] ?? [])->filter(fn ($s) => trim((string) ($s['text'] ?? '')) !== '')->values()->all();
        $this->tun(fn ($team) => $this->svc()->schritteSetzen($team, $varianteId, $rows));
    }

    private function tun(callable $tat): void
    {
        $this->fehler = null;
        if (($team = $this->team()) === null || $this->recipeId === null) {
            return;
        }
        try {
            $tat($team);
            $this->neuLaden();
            $this->dispatch('fa-saved');
        } catch (\Throwable $e) {
            $this->fehler = $e->getMessage();
        }
    }

    private function verfahrenId(int $varianteId): int
    {
        $v = collect($this->svc()->variantenFuerRezept($this->team(), (int) $this->recipeId))->firstWhere('id', $varianteId)
            ?? throw new \InvalidArgumentException('Haltbarmachung nicht gefunden.');

        return (int) $v['verfahren_id'];
    }

    private function team()
    {
        return Auth::user()?->currentTeamRelation;
    }

    private function svc(): HaltbarmachungService
    {
        return app(HaltbarmachungService::class);
    }

    public function render()
    {
        $team = $this->team();
        $varianten = [];
        $verfahren = collect();
        if ($team !== null && $this->recipeId !== null) {
            try {
                $varianten = $this->svc()->variantenFuerRezept($team, $this->recipeId);
            } catch (\Throwable $e) {
                $this->fehler ??= $e->getMessage();
            }
            $belegt = array_column($varianten, 'verfahren_id');
            $verfahren = $this->svc()->verfahren($team)->reject(fn ($v) => $v->status === 'gesperrt' || in_array((int) $v->id, $belegt, true));
        }

        return view('foodalchemist::livewire.recipes.haltbarmachung-editor', [
            'varianten' => $varianten,
            'verfahrenFrei' => $verfahren,
        ]);
    }
}
