<?php

namespace Platform\FoodAlchemist\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Platform\FoodAlchemist\Services\Rezept\KostenCacheService;
use Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService;

/**
 * Einmal nach der Regeländerung 21.12.2026: Platzhalter-GP ohne Preis (is_platzhalter oder requires_la=false, z. B. Leitungswasser)
 * zählt mit 0 € als bepreist. Alle Rezepte mit solchen Zeilen (samt Eltern) neu rechnen, ihre Team-Kosten-Caches als veraltet markieren.
 * Async: Wasser steckt in vielen Rezepten. Sync-Queue (Tests) ⇒ inline.
 */
class RecomputePlatzhalterRezepteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public function handle(RecipeRecomputeService $recompute, KostenCacheService $kosten): void
    {
        $gpIds = DB::table('foodalchemist_gps')->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('is_platzhalter', true)->orWhere('requires_la', false))
            ->pluck('id')->map(fn ($v) => (int) $v)->all();
        if ($gpIds === []) {
            return;
        }
        $rezepte = DB::table('foodalchemist_recipe_ingredients')->whereIn('gp_id', $gpIds)->whereNull('deleted_at')
            ->distinct()->pluck('recipe_id')->map(fn ($v) => (int) $v)->all();
        if ($rezepte !== []) {
            $recompute->recomputeMany($rezepte);   // inkl. transitive Eltern
        }
        $kosten->markiereVeraltet($kosten->rezepteMitGps($gpIds), null);
    }
}
