<?php

namespace Platform\FoodAlchemist\Services\Preis;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass;
use Platform\FoodAlchemist\Models\FoodAlchemistOutlet;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;
use Platform\FoodAlchemist\Services\Produktion\GefaessKostenartService;
use Platform\FoodAlchemist\Services\Rezept\DarreichungResolver;
use Platform\FoodAlchemist\Services\Rezept\DarreichungService;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * VK-Vorschlag auf Vollkosten (Auftrag Dominique 20.12.2026) je Darreichung, vor der Rundung:
 *
 *   Ware = EK der Darreichung ohne Einweg-Gefäß und -Zubehör
 *   HK2  = dieselbe Zuschlagsrechnung wie kalkulation.GET ({@see KalkulationService::berechne}) mit dem Lohn der Darreichung
 *          (Produktion, Abfüllen, Packen, Regenerieren, Anrichten in der Küche; Lohn vor Ort nur bei Preisklasse mit Service inklusive)
 *   VK   = HK2 × (1 + Marge) × Klassenfaktor + Einweg × (1 + Verpackungszuschlag)
 *
 * Fehlen Zeiten am Gericht oder an einem Basisrezept (Zukauf ausgenommen), ist der Weg nicht möglich: der Aufrufer bleibt beim
 * Basissatz und sagt es („Rückfall Basissatz, Zeiten fehlen“).
 */
class VollkostenVkService implements VollkostenQuelle
{
    /** Lohn-Teile in der Küche (immer im VK); `service` = vor Ort, nur mit Service inklusive. */
    public const KUECHE = ['produktion', 'regenerieren', 'abfuellen', 'packen', 'anrichten'];

    public function __construct(private TeamSettingsService $settings) {}

    /**
     * @return array{moeglich:bool, grund:?string, ware:?float, einweg:float, lohn_kueche:float, lohn_service:float, service_im_vk:bool,
     *   service_hinweis:string, nebenkosten:float, hk2:?float, marge_pct:float, vollkosten_marge:?float, class_factor_pct:float,
     *   verpackung_zuschlag_pct:float, unrounded:?float, lohn_teile:array<string,float>, formel_teile:array<string,mixed>, hinweise:list<string>}
     */
    public function fuer(Team $team, FoodAlchemistRecipeDarreichung $d, ?FoodAlchemistMarkupClass $klasse, float $classFactorPct, ?FoodAlchemistOutlet $outlet = null): array
    {
        $marge = $this->settings->margePct($team, $outlet);
        $zuschlag = $this->settings->verpackungZuschlagPct($team);
        $leer = ['moeglich' => false, 'grund' => null, 'ware' => null, 'einweg' => 0.0, 'lohn_kueche' => 0.0, 'lohn_service' => 0.0,
            'service_im_vk' => false, 'service_hinweis' => '', 'nebenkosten' => 0.0, 'hk2' => null, 'marge_pct' => $marge, 'vollkosten_marge' => null,
            'class_factor_pct' => $classFactorPct, 'verpackung_zuschlag_pct' => $zuschlag, 'unrounded' => null, 'lohn_teile' => [], 'formel_teile' => [], 'hinweise' => []];

        $recipe = $d->relationLoaded('recipe') ? $d->recipe : $d->recipe()->first();
        if ($recipe === null || ! $recipe->is_sales_recipe || ! $recipe->exists) {
            return ['grund' => 'kein Gericht'] + $leer;
        }
        $ek = $d->ek_portion !== null ? (float) $d->ek_portion : null;
        if ($ek === null || $ek <= 0) {
            return ['grund' => 'EK der Darreichung fehlt'] + $leer;
        }

        $einweg = $this->einweg($team, $d);
        $ware = max(0.0, $ek - $einweg);

        $lohn = app(KalkulationService::class)->gerichtLohn($team, $recipe, $outlet, $d->exists ? (int) $d->id : null);
        if ($lohn === null) {
            return ['grund' => 'Lohn nicht berechenbar'] + $leer;
        }
        if (($lohn['ohne_zeit'] ?? []) !== []) {
            return ['grund' => self::zeitenFehlen($lohn['ohne_zeit'], (string) $recipe->name, $d->bezeichnung())] + $leer;
        }
        $teile = $lohn['teile_je_portion'] ?? [];
        $kueche = array_sum(array_intersect_key($teile, array_flip(self::KUECHE)));
        $service = (float) ($teile['service'] ?? 0);
        $serviceImVk = (bool) ($klasse?->service_inkludiert ?? false);
        $serviceHinweis = $klasse === null ? 'Service-Zuordnung offen' : ($serviceImVk ? 'Service inklusive' : 'Service separat');

        $anzahl = max(1, (int) app(DarreichungResolver::class)->portionenJeAnsatz($recipe));
        $neben = max(0.0, (float) ($recipe->additional_costs_eur ?? 0)) / $anzahl;
        $r = app(KalkulationService::class)->berechne($team, $ware, 0.0, $neben, $outlet, $kueche + ($serviceImVk ? $service : 0.0));
        $hk2 = (float) $r['hk2'];
        $vollMarge = $hk2 * (1 + $marge / 100);
        $unrounded = $vollMarge * $classFactorPct / 100 + $einweg * (1 + $zuschlag / 100);

        return [
            'moeglich' => true,
            'grund' => null,
            'ware' => round($ware, 4),
            'einweg' => round($einweg, 4),
            'lohn_kueche' => round($kueche, 4),
            'lohn_service' => round($service, 4),
            'service_im_vk' => $serviceImVk,
            'service_hinweis' => $serviceHinweis,
            'nebenkosten' => round($neben, 4),
            'hk2' => round($hk2, 4),
            'marge_pct' => $marge,
            'vollkosten_marge' => round($vollMarge, 4),
            'class_factor_pct' => $classFactorPct,
            'verpackung_zuschlag_pct' => $zuschlag,
            'unrounded' => round($unrounded, 6),
            'lohn_teile' => $teile,
            'formel_teile' => ['klasse' => $klasse?->label],
            'hinweise' => $lohn['warnungen'] ?? [],
        ];
    }

    /** Einweg-Gefäß und -Zubehör der Darreichung je Portion (Zubehör & Verpackung der Darreichung zählt als Einweg). */
    public function einweg(Team $team, FoodAlchemistRecipeDarreichung $d): float
    {
        $svc = app(DarreichungService::class);
        $summe = 0.0;
        if ($d->vessel_gp_id !== null) {
            $g = $svc->gefaessKosten($d, $team);
            if ($g['kostenart'] === GefaessKostenartService::EINWEG) {
                $summe += (float) ($g['kosten'] ?? 0);
            }
            foreach ($g['zubehoer'] as $z) {
                if (($z['kostenart'] ?? null) === GefaessKostenartService::EINWEG) {
                    $summe += (float) ($z['kosten'] ?? 0);
                }
            }
        }
        if ($d->exists && $d->zubehoer()->exists()) {
            $summe += (float) $svc->zubehoerKosten($d, $team)['summe'];
        }

        return round($summe * (float) ($d->unit_count ?: 1), 4);
    }

    /**
     * Rückfall-Grund, der sagt, WELCHE Zeiten fehlen (Testbericht 20.12.2026): das Gericht selbst ohne Zeit heißt, dieser Darreichung
     * fehlen Anrichten, Abfüllen und Regenerieren (dasselbe Gericht kann in einer anderen Form rechnen); sonst Basisrezepte ohne Schrittzeiten.
     *
     * @param  list<string>  $ohneZeit
     */
    public static function zeitenFehlen(array $ohneZeit, string $gericht, string $form): string
    {
        $teile = [];
        if (in_array($gericht, $ohneZeit, true)) {
            $teile[] = 'Darreichung „'.$form.'“ ohne Anrichte-, Abfüll- oder Regenerierzeit';
        }
        $basis = array_values(array_filter($ohneZeit, fn ($n) => $n !== $gericht));
        if ($basis !== []) {
            $teile[] = (count($basis) === 1 ? 'Basisrezept ' : 'Basisrezepte ').implode(', ', array_slice($basis, 0, 3)).(count($basis) > 3 ? ' …' : '')
                .' ohne Schrittzeiten';
        }

        return 'Zeiten fehlen: '.implode('; ', $teile);
    }
}
