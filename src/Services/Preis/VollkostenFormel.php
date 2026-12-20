<?php

namespace Platform\FoodAlchemist\Services\Preis;

/** Formeltext des Vollkosten-VK fürs Cockpit (ohne Abhängigkeiten, damit Rezept-Dienste ihn lesen dürfen). */
final class VollkostenFormel
{
    /** „Vollkosten 3,15 € × 1,10 × Standard 100 % = 3,46 € → 3,90 € (Service separat)“ */
    public static function text(array $v, ?float $gerundet): string
    {
        $eur = fn (?float $x) => number_format((float) $x, 2, ',', '.').' €';
        $faktor = number_format(1 + $v['marge_pct'] / 100, 2, ',', '.');
        $klasse = trim(($v['formel_teile']['klasse'] ?? '').' '.rtrim(rtrim(number_format($v['class_factor_pct'], 1, ',', '.'), '0'), ',').' %');
        $text = 'Vollkosten '.$eur($v['hk2']).' × '.$faktor.' × '.$klasse;
        if ($v['einweg'] > 0) {
            $text .= ' + Einweg '.$eur($v['einweg']).' × '.number_format(1 + $v['verpackung_zuschlag_pct'] / 100, 2, ',', '.');
        }
        $text .= ' = '.$eur($v['unrounded']);
        if ($gerundet !== null) {
            $text .= ' → '.$eur($gerundet);
        }

        return $text.' ('.$v['service_hinweis'].')';
    }
}
