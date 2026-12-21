<?php

namespace Platform\FoodAlchemist\Services\Rezept;

use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistGp;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;

/**
 * Teil-Update der Zutatenliste (Dominique 21.12.2026): einzelne Zeilen ändern, hinzufügen, entfernen — alle anderen Zeilen bleiben
 * unberührt. Baut daraus die vollständige Liste für {@see RecipeService::syncIngredients} (eine Wahrheit für Erdung, Zyklus,
 * GP-im-Gericht und Neuberechnung) und führt den Schreibvorgang in einer Transaktion aus, die für den Probelauf (dry_run) und
 * für den Löschschutz des Voll-Syncs zurückgerollt wird.
 */
final class ZutatenTeilUpdate
{
    public function __construct(private RecipeService $rezepte) {}

    /**
     * @param  list<array{ingredient_id:int, quantity:float|int, unit_vocab_id?:int}>  $aendern
     * @param  list<array>  $hinzufuegen  bereits normalisierte neue Zeilen
     * @param  list<int>  $entfernen
     * @return list<array> vollständige Zeilenliste für syncIngredients
     */
    public function zeilen(FoodAlchemistRecipe $recipe, array $aendern, array $hinzufuegen, array $entfernen): array
    {
        $bestand = $recipe->ingredients()->orderBy('position')->orderBy('id')->get()->keyBy('id');
        $aenderIds = array_map(static fn ($z) => (int) $z['ingredient_id'], $aendern);
        $alle = [...$aenderIds, ...array_map('intval', $entfernen)];
        if (count($alle) !== count(array_unique($alle))) {
            throw new ZutatenTeilUpdateFehler('Eine Zutaten-ID steht doppelt in aendern/entfernen.', 'VALIDATION_ERROR');
        }
        $fremd = array_values(array_filter($alle, static fn ($id) => ! $bestand->has($id)));
        if ($fremd !== []) {
            throw new ZutatenTeilUpdateFehler('Unbekannte Zutaten-ID für Rezept #'.$recipe->id.': '.implode(', ', $fremd)
                .'. Gültige IDs liefert foodalchemist.recipes.GET.', 'UNKNOWN_INGREDIENT');
        }
        $aenderung = array_combine($aenderIds, $aendern) ?: [];
        $weg = array_flip(array_map('intval', $entfernen));

        $zeilen = [];
        foreach ($bestand as $id => $z) {
            if (isset($weg[$id])) {
                continue;
            }
            $neu = $aenderung[$id] ?? null;
            // Nur die Pflichtspalten mitschicken: im preserveMissing-Pfad bleiben alle weggelassenen Felder (Garverlust, Rolle,
            // Notiz, Zeilenart …) unverändert; auto_ground=false, damit eine offene Zeile offen bleibt.
            $zeilen[] = [
                'id' => (int) $id,
                'gp_id' => $z->gp_id,
                'referenced_recipe_id' => $z->referenced_recipe_id,
                'raw_text' => (string) $z->raw_text,
                'display_name' => $z->display_name,
                'quantity' => $neu !== null ? $neu['quantity'] : $z->quantity,
                'unit_vocab_id' => (int) ($neu['unit_vocab_id'] ?? $z->unit_vocab_id),
                'auto_ground' => false,
            ];
        }
        $zeilen = [...$zeilen, ...$hinzufuegen];
        if ($zeilen === []) {
            throw new ZutatenTeilUpdateFehler('Das würde alle Zutaten entfernen — ein Rezept braucht mindestens eine Zeile.', 'VALIDATION_ERROR');
        }

        return $zeilen;
    }

    /**
     * Schreibt über syncIngredients in einer Transaktion. Zurückgerollt wird beim Probelauf und wenn der Voll-Sync Zeilen
     * löschen würde, ohne dass das bestätigt ist.
     *
     * @return array{gespeichert: bool, geloescht: list<array>, vorher: array, nachher: array, recipe: FoodAlchemistRecipe}
     */
    public function ausfuehren(Team $team, FoodAlchemistRecipe $recipe, array $zeilen, bool $dryRun, bool $loeschenErlaubt, array $offenErlaubt = []): array
    {
        $vorher = $this->stand($recipe->fresh());
        DB::beginTransaction();
        try {
            $neu = $this->rezepte->syncIngredients($team, $recipe->id, $zeilen, preserveMissing: true, nachlauf: false);
            $this->pruefeZuordnung($neu, $offenErlaubt);
            $nachher = $this->stand($neu);
            $ids = array_column($nachher['zeilen'], 'id');
            $geloescht = array_values(array_filter($vorher['zeilen'], static fn ($z) => ! in_array($z['id'], $ids, true)));
            $speichern = ! $dryRun && ($geloescht === [] || $loeschenErlaubt);
            $speichern ? DB::commit() : DB::rollBack();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        $recipe = $recipe->fresh();
        if ($speichern) {
            $this->rezepte->zutatenNachlauf($team, $recipe);
        }

        return ['gespeichert' => $speichern, 'geloescht' => $geloescht, 'vorher' => $vorher, 'nachher' => $nachher, 'recipe' => $recipe];
    }

    /**
     * Prüflauf Dominique 22.12.2026: „Sahne“ nur mit Namen hinzugefügt, keine Zuordnung gefunden → die Zeile blieb still offen und alle
     * 14 Allergene wurden „unbekannt“. Neue Zeilen aus hinzufuegen (angehängt, also die letzten N in Positionsreihenfolge) müssen darum
     * ein Grundprodukt oder Basisrezept tragen, außer offen_halten = true.
     *
     * @param  list<bool>  $offenErlaubt  je hinzufuegen-Zeile in Reihenfolge: offen_halten
     */
    private function pruefeZuordnung(FoodAlchemistRecipe $recipe, array $offenErlaubt): void
    {
        if ($offenErlaubt === []) {
            return;
        }
        $neu = $recipe->ingredients()->orderBy('position')->orderBy('id')->get()->slice(-count($offenErlaubt))->values();
        $offen = [];
        foreach ($neu as $i => $z) {
            if ($z->gp_id === null && $z->referenced_recipe_id === null && ! ($offenErlaubt[$i] ?? false)) {
                $offen[] = '„'.($z->display_name ?: $z->raw_text).'“';
            }
        }
        if ($offen !== []) {
            throw new ZutatenTeilUpdateFehler('Keine Zuordnung gefunden für '.implode(', ', $offen).': die Zeile wäre offen und machte '
                .'Allergene und EK unvollständig. Nichts gespeichert. gp_id oder referenced_recipe_id mitgeben (foodalchemist.gps.MATCH) '
                .'oder bewusst offen_halten = true setzen.', 'ZUORDNUNG_FEHLT');
        }
    }

    /** Vergleich alt → neu für die Antwort: Kennzahlen, Allergene und je Zeile, was sich geändert hat. */
    public function vergleich(array $vorher, array $nachher): array
    {
        $alt = array_column($vorher['zeilen'], null, 'id');
        $neu = array_column($nachher['zeilen'], null, 'id');
        $zeilen = [];
        foreach ($neu as $id => $z) {
            if (! isset($alt[$id])) {
                $zeilen[] = ['aktion' => 'neu', 'neu' => $z];
            } elseif ([$alt[$id]['menge'], $alt[$id]['einheit'], $alt[$id]['name']] !== [$z['menge'], $z['einheit'], $z['name']]) {
                $zeilen[] = ['aktion' => 'geaendert', 'alt' => $alt[$id], 'neu' => $z];
            }
        }
        foreach ($alt as $id => $z) {
            if (! isset($neu[$id])) {
                $zeilen[] = ['aktion' => 'entfernt', 'alt' => $z];
            }
        }
        $kennzahl = static fn (string $k) => ['alt' => $vorher[$k], 'neu' => $nachher[$k]];

        return [
            'ausbeute_kg' => $kennzahl('ausbeute_kg'),
            'ek_gesamt_eur' => $kennzahl('ek_gesamt_eur'),
            'ek_je_kg_eur' => $kennzahl('ek_je_kg_eur'),
            'zeilen_offen' => $kennzahl('zeilen_offen'),
            'allergene' => $kennzahl('allergene') + [
                'hinzu' => array_values(array_diff($nachher['allergene'], $vorher['allergene'])),
                'weg' => array_values(array_diff($vorher['allergene'], $nachher['allergene'])),
            ],
            'zeilen' => $zeilen,
            'unveraendert' => count($neu) - count(array_filter($zeilen, static fn ($z) => $z['aktion'] !== 'entfernt')),
        ];
    }

    /** @return array{ausbeute_kg: ?float, ek_gesamt_eur: ?float, ek_je_kg_eur: ?float, zeilen_offen: int, allergene: list<string>, zeilen: list<array>} */
    public function stand(FoodAlchemistRecipe $recipe): array
    {
        $allergene = [];
        foreach (FoodAlchemistGp::ALLERGEN_FIELDS as $f) {
            $wert = (string) ($recipe->getRawOriginal("allergen_{$f}") ?? '');
            if (in_array($wert, ['enthalten', 'spuren', 'unbekannt'], true)) {
                $allergene[] = ($wert === 'enthalten' ? '' : $wert.': ').(\Platform\FoodAlchemist\Support\Allergene::KURZ[$f] ?? $f);
            }
        }
        $zeilen = $recipe->ingredients()->with('unit')->orderBy('position')->orderBy('id')->get()->map(static fn ($z) => [
            'id' => (int) $z->id,
            'name' => (string) ($z->display_name ?: $z->raw_text),
            'menge' => round((float) $z->quantity, 4),
            'einheit' => (string) ($z->unit?->slug ?? ''),
        ])->all();

        return [
            'ausbeute_kg' => $recipe->yield_kg !== null ? round((float) $recipe->yield_kg, 3) : null,
            'ek_gesamt_eur' => $recipe->ek_total_eur !== null ? round((float) $recipe->ek_total_eur, 2) : null,
            'ek_je_kg_eur' => $recipe->ek_per_kg_eur !== null ? round((float) $recipe->ek_per_kg_eur, 2) : null,
            'zeilen_offen' => (int) ($recipe->n_ingredients_unmapped ?? 0),
            'allergene' => $allergene,
            'zeilen' => $zeilen,
        ];
    }
}
