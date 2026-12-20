<?php

namespace Platform\FoodAlchemist\Services\Preis;

/**
 * Deckungsbeitrag auf Vollkosten (Dominique 20.12.2026): DB = VK netto − Vollkosten je Portion (HK2 der Darreichung wie im
 * VK-Vorschlag, Lohn vor Ort nur mit Service inklusive, plus Einweg). Ampel gegen die Team-Einstellungen: grün ab Ziel-DB,
 * gelb zwischen Mindest-DB und Ziel, rot darunter. Ohne Vollkosten (Zeiten fehlen) kein DB, nie geschätzt. Abhängigkeitsfrei.
 */
final class DbVollkosten
{
    /**
     * @param  array<string,mixed>|null  $vollkosten  Ergebnis von {@see VollkostenQuelle::fuer}
     * @return array{moeglich:bool, grund:?string, vollkosten:?float, db_eur:?float, db_pct:?float, ziel_pct:float, rot_unter_pct:float, ampel:?string, text:string}
     */
    public static function rechne(?float $vkNetto, ?array $vollkosten, float $zielPct, float $rotUnterPct): array
    {
        $basis = ['ziel_pct' => $zielPct, 'rot_unter_pct' => $rotUnterPct];
        if ($vkNetto === null || $vkNetto <= 0) {
            return ['moeglich' => false, 'grund' => 'kein VK', 'vollkosten' => null, 'db_eur' => null, 'db_pct' => null, 'ampel' => null, 'text' => 'DB braucht einen VK'] + $basis;
        }
        if (! ($vollkosten['moeglich'] ?? false)) {
            $grund = (string) ($vollkosten['grund'] ?? 'Vollkosten nicht berechenbar');

            return ['moeglich' => false, 'grund' => $grund, 'vollkosten' => null, 'db_eur' => null, 'db_pct' => null, 'ampel' => null, 'text' => 'DB offen: '.$grund] + $basis;
        }
        $kosten = round((float) $vollkosten['hk2'] + (float) ($vollkosten['einweg'] ?? 0), 4);
        $db = round($vkNetto - $kosten, 2);
        $pct = round($db / $vkNetto * 100, 1);
        $ampel = $pct >= $zielPct ? 'gruen' : ($pct >= $rotUnterPct ? 'gelb' : 'rot');
        $f = fn (float $v) => number_format($v, 2, ',', '.');
        $p = fn (float $v) => number_format($v, 1, ',', '.');

        return ['moeglich' => true, 'grund' => null, 'vollkosten' => $kosten, 'db_eur' => $db, 'db_pct' => $pct, 'ampel' => $ampel,
            'text' => sprintf('VK %s € − Vollkosten %s € = DB %s € (%s %%) · Ziel %s %%, rot unter %s %%', $f($vkNetto), $f($kosten), $f($db), $p($pct), $p($zielPct), $p($rotUnterPct))] + $basis;
    }
}
