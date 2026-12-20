<?php

namespace Platform\FoodAlchemist\Services\Preis;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung;
use Platform\FoodAlchemist\Services\TeamSettingsService;

/**
 * Übersicht „Preise gegen Vollkosten“ (Dominique 20.12.2026): je Darreichung VK, Vollkosten, Gewinn € und %, Ampel und Abstand zum
 * Ziel — v. a. für Festpreise („Welche Festpreise liegen unter Ziel oder im Verlust?“). Liest die bei der Preis-Neuberechnung
 * gespeicherten Vollkosten (vollkosten_portion), rechnet nichts neu und schreibt nichts. Festpreise bleiben fest.
 */
class GewinnListeService
{
    public function __construct(private TeamSettingsService $settings) {}

    /**
     * @param  string  $preisModus  fixed|auto|alle
     * @param  string|null  $ampel  rot|gelb|gruen|offen
     * @param  list<int>  $recipeIds
     * @return array<string,mixed>
     */
    public function liste(Team $team, string $preisModus = 'alle', ?string $ampel = null, array $recipeIds = [], int $offset = 0, int $limit = 100): array
    {
        $ziel = $this->settings->zielDbPct($team);
        $rot = $this->settings->dbRotUnterPct($team);
        $rows = FoodAlchemistRecipeDarreichung::query()->where('team_id', $team->id)
            ->whereHas('recipe', fn ($r) => $r->where('is_sales_recipe', true)->when($recipeIds !== [], fn ($w) => $w->whereIn('id', $recipeIds)))
            ->with(['recipe:id,name', 'servingForm'])
            ->get();

        $zaehler = [];
        foreach (['fixed', 'auto'] as $m) {
            $zaehler[$m] = ['gruen' => 0, 'gelb' => 0, 'rot' => 0, 'offen' => 0, 'ohne_vk' => 0];
        }
        $zeilen = [];
        $stand = null;
        foreach ($rows as $d) {
            $modus = in_array($d->price_mode, ['fixed', 'manuell'], true) ? 'fixed' : 'auto';
            $vk = $d->sales_net !== null ? (float) $d->sales_net : null;
            $g = GewinnVollkosten::ausGespeichert($vk, $d->vollkosten_portion, $d->vollkosten_grund, $ziel, $rot);
            $klasse = $vk === null ? 'ohne_vk' : ($g['moeglich'] ? $g['ampel'] : 'offen');
            $zaehler[$modus][$klasse]++;
            $stand = $d->price_calculated_at !== null && ($stand === null || $d->price_calculated_at->gt($stand)) ? $d->price_calculated_at : $stand;
            if (($preisModus !== 'alle' && $preisModus !== $modus) || ($ampel !== null && $ampel !== $klasse)) {
                continue;
            }
            $zeilen[] = [
                'recipe_id' => (int) $d->recipe_id, 'gericht' => (string) $d->recipe?->name, 'darreichung_id' => (int) $d->id,
                'form' => $d->bezeichnung(), 'standard' => (bool) $d->is_standard, 'preis_modus' => $modus,
                'vk' => $vk, 'vollkosten' => $g['vollkosten'] ?? ($d->vollkosten_portion !== null ? round((float) $d->vollkosten_portion, 2) : null),
                'gewinn_eur' => $g['gewinn_eur'], 'gewinn_pct' => $g['gewinn_pct'], 'ampel' => $klasse,
                'abstand_ziel_eur' => $g['abstand_ziel_eur'], 'vk_fuer_ziel' => $g['vk_fuer_ziel'],
                'grund' => $g['moeglich'] ? null : $g['grund'],
            ];
        }
        // Schwächste zuerst; ohne Gewinn (offen, ohne VK) ans Ende
        usort($zeilen, fn ($a, $b) => [$a['gewinn_pct'] === null ? 1 : 0, $a['gewinn_pct'] ?? 0, $a['gericht']] <=> [$b['gewinn_pct'] === null ? 1 : 0, $b['gewinn_pct'] ?? 0, $b['gericht']]);
        $treffer = count($zeilen);
        $limit = max(1, min(2000, $limit));
        $offset = max(0, $offset);
        $mitVollkosten = fn (array $z) => $z['gruen'] + $z['gelb'] + $z['rot'];

        return [
            'vk_methode' => $this->settings->vkMethode($team),
            'ziel_db_pct' => $ziel,   // „Ziel-Gewinn“ (Keys wie team_settings.PUT)
            'min_margin_pct' => $rot,   // „Gewinn rot unter“
            'stand' => $stand?->toDateTimeString(),
            'zaehler' => $zaehler + ['mit_vollkosten' => ['fixed' => $mitVollkosten($zaehler['fixed']), 'auto' => $mitVollkosten($zaehler['auto'])]],
            'treffer' => $treffer,
            'bereich' => ['offset' => $offset, 'limit' => $limit, 'next_offset' => $offset + $limit < $treffer ? $offset + $limit : null],
            'zeilen' => array_slice($zeilen, $offset, $limit),
            'hinweis' => 'Nur lesend, ändert keine Preise. Gewinn = VK netto − Vollkosten (Stand der letzten Preis-Neuberechnung). '
                .'Abstand zum Ziel in €: negativ = so viel fehlt am VK netto bis zum Ziel-Gewinn (vk_fuer_ziel). '
                .'offen = keine Vollkosten (Grund in der Zeile), ohne_vk = kein Verkaufspreis.',
        ];
    }
}
