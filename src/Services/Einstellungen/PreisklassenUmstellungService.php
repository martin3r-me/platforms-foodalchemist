<?php

namespace Platform\FoodAlchemist\Services\Einstellungen;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass;
use Platform\FoodAlchemist\Services\PricingCascadeService;

/**
 * Preisklassen neu (Auftrag Dominique 19.12.2026): eine Preisklasse ist Margen-Stufe (Faktor) plus „Service inkludiert“.
 * Alte Klassen werden auf neue umgehängt und danach gelöscht (soft — eingefrorene Angebote behalten ihren Verweis).
 *
 * Umgehängt werden alle Verweise auf die alte Klasse (Darreichungen, Gerichte, Speisen-Klassen und -Hauptgruppen, Team-
 * und Betriebs-Standard, Konfigurator). Eingefrorene Angebotszeilen bleiben unberührt (Stand beim Einfrieren).
 * MwSt. und Rundung bleiben an der Preisklasse; die neue Klasse übernimmt sie von ihrer ersten alten Klasse. Würde sich für
 * eine Darreichung dadurch die MwSt. ändern, wird das bisherige Profil fest an die Darreichung geschrieben (keine Steueränderung).
 */
class PreisklassenUmstellungService
{
    /** Tabellen und Spalten mit Verweis auf eine Preisklasse (ohne eingefrorene Angebotszeilen). */
    private const VERWEISE = [
        ['foodalchemist_recipe_presentations', 'markup_class_id'],
        ['foodalchemist_recipes', 'markup_class_id'],
        ['foodalchemist_dish_classes', 'default_markup_class_id'],
        ['foodalchemist_dish_main_groups', 'default_markup_class_id'],
        ['foodalchemist_team_settings', 'default_markup_class_id'],
        ['foodalchemist_outlet_settings', 'default_markup_class_id'],
        ['foodalchemist_konfigurator_leistungen', 'markup_class_id'],
        ['foodalchemist_konfigurator_pakete', 'markup_class_id'],
        ['foodalchemist_konfigurator_konzepte', 'markup_class_id'],
        ['foodalchemist_konfiguratoren', 'markup_class_id'],
        ['foodalchemist_leistung_vorlagen', 'markup_class_id'],
    ];

    public function __construct(private PricingCascadeService $kaskade, private \Platform\FoodAlchemist\Services\TeamSettingsService $settings) {}

    /**
     * @param  list<array{code:string, label:string, class_factor_pct:float, service_inkludiert:bool, note?:string}>  $neu
     * @param  array<string, string>  $mapping  alter Code => neuer Code
     * @return array<string, mixed>
     */
    public function umstellen(Team $team, array $neu, array $mapping, bool $anwenden, bool $alteLoeschen = true): array
    {
        $eigene = FoodAlchemistMarkupClass::where('team_id', $team->id)->get()->keyBy(fn ($k) => strtoupper((string) $k->code));
        $neuCodes = array_map(fn ($n) => strtoupper((string) $n['code']), $neu);
        foreach ($mapping as $alt => $ziel) {
            if (! $eigene->has(strtoupper($alt))) {
                throw new \InvalidArgumentException("Alte Klasse «{$alt}» gibt es im Team nicht.");
            }
            if (! in_array(strtoupper($ziel), $neuCodes, true) && ! $eigene->has(strtoupper($ziel))) {
                throw new \InvalidArgumentException("Ziel «{$ziel}» ist weder neu angelegt noch vorhanden.");
            }
        }

        $mwstStandard = $this->settings->mwst($team)['default_satz'] ?? 'ermaessigt';
        $vatEff = fn (?string $k) => in_array($k, ['regulaer', 'ermaessigt'], true) ? $k : $mwstStandard;

        // Vorlage je neuer Klasse: erste alte Klasse, die auf sie zeigt (MwSt./Rundung)
        $vorlage = [];
        foreach ($mapping as $alt => $ziel) {
            $vorlage[strtoupper($ziel)] ??= $eigene[strtoupper($alt)];
        }

        $bericht = ['neue_klassen' => [], 'mapping' => [], 'mwst_festgeschrieben' => 0, 'geloescht' => [], 'angewendet' => $anwenden];

        $ablauf = function () use ($team, $neu, $mapping, $anwenden, $alteLoeschen, $eigene, $vorlage, $vatEff, &$bericht) {
            $ids = [];
            foreach ($neu as $n) {
                $code = strtoupper((string) $n['code']);
                $v = $vorlage[$code] ?? null;
                $werte = ['label' => $n['label'], 'class_factor_pct' => (float) $n['class_factor_pct'],
                    'service_inkludiert' => (bool) $n['service_inkludiert'], 'note' => $n['note'] ?? null,
                    'vat_profile_key' => $v?->vat_profile_key, 'rounding_decimals' => $v?->rounding_decimals,
                    'rounding_mode' => $v?->rounding_mode, 'is_inactive' => false, 'bereich' => 'speisen'];
                $da = $eigene->get($code);
                $bericht['neue_klassen'][] = ['code' => $code, 'vorhanden' => $da !== null] + $werte;
                if ($anwenden) {
                    $da = $da !== null ? tap($da)->update($werte) : FoodAlchemistMarkupClass::create($werte + ['code' => $code, 'team_id' => $team->id]);
                }
                $ids[$code] = $da?->id;
            }

            foreach ($mapping as $alt => $ziel) {
                $altK = $eigene[strtoupper($alt)];
                $zielId = $ids[strtoupper($ziel)] ?? $eigene->get(strtoupper($ziel))?->id;
                $zielVat = $vatEff(($vorlage[strtoupper($ziel)] ?? $eigene->get(strtoupper($ziel)))?->vat_profile_key);
                $zeile = ['von' => $altK->code, 'von_label' => $altK->label, 'von_faktor' => (float) $altK->class_factor_pct,
                    'nach' => strtoupper($ziel), 'verweise' => [], 'mwst_festgeschrieben' => 0];
                foreach (self::VERWEISE as [$tab, $spalte]) {
                    if (! Schema::hasTable($tab) || ! Schema::hasColumn($tab, $spalte)) {
                        continue;
                    }
                    $q = DB::table($tab)->where($spalte, $altK->id);
                    if (Schema::hasColumn($tab, 'deleted_at')) {
                        $q->whereNull('deleted_at');
                    }
                    $n = (clone $q)->count();
                    if ($n === 0) {
                        continue;
                    }
                    $zeile['verweise'][$tab.'.'.$spalte] = $n;
                    // Darreichungen ohne eigene MwSt.: würde sich die MwSt. ändern, das bisherige Profil festschreiben
                    if ($tab === 'foodalchemist_recipe_presentations' && $vatEff($altK->vat_profile_key) !== $zielVat) {
                        $fest = (clone $q)->where(fn ($w) => $w->whereNull('vat_profile_key')->orWhereNotIn('vat_profile_key', ['regulaer', 'ermaessigt']));
                        $zeile['mwst_festgeschrieben'] = (clone $fest)->count();
                        if ($anwenden) {
                            $fest->update(['vat_profile_key' => $vatEff($altK->vat_profile_key)]);
                        }
                    }
                    if ($anwenden && $zielId !== null) {
                        $q->update([$spalte => $zielId]);
                    }
                }
                $bericht['mwst_festgeschrieben'] += $zeile['mwst_festgeschrieben'];
                $bericht['mapping'][] = $zeile;
            }

            if ($alteLoeschen) {
                foreach (array_keys($mapping) as $alt) {
                    $k = $eigene[strtoupper($alt)];
                    if (in_array(strtoupper($alt), array_map('strtoupper', array_values($mapping)), true)) {
                        continue;   // Klasse ist selbst Ziel
                    }
                    $bericht['geloescht'][] = $k->code;
                    if ($anwenden) {
                        $k->update(['is_inactive' => true]);
                        $k->delete();   // soft: eingefrorene Angebote behalten den Verweis
                    }
                }
            }
        };

        $anwenden ? DB::transaction($ablauf) : $ablauf();   // Preise neu rechnen: der Aufrufer (recomputeTeam, im Hintergrund)

        return $bericht;
    }
}
