<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Exceptions\GeerbtNurLesenException;
use Platform\FoodAlchemist\Exceptions\NichtGefundenException;
use Platform\FoodAlchemist\Services\Produktion\HaltbarmachungService;

/**
 * Stufe 4 · Haltbarmachung an ein Basisrezept hängen, ändern oder entfernen. Die Rezeptur wird nicht kopiert.
 * Haltbarkeit höchstens die des Verfahrens (Regel 2); dry_run prüft nur.
 */
class RecipeHaltbarmachungenPutTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.recipe_haltbarmachungen.PUT';
    }

    public function getDescription(): string
    {
        return 'Hängt eine Haltbarmachung (Verfahren aus haltbarmachung_verfahren.GET) an ein Basisrezept oder ändert sie '
            . '(eindeutig je Rezept und Verfahren). haltbarkeit_tage leer = Grenze des Verfahrens; länger wird abgelehnt, kürzer ist erlaubt. '
            . 'schritte = Arbeit NACH der Herstellung (Portionieren, Vakuumieren, Nachgaren, Abkühlen, Etikettieren), ersetzt die ganze Liste; ohne schritte übernimmt eine NEU angehängte Variante die Vorlage-Schritte des Verfahrens; '
            . 'je Schritt text*, zeit_art einmal | je_durchgang | passiv, zeit_min, zeit_je_kg_min, rolle_id, geraet. Mit Schritten rechnet der Planer die Zusatzzeit '
            . 'aus ihnen (passiv belastet den Posten nicht), sonst gilt zusatz_min_je_ansatz. is_standard=true: so wird das Rezept normalerweise haltbar gemacht; '
            . 'der Planer geht dann davon aus statt von frisch. '
            . 'entfernen=true mit variante_id löscht sie. dry_run=true prüft nur. Keine Haltbarkeit vorschlagen, die nicht aus dem Verfahren stammt.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'recipe_id' => ['type' => 'integer'],
            'verfahren_id' => ['type' => 'integer'],
            'haltbarkeit_tage' => ['type' => 'integer'],
            'zusatz_min_je_ansatz' => ['type' => 'integer'],
            'verpackung_eur_je_ansatz' => ['type' => 'number'],
            'garverlust_pct' => ['type' => 'number', 'description' => 'zusätzlicher Garverlust in Prozent'],
            'ph_wert' => ['type' => 'number'],
            'ph_gemessen_am' => ['type' => 'string', 'description' => 'YYYY-MM-DD'],
            'ph_gemessen_von' => ['type' => 'string'],
            'is_standard' => ['type' => 'boolean', 'description' => 'höchstens eine je Rezept'],
            'note' => ['type' => 'string'],
            'schritte' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'text' => ['type' => 'string'],
                'zeit_art' => ['type' => 'string', 'enum' => ['einmal', 'je_durchgang', 'passiv']],
                'zeit_min' => ['type' => 'number'],
                'zeit_je_kg_min' => ['type' => 'number'],
                'rolle_id' => ['type' => 'integer'],
                'geraet' => ['type' => 'string'],
            ], 'required' => ['text']], 'description' => 'Ersetzt alle Schritte dieser Haltbarmachung'],
            'entfernen' => ['type' => 'boolean'],
            'variante_id' => ['type' => 'integer', 'description' => 'Nur mit entfernen'],
            'dry_run' => ['type' => 'boolean'],
        ], 'required' => ['recipe_id']];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $svc = app(HaltbarmachungService::class);
        $recipeId = (int) ($arguments['recipe_id'] ?? 0);

        try {
            if (($arguments['entfernen'] ?? false) === true) {
                if (! isset($arguments['variante_id'])) {
                    return ToolResult::error('Zum Entfernen variante_id angeben.', 'VALIDATION');
                }
                if (($arguments['dry_run'] ?? false) !== true) {
                    $svc->varianteEntfernen($team, (int) $arguments['variante_id']);
                }

                return ToolResult::success(['entfernt' => (int) $arguments['variante_id'], 'dry_run' => (bool) ($arguments['dry_run'] ?? false),
                    'haltbarmachungen' => $svc->variantenFuerRezept($team, $recipeId)]);
            }
            if (! isset($arguments['verfahren_id'])) {
                return ToolResult::error('verfahren_id fehlt (siehe haltbarmachung_verfahren.GET).', 'VALIDATION');
            }
            $daten = array_diff_key($arguments, array_flip(['recipe_id', 'dry_run', 'entfernen', 'variante_id', 'schritte']));
            $daten['vorlage'] = ! is_array($arguments['schritte'] ?? null);   // eigene Schritte gehen vor
            $dry = (bool) ($arguments['dry_run'] ?? false);
            $v = $svc->varianteSpeichern($team, $recipeId, $daten, $dry, 'mcp');
            if (is_array($arguments['schritte'] ?? null)) {
                $v = $v['id'] !== null
                    ? $svc->schritteSetzen($team, (int) $v['id'], $arguments['schritte'], $dry)
                    : $this->schritteVorschau($svc, $v, $arguments['schritte']);
            }
        } catch (NichtGefundenException $e) {
            return ToolResult::error($e->getMessage(), 'NOT_FOUND');
        } catch (GeerbtNurLesenException $e) {
            return ToolResult::error('Nur das Besitzer-Team des Rezepts ändert seine Haltbarmachungen.', 'ACCESS_DENIED');
        } catch (\InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION');
        }

        return ToolResult::success(['haltbarmachung' => $v]);
    }

    public function getMetadata(): array
    {
        return ['category' => 'command', 'read_only' => false, 'idempotent' => true,
            'risk_level' => 'low', 'requires_auth' => true, 'requires_team' => true,
            'cost_class' => 'local_db', 'tags' => ['foodalchemist', 'haltbarmachung', 'rezept', 'vorlauf'],
            'related_tools' => ['foodalchemist.recipe_haltbarmachungen.GET', 'foodalchemist.production_plan.SUGGEST']];
    }

    /** Probelauf an einer noch nicht gespeicherten Variante: eigene Schritte prüfen und so zeigen, wie sie angelegt würden. */
    private function schritteVorschau(HaltbarmachungService $svc, array $v, array $rows): array
    {
        $zeilen = $svc->schrittZeilen($rows);
        $aktiv = array_filter($zeilen, fn ($r) => $r['zeit_art'] !== 'passiv');
        $v['schritte'] = array_map(fn ($r, $i) => ['nr' => $i + 1] + $r, $zeilen, array_keys($zeilen));
        $v['zeit'] = [
            'einmal_min' => (float) array_sum(array_map(fn ($r) => $r['zeit_art'] === 'einmal' ? (float) $r['zeit_min'] : 0.0, $aktiv)),
            'je_ansatz_min' => (float) array_sum(array_map(fn ($r) => $r['zeit_art'] === 'je_durchgang' ? (float) $r['zeit_min'] : 0.0, $aktiv)),
            'je_kg_min' => (float) array_sum(array_map(fn ($r) => (float) $r['zeit_je_kg_min'], $aktiv)),
            'quelle' => 'schritte',
        ];

        return $v;
    }
}
