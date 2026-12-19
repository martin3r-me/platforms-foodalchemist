<?php

namespace Platform\FoodAlchemist\Tests\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep;
use Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService;

/**
 * Fixture der Spec „Geräte, Ansatz und Arbeitszeit" §11: Team mit Topf 10 l, Topf 50 l, iVario 150 l, Kipper 290 l und
 * Kombi 20-1/1; Gulasch (Dichte 1,0, Füllgrad 80 %, Standard Kipper; angehakt Topf, iVario, Kipper) mit acht Schritten.
 * Die globalen Typen und Varianten legt die Migration 2027_01_20_100001 an.
 */
trait GeraeteWelt
{
    protected function typId(string $name): int
    {
        app(\Platform\FoodAlchemist\Services\Produktion\GeraeteKatalogService::class)->standardVariantenAnlegen();   // idempotent
        return (int) DB::table('foodalchemist_vocab_kitchen_equipment')->whereNull('team_id')->whereNull('parent_id')->where('name', $name)->value('id');
    }

    protected function variantenId(string $name): int
    {
        app(\Platform\FoodAlchemist\Services\Produktion\GeraeteKatalogService::class)->standardVariantenAnlegen();   // idempotent
        return (int) DB::table('foodalchemist_vocab_kitchen_equipment')->whereNotNull('parent_id')->where('name', $name)->value('id');
    }

    /** @param  list<string>  $namen */
    protected function hakeVariantenAn(Team $team, array $namen, int $anzahl = 1): void
    {
        foreach ($namen as $n) {
            DB::table('foodalchemist_team_profile_equipment')->insert([
                'team_id' => $team->id, 'standort_id' => 0, 'equipment_id' => $this->variantenId($n),
                'status' => 'vorhanden', 'anzahl' => $anzahl, 'created_at' => now(), 'updated_at' => now(),
            ] + (\Illuminate\Support\Facades\Schema::hasColumn('foodalchemist_team_profile_equipment', 'uuid') ? ['uuid' => (string) Str::uuid7()] : []));
        }
        app(GeraeteAnsatzService::class)->vergiss();
    }

    protected function geraeteTeam(Team $team): void
    {
        $this->hakeVariantenAn($team, ['Topf 10 l', 'Topf 50 l', 'iVario 150 l', 'Kippbratpfanne 290 l', 'Kombidämpfer 20-1/1']);
    }

    /** @param  array<string, array{fuellgrad_pct?:?int, ist_standard?:bool}>  $typen */
    protected function rezeptGeraete(FoodAlchemistRecipe $r, array $typen): void
    {
        foreach ($typen as $name => $pivot) {
            DB::table('foodalchemist_recipe_equipment')->insert([
                'recipe_id' => $r->id, 'equipment_id' => $this->typId($name), 'source' => 'manual',
                'fuellgrad_pct' => $pivot['fuellgrad_pct'] ?? null, 'ist_standard' => $pivot['ist_standard'] ?? false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** Die acht Schritte aus §11: setup 15, je kg 1,1, je Durchgang 55, passiv 120. */
    protected const GULASCH_SCHRITTE = [
        ['Posten aufbauen, Ware holen', 'einmal', 10, null],
        ['Rindfleisch würfeln', 'einmal', null, 0.8],
        ['Zwiebeln, Paprika (TK) abwiegen', 'einmal', 5, 0.05],
        ['Fleisch anbraten in Etappen', 'je_durchgang', 15, 0.1],
        ['Gemüse, Tomatenmark, ablöschen', 'je_durchgang', 15, null],
        ['Schmoren 2 h', 'passiv', 120, null],
        ['Abschmecken, abfüllen', 'je_durchgang', 10, 0.15],
        ['Gerät reinigen', 'je_durchgang', 15, null],
    ];

    protected function gulasch(Team $team, array $attrs = [], bool $mitSchritten = true): FoodAlchemistRecipe
    {
        $r = FoodAlchemistRecipe::create(array_merge([
            'team_id' => $team->id, 'recipe_key' => 'gulasch-'.Str::random(5), 'name' => 'Rindergulasch',
            'status' => 'draft', 'is_sales_recipe' => false, 'dichteklasse' => 'fluessig', 'yield_kg' => 10,
        ], $attrs));
        $this->rezeptGeraete($r, ['Topf' => [], 'iVario' => [], 'Kippbratpfanne' => ['ist_standard' => true]]);
        if ($mitSchritten) {
            foreach (self::GULASCH_SCHRITTE as $i => [$text, $art, $fix, $kg]) {
                FoodAlchemistRecipeStep::create([
                    'team_id' => $team->id, 'recipe_id' => $r->id, 'ebene' => 'produktion', 'position' => $i + 1,
                    'text' => $text, 'zeit_art' => $art, 'zeit_fix_min' => $fix, 'zeit_je_kg_min' => $kg, 'zeit_quelle' => 'manual',
                ]);
            }
            app(\Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService::class)->aktualisiere($r->fresh());
        }

        return $r->fresh();
    }

    /** GN-Behälter (Kombi-Fall §11): GN 1/1-100 mit Referenzmenge. */
    protected function gnBehaelter(Team $team, FoodAlchemistRecipe $r, string $zweck = 'garen', float $refKg = 10, int $tiefe = 100): void
    {
        $vocab = DB::table('foodalchemist_vocab_containers')->insertGetId([
            'uuid' => (string) Str::uuid7(), 'team_id' => $team->id, 'slug' => 'gn11-'.$tiefe.'-'.Str::random(4),
            'name' => "GN 1/1-{$tiefe}", 'sort_order' => 1, 'familie' => 'GN', 'laenge_mm' => 530, 'breite_mm' => 325,
            'tiefe_mm' => $tiefe, 'volumen_l' => 13.4, 'nutzfaktor' => 0.85, 'eignung' => json_encode(['abfuellen', 'regenerieren']),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('foodalchemist_recipe_containers')->insert([
            'uuid' => (string) Str::uuid7(), 'team_id' => $team->id, 'recipe_id' => $r->id, 'zweck' => $zweck,
            'container_vocab_id' => $vocab, 'referenz_menge_kg' => $refKg, 'source' => 'manual', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
