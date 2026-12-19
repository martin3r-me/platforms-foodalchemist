<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItem;
use Platform\FoodAlchemist\Services\Einkauf\LeadLaService;
use Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService;

/**
 * Mindestmenge je Basisrezept (Auftrag Dominique 19.12.2026, „Wareneinsatz nach Bedarf“).
 *
 * Produziert und berechnet wird der Bedarf, nicht ganze Ansätze. Nur eine Mindestmenge hebt ihn an:
 *  1. gepflegt (Quelle manuell): gilt immer, weder KI noch Gebinde-Automatik überschreiben sie.
 *  2. Zukauf ({@see GeraeteAnsatzService::istZukauf}): das Gebinde des Leit-Lieferantenartikels in kg (Quelle gebinde, live).
 *     Dem Auftrag wird immer mindestens ein volles Gebinde angerechnet, größerer Bedarf auf volle Gebinde aufgerundet
 *     (bewusst: kleine Veranstaltungen tragen das Gebinde). Fehlt das Gebinde, wird nach Bedarf gerechnet — mit Hinweis.
 *  3. sonst der gespeicherte Wert (technik | ki); 0 = beliebig teilbar. NULL = nicht gepflegt (REIFE-Lücke mindestmenge).
 */
class MindestmengeService
{
    public const QUELLEN = ['gebinde', 'technik', 'manuell', 'ki'];

    /** @var array<int, array<string, mixed>> */
    private array $cache = [];

    public function __construct(private readonly LeadLaService $leadLa, private readonly RecipeRecomputeService $recompute) {}

    /**
     * @return array{kg: ?float, quelle: ?string, zukauf: bool, volle_gebinde: bool, gebinde: ?array, hinweis: ?string}
     */
    public function fuer(Team $team, FoodAlchemistRecipe $recipe): array
    {
        return $this->cache[(int) $recipe->id] ??= $this->bestimme($team, $recipe);
    }

    /** Mindestmenge speichern (recipes.PUT). @param array{ansatz_min_kg: ?float, ansatz_min_quelle: ?string} $werte */
    public function setze(FoodAlchemistRecipe $recipe, array $werte): FoodAlchemistRecipe
    {
        $recipe->forceFill($werte)->save();
        unset($this->cache[(int) $recipe->id]);

        return $recipe;
    }

    public function vergiss(): void
    {
        $this->cache = [];
    }

    /**
     * Produzierte (und berechnete) Menge zu einem Bedarf.
     *
     * @return array{kg: float, ueber_kg: float, mindest: array}
     */
    public function produziert(Team $team, FoodAlchemistRecipe $recipe, float $bedarfKg): array
    {
        $m = $this->fuer($team, $recipe);
        $bedarfKg = max(0.0, $bedarfKg);
        $min = (float) ($m['kg'] ?? 0);
        $kg = $bedarfKg;
        if ($min > 0 && $bedarfKg > 0) {
            $kg = $m['volle_gebinde']
                ? max(1, (int) ceil($bedarfKg / $min - 1e-9)) * $min   // Zukauf: volle Gebinde
                : max($bedarfKg, $min);                                // Eigenproduktion: technische Mindestmenge
        }

        return ['kg' => $kg, 'ueber_kg' => max(0.0, $kg - $bedarfKg), 'mindest' => $m];
    }

    private function bestimme(Team $team, FoodAlchemistRecipe $recipe): array
    {
        $leer = ['kg' => null, 'quelle' => null, 'zukauf' => false, 'volle_gebinde' => false, 'gebinde' => null, 'hinweis' => null];
        if ($recipe->is_sales_recipe) {
            return $leer;
        }
        $gespeichert = $recipe->ansatz_min_kg !== null ? (float) $recipe->ansatz_min_kg : null;
        $quelle = $recipe->ansatz_min_quelle;
        $zukauf = GeraeteAnsatzService::istZukauf($recipe);

        if ($gespeichert !== null && $quelle === 'manuell') {
            // Zukauf mit gepflegtem Wert: der Wert ist das Gebinde-Raster (volle Gebinde), sonst Mindestmenge
            return [...$leer, 'kg' => $gespeichert, 'quelle' => 'manuell', 'zukauf' => $zukauf, 'volle_gebinde' => $zukauf];
        }
        if ($zukauf) {
            $geb = $this->gebinde($team, $recipe);
            if ($geb !== null) {
                return [...$leer, 'kg' => $geb['rezept_kg'], 'quelle' => 'gebinde', 'zukauf' => true, 'volle_gebinde' => true, 'gebinde' => $geb];
            }

            return [...$leer, 'zukauf' => true, 'hinweis' => "Zukauf „{$recipe->name}“: kein Gebinde am Leit-Lieferantenartikel gepflegt — "
                . 'nach Bedarf gerechnet statt mit vollen Gebinden. Gebinde am Artikel pflegen oder ansatz_min_kg setzen.'];
        }
        if ($gespeichert !== null) {
            return [...$leer, 'kg' => $gespeichert, 'quelle' => in_array($quelle, self::QUELLEN, true) ? $quelle : 'manuell'];
        }

        return $leer;
    }

    /**
     * Gebinde des Leit-Lieferantenartikels der Hauptzutat (größte Masse) in kg — umgerechnet auf die Rezeptmenge
     * (Ertrag ÷ Zutatenmasse; bei Zukauf meist 1 : 1).
     *
     * @return array{artikel: ?string, artikel_nr: ?string, menge: float, einheit: string, gebinde_kg: float, rezept_kg: float}|null
     */
    private function gebinde(Team $team, FoodAlchemistRecipe $recipe): ?array
    {
        $haupt = null;
        $hauptG = 0.0;
        foreach ($recipe->ingredients()->whereNotNull('gp_id')->with(['gp', 'unit'])->get() as $z) {
            $g = $this->recompute->bruttoMasseG($z);
            if ($z->gp !== null && $g > $hauptG) {
                [$haupt, $hauptG] = [$z, $g];
            }
        }
        if ($haupt === null) {
            return null;
        }
        $kette = $this->leadLa->rangliste($haupt->gp, $team);
        $lead = $kette->first(fn ($la) => $la->gepinnt && ! $la->locked) ?? $kette->first(fn ($la) => ! $la->locked);
        if ($lead === null) {
            return null;
        }
        $menge = FoodAlchemistSupplierItem::mengeVon($lead);
        $einheit = (string) ($lead->unit_code ?? '');
        $gebindeKg = match (true) {
            $menge === null || $menge <= 0 => null,
            in_array($einheit, ['kg', 'l'], true) => $menge,
            $einheit === 'Stk' && (float) ($haupt->gp->piece_default_g ?? 0) > 0 => $menge * (float) $haupt->gp->piece_default_g / 1000,
            default => null,
        };
        if ($gebindeKg === null) {
            return null;
        }
        $ertragKg = (float) ($recipe->yield_kg ?? 0);
        $faktor = $ertragKg > 0 && $hauptG > 0 ? $ertragKg / ($hauptG / 1000) : 1.0;

        return [
            'artikel' => $lead->designation ?? null,
            'artikel_nr' => $lead->article_number ?? null,
            'menge' => $menge,
            'einheit' => $einheit,
            'gebinde_kg' => round($gebindeKg, 3),
            'rezept_kg' => round($gebindeKg * $faktor, 3),
        ];
    }
}
