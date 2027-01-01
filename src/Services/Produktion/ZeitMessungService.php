<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Exceptions\GeerbtNurLesenException;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep as Schritt;
use Platform\FoodAlchemist\Models\FoodAlchemistZeitMessung;

/**
 * Gemessene Zeiten (Dominique 01.01.2027). Eine Messung ändert nie ein Rezept. Ab {@see AB_MESSUNGEN} Messungen je Bezug und Einheit
 * steht der Median als Vorschlag da; übernehmen muss ihn ein Mensch (recipe_steps.PUT mit zeit_quelle=gemessen bzw. der Knopf im Editor).
 */
class ZeitMessungService
{
    public const AB_MESSUNGEN = 3;

    public const SCHRITT = 'schritt';

    /** Einheiten je Bezug. Schritt: kg → Minuten je kg, sonst feste Minuten. */
    public const EINHEITEN_SCHRITT = ['kg', 'durchgang', 'auftrag'];

    public const EINHEITEN_DARREICHUNG = ['behaelter', 'glas', 'portion', 'auftrag'];

    public const TAETIGKEITEN = [self::SCHRITT, 'abfuellen', 'packen', 'anrichten'];

    /** @param array<string,mixed> $daten */
    public function erfassen(Team $team, int $recipeId, array $daten, ?int $userId = null): FoodAlchemistZeitMessung
    {
        $recipe = $this->eigenesRezept($team, $recipeId);
        $stepId = (int) ($daten['step_id'] ?? 0);
        $taetigkeit = (string) (($daten['taetigkeit'] ?? null) ?: self::SCHRITT);
        if (! in_array($taetigkeit, self::TAETIGKEITEN, true)) {
            throw new \RuntimeException('taetigkeit: '.implode(' | ', self::TAETIGKEITEN).'.');
        }
        $step = null;
        if ($taetigkeit === self::SCHRITT) {
            $step = Schritt::where('recipe_id', $recipe->id)->ebene(Schritt::EBENE_PRODUKTION)->whereKey($stepId)->first();
            if ($step === null || $recipe->is_sales_recipe) {
                throw new \RuntimeException('step_id: Produktionsschritt dieses Basisrezepts angeben.');
            }
        } elseif (! $recipe->is_sales_recipe) {
            throw new \RuntimeException('Abfüllen, Packen und Anrichten werden am Gericht gemessen, nicht am Basisrezept.');
        }
        $einheiten = $step !== null ? self::EINHEITEN_SCHRITT : self::EINHEITEN_DARREICHUNG;
        $einheit = (string) ($daten['einheit'] ?? '');
        if (! in_array($einheit, $einheiten, true)) {
            throw new \RuntimeException('einheit: '.implode(' | ', $einheiten).'.');
        }
        $datum = $this->datum($daten['gemessen_am'] ?? null);

        return FoodAlchemistZeitMessung::create([
            'team_id' => $team->id, 'recipe_id' => $recipe->id, 'step_id' => $step?->id, 'taetigkeit' => $taetigkeit,
            'bezug_text' => $step !== null ? mb_strimwidth((string) $step->text, 0, 250, '…') : null,
            'menge' => $this->zahl($daten['menge'] ?? null, 'menge', 999999), 'einheit' => $einheit,
            'minuten' => $this->zahl($daten['minuten'] ?? null, 'minuten', 99999),
            'personen' => $this->zahl(($daten['personen'] ?? null) ?: 1, 'personen', 20),
            'gemessen_am' => $datum, 'notiz' => mb_substr(trim((string) ($daten['notiz'] ?? '')), 0, 500) ?: null, 'user_id' => $userId,
        ]);
    }

    public function loeschen(Team $team, int $id): void
    {
        FoodAlchemistZeitMessung::where('team_id', $team->id)->findOrFail($id)->delete();
    }

    /** @return Collection<int, FoodAlchemistZeitMessung> */
    public function liste(Team $team, int $recipeId): Collection
    {
        return FoodAlchemistZeitMessung::where('team_id', $team->id)->where('recipe_id', $recipeId)->orderByDesc('gemessen_am')->orderByDesc('id')->get();
    }

    /**
     * Median je Bezug und Einheit. `vorschlag` ist erst ab drei Messungen gesetzt; er gilt für die Personenzahl, die am Schritt steht
     * (Lohn = Zeit × Personen), `personenminuten_je_einheit` für eine Person.
     *
     * @return list<array<string,mixed>>
     */
    public function auswertung(Team $team, int $recipeId): array
    {
        $steps = Schritt::where('recipe_id', $recipeId)->ebene(Schritt::EBENE_PRODUKTION)->get()->keyBy('id');

        return $this->liste($team, $recipeId)->groupBy(fn ($m) => $m->taetigkeit.'|'.$m->step_id.'|'.$m->einheit)->map(function (Collection $g) use ($steps) {
            $m = $g->first();
            $step = $m->step_id !== null ? $steps->get($m->step_id) : null;
            $pm = (float) $g->map(fn ($x) => $x->minuten * $x->personen / $x->menge)->median();
            $zeile = ['taetigkeit' => $m->taetigkeit, 'step_id' => $m->step_id, 'bezug' => $step->text ?? $m->bezug_text, 'einheit' => $m->einheit,
                'messungen' => $g->count(), 'personenminuten_je_einheit' => round($pm, 3), 'vorschlag' => null];
            if ($g->count() < self::AB_MESSUNGEN) {
                return $zeile + ['hinweis' => sprintf('Noch %d Messung(en) bis zum Vorschlag.', self::AB_MESSUNGEN - $g->count())];
            }
            if ($m->taetigkeit === self::SCHRITT && $step === null) {
                return $zeile + ['hinweis' => 'Der Schritt wurde inzwischen ersetzt.'];
            }
            $personen = max(0.01, (float) ($step?->personen ?: 1));
            $zeile['vorschlag'] = $step === null
                ? ['minuten_je_einheit' => round($pm, 3)]
                : ['feld' => $feld = $m->einheit === 'kg' ? 'zeit_je_kg_min' : 'zeit_fix_min', 'wert' => round($pm / $personen, $m->einheit === 'kg' ? 3 : 2),
                    'heute' => $step->{$feld}, 'personen' => $personen, 'quelle_heute' => $step->zeit_quelle];

            return $zeile;
        })->values()->all();
    }

    /**
     * Durchlaufzeit aus Produktionsaufträgen: Start bis fertig samt Unterbrechungen. Keine Arbeitszeit, deshalb nie ein Vorschlag.
     * Zählt nur Zeilen mit beiden Zeitstempeln.
     *
     * @return array{zeilen:int, median_min:float|null}
     */
    public function durchlauf(Team $team, int $recipeId): array
    {
        $min = DB::table('foodalchemist_production_order_lines')->where('team_id', $team->id)->where('recipe_id', $recipeId)->whereNull('deleted_at')
            ->whereNotNull('started_at')->whereNotNull('done_at')->whereColumn('done_at', '>', 'started_at')->get(['started_at', 'done_at'])
            ->map(fn ($z) => Carbon::parse($z->started_at)->diffInSeconds(Carbon::parse($z->done_at), true) / 60);

        return ['zeilen' => $min->count(), 'median_min' => $min->isEmpty() ? null : round((float) $min->median(), 1)];
    }

    /** Vorschlag eines Schritts übernehmen: ausdrücklicher Klick eines Menschen, Quelle wird `gemessen`. */
    public function uebernehmen(Team $team, int $recipeId, int $stepId, string $einheit): void
    {
        $recipe = $this->eigenesRezept($team, $recipeId);
        $v = collect($this->auswertung($team, $recipeId))->first(fn ($z) => $z['step_id'] === $stepId && $z['einheit'] === $einheit)['vorschlag'] ?? null;
        if ($v === null) {
            throw new \RuntimeException('Für diesen Schritt gibt es noch keinen Vorschlag (mindestens '.self::AB_MESSUNGEN.' Messungen).');
        }
        $step = Schritt::where('recipe_id', $recipeId)->findOrFail($stepId);
        $zeile = ['id' => $stepId, $v['feld'] => $v['wert']];
        if ($step->zeit_art === null) {
            $zeile['zeit_art'] = $einheit === 'durchgang' ? Schritt::ZEIT_JE_DURCHGANG : Schritt::ZEIT_EINMAL;
        }
        app(RezeptZeitenService::class)->setzeSchrittZeiten($recipe, [$zeile], Schritt::QUELLE_GEMESSEN);
    }

    private function eigenesRezept(Team $team, int $id): FoodAlchemistRecipe
    {
        $recipe = FoodAlchemistRecipe::visibleToTeam($team)->find($id) ?? throw new \RuntimeException('Rezept nicht sichtbar oder nicht vorhanden.');
        GeerbtNurLesenException::wennNichtEigen($recipe, $team, 'das Rezept');

        return $recipe;
    }

    private function zahl(mixed $v, string $feld, float $max): float
    {
        $v = is_string($v) ? str_replace(',', '.', trim($v)) : $v;
        if (! is_numeric($v) || (float) $v <= 0 || (float) $v > $max) {
            throw new \RuntimeException("{$feld}: Zahl größer 0 angeben.");
        }

        return (float) $v;
    }

    private function datum(mixed $v): string
    {
        if ($v === null || $v === '') {
            return now()->toDateString();
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $v);
        if ($d === false || $d->format('Y-m-d') !== (string) $v || $d > new \DateTimeImmutable('tomorrow')) {
            throw new \RuntimeException('gemessen_am: Datum JJJJ-MM-TT, nicht in der Zukunft.');
        }

        return (string) $v;
    }
}
