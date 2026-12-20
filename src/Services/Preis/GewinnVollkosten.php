<?php

namespace Platform\FoodAlchemist\Services\Preis;

/**
 * Gewinn nach Vollkosten (Dominique 20.12.2026, vorher „DB“): Gewinn = VK netto − Vollkosten je Verkaufseinheit (HK2 der Darreichung
 * wie im VK-Vorschlag, Lohn vor Ort nur mit „Service inklusive“, plus Einweg). Ampel gegen die Team-Einstellungen: grün ab Ziel-Gewinn,
 * gelb zwischen „Gewinn rot unter“ und Ziel, rot darunter. Ohne Vollkosten (z. B. Zeiten fehlen) kein Gewinn, nie geschätzt.
 */
final class GewinnVollkosten
{
    /** @return array{moeglich:bool, grund:?string, vollkosten:?float, gewinn_eur:?float, gewinn_pct:?float, ziel_pct:float, rot_unter_pct:float, abstand_ziel_eur:?float, vk_fuer_ziel:?float, ampel:?string, text:string} */
    public static function rechne(?float $vkNetto, ?array $vollkosten, float $zielPct, float $rotUnterPct): array
    {
        $basis = ['ziel_pct' => $zielPct, 'rot_unter_pct' => $rotUnterPct];
        $leer = ['vollkosten' => null, 'gewinn_eur' => null, 'gewinn_pct' => null, 'abstand_ziel_eur' => null, 'vk_fuer_ziel' => null, 'ampel' => null];
        $kosten = ($vollkosten['moeglich'] ?? false) ? round((float) $vollkosten['hk2'] + (float) ($vollkosten['einweg'] ?? 0), 4) : null;
        if ($vkNetto === null || $vkNetto <= 0) {
            return ['moeglich' => false, 'grund' => 'kein VK', 'text' => 'Gewinn braucht einen VK'] + ['vollkosten' => $kosten] + $leer + $basis;
        }
        if ($kosten === null) {
            $grund = (string) ($vollkosten['grund'] ?? 'Vollkosten nicht berechenbar');

            return ['moeglich' => false, 'grund' => $grund, 'text' => 'Gewinn offen: '.$grund] + $leer + $basis;
        }
        $gewinn = round($vkNetto - $kosten, 2);
        $pct = round($gewinn / $vkNetto * 100, 1);
        $ampel = $pct >= $zielPct ? 'gruen' : ($pct >= $rotUnterPct ? 'gelb' : 'rot');
        $vkZiel = $zielPct < 100 ? round($kosten / (1 - $zielPct / 100), 2) : null;
        $f = fn (float $v) => number_format($v, 2, ',', '.');
        $p = fn (float $v) => number_format($v, 1, ',', '.');

        return ['moeglich' => true, 'grund' => null, 'vollkosten' => $kosten, 'gewinn_eur' => $gewinn, 'gewinn_pct' => $pct,
            // Abstand zum Ziel in €: positiv = über Ziel, negativ = so viel fehlt am Gewinn (= am VK netto) bis zum Ziel
            'abstand_ziel_eur' => $vkZiel !== null ? round($vkNetto - $vkZiel, 2) : null, 'vk_fuer_ziel' => $vkZiel, 'ampel' => $ampel,
            'text' => sprintf('VK %s € − Vollkosten %s € = Gewinn %s € (%s %%) · Ziel %s %%, rot unter %s %%', $f($vkNetto), $f($kosten), $f($gewinn), $p($pct), $p($zielPct), $p($rotUnterPct))] + $basis;
    }

    /** Gewinn aus den an der Darreichung gespeicherten Vollkosten (vollkosten_portion / vollkosten_grund). */
    public static function ausGespeichert(?float $vkNetto, ?float $vollkostenPortion, ?string $grund, float $zielPct, float $rotUnterPct): array
    {
        return self::rechne($vkNetto, $vollkostenPortion !== null
            ? ['moeglich' => true, 'hk2' => $vollkostenPortion, 'einweg' => 0.0]
            : ['moeglich' => false, 'grund' => $grund ?? 'Vollkosten noch nicht berechnet'], $zielPct, $rotUnterPct);
    }
}
