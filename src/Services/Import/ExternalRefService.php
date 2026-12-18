<?php

namespace Platform\FoodAlchemist\Services\Import;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;

/**
 * Übergabe A1.2 (18.12.2026): idempotente Anlage über einen Fremdschlüssel (`external_ref`, z. B. `necta:9183493`).
 *
 * Gilt je Team und Objektart (recipe = Basisrezept und Gericht, concept = Konzept und Paket). Ein Schlüssel, dessen Objekt
 * gelöscht ist, zählt nicht mehr und wird beim nächsten Treffer aufgeräumt.
 */
class ExternalRefService
{
    public const TABELLE = 'foodalchemist_external_refs';

    public const OBJEKTE = ['recipe', 'concept'];

    public const MAX_LAENGE = 191;

    /** Bereinigt den Schlüssel; null = keiner angegeben. */
    public static function normalisiere(mixed $ref): ?string
    {
        if (! is_scalar($ref)) {
            return null;
        }
        $ref = trim((string) $ref);
        if ($ref === '') {
            return null;
        }
        if (mb_strlen($ref) > self::MAX_LAENGE) {
            throw new \InvalidArgumentException('external_ref ist länger als '.self::MAX_LAENGE.' Zeichen.');
        }

        return $ref;
    }

    /** Id des bestehenden, nicht gelöschten Objekts des Teams zu diesem Schlüssel — sonst null. */
    public function finde(Team $team, string $objekt, string $ref): ?int
    {
        $this->pruefeObjekt($objekt);
        $zeile = DB::table(self::TABELLE)->where('team_id', $team->id)->where('objekt', $objekt)->where('external_ref', $ref)->first();
        if ($zeile === null) {
            return null;
        }
        if ($this->existiert($team, $objekt, (int) $zeile->objekt_id)) {
            return (int) $zeile->objekt_id;
        }
        DB::table(self::TABELLE)->where('id', $zeile->id)->delete();   // Objekt gelöscht → Schlüssel frei

        return null;
    }

    /**
     * Merkt den Schlüssel für ein frisch angelegtes Objekt. Gibt die Id des Objekts zurück, das den Schlüssel hält:
     * die eigene, oder bei einem parallelen Lauf die des zuerst angelegten.
     */
    public function merke(Team $team, string $objekt, string $ref, int $objektId): int
    {
        $this->pruefeObjekt($objekt);
        try {
            DB::table(self::TABELLE)->insert([
                'team_id' => $team->id, 'objekt' => $objekt, 'external_ref' => $ref, 'objekt_id' => $objektId,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $objektId;
        } catch (QueryException $e) {
            $vorhanden = $this->finde($team, $objekt, $ref);
            if ($vorhanden === null) {
                throw $e;
            }

            return $vorhanden;
        }
    }

    /** Schlüssel eines Objekts (für Antworten). */
    public function schluesselVon(Team $team, string $objekt, int $objektId): ?string
    {
        $ref = DB::table(self::TABELLE)->where('team_id', $team->id)->where('objekt', $objekt)->where('objekt_id', $objektId)->value('external_ref');

        return $ref !== null ? (string) $ref : null;
    }

    private function existiert(Team $team, string $objekt, int $id): bool
    {
        $model = $objekt === 'recipe' ? FoodAlchemistRecipe::class : FoodAlchemistConcept::class;

        return $model::query()->where('team_id', $team->id)->whereKey($id)->exists();
    }

    private function pruefeObjekt(string $objekt): void
    {
        if (! in_array($objekt, self::OBJEKTE, true)) {
            throw new \InvalidArgumentException("Unbekannte Objektart für external_ref: {$objekt}");
        }
    }
}
