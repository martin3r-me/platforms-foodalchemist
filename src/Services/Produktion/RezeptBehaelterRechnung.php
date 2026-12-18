<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Support\TeamScope;

/**
 * Behälter EINES Rezepts für EINEN Zweck rechnen (aus {@see BehaelterBedarfService} herausgelöst, Spec Geräte/Ansatz):
 * die Gerätewahl ({@see GeraeteAnsatzService::kombiDurchgaenge}) braucht genau diese Rechnung, ohne die Gericht- und
 * Auftrags-Pfade des Bedarfs-Dienstes (die über die Rezept-Neuberechnung in einen Abhängigkeitskreis führten).
 */
class RezeptBehaelterRechnung
{
    public function __construct(private readonly BehaelterRechner $rechner) {}

    /** @var array<int, \Illuminate\Support\Collection> Katalog je Team — eine Explosion, ein Query. */
    private array $katalogCache = [];

    /**
     * Spec Geräte/Ansatz §6.1: Behälter-Bedarf eines Rezepts für einen Zweck (öffentlich für {@see GeraeteAnsatzService::kombiDurchgaenge}).
     * NULL, wenn für den Zweck nichts hinterlegt ist.
     */
    public function fuerRezeptZweck(Team $team, FoodAlchemistRecipe $recipe, string $zweck, ?float $mengeKg): ?array
    {
        return $this->fuerZweck($team, $recipe, $zweck, $mengeKg, $recipe->name);
    }

    /** Behälter-Objekt aus dem sichtbaren Katalog (für Format/Höhe). */
    public function behaelter(Team $team, int $containerId): ?object
    {
        return $this->katalog($team)->firstWhere('id', $containerId);
    }

    public function fuerZweck(Team $team, FoodAlchemistRecipe $recipe, string $zweck, ?float $mengeKg, string $label): ?array
    {
        $zeile = DB::table('foodalchemist_recipe_containers')
            ->where('recipe_id', $recipe->id)->where('zweck', $zweck)->whereNull('deleted_at')->first();

        if ($zeile === null || $zeile->container_vocab_id === null) {
            return null;                       // nichts hinterlegt — die Lücke gehört ans Rezept
        }

        $katalog = $this->katalog($team);
        $basisBehaelter = $katalog->firstWhere('id', (int) $zeile->container_vocab_id);
        if ($basisBehaelter === null) {
            return null;
        }

        $ergebnis = $this->rechner->varianten(
            (float) ($mengeKg ?? 0),
            [
                'container' => $basisBehaelter,
                'referenz_menge_kg' => $zeile->referenz_menge_kg,
                'dichteklasse' => $recipe->dichteklasse,
                'skalierung' => $zeile->skalierung,
                'max_schichthoehe_mm' => $zeile->max_schichthoehe_mm,
                'stueck_je_behaelter' => $zeile->stueck_je_behaelter,
                'stueck_gesamt' => $this->stueckGesamt($recipe, $mengeKg),
                'konfidenz_rang3' => false,
                'referenz_quelle' => $zeile->source ?? null,
            ],
            // Alternativen nur aus derselben Familie: ein Eimer ist keine Variante zu einem GN.
            $katalog->where('familie', $basisBehaelter->familie)->all(),
            $zweck
        );

        return $ergebnis + ['zweck' => $zweck, 'label' => $label, 'menge_kg' => $mengeKg];
    }

    /**
     * Masse → Stück, über den Stückertrag des Rezepts (yield_kg je yield_pieces).
     * Ohne beide Zahlen NULL — der Rechner meldet dann den Grund, statt eine Stückzahl zu raten.
     */
    private function stueckGesamt(FoodAlchemistRecipe $recipe, ?float $mengeKg): ?float
    {
        $stueckErtrag = $recipe->yield_pieces !== null ? (float) $recipe->yield_pieces : 0.0;
        $yieldKg = $recipe->yield_kg !== null ? (float) $recipe->yield_kg : 0.0;

        if ($mengeKg === null || $stueckErtrag <= 0 || $yieldKg <= 0) {
            return null;
        }

        return $mengeKg / ($yieldKg / $stueckErtrag);
    }

    /** Sichtbarkeit statt Eigentum: geerbte und globale Behälter sind am eigenen Rezept nutzbar. */
    public function katalog(Team $team)
    {
        return $this->katalogCache[(int) $team->id] ??= TeamScope::applyVisible(
            DB::table('foodalchemist_vocab_containers')->whereNull('deleted_at')->where('is_inactive', false),
            'team_id', $team
        )->get();
    }
}
