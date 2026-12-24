<?php

namespace Platform\FoodAlchemist\Support;

use Platform\FoodAlchemist\Models\FoodAlchemistConcept;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbook;
use Platform\FoodAlchemist\Models\Scopes\OhneFassungenScope;

/**
 * Bilder der Foodbook-Präsentation als Identifier: das Band je Kapitel und die Bilder je Konzept (Titelbild + Galerie).
 * Band: Kapitelbild + Kapitel-Galerie haben VORRANG, ohne sie das erste Konzept mit Bild. Hat nur EIN Konzept Bilder und
 * füllt es schon das Band, bleibt es dort und wird am Konzept nicht wiederholt.
 */
final class FoodbookBilder
{
    private const MAX = 6;

    /** @var array<int, list<array{context_file_id:?int, path:?string}>> */
    private array $band = [];

    /** @var array<int, bool> Kapitel, deren Band von einem Konzept stammt */
    private array $vomKonzept = [];

    /** @var array<int, list<array{context_file_id:?int, path:?string}>> */
    private array $jeKonzept = [];

    /** @param  list<array<string,mixed>>  $kapitelDaten  `kapitel` aus dokumentDaten (Blöcke und Editionen mit concept_id) */
    public static function fuer(FoodAlchemistFoodbook $fb, array $kapitelDaten): self
    {
        $b = new self();
        foreach ($fb->chapters as $c) {
            $liste = self::liste($c);
            if ($liste === []) {
                foreach ($c->blocks as $block) {
                    if ($block->type === 'concept_ref' && $block->concept !== null && ($liste = self::liste($block->concept)) !== []) {
                        $b->vomKonzept[(int) $c->id] = true;
                        break;
                    }
                }
            }
            $b->band[(int) $c->id] = array_slice($liste, 0, self::MAX);
        }

        $ids = collect($kapitelDaten)
            ->flatMap(fn ($k) => [...array_column($k['bloecke'] ?? [], 'concept_id'), ...array_column($k['editionen'] ?? [], 'concept_id')])
            ->filter()->unique()->values()->all();
        if ($ids !== []) {
            // Ids stammen aus team-geprüften Dokumentdaten; Fassungen werden wie am Block aufgelöst.
            $konzepte = FoodAlchemistConcept::query()->withoutGlobalScope(OhneFassungenScope::class)->ohneTeamSicht('verweis')
                ->whereIn('id', $ids)->with('images')->get();
            foreach ($konzepte as $k) {
                if (($liste = self::liste($k)) !== []) {
                    $b->jeKonzept[(int) $k->id] = array_slice($liste, 0, self::MAX);
                }
            }
        }

        return $b;
    }

    /** @return array{image:?array, images:list<array>, images_vom_konzept:bool} */
    public function band(int $kapitelId): array
    {
        $liste = $this->band[$kapitelId] ?? [];

        return ['image' => $liste[0] ?? null, 'images' => $liste, 'images_vom_konzept' => isset($this->vomKonzept[$kapitelId])];
    }

    /** Bilder an die Konzept-Blöcke; die interne `concept_id` fällt weg (Allowlist des Kundenlinks). */
    public function anBloecke(int $kapitelId, array $blocks): array
    {
        $mitBild = count(array_filter($blocks, fn ($b) => isset($this->jeKonzept[(int) ($b['concept_id'] ?? 0)])));
        $schonImBand = isset($this->vomKonzept[$kapitelId]) && $mitBild < 2;

        return array_map(function (array $b) use ($schonImBand) {
            $bilder = $this->jeKonzept[(int) ($b['concept_id'] ?? 0)] ?? [];
            unset($b['concept_id']);

            return $b + ($bilder !== [] && ! $schonImBand ? ['images' => $bilder] : []);
        }, $blocks);
    }

    /** Titelbild + Galerie eines Kapitels oder Konzepts. */
    private static function liste(object $objekt): array
    {
        $liste = [];
        if ($objekt->image_context_file_id || $objekt->image_path) {
            $liste[] = ['context_file_id' => $objekt->image_context_file_id, 'path' => $objekt->image_path];
        }
        foreach ($objekt->images ?? [] as $bild) {
            if ($bild->context_file_id || $bild->path) {
                $liste[] = ['context_file_id' => $bild->context_file_id, 'path' => $bild->path];
            }
        }

        return $liste;
    }
}
