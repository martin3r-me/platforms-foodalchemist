<?php

namespace Platform\FoodAlchemist\Support;

/**
 * Ein Text-Normalisierer für Vergleiche, Schlüssel und Matching (Code-Qualität 2.2b). Ersetzt die Kopien, die
 * vorher in rund 40 Dateien standen. Die Varianten sind bewusst getrennt benannt: wer „ä“ als „ae“ und wer es als
 * „a“ faltet, wer Akzente stehen lässt (SLUG) und wer sie wegwirft (KOMPAKT/WOERTER) — das bleibt so, sonst
 * verschieben sich Treffer und Dubletten-Schlüssel. Akzent-Tabellen bleiben bei ihren Stellen (TokenEngine,
 * StichwortFilter, RezeptTypVokabular), weil sie sich unterscheiden.
 */
final class Text
{
    /** Umlaut-Umschrift des Hauses (GP-Kennungen, Matching, Dubletten). Erwartet Kleinschrift. */
    public const UMSCHRIFT = ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss'];

    /** Grundlaut statt Umschrift (ä → a). Nur wo es so vereinbart ist (Pairing-Slug, Hauptzutat-Bereinigung). */
    public const GRUNDLAUT = ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss'];

    /** klein + getrimmt + Umschrift. */
    public const STANDARD = 'standard';

    /** wie STANDARD, Leerraum vorher zu einem Leerzeichen kollabiert. */
    public const ZEILE = 'zeile';

    /** wie STANDARD, danach alles außer a-z0-9 ersatzlos weg (auch Leerzeichen, auch é). */
    public const KOMPAKT = 'kompakt';

    /** wie STANDARD, Folgen außer a-z0-9 zu einem Leerzeichen, getrimmt (é fällt weg). */
    public const WOERTER = 'woerter';

    /** wie STANDARD, Folgen außer Unicode-Buchstaben/-Ziffern zu „_“, getrimmt (é bleibt). */
    public const SLUG = 'slug';

    public static function umschrift(string $s): string
    {
        return strtr($s, self::UMSCHRIFT);
    }

    public static function grundlaut(string $s): string
    {
        return strtr($s, self::GRUNDLAUT);
    }

    public static function falte(string $s, string $variante = self::STANDARD): string
    {
        if ($variante === self::ZEILE) {
            $s = (string) preg_replace('/\s+/u', ' ', $s);
        }
        $s = self::umschrift(mb_strtolower(trim($s)));

        return match ($variante) {
            self::STANDARD, self::ZEILE => $s,
            self::KOMPAKT => (string) preg_replace('/[^a-z0-9]+/', '', $s),
            self::WOERTER => trim((string) preg_replace('/[^a-z0-9]+/', ' ', $s)),
            self::SLUG => trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '_', $s), '_'),
            default => throw new \InvalidArgumentException("Text::falte: unbekannte Variante „{$variante}“"),
        };
    }

    /** Windows-1252-Zeichen im Bereich 0x80–0x9F (die übrigen Bytes 0x80–0xFF sind gleich Latin-1). */
    private const CP1252 = [
        0x20AC => 0x80, 0x201A => 0x82, 0x0192 => 0x83, 0x201E => 0x84, 0x2026 => 0x85, 0x2020 => 0x86, 0x2021 => 0x87,
        0x02C6 => 0x88, 0x2030 => 0x89, 0x0160 => 0x8A, 0x2039 => 0x8B, 0x0152 => 0x8C, 0x017D => 0x8E, 0x2018 => 0x91,
        0x2019 => 0x92, 0x201C => 0x93, 0x201D => 0x94, 0x2022 => 0x95, 0x2013 => 0x96, 0x2014 => 0x97, 0x02DC => 0x98,
        0x2122 => 0x99, 0x0161 => 0x9A, 0x203A => 0x9B, 0x0153 => 0x9C, 0x017E => 0x9E, 0x0178 => 0x9F,
    ];

    /**
     * Repariert doppelt kodiertes UTF-8 („KÃœMMELKÃ„SE“ → „KÜMMELKÄSE“): UTF-8-Bytes, die einmal als Windows-1252
     * gelesen und wieder als UTF-8 gespeichert wurden. So liefert Necta alte Artikel von Broscheit und Hanos
     * (Befund 22.12.2026). Zurückgedreht wird nur, wenn der Text typische Muster enthält, jedes Zeichen in ein Byte
     * passt und das Ergebnis gültiges UTF-8 ist — echter Text wie „SÃO PAULO“ bleibt so stehen. Höchstens zwei Runden
     * (zweifach kaputt), danach nicht weiter.
     */
    public static function mojibakeReparieren(string $s): string
    {
        for ($runde = 0; $runde < 2; $runde++) {
            if (! preg_match('/[ÂÃ][\x{80}-\x{BF}\x{152}\x{153}\x{160}\x{161}\x{178}\x{17D}\x{17E}\x{192}\x{2C6}\x{2DC}\x{2013}-\x{203A}\x{20AC}\x{2122}]/u', $s)) {
                return $s;
            }
            $bytes = '';
            foreach (mb_str_split($s) as $z) {
                $cp = mb_ord($z, 'UTF-8');
                if ($cp < 0x100) {
                    $bytes .= chr($cp);
                } elseif (isset(self::CP1252[$cp])) {
                    $bytes .= chr(self::CP1252[$cp]);
                } else {
                    return $s;   // Zeichen außerhalb Windows-1252: kein Mojibake dieser Art
                }
            }
            if ($bytes === $s || ! mb_check_encoding($bytes, 'UTF-8')) {
                return $s;
            }
            $s = $bytes;
        }

        return $s;
    }
}
