<?php

namespace Platform\FoodAlchemist\Support;

use Platform\FoodAlchemist\Services\Rezept\ZukaufBasisrezeptService;

/**
 * Die EINE Stelle, die aus einem Rezeptnamen liest, ob er ein Zukauf-Kennzeichen trägt (Dominique 23.12.2026):
 *
 * - `zukauf`: komplett fertig gekauft — „(Zukauf)“, auch die Altformen „(TK, Zukauf)“ und „(vegan, TK, Zukauf)“.
 * - `teil_zukauf`: ein Fertigprodukt ist die Basis, von uns verfeinert — „(Teil-Zukauf)“.
 * - null: kein Kennzeichen (selbst gemacht, auch mit einzelnen Fertigzutaten).
 *
 * Falle, die diese Klasse schließt: `/\bZukauf\b/u` trifft auch „Teil-Zukauf“ (der Bindestrich ist eine Wortgrenze).
 * Ein Teil-Zukauf darf aber nie als reine Fertigware gelten — er braucht Gerät, Durchgänge und Dichteklasse.
 */
final class ZukaufMarker
{
    public const ZUKAUF = 'zukauf';

    public const TEIL_ZUKAUF = 'teil_zukauf';

    private const TEIL = '/\bTeil-Zukauf\b/iu';

    /** @return self::ZUKAUF|self::TEIL_ZUKAUF|null */
    public static function aus(?string $name): ?string
    {
        $name = (string) $name;
        if (preg_match(self::TEIL, $name) === 1) {
            return self::TEIL_ZUKAUF;
        }

        return preg_match('/\bZukauf\b/u', $name) === 1 ? self::ZUKAUF : null;
    }

    public static function istZukauf(?string $name): bool
    {
        return self::aus($name) === self::ZUKAUF;
    }

    public static function istTeilZukauf(?string $name): bool
    {
        return self::aus($name) === self::TEIL_ZUKAUF;
    }

    /** Name ohne die eigenen Klammern „(Zukauf)“ und „(Teil-Zukauf)“; Altformen mit Komma bleiben stehen. */
    public static function ohne(string $name): string
    {
        $n = (string) preg_replace('/\s*\(\s*(?:Teil-)?Zukauf\s*\)/iu', '', $name);

        return trim((string) preg_replace('/\s{2,}/u', ' ', $n));
    }

    /** Name mit genau einem Kennzeichen am Ende (oder ohne, bei null). */
    public static function mit(string $name, ?string $marker): string
    {
        $basis = self::ohne($name);

        return match ($marker) {
            self::ZUKAUF => $basis . ' ' . ZukaufBasisrezeptService::ZUSATZ,
            self::TEIL_ZUKAUF => $basis . ' ' . ZukaufBasisrezeptService::ZUSATZ_TEIL,
            default => $basis,
        };
    }

    /**
     * Steht „(Teil-Zukauf)“ in der Hausform: eigene Klammer, ganz am Ende, ohne „(Zukauf)“ daneben?
     * Falsch: „Jus: Braten (vegan, Teil-Zukauf)“, „Jus: Braten (Teil-Zukauf) (Zukauf)“.
     */
    public static function teilZukaufFormRichtig(string $name): bool
    {
        $n = trim($name);

        return str_ends_with($n, ' ' . ZukaufBasisrezeptService::ZUSATZ_TEIL)
            && substr_count(mb_strtolower($n), 'zukauf') === 1;
    }

    /**
     * Ein Kennzeichen, das die Namens-KI („Name putzen“) verloren oder verbogen hat, wieder ans Ende setzen.
     * Das Kennzeichen ist eine Hausentscheidung, kein Stil — die KI darf es nicht entfernen.
     */
    public static function uebertrage(string $alt, string $neu): string
    {
        $marker = self::aus($alt);
        if ($marker === null || self::aus($neu) === $marker) {
            return $neu;
        }

        return self::mit($neu, $marker);
    }
}
