<?php

namespace Platform\FoodAlchemist\Services\Preis;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistPriceChangeAudit;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;

/**
 * Lesende Vorschau und Historie zum VK-Vorschlag auf Vollkosten (20.12.2026): was würde sich an den Auto-Preisen ändern
 * (vor dem Umschalten zur Freigabe), und welche Preise haben sich wann geändert (Preisänderungs-Protokoll).
 */
class VollkostenVorschauService
{
    public function __construct(private CatalogPricingService $pricing) {}

    /**
     * @param  list<int>  $recipeIds  leer = alle Gerichte des Teams
     * @return array<string,mixed>
     */
    public function vorschau(Team $team, array $recipeIds = [], int $offset = 0, int $limit = 300, int $top = 20): array
    {
        $q = FoodAlchemistRecipeDarreichung::query()->where('team_id', $team->id)
            ->whereHas('recipe', fn ($r) => $r->where('is_sales_recipe', true)->when($recipeIds !== [], fn ($w) => $w->whereIn('id', $recipeIds)))
            ->with(['recipe', 'markupClass'])
            ->orderBy('id');
        $gesamt = (clone $q)->count();
        $zeilen = [];
        $z = ['geprueft' => 0, 'fix' => 0, 'ohne_preis' => 0, 'rueckfall' => 0, 'geaendert' => 0, 'hoeher' => 0, 'niedriger' => 0, 'gleich' => 0];
        $rueckfallGruende = [];
        foreach ($q->skip(max(0, $offset))->take(max(1, min(1000, $limit)))->get() as $d) {
            $z['geprueft']++;
            $p = $this->pricing->catalogPrice($team, $d, null, null, 'vollkosten');
            if ($p['price_mode'] === 'fixed') {
                $z['fix']++;

                continue;
            }
            if (! ($p['vollkosten']['moeglich'] ?? false)) {
                $z['rueckfall']++;
                $g = (string) ($p['vollkosten']['grund'] ?? 'EK fehlt');
                $g = str_contains($g, 'Zeiten fehlen') ? 'Zeiten fehlen' : $g;
                $rueckfallGruende[$g] = ($rueckfallGruende[$g] ?? 0) + 1;
            }
            $alt = $d->sales_net !== null ? (float) $d->sales_net : null;
            $neu = $p['calculated_sales_net'];
            if ($neu === null) {
                $z['ohne_preis']++;

                continue;
            }
            $diff = $alt !== null ? round($neu - $alt, 2) : null;
            $z[$diff === null || abs($diff) >= 0.005 ? 'geaendert' : 'gleich']++;
            if ($diff !== null && $diff > 0.004) {
                $z['hoeher']++;
            } elseif ($diff !== null && $diff < -0.004) {
                $z['niedriger']++;
            }
            $zeilen[] = [
                'recipe_id' => (int) $d->recipe_id, 'gericht' => (string) $d->recipe?->name, 'darreichung_id' => (int) $d->id,
                'form' => $d->bezeichnung(), 'standard' => (bool) $d->is_standard, 'klasse' => $this->klassenCode($p['class_id'] ?? null), 'klasse_quelle' => $p['class_source'] ?? null,
                'alt' => $alt, 'neu' => $neu, 'differenz' => $diff, 'differenz_pct' => $alt ? round($diff / $alt * 100, 1) : null,
                'vor_rundung' => $p['calculated_sales_net_unrounded'],
                'weg' => ($p['vollkosten']['moeglich'] ?? false) ? 'vollkosten' : 'rueckfall_basissatz',
                'formel' => ($p['vollkosten']['moeglich'] ?? false) ? VollkostenFormel::text($p['vollkosten'], $neu) : 'Rückfall Basissatz, '.($p['vollkosten']['grund'] ?? 'Vollkosten nicht berechenbar'),
            ];
        }
        usort($zeilen, fn ($a, $b) => abs($b['differenz'] ?? 0) <=> abs($a['differenz'] ?? 0));
        $naechster = $offset + $z['geprueft'];

        return [
            'methode_aktuell' => app(\Platform\FoodAlchemist\Services\TeamSettingsService::class)->vkMethode($team),
            'darreichungen_gesamt' => $gesamt,
            'bereich' => ['offset' => $offset, 'bis' => $naechster, 'next_offset' => $naechster < $gesamt ? $naechster : null],
            'zaehler' => $z,
            'rueckfall_gruende' => $rueckfallGruende,
            'top' => array_slice($zeilen, 0, max(1, $top)),
            'alle' => $recipeIds !== [] ? $zeilen : null,
            'hinweis' => 'Nur lesend. Umschalten: team_settings.PUT vk_methode=vollkosten (rechnet alle Auto-Preise neu). Fixe Preise bleiben.',
        ];
    }

    /**
     * Preisänderungs-Protokoll der Darreichungen (je Neuberechnung mit Änderung eine Zeile), neueste zuerst.
     *
     * @return array<string,mixed>
     */
    public function aenderungen(Team $team, ?string $seit, ?string $bis, ?int $recipeId, int $limit = 200, bool $nurWirksam = true): array
    {
        $q = FoodAlchemistPriceChangeAudit::query()->where('team_id', $team->id)->where('entity_type', 'presentation')
            // Standard nur wirksame Änderungen: bei festem Preis ändert sich oft nur der Rechenwert, der VK bleibt (Testbericht 20.12.2026).
            ->when($nurWirksam, fn ($w) => $w->where(fn ($x) => $x->whereColumn('old_effective_net', '!=', 'new_effective_net')
                ->orWhere(fn ($y) => $y->whereNull('old_effective_net')->whereNotNull('new_effective_net'))
                ->orWhere(fn ($y) => $y->whereNotNull('old_effective_net')->whereNull('new_effective_net'))))
            ->when($seit, fn ($w) => $w->where('created_at', '>=', $seit))
            ->when($bis, fn ($w) => $w->where('created_at', '<=', $bis))
            ->orderByDesc('id');
        if ($recipeId !== null) {
            $q->whereIn('entity_id', FoodAlchemistRecipeDarreichung::where('recipe_id', $recipeId)->pluck('id'));
        }
        $gesamt = (clone $q)->count();
        $rows = $q->take(max(1, min(2000, $limit)))->get();
        $dars = FoodAlchemistRecipeDarreichung::withTrashed()->with('recipe:id,name')->whereIn('id', $rows->pluck('entity_id'))->get()->keyBy('id');

        return [
            'anzahl' => $gesamt,
            'zeilen' => $rows->map(function ($a) use ($dars) {
                $d = $dars->get((int) $a->entity_id);

                return [
                    'zeit' => $a->created_at?->format('Y-m-d H:i'), 'recipe_id' => $d?->recipe_id, 'gericht' => $d?->recipe?->name,
                    'darreichung_id' => (int) $a->entity_id, 'form' => $d?->bezeichnung(),
                    'alt' => $a->old_effective_net !== null ? (float) $a->old_effective_net : null,
                    'neu' => $a->new_effective_net !== null ? (float) $a->new_effective_net : null,
                    'rechenwert_alt' => $a->old_calculated_net !== null ? (float) $a->old_calculated_net : null,
                    'rechenwert_neu' => $a->new_calculated_net !== null ? (float) $a->new_calculated_net : null,
                    'preis_modus' => $a->price_mode, 'quelle' => $a->source,
                ];
            })->all(),
        ];
    }

    /** @var array<int, ?string> */
    private array $klassenCodes = [];

    /** Code der wirksamen Preisklasse (eigene oder Team-Standard), je Lauf gemerkt. */
    private function klassenCode(?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return $this->klassenCodes[$id] ??= \Platform\FoodAlchemist\Models\FoodAlchemistMarkupClass::withTrashed()->whereKey($id)->value('code');
    }
}
