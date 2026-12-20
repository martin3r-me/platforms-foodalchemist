<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Preis\KalkulationService;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * Spec Geräte/Ansatz §9 — EINE Sicht auf „wie wird dieses Basisrezept produziert und was kostet der Lohn": Geräte (Typ, Füllgrad,
 * Standard), was davon in der eigenen Küche wie viel fasst, die Zeiten aus den Schritten, die Vorschau für drei Mengen und der
 * Produktionslohn bei Standardansatz. Vorher lag das auf drei Reitern (Equipment in der Zubereitung, Zeiten in den Eigenschaften,
 * Rüstzeit in der Produktionsplanung). Rechnet nichts selbst: alles kommt aus {@see ProductionTimeService} und {@see KalkulationService}.
 */
class RezeptProduktionsSicht
{
    public const VORSCHAU_KG = [10.0, 600.0];

    public function __construct(
        private readonly GeraeteAnsatzService $geraete,
        private readonly RezeptZeitenService $zeiten,
        private readonly ProductionTimeService $times,
        private readonly TeamSettingsService $settings,
    ) {}

    /**
     * @return array{aktiv:bool, kueche:list<array{variante:string, ansatz_kg:float, info:string}>, summen:?array, zeiten_quelle:?string,
     *   abweichung:list<string>, vorschau:list<array<string,mixed>>, standard_lohn:?array, satz:float, hinweise:list<string>, mindestmenge:?array}
     */
    public function fuer(Team $team, FoodAlchemistRecipe $r, ?float $eigeneKg = null): array
    {
        if ($r->is_sales_recipe || $r->istStueckErtrag()) {
            return ['aktiv' => false, 'kueche' => [], 'summen' => null, 'zeiten_quelle' => null, 'abweichung' => [], 'vorschau' => [],
                'standard_lohn' => null, 'satz' => 0.0, 'hinweise' => [], 'mindestmenge' => null];
        }
        $lr = app(LohnRollenService::class);
        $grund = $lr->grundsatz($team, $r);   // wie Vorschau und Kalkulation: Posten-Besetzung, sonst Team-Satz
        $teamSatz = $grund['satz'];
        $lnk = 1 + $this->settings->lohnnebenkostenPct($team) / 100;
        $satz = $teamSatz * $lnk;
        $posten = $grund['posten'];
        $wahl = $this->geraete->waehle($team, $r, 1.0);
        $s = $this->zeiten->summen($r);
        $std = $this->geraete->standard($team, $r);

        $mengen = [];
        foreach ([self::VORSCHAU_KG[0], $std['ansatz_kg'] ?? null, self::VORSCHAU_KG[1], $eigeneKg] as $i => $kg) {
            if ($kg !== null && $kg > 0 && ! isset($mengen[(string) round($kg, 3)])) {
                $mengen[(string) round($kg, 3)] = ['kg' => (float) $kg, 'label' => $i === 1 ? 'Standardansatz' : ($i === 3 ? 'Eigene Menge' : null)];
            }
        }
        $vorschau = [];
        foreach ($mengen as $m) {
            $c = $this->times->calculate($team, $r, $m['kg'], 'kg');
            $lohn = (float) $c['active_person_minutes'];
            $eur = $lr->bewerten($team, $c['lohn_teile'] ?? [], $posten, $teamSatz, $lnk, null, $grund['quelle'] === 'posten' ? 'posten_besetzung' : 'team')['eur'];
            $vorschau[] = [
                'kg' => round($m['kg'], 1), 'label' => $m['label'],
                'geraet' => $c['geraet']['variante'] ?? 'ohne Gerät (Ertrag)',
                'ansatz_kg' => $c['geraet']['ansatz_kg'] ?? null,
                'durchgaenge' => (int) $c['operations'],
                'lohnzeit_min' => round($lohn, 1),
                'durchlauf_min' => round((float) $c['elapsed_minutes'], 1),
                'lohn_eur' => round($eur, 2),
                'lohn_je_kg' => $m['kg'] > 0 ? round($eur / $m['kg'], 2) : null,
                'je_art' => $c['minuten_je_art'],
            ];
        }

        $mm = app(MindestmengeService::class);
        $mm->vergiss();   // nach Speichern im selben Request frisch lesen

        return [
            'aktiv' => true,
            'mindestmenge' => $mm->fuer($team, $r),
            'kueche' => $wahl['quelle'] === 'geraet'
                ? collect($wahl['kandidaten'])->sortBy('ansatz_kg')->map(fn ($k) => ['variante' => $k['variante'], 'ansatz_kg' => round($k['ansatz_kg'], 1), 'info' => $k['info']])->values()->all()
                : [],
            'summen' => $s,
            'zeiten_quelle' => $r->zeiten_quelle,
            'abweichung' => $r->zeiten_quelle === 'manuell' ? $this->zeiten->abweichung($r, $s) : [],
            'vorschau' => $vorschau,
            'standard_lohn' => app(KalkulationService::class)->standardLohn($team, $r),
            'satz' => round($satz, 2),
            'hinweise' => $wahl['hinweise'],
        ];
    }

    /** Gerätezeilen des Rezepts mit Füllgrad und Standard (für die Formular-Vorbelegung). @return array<string, array{fuellgrad_pct:?int, ist_standard:bool}> */
    public function pivot(FoodAlchemistRecipe $r): array
    {
        return DB::table('foodalchemist_recipe_equipment')->where('recipe_id', $r->id)->get()
            ->mapWithKeys(fn ($z) => [(string) $z->equipment_id => ['fuellgrad_pct' => $z->fuellgrad_pct !== null ? (int) $z->fuellgrad_pct : null,
                'ist_standard' => (bool) $z->ist_standard]])->all();
    }
}
