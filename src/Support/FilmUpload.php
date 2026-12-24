<?php

namespace Platform\FoodAlchemist\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

/**
 * Prüfung für den Film-Loop der Titelseite, gleich für Oberfläche und MCP. Nur Formate, die jeder Browser abspielt
 * (MP4/WebM); geprüft werden Inhalt UND Endung, weil die Datei unter ihrer Endung ausgeliefert wird.
 * Größe wie bei Bildern (BildUpload): knapp unter der Livewire-Vorabgrenze, damit die deutsche Meldung greift.
 */
final class FilmUpload
{
    public const MAX_KB = BildUpload::MAX_KB;

    public const REGEL = 'required|file|mimetypes:video/mp4,video/webm|extensions:mp4,webm|max:' . self::MAX_KB;

    /** @return array<string, string> */
    public static function meldungen(string $feld): array
    {
        $mb = DateiUpload::mb(self::MAX_KB);
        $typ = 'Bitte einen Film als MP4 oder WebM wählen.';

        return [
            "{$feld}.required" => 'Bitte zuerst einen Film wählen.',
            "{$feld}.file" => $typ,
            "{$feld}.mimetypes" => $typ,
            "{$feld}.extensions" => $typ,
            "{$feld}.max" => "Der Film darf höchstens {$mb} MB groß sein.",
            "{$feld}.uploaded" => "Der Film konnte nicht hochgeladen werden. Bitte erneut versuchen (höchstens {$mb} MB).",
        ];
    }

    public static function pruefen(Component $komponente, string $feld): void
    {
        $komponente->validate([$feld => self::REGEL], self::meldungen($feld));
    }

    /** Erste Meldung oder null, wenn der Film durchgeht (MCP). */
    public static function fehler(UploadedFile $datei): ?string
    {
        $pruefung = Validator::make(['datei' => $datei], ['datei' => self::REGEL], self::meldungen('datei'));

        return $pruefung->fails() ? (string) $pruefung->errors()->first('datei') : null;
    }
}
