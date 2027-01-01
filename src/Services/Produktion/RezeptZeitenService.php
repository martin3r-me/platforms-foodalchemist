<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Facades\DB;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep;

/**
 * Spec „Geräte, Ansatz und Arbeitszeit" §5.4/§5.5 — Zeiten je Arbeitsschritt und ihre Summen am Rezept.
 *
 * Rüsten wächst mit den kg, Kochen mit den Durchgängen, passive Zeit ist kein Lohn. Jeder Produktionsschritt trägt eine Art
 * (`einmal` | `je_durchgang` | `passiv`), feste Minuten und Minuten je kg. Sobald ein Produktionsschritt eine Art hat, rechnet
 * das Rezept seine Zeitfelder aus den Schritten:
 *
 *   setup_time_min          = Σ fest   (einmal)
 *   variable_work_time_min  = Σ je kg  (einmal + je_durchgang), Basis kg
 *   work_time_min           = Σ fest   (je_durchgang)
 *   standzeit_min           = Σ fest   (passiv)
 *
 * Override-First: steht `zeiten_quelle = manuell`, gewinnen die handgepflegten Felder; weichen sie ab, meldet {@see abweichung} das.
 * Die Felder sind ganzzahlig gespeichert (Altbestand); die Rechnung ({@see ProductionTimeService}) liest bei Quelle `schritte`
 * deshalb die exakten Summen direkt aus den Schritten.
 */
class RezeptZeitenService
{
    /** Hat das Rezept mindestens einen Produktionsschritt mit Zeit-Art? */
    public function hatSchrittZeiten(FoodAlchemistRecipe $recipe): bool
    {
        return $recipe->exists && FoodAlchemistRecipeStep::where('recipe_id', $recipe->id)
            ->ebene(FoodAlchemistRecipeStep::EBENE_PRODUKTION)->whereNotNull('zeit_art')->exists();
    }

    /**
     * Exakte Summen aus den Produktionsschritten, je Art. NULL, wenn kein Schritt eine Zeit-Art trägt.
     *
     * @return array{setup:float, je_kg:float, je_kg_einmal:float, je_kg_durchgang:float, je_durchgang:float, passiv:float, passiv_geraet:float, passiv_frei:float, schritte:int, ohne_zeit:int}|null
     */
    public function summen(FoodAlchemistRecipe $recipe): ?array
    {
        if (! $recipe->exists) {
            return null;
        }
        $steps = FoodAlchemistRecipeStep::where('recipe_id', $recipe->id)->ebene(FoodAlchemistRecipeStep::EBENE_PRODUKTION)
            ->orderBy('position')->get(['id', 'zeit_art', 'zeit_fix_min', 'zeit_je_kg_min', 'belegt_geraet', 'text']);
        $mit = $steps->whereNotNull('zeit_art');
        if ($mit->isEmpty()) {
            return null;
        }
        $s = ['setup' => 0.0, 'je_kg_einmal' => 0.0, 'je_kg_durchgang' => 0.0, 'je_durchgang' => 0.0, 'passiv' => 0.0,
            'passiv_geraet' => 0.0, 'passiv_frei' => 0.0];
        foreach ($mit as $st) {
            $fix = max(0.0, (float) ($st->zeit_fix_min ?? 0));
            $kg = max(0.0, (float) ($st->zeit_je_kg_min ?? 0));
            match ($st->zeit_art) {
                FoodAlchemistRecipeStep::ZEIT_EINMAL => [$s['setup'] += $fix, $s['je_kg_einmal'] += $kg],
                FoodAlchemistRecipeStep::ZEIT_JE_DURCHGANG => [$s['je_durchgang'] += $fix, $s['je_kg_durchgang'] += $kg],
                FoodAlchemistRecipeStep::ZEIT_PASSIV => [$s['passiv'] += $fix, $s[$st->belegtGeraet() ? 'passiv_geraet' : 'passiv_frei'] += $fix],
                default => null,
            };
        }

        return $s + ['je_kg' => $s['je_kg_einmal'] + $s['je_kg_durchgang'], 'schritte' => $steps->count(),
            'ohne_zeit' => $steps->count() - $mit->count()];
    }

    /**
     * Felder des Rezepts aus den Schritten nachziehen (Recompute). Nur wenn Schrittzeiten da sind und die Felder nicht von Hand
     * gepflegt sind (`zeiten_quelle` ≠ manuell). Schreibt nur bei echter Änderung.
     *
     * @return array{status:string, abweichung?:list<string>}
     */
    public function aktualisiere(FoodAlchemistRecipe $recipe): array
    {
        $s = $this->summen($recipe);
        if ($s === null) {
            return ['status' => 'keine_schrittzeiten'];
        }
        if ($recipe->zeiten_quelle === 'manuell') {
            return ['status' => 'manuell', 'abweichung' => $this->abweichung($recipe, $s)];
        }
        $soll = $this->felderAus($s);
        $ist = [];
        foreach ($soll as $feld => $wert) {
            $ist[$feld] = $recipe->getRawOriginal($feld) ?? $recipe->{$feld};
        }
        $geaendert = $recipe->zeiten_quelle !== 'schritte';
        foreach ($soll as $feld => $wert) {
            if ($feld === 'variable_work_time_basis') {
                $geaendert = $geaendert || ($ist[$feld] ?? null) !== $wert;
                continue;
            }
            $geaendert = $geaendert || abs((float) ($ist[$feld] ?? -1) - (float) $wert) > 1e-6 || ($ist[$feld] === null && $wert !== null);
        }
        if ($geaendert) {
            DB::table('foodalchemist_recipes')->where('id', $recipe->id)->update($soll + ['zeiten_quelle' => 'schritte', 'updated_at' => now()]);
            $recipe->forceFill($soll + ['zeiten_quelle' => 'schritte'])->syncOriginal();
        }

        return ['status' => $geaendert ? 'aktualisiert' : 'unveraendert'];
    }

    /**
     * Hinweistexte, wo die Felder von den Schritt-Summen abweichen (nur sinnvoll bei `zeiten_quelle = manuell`).
     *
     * @param  array<string,float>|null  $s
     * @return list<string>
     */
    public function abweichung(FoodAlchemistRecipe $recipe, ?array $s = null): array
    {
        $s ??= $this->summen($recipe);
        if ($s === null) {
            return [];
        }
        $raus = [];
        $label = ['setup_time_min' => 'Rüstzeit', 'variable_work_time_min' => 'Zeit je kg', 'work_time_min' => 'Zeit je Durchgang', 'standzeit_min' => 'Standzeit'];
        foreach ($this->felderAus($s) as $feld => $wert) {
            if ($feld === 'variable_work_time_basis') {
                continue;
            }
            $ist = (float) ($recipe->{$feld} ?? 0);
            if (abs($ist - (float) $wert) > 0.5 + 1e-9) {
                $raus[] = sprintf('%s: Feld %s, Schritte %s', $label[$feld], self::zahl($ist), self::zahl((float) $wert));
            }
        }

        return $raus;
    }

    /** Ein manuelles Speichern der Zeitfelder (Editor, recipes.PUT) setzt die Quelle auf `manuell`, wenn es Schrittzeiten gibt. */
    public function markiereManuell(FoodAlchemistRecipe $recipe): void
    {
        if ($this->hatSchrittZeiten($recipe) && $recipe->zeiten_quelle !== 'manuell') {
            DB::table('foodalchemist_recipes')->where('id', $recipe->id)->update(['zeiten_quelle' => 'manuell']);
            $recipe->forceFill(['zeiten_quelle' => 'manuell'])->syncOriginal();
        }
    }

    /** Zurück auf „aus den Schritten rechnen" (Override aufheben). */
    public function ausSchrittenRechnen(FoodAlchemistRecipe $recipe): array
    {
        DB::table('foodalchemist_recipes')->where('id', $recipe->id)->update(['zeiten_quelle' => null]);
        $recipe->forceFill(['zeiten_quelle' => null])->syncOriginal();

        return $this->aktualisiere($recipe);
    }

    /**
     * Zeiten an Produktionsschritten setzen (Teil-Update per Schritt-id, Texte bleiben unberührt). Von Hand → Quelle manual,
     * mit der Uhr → gemessen, aus der KI → ki; die KI überschreibt manual und gemessen nie.
     *
     * @param  list<array{id:int, zeit_art?:?string, zeit_fix_min?:float|int|string|null, zeit_je_kg_min?:float|int|string|null}>  $zeilen
     * @return array{gesetzt:int, geschuetzt:int, unbekannt:list<int>}
     */
    public function setzeSchrittZeiten(FoodAlchemistRecipe $recipe, array $zeilen, string $quelle = 'manual', bool $nurLeere = false): array
    {
        $quelle = in_array($quelle, FoodAlchemistRecipeStep::QUELLEN, true) ? $quelle : 'manual';
        $gesetzt = 0;
        $geschuetzt = 0;
        $unbekannt = [];
        DB::transaction(function () use ($recipe, $zeilen, $quelle, $nurLeere, &$gesetzt, &$geschuetzt, &$unbekannt) {
            foreach ($zeilen as $z) {
                $id = (int) ($z['id'] ?? 0);
                $step = $id > 0 ? FoodAlchemistRecipeStep::where('recipe_id', $recipe->id)
                    ->ebene(FoodAlchemistRecipeStep::EBENE_PRODUKTION)->whereKey($id)->first() : null;
                if ($step === null) {
                    $unbekannt[] = $id;
                    continue;
                }
                if ($quelle === 'ki' && (in_array($step->zeit_quelle, FoodAlchemistRecipeStep::QUELLEN_GESCHUETZT, true) || ($nurLeere && $step->zeit_art !== null))) {
                    $geschuetzt++;
                    continue;
                }
                $update = [];
                if (array_key_exists('zeit_art', $z)) {
                    $art = $z['zeit_art'] === '' ? null : $z['zeit_art'];
                    if ($art !== null && ! in_array($art, FoodAlchemistRecipeStep::ZEIT_ARTEN, true)) {
                        throw new \InvalidArgumentException('zeit_art: '.implode(' | ', FoodAlchemistRecipeStep::ZEIT_ARTEN).' (oder leer).');
                    }
                    $update['zeit_art'] = $art;
                }
                foreach (['zeit_fix_min', 'zeit_je_kg_min'] as $feld) {
                    if (array_key_exists($feld, $z)) {
                        $wert = $z[$feld];
                        if ($wert !== null && $wert !== '' && (! is_numeric($wert) || (float) $wert < 0)) {
                            throw new \InvalidArgumentException("{$feld} muss eine Zahl ≥ 0 sein (oder leer).");
                        }
                        $update[$feld] = $wert === null || $wert === '' ? null : round((float) $wert, $feld === 'zeit_je_kg_min' ? 3 : 2);
                    }
                }
                if (array_key_exists('belegt_geraet', $z)) {
                    $update['belegt_geraet'] = $z['belegt_geraet'] === null || $z['belegt_geraet'] === '' ? null : (bool) $z['belegt_geraet'];
                }
                $update += self::rollenFelder($z);
                $geraet = $this->geraeteFelder($recipe, $step, $z);
                if ($update === [] && $geraet !== []) {
                    $step->update($geraet);   // Gerät und Reihenfolge sind keine Zeit: die Herkunft der Zeit bleibt
                    $gesetzt++;
                }
                if ($update === []) {
                    continue;
                }
                $update += $geraet;
                if (($update['zeit_art'] ?? $step->zeit_art) === FoodAlchemistRecipeStep::ZEIT_PASSIV) {
                    $update['zeit_je_kg_min'] = null;   // passive Zeit wächst nicht mit den kg und ist kein Lohn
                }
                $update['zeit_quelle'] = $quelle;
                $step->update($update);
                $gesetzt++;
            }
        });
        $this->aktualisiere($recipe->fresh() ?? $recipe);

        return ['gesetzt' => $gesetzt, 'geschuetzt' => $geschuetzt, 'unbekannt' => $unbekannt];
    }

    /**
     * Gerät und Reihenfolge eines Schritts prüfen (nur übergebene Schlüssel): equipment_id, geraet_zwingend, haengt_ab_von.
     *
     * @return array<string, int|bool|null>
     */
    private function geraeteFelder(FoodAlchemistRecipe $recipe, FoodAlchemistRecipeStep $step, array $z): array
    {
        $raus = [];
        $leer = fn ($v) => $v === null || $v === '' || $v === 0 || $v === '0';
        if (array_key_exists('equipment_id', $z)) {
            $v = $z['equipment_id'];
            $team = \Platform\Core\Models\Team::find($recipe->team_id);
            if (! $leer($v) && ! \Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment::visibleToTeam($team)->whereKey((int) $v)->exists()) {
                throw new \InvalidArgumentException("equipment_id: unbekanntes Küchengerät {$v}.");
            }
            $raus['equipment_id'] = $leer($v) ? null : (int) $v;
        }
        if (array_key_exists('geraet_zwingend', $z)) {
            $raus['geraet_zwingend'] = $z['geraet_zwingend'] === null || $z['geraet_zwingend'] === '' ? null : (bool) $z['geraet_zwingend'];
        }
        if (array_key_exists('haengt_ab_von', $z)) {
            $v = $leer($z['haengt_ab_von']) ? null : (int) $z['haengt_ab_von'];
            $kette = FoodAlchemistRecipeStep::where('recipe_id', $recipe->id)->ebene(FoodAlchemistRecipeStep::EBENE_PRODUKTION)->pluck('haengt_ab_von', 'id');
            if ($v !== null && ! $kette->has($v)) {
                throw new \InvalidArgumentException('haengt_ab_von: Produktionsschritt desselben Rezepts angeben.');
            }
            for ($id = $v, $n = 0; $id !== null && $n <= $kette->count(); $id = $kette->get($id), $n++) {
                if ((int) $id === (int) $step->id) {
                    throw new \InvalidArgumentException('haengt_ab_von: die Schritte würden im Kreis aufeinander warten.');
                }
            }
            $raus['haengt_ab_von'] = $v;
        }

        return $raus;
    }

    /**
     * Lohn nach Küchenrolle: rolle_id, personen, aufsicht_pct, aufsicht_rolle_id eines Schritts prüfen (nur übergebene Schlüssel).
     * Rollen-ids müssen eine bestehende Küchenrolle sein; leer/NULL setzt zurück (Rückfall-Kette bzw. 1 Person / 0 % Aufsicht).
     *
     * @return array<string, int|float|null>
     */
    public static function rollenFelder(array $z): array
    {
        $raus = [];
        foreach (['rolle_id', 'aufsicht_rolle_id'] as $feld) {
            if (array_key_exists($feld, $z)) {
                $v = $z[$feld];
                if ($v === null || $v === '' || $v === 0 || $v === '0') {
                    $raus[$feld] = null;
                    continue;
                }
                if (! is_numeric($v) || ! \Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole::whereKey((int) $v)->where('is_inactive', false)->exists()) {
                    throw new \InvalidArgumentException("{$feld}: unbekannte oder stillgelegte Küchenrolle {$v} (einstellungs_listen.GET liste=kuechenrollen).");
                }
                $raus[$feld] = (int) $v;
            }
        }
        if (array_key_exists('personen', $z)) {
            $v = $z['personen'];
            if ($v !== null && $v !== '' && (! is_numeric($v) || (float) $v <= 0 || (float) $v > 20)) {
                throw new \InvalidArgumentException('personen: Zahl > 0 bis 20 (oder leer = 1).');
            }
            $raus['personen'] = $v === null || $v === '' ? null : round((float) $v, 2);
        }
        if (array_key_exists('aufsicht_pct', $z)) {
            $v = $z['aufsicht_pct'];
            if ($v !== null && $v !== '' && (! is_numeric($v) || (float) $v < 0 || (float) $v > 100)) {
                throw new \InvalidArgumentException('aufsicht_pct: 0 bis 100 (oder leer = 0).');
            }
            $raus['aufsicht_pct'] = $v === null || $v === '' ? null : (int) round((float) $v);
        }

        return $raus;
    }

    /** @return array<string, int|float|string|null> */
    private function felderAus(array $s): array
    {
        return [
            'setup_time_min' => (int) round($s['setup']),
            'variable_work_time_min' => round($s['je_kg'], 3),
            'variable_work_time_basis' => 'kg',
            'work_time_min' => (int) round($s['je_durchgang']),
            'standzeit_min' => (int) round($s['passiv']),
        ];
    }

    private static function zahl(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
    }
}
