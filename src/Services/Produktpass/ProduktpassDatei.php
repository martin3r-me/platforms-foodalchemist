<?php

namespace Platform\FoodAlchemist\Services\Produktpass;

use Illuminate\Support\Facades\Storage;
use Platform\Core\Models\ContextFile;
use Platform\FoodAlchemist\Models\FoodAlchemistProduktpass;

/** Zugriff auf die gespeicherte Datei — eigene Klasse, damit Leser und Service sich nicht gegenseitig brauchen (Spec 98 · 3.4). */
class ProduktpassDatei
{
    /**
     * Die gespeicherte Datei eines Passes: Inhalt und Kopfdaten.
     *
     * @return array{name:string,mime:string,bytes:string}
     */
    public function inhalt(FoodAlchemistProduktpass $pass): array
    {
        $datei = $pass->context_file_id ? ContextFile::find($pass->context_file_id) : null;
        if ($datei === null || ! Storage::disk($datei->disk)->exists($datei->path)) {
            throw new \RuntimeException('Die Datei des Produktpasses ist nicht mehr im Speicher.');
        }

        $bytes = (string) Storage::disk($datei->disk)->get($datei->path);
        $mime = strtolower((string) ($pass->mime ?: $datei->mime_type));
        if ($mime !== 'application/pdf') {
            // Der Core legt Fotos als WebP ab, am Pass steht noch der Typ des Uploads → der Inhalt entscheidet
            $echt = (string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
            $mime = in_array($echt, FoodAlchemistProduktpass::MIMES, true) ? $echt : $mime;
        }

        return ['name' => (string) ($pass->original_name ?: 'produktpass.pdf'), 'mime' => $mime, 'bytes' => $bytes];
    }
}
