<?php

namespace Platform\FoodAlchemist\Support;

/** Lange Beschreibungstexte lesbar setzen (chapter_loop text_einleitung, Dominique 24.12.2026). Der Wortlaut bleibt unverändert. */
final class PraesentationsText
{
    /** Kürzere Texte sind Hinweise („Serviert auf dem Teller.“) und bleiben, wie sie sind. */
    private const AB_ZEICHEN = 240;

    /** Erster Satz als Einleitung, der Rest als Fließtext; null, wenn sich der Text nicht sinnvoll teilen lässt. @return array{satz:string, rest:string}|null */
    public static function einleitung(?string $text): ?array
    {
        $text = trim((string) $text);
        // Satzende = mindestens drei Zeichen Wort davor (nicht „z. B.“) und danach ein neuer Satz; ein kurzer Gruß („Buon Giorno!“) nimmt den nächsten mit
        if (mb_strlen($text) < self::AB_ZEICHEN || ! preg_match('/^(.{40,320}?[\p{L}\d]{3}[.!?][“”"]?)\s+(?=[\p{Lu}„])(.+)$/us', $text, $m)) {
            return null;
        }

        return ['satz' => $m[1], 'rest' => $m[2]];
    }
}
