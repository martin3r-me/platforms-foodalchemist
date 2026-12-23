<?php

namespace Platform\FoodAlchemist\Support;

use Platform\FoodAlchemist\Console\KochmediumVorbelegenCommand;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeIngredient;
use Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService;
use Platform\FoodAlchemist\Services\Rezept\RecipeRecomputeService;

/**
 * Ist „(Teil-Zukauf)“ im Namen fällig? (Dominique 23.12.2026, Regelwerk Basisrezepte §1.5a)
 *
 * `teilfertig` allein reicht nicht — dafür genügt schon ein Löffel Paste. Fällig ist der Zusatz, wenn
 * - das Rezept kein Zukauf ist ({@see GeraeteAnsatzService::istZukauf}) und
 * - Fertigprodukte mindestens den Schwellenanteil (config `foodalchemist.conformance.teil_zukauf_anteil_min`, 50 %)
 *   der Zutatenmasse ausmachen. Leitungswasser zählt nicht mit, sonst rutschen Pulver und Konzentrate durch.
 *
 * Fertigprodukt: Grundprodukt der Warengruppe 13 (Convenience) oder ein Unterrezept, das selbst Zukauf oder Teil-Zukauf
 * ist („Jus: Grundjus (Zukauf)“). TK-Gemüse und TK-Obst zählen NICHT, auch wenn sie das Feld auf `teilfertig` setzen.
 *
 * Lässt sich eine Zeile nicht in Masse umrechnen, gibt es kein Urteil (null) statt einer geratenen Zahl.
 */
final class TeilZukaufPruefung
{
    /** Platzhalter-Slug des Leitungswassers ({@see \Platform\FoodAlchemist\Console\PlatzhalterDeklarationVorbelegenCommand::VORBELEGUNG}). */
    private const WASSER_PLATZHALTER = 'platzhalter_leitungswasser';

    public static function schwelle(): float
    {
        return (float) config('foodalchemist.conformance.teil_zukauf_anteil_min', 0.50);
    }

    /**
     * @return array{fertig_g: float, gesamt_g: float, anteil: float}|null  null = kein Urteil (Menge nicht in Masse umrechenbar
     *         oder keine Masse ohne Wasser)
     */
    public static function anteil(FoodAlchemistRecipe $recipe): ?array
    {
        $zeilen = $recipe->ingredients()
            ->with(['unit', 'gp:id,name,commodity_group_code,condition,processing,main_ingredient_slug,is_platzhalter,piece_default_g',
                'referencedRecipe:id,name,production_depth,is_sales_recipe,yield_kg,yield_pieces'])
            ->get();
        $rc = app(RecipeRecomputeService::class);
        $fertig = 0.0;
        $gesamt = 0.0;
        foreach ($zeilen as $z) {
            if ((float) $z->quantity <= 0 || self::istLeitungswasser($z)) {
                continue;
            }
            $g = $rc->grammJeZeile($z);
            if ($g <= 0) {
                return null;   // Stück ohne Gewicht o. Ä.: kein Urteil statt geraten
            }
            $gesamt += $g;
            if (self::istFertigprodukt($z)) {
                $fertig += $g;
            }
        }

        return $gesamt > 0 ? ['fertig_g' => round($fertig, 1), 'gesamt_g' => round($gesamt, 1), 'anteil' => $fertig / $gesamt] : null;
    }

    /** true = fällig, false = nicht fällig, null = kein Urteil. Gerichte und Zukauf-Rezepte: nie fällig. */
    public static function faellig(FoodAlchemistRecipe $recipe): ?bool
    {
        if ($recipe->is_sales_recipe || GeraeteAnsatzService::istZukauf($recipe)) {
            return false;
        }
        $a = self::anteil($recipe);

        return $a === null ? null : $a['anteil'] >= self::schwelle() - 1e-9;
    }

    /** Neuer Name mit „(Teil-Zukauf)“, wenn der Zusatz fällig ist und noch fehlt; sonst null. Für neue Rezepte (Generator). */
    public static function nameMitZusatz(FoodAlchemistRecipe $recipe): ?string
    {
        if (ZukaufMarker::aus((string) $recipe->name) !== null || self::faellig($recipe) !== true) {
            return null;
        }

        return ZukaufMarker::mit((string) $recipe->name, ZukaufMarker::TEIL_ZUKAUF);
    }

    public static function istFertigprodukt(FoodAlchemistRecipeIngredient $z): bool
    {
        $sub = $z->referencedRecipe;
        if ($sub !== null) {
            return ZukaufMarker::aus((string) $sub->name) !== null || GeraeteAnsatzService::istZukauf($sub);
        }

        return $z->gp !== null && (string) ($z->gp->commodity_group_code ?? '') === '13';
    }

    public static function istLeitungswasser(FoodAlchemistRecipeIngredient $z): bool
    {
        $gp = $z->gp;
        if ($gp !== null) {
            $slug = (string) ($gp->main_ingredient_slug ?? '');

            return $slug === self::WASSER_PLATZHALTER || in_array($slug, KochmediumVorbelegenCommand::WASSER_SLUGS, true)
                || preg_match('/^(?:Leitungs|Trink)?wasser\b(?!.*(?:mineral|sprudel|kohlensäure))/iu', (string) $gp->name) === 1;
        }

        return $z->referenced_recipe_id === null
            && preg_match('/^\s*(?:Leitungs|Trink)?wasser\s*$/iu', (string) $z->raw_text) === 1;
    }
}
