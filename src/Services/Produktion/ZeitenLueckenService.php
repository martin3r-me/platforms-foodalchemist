<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeContainer as Behaelter;
use Platform\FoodAlchemist\Support\Profiltraeger;

/**
 * Lückenbericht „Zeiten und Behälter“ (Auftrag Dominique 01.01.2027): welche Angaben fehlen an welchem Rezept, damit Produktion,
 * Packen und Preis belastbar rechnen. Die Arbeitsliste zum Nachtragen. Liest nur und zählt alle eigenen Rezepte des Teams.
 */
class ZeitenLueckenService
{
    /** Lücken am Basisrezept und am Gericht: code => [Ebene, Text, Werkzeug zum Füllen, Kurzname]. */
    public const LUECKEN = [
        'schrittzeit_fehlt' => ['basisrezept', 'Produktionsschritte ohne Zeit (oder gar keine Schritte)', 'foodalchemist.recipe_steps.PUT', 'Schrittzeit fehlt'],
        'schrittzeit_nur_ki' => ['basisrezept', 'Zeiten sind KI-Schätzungen, noch nicht bestätigt oder gemessen', 'foodalchemist.recipe_steps.PUT', 'Nur KI-geschätzt'],
        'regeneration_dauer' => ['basisrezept', 'Warmes Rezept ohne Dauer beim Regenerieren', 'foodalchemist.recipe_regeneration.PUT', 'Regenerierdauer'],
        'regeneration_behaelter' => ['basisrezept', 'Warmes Rezept ohne Behälter zum Regenerieren', 'foodalchemist.recipe_container.PUT', 'Regenerierbehälter'],
        'transport_behaelter' => ['basisrezept', 'Kein Transportbehälter; das Packen zählt ersatzweise den Abfüllbehälter', 'foodalchemist.recipe_container.PUT', 'Transportbehälter'],
        'packen_ohne_behaelter' => ['basisrezept', 'Weder Transport- noch Abfüllbehälter: Packzeit je Behälter nicht berechenbar', 'foodalchemist.recipe_container.PUT', 'Gar kein Behälter'],
        'stueck_je_behaelter' => ['basisrezept', 'Lagenware ohne Stück je Behälter', 'foodalchemist.recipe_container.PUT', 'Stück je Behälter'],
        'arbeitszeiten_fehlen' => ['gericht', 'Standard-Darreichung ohne gepflegte Arbeitsschritte', 'foodalchemist.recipe_darreichung.PUT', 'Arbeitsschritte am Gericht'],
        'packzeit_fehlt' => ['gericht', 'Standard-Darreichung ohne Packzeit', 'foodalchemist.recipe_darreichung.PUT', 'Packzeit am Gericht'],
    ];

    /**
     * @param  list<int>|null  $nurIds  Auf diese Rezepte begrenzen (z. B. Konzept); null = alle eigenen
     * @return array{rezepte_geprueft: array{basisrezepte:int, gerichte:int}, luecken: list<array<string,mixed>>, schritte: array<string,int>,
     *   geraete: array{vorhanden:int, ohne_anzahl:int}, gesamt:int, rezepte: list<array<string,mixed>>}
     */
    public function bericht(Team $team, ?array $nurIds = null, ?string $nurLuecke = null, int $limit = 50, int $offset = 0): array
    {
        if ($nurLuecke !== null && ! isset(self::LUECKEN[$nurLuecke])) {
            throw new \RuntimeException('luecke: '.implode(' | ', array_keys(self::LUECKEN)).'.');
        }
        $anzahl = array_fill_keys(array_keys(self::LUECKEN), 0);
        $geprueft = ['basisrezepte' => 0, 'gerichte' => 0];
        $schritte = ['gesamt' => 0, 'ohne_zeit' => 0, 'ki' => 0, 'manual' => 0, 'gemessen' => 0, 'mit_mehreren_personen' => 0];
        $treffer = [];

        FoodAlchemistRecipe::visibleToTeam($team)->where('team_id', $team->id)
            ->when($nurIds !== null, fn ($q) => $q->whereIn('id', $nurIds))
            ->select(['id', 'team_id', 'name', 'status', 'is_sales_recipe', 'temperature', 'production_depth'])->withCount('ingredients')
            ->chunkById(500, function (Collection $rezepte) use (&$anzahl, &$geprueft, &$schritte, &$treffer, $nurLuecke) {
                $daten = $this->daten($rezepte->pluck('id')->all());
                foreach ($rezepte as $r) {
                    $geprueft[$r->is_sales_recipe ? 'gerichte' : 'basisrezepte']++;
                    $codes = $r->is_sales_recipe ? $this->gericht($r, $daten) : $this->basisrezept($r, $daten, $schritte);
                    foreach ($codes as $c) {
                        $anzahl[$c]++;
                    }
                    if ($nurLuecke !== null ? in_array($nurLuecke, $codes, true) : $codes !== []) {
                        $treffer[] = ['id' => (int) $r->id, 'name' => (string) $r->name, 'ebene' => $r->is_sales_recipe ? 'gericht' : 'basisrezept', 'luecken' => $codes]
                            + ($r->is_sales_recipe ? ['presentation_id' => isset($daten['darreichung'][$r->id]) ? (int) $daten['darreichung'][$r->id]->id : null] : []);
                    }
                }
            });
        usort($treffer, fn ($a, $b) => [count($b['luecken']), $a['name']] <=> [count($a['luecken']), $b['name']]);

        return [
            'rezepte_geprueft' => $geprueft,
            'luecken' => array_map(fn ($code) => ['code' => $code, 'ebene' => self::LUECKEN[$code][0], 'was' => self::LUECKEN[$code][1],
                'anzahl' => $anzahl[$code], 'fuellen_mit' => self::LUECKEN[$code][2]], array_keys(self::LUECKEN)),
            'schritte' => $schritte,
            'geraete' => $this->geraete($team),
            'gesamt' => count($treffer),
            'rezepte' => array_slice($treffer, max(0, $offset), max(1, $limit)),
        ];
    }

    /** @param list<int> $ids @return array<string, Collection> */
    private function daten(array $ids): array
    {
        return [
            'schritte' => DB::table('foodalchemist_recipe_steps')->whereIn('recipe_id', $ids)->where('ebene', 'produktion')->whereNull('deleted_at')
                ->get(['recipe_id', 'zeit_art', 'zeit_quelle', 'personen'])->groupBy('recipe_id'),
            'behaelter' => DB::table('foodalchemist_recipe_containers')->whereIn('recipe_id', $ids)->whereNull('deleted_at')->whereNotNull('container_vocab_id')
                ->get(['recipe_id', 'zweck', 'skalierung', 'stueck_je_behaelter'])->groupBy('recipe_id'),
            'regeneration' => DB::table('foodalchemist_recipe_regenerations')->whereIn('recipe_id', $ids)->whereNull('deleted_at')->whereNull('ingredient_id')
                ->get(['recipe_id', 'device_vocab_id', 'duration_min'])->groupBy('recipe_id'),
            'darreichung' => DB::table('foodalchemist_recipe_presentations')->whereIn('recipe_id', $ids)->whereNull('deleted_at')->where('is_standard', true)
                ->get(['id', 'recipe_id', 'arbeitszeiten'])->keyBy('recipe_id'),
        ];
    }

    /** @return list<string> */
    private function basisrezept(FoodAlchemistRecipe $r, array $daten, array &$zaehler): array
    {
        $codes = [];
        $steps = $daten['schritte']->get($r->id, collect());
        $zaehler['gesamt'] += $steps->count();
        $zaehler['ohne_zeit'] += $steps->whereNull('zeit_art')->count();
        foreach (['ki', 'manual', 'gemessen'] as $q) {
            $zaehler[$q] += $steps->whereNotNull('zeit_art')->where('zeit_quelle', $q)->count();
        }
        $zaehler['mit_mehreren_personen'] += $steps->filter(fn ($s) => (float) ($s->personen ?? 1) > 1)->count();

        if (! $this->istZukauf($r) && ($steps->isEmpty() || $steps->contains(fn ($s) => $s->zeit_art === null))) {
            $codes[] = 'schrittzeit_fehlt';
        }
        $mitZeit = $steps->whereNotNull('zeit_art');
        if ($mitZeit->isNotEmpty() && $mitZeit->every(fn ($s) => $s->zeit_quelle === 'ki')) {
            $codes[] = 'schrittzeit_nur_ki';
        }

        $behaelter = $daten['behaelter']->get($r->id, collect());
        $hat = fn (string $zweck) => $behaelter->contains('zweck', $zweck);
        $regeneration = $daten['regeneration']->get($r->id, collect());
        if ($this->istWarm($r, $regeneration)) {
            if (! $regeneration->contains(fn ($z) => $z->device_vocab_id !== null && (float) ($z->duration_min ?? 0) > 0)) {
                $codes[] = 'regeneration_dauer';
            }
            if (! $hat(Behaelter::ZWECK_REGENERIEREN)) {
                $codes[] = 'regeneration_behaelter';
            }
        }
        if (! $hat(Behaelter::ZWECK_TRANSPORT)) {
            $codes[] = $hat(Behaelter::ZWECK_ABFUELLEN) ? 'transport_behaelter' : 'packen_ohne_behaelter';
        }
        if ($behaelter->contains(fn ($b) => $b->skalierung === Behaelter::SKALIERUNG_LAGEN && (int) ($b->stueck_je_behaelter ?? 0) <= 0)) {
            $codes[] = 'stueck_je_behaelter';
        }

        return $codes;
    }

    /** @return list<string> */
    private function gericht(FoodAlchemistRecipe $r, array $daten): array
    {
        $d = $daten['darreichung']->get($r->id);
        $zeiten = $d?->arbeitszeiten !== null ? json_decode((string) $d->arbeitszeiten, true) : null;
        $codes = is_array($zeiten) ? [] : ['arbeitszeiten_fehlen'];
        if (! collect(is_array($zeiten) ? $zeiten : [])->contains(fn ($z) => ($z['use_case'] ?? null) === 'packen')) {
            $codes[] = 'packzeit_fehlt';
        }

        return $codes;
    }

    /** Warm = Regeneration mit Gerät. „Kalt servieren“ (Zeile ohne Gerät) ist eine Entscheidung; ohne Zeile zählt die Serviertemperatur. */
    private function istWarm(FoodAlchemistRecipe $r, Collection $regeneration): bool
    {
        return $regeneration->isNotEmpty()
            ? $regeneration->contains(fn ($z) => $z->device_vocab_id !== null)
            : preg_match('/warm|hei(ß|ss)/u', mb_strtolower((string) $r->temperature)) === 1;
    }

    /** Wie {@see GeraeteAnsatzService::istZukauf}, mit vorab gezählten Zutaten (eine Abfrage statt einer je Rezept). */
    private function istZukauf(FoodAlchemistRecipe $r): bool
    {
        return \Platform\FoodAlchemist\Support\ZukaufMarker::istZukauf((string) $r->name)
            || ($r->production_depth === 'convenience' && (int) $r->ingredients_count <= 1);
    }

    /** @return array{vorhanden:int, ohne_anzahl:int} */
    private function geraete(Team $team): array
    {
        $q = DB::table('foodalchemist_team_profile_equipment')->where(Profiltraeger::team($team)->schluessel())->whereNull('deleted_at')->where('status', 'vorhanden');

        return ['vorhanden' => (clone $q)->count(), 'ohne_anzahl' => $q->whereNull('anzahl')->count()];
    }
}
