<?php

namespace Platform\FoodAlchemist\Services\Plattform;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistConceptImage;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbook;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbookChapterImage;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbookKapitel;
use Platform\FoodAlchemist\Models\FoodAlchemistImageFocus;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;

/**
 * Bildausschnitt: der Punkt eines Bildes, der beim Zuschneiden sichtbar bleibt (Prozent von links/oben, 50/50 = Mitte).
 * Gespeichert je Bilddatei. Gesetzt wird er immer über das Objekt, dem das Bild gehört (Besitz-Prüfung).
 */
final class BildFokusService
{
    /** Bildstelle → [Modell, context_file_id-Spalte, Pfad-Spalte]. */
    public const ZIELE = [
        'foodbook_cover' => [FoodAlchemistFoodbook::class, 'cover_context_file_id', 'cover_image_path'],
        'kapitel_bild' => [FoodAlchemistFoodbookKapitel::class, 'image_context_file_id', 'image_path'],
        'kapitel_galerie' => [FoodAlchemistFoodbookChapterImage::class, 'context_file_id', 'path'],
        'konzept_bild' => [FoodAlchemistConcept::class, 'image_context_file_id', 'image_path'],
        'konzept_galerie' => [FoodAlchemistConceptImage::class, 'context_file_id', 'path'],
        'gericht_foto' => [FoodAlchemistRecipe::class, 'image_context_file_id', 'image_path'],
    ];

    /** @return array{x:int, y:int} */
    public function setze(Team $team, string $ziel, int $id, int $x, int $y): array
    {
        if (! isset(self::ZIELE[$ziel])) {
            throw new \RuntimeException('ziel muss ' . implode('|', array_keys(self::ZIELE)) . ' sein.');
        }
        if ($x < 0 || $x > 100 || $y < 0 || $y > 100) {
            throw new \RuntimeException('Der Bildausschnitt muss zwischen 0 und 100 Prozent liegen.');
        }
        [$klasse, $cfSpalte, $pfadSpalte] = self::ZIELE[$ziel];
        $objekt = $klasse::visibleToTeam($team)->findOrFail($id);
        if (! $objekt->isOwnedBy($team)) {
            throw new \RuntimeException('Dieses Bild gehört einem anderen Team und kann hier nicht geändert werden.');
        }
        $key = self::key($objekt->{$cfSpalte}, $objekt->{$pfadSpalte});
        if ($key === null) {
            throw new \RuntimeException('Hier ist noch kein Bild hinterlegt.');
        }
        $this->speichere($key, (int) $team->id, $x, $y);

        return ['x' => $x, 'y' => $y];
    }

    /** @return array{x:int, y:int}  ohne gespeicherten Punkt die Mitte */
    public function fuer(mixed $contextFileId, mixed $pfad): array
    {
        $key = self::key($contextFileId, $pfad);
        $f = $key !== null ? FoodAlchemistImageFocus::query()->ohneTeamSicht('verweis')->where('datei_key', $key)->first() : null;

        return ['x' => $f?->x ?? 50, 'y' => $f?->y ?? 50];
    }

    /** Kopierte Bilddatei übernimmt den Ausschnitt des Originals. */
    public function kopiere(mixed $vonCf, mixed $vonPfad, mixed $nachCf, mixed $nachPfad, Team $team): void
    {
        $f = $this->fuer($vonCf, $vonPfad);
        $key = self::key($nachCf, $nachPfad);
        if ($key !== null && $f !== ['x' => 50, 'y' => 50]) {
            $this->speichere($key, (int) $team->id, $f['x'], $f['y']);
        }
    }

    /**
     * Ergänzt in einem Snapshot-Teil jedes Bild ({context_file_id, path}) um `fokus`, wenn ein Ausschnitt gesetzt ist.
     * Der Ausschnitt friert damit wie das Bild im veröffentlichten Stand ein.
     */
    public function anreichern(array $daten): array
    {
        $keys = [];
        $this->sammle($daten, $keys);
        if ($keys === []) {
            return $daten;
        }
        $fokus = [];
        foreach (array_chunk(array_keys($keys), 500) as $teil) {
            foreach (FoodAlchemistImageFocus::query()->ohneTeamSicht('verweis')->whereIn('datei_key', $teil)->get() as $f) {
                $fokus[$f->datei_key] = ['x' => $f->x, 'y' => $f->y];
            }
        }

        return $fokus === [] ? $daten : $this->setzeEin($daten, $fokus);
    }

    private function speichere(string $key, int $teamId, int $x, int $y): void
    {
        FoodAlchemistImageFocus::query()->ohneTeamSicht('verweis')->updateOrCreate(['datei_key' => $key], ['team_id' => $teamId, 'x' => $x, 'y' => $y]);
    }

    private static function key(mixed $contextFileId, mixed $pfad): ?string
    {
        if ((int) $contextFileId > 0) {
            return 'cf' . (int) $contextFileId;
        }
        $pfad = is_string($pfad) ? trim($pfad) : '';

        return $pfad !== '' ? 'p' . md5($pfad) : null;
    }

    private static function bildKey(array $knoten): ?string
    {
        return array_key_exists('context_file_id', $knoten) && array_key_exists('path', $knoten)
            ? self::key($knoten['context_file_id'], $knoten['path']) : null;
    }

    private function sammle(array $knoten, array &$keys): void
    {
        if (($key = self::bildKey($knoten)) !== null) {
            $keys[$key] = true;
        }
        foreach ($knoten as $kind) {
            if (is_array($kind)) {
                $this->sammle($kind, $keys);
            }
        }
    }

    private function setzeEin(array $knoten, array $fokus): array
    {
        foreach ($knoten as $k => $kind) {
            if (is_array($kind)) {
                $knoten[$k] = $this->setzeEin($kind, $fokus);
            }
        }
        $key = self::bildKey($knoten);
        if ($key !== null && isset($fokus[$key])) {
            $knoten['fokus'] = $fokus[$key];
        }

        return $knoten;
    }
}
