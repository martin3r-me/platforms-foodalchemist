<?php

namespace Platform\FoodAlchemist\Livewire\Concerns;

use Illuminate\Support\Facades\Auth;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Produktion\RezeptProduktionsSicht;
use Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService;

/**
 * Spec Geräte/Ansatz §9 — der Block „Produktion: Geräte, Zeiten, Lohn" im Rezept-Modal (Reiter Zubereitung).
 *
 * Wichtig ist der Stand-Schutz: Schritt-Editor und KI schreiben Zeitfelder und Geräte am Rezept, während das Modal offen ist.
 * Ein Speichern des Modals schickt diese Felder darum nur, wenn sie IM FORMULAR geändert wurden (gegenüber dem geladenen
 * Stand) — sonst überschriebe ein alter Formularwert die frisch aus den Schritten gerechnete Zeit und machte sie „manuell".
 */
trait HatRezeptProduktion
{
    /** Geladener Stand der Produktionsfelder (Vergleich beim Speichern). */
    public array $produktionGeladen = [];

    /** Eigene Menge für die Vorschau (kg), leer = nur 10 kg, Standardansatz, 600 kg. */
    public string $vorschauKg = '';

    /** Felder, die nur mitgehen, wenn sie im Formular geändert wurden. */
    private const PRODUKTION_FELDER = ['work_time_min', 'setup_time_min', 'variable_work_time_min', 'variable_work_time_basis',
        'standzeit_min', 'batch_max_kg', 'batch_max_pieces', 'ansatz_min_kg', 'equipment_ids', 'geraete_pivot', 'standard_geraet'];

    protected function produktionLaden(FoodAlchemistRecipe $r): void
    {
        $pivot = app(RezeptProduktionsSicht::class)->pivot($r);
        $this->form['geraete_pivot'] = collect($pivot)->map(fn ($p) => ['fuellgrad_pct' => $p['fuellgrad_pct']])->all();
        $this->form['standard_geraet'] = (string) (collect($pivot)->filter(fn ($p) => $p['ist_standard'])->keys()->first() ?? '');
        $this->produktionGeladen = array_intersect_key($this->form, array_flip(self::PRODUKTION_FELDER));
    }

    /**
     * Eingabe fürs Speichern: unveränderte Produktionsfelder fallen weg; Geräte gehen als `geraete` mit Füllgrad und Standard.
     *
     * @param  array<string, mixed>  $in
     * @return array<string, mixed>
     */
    protected function produktionEingabe(array $in, bool $warNeu): array
    {
        $geaendert = fn (string $k) => $warNeu || json_encode($this->norm($this->form[$k] ?? null)) !== json_encode($this->norm($this->produktionGeladen[$k] ?? null));
        $geraeteNeu = $geaendert('equipment_ids') || $geaendert('geraete_pivot') || $geaendert('standard_geraet');
        foreach (self::PRODUKTION_FELDER as $k) {
            if (! $geaendert($k) && array_key_exists($k, $in)) {
                unset($in[$k]);
            }
        }
        unset($in['geraete_pivot'], $in['standard_geraet']);
        if (! $warNeu && $geraeteNeu) {
            $std = (string) ($this->form['standard_geraet'] ?? '');
            $in['geraete'] = array_map(fn ($id) => [
                'equipment_id' => (int) $id,
                'fuellgrad_pct' => is_numeric($this->form['geraete_pivot'][(string) $id]['fuellgrad_pct'] ?? null) ? (int) $this->form['geraete_pivot'][(string) $id]['fuellgrad_pct'] : null,
                'ist_standard' => $std !== '' && $std === (string) $id,
            ], array_values((array) ($this->form['equipment_ids'] ?? [])));
            unset($in['equipment_ids']);
        }

        return $in;
    }

    /** Zeitfelder wieder aus den Schritten rechnen (hebt „manuell" auf). */
    public function zeitenAusSchritten(): void
    {
        $team = Auth::user()?->currentTeamRelation;
        $r = $this->sichtbaresRezept();
        if ($r === null || $team === null || (int) $r->team_id !== (int) $team->id) {
            return;
        }
        app(RezeptZeitenService::class)->ausSchrittenRechnen($r);
        $this->zeitfelderUebernehmen($r->fresh());
    }

    /** Nach Schritt-Speichern (Event des Schritt-Editors) die Zeitfelder neu lesen — sie kommen aus den Schritten. */
    #[\Livewire\Attributes\On('schritte-gespeichert')]
    public function produktionFelderNeuLaden(?int $recipeId = null): void
    {
        if ($this->recipeId === null || ($recipeId !== null && $recipeId !== (int) $this->recipeId)) {
            return;
        }
        $r = $this->sichtbaresRezept();
        if ($r !== null) {
            $this->zeitfelderUebernehmen($r);
        }
    }

    private function zeitfelderUebernehmen(FoodAlchemistRecipe $r): void
    {
        foreach (['work_time_min', 'setup_time_min', 'variable_work_time_min', 'standzeit_min'] as $k) {
            $this->form[$k] = $r->{$k};
            $this->produktionGeladen[$k] = $r->{$k};
        }
        $this->form['variable_work_time_basis'] = $r->variable_work_time_basis ?: 'kg';
        $this->produktionGeladen['variable_work_time_basis'] = $this->form['variable_work_time_basis'];
    }

    /** @return array<string, mixed>|null */
    protected function produktionSicht(): ?array
    {
        $team = Auth::user()?->currentTeamRelation;
        $r = $this->sichtbaresRezept();
        if ($r === null || $team === null) {
            return null;
        }
        $kg = trim(str_replace(',', '.', $this->vorschauKg));

        return app(RezeptProduktionsSicht::class)->fuer($team, $r, is_numeric($kg) && (float) $kg > 0 ? min(100000.0, (float) $kg) : null);
    }

    /** Das Rezept des Modals, nur wenn es fürs aktive Team sichtbar ist (Spec 84). */
    private function sichtbaresRezept(): ?FoodAlchemistRecipe
    {
        $team = Auth::user()?->currentTeamRelation;

        return $this->recipeId !== null && $team !== null ? FoodAlchemistRecipe::visibleToTeam($team)->find($this->recipeId) : null;
    }

    private function norm(mixed $v): mixed
    {
        if (is_array($v)) {
            ksort($v);

            return array_map(fn ($x) => $this->norm($x), $v);
        }

        return $v === '' ? null : (is_numeric($v) ? (float) $v : $v);
    }
}
