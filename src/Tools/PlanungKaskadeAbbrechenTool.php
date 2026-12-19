<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Services\Kaskade\PlanningCascadeService;

/**
 * Schließt einen Planungs-Kaskaden-Lauf per MCP (19.12.2026: Testläufe 466–470 hingen nach dem Löschen ihrer Rezepte an offenen
 * KI-Fragen und am Freigabe-Tor; schließen ging nur in der Leitstelle). Rechnet nichts selbst: {@see PlanningCascadeService::schliesseLauf()}.
 */
class PlanungKaskadeAbbrechenTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.planung_kaskade.ABBRECHEN';
    }

    public function getDescription(): string
    {
        return 'Bricht einen Planungs-Kaskaden-Lauf ab und schließt ihn: Lauf läuft noch (`running`) oder steht am Freigabe-Tor (`review`). '
            . 'Offene und geplante Schritte werden beendet, offene KI-Aufträge des Laufs verworfen (sie tauchen in ki_auftraege.GET und '
            . 'planung_kaskade.WEITER nicht mehr auf), es werden keine Folgestufen mehr gestartet. Schon angelegte Entwürfe bleiben '
            . 'unberührt und werden in `entwuerfe` genannt; löschen nur ausdrücklich (recipes.DELETE). Ein abgeschlossener Lauf bleibt, wie er ist. '
            . 'Standard dry_run: zeigt erst, was geschlossen würde.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'run_id' => ['type' => 'integer', 'description' => 'ID des Kaskaden-Laufs.'],
                'dry_run' => ['type' => 'boolean', 'description' => 'Standard true: nur zeigen. false = wirklich abbrechen.'],
            ],
            'required' => ['run_id'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $runId = (int) ($arguments['run_id'] ?? 0);
        $cascade = app(PlanningCascadeService::class);
        $status = $cascade->laufStatus($team, $runId);
        if ($status === null) {
            return ToolResult::error('Kaskaden-Lauf nicht gefunden oder nicht team-sichtbar.', 'NOT_FOUND');
        }
        $laufStatus = (string) ($status['lauf']['status'] ?? '');
        if (! in_array($laufStatus, ['running', 'review'], true)) {
            return ToolResult::error("Lauf {$runId} ist schon abgeschlossen (Status {$laufStatus}).", 'NICHT_OFFEN');
        }
        $schritte = (array) ($status['schritte'] ?? []);
        $offen = array_values(array_filter($schritte, static fn ($s) => in_array($s['status'] ?? '', ['geplant', 'queued', 'running'], true)));

        if (($arguments['dry_run'] ?? true) !== false) {
            return ToolResult::success([
                'run_id' => $runId, 'dry_run' => true, 'lauf_status' => $laufStatus,
                'schritte_zu_beenden' => count($offen),
                'ki_auftraege_offen' => (int) ($status['ki_auftraege_offen']['anzahl'] ?? 0),
                'naechster_schritt' => "Zum Abbrechen: planung_kaskade.ABBRECHEN(run_id={$runId}, dry_run=false).",
            ]);
        }

        $bilanz = $cascade->schliesseLauf($team, $runId, true);
        if ($bilanz === null) {
            return ToolResult::error("Lauf {$runId} gehört einem anderen Team oder ist nicht mehr offen.", 'NICHT_OFFEN');
        }

        return ToolResult::success(['run_id' => $runId, 'abgebrochen' => true, 'lauf_status' => 'failed'] + $bilanz + [
            'hinweis' => $bilanz['entwuerfe'] === [] ? 'Lauf geschlossen.' : 'Lauf geschlossen. Die genannten Entwürfe bestehen weiter; löschen nur ausdrücklich.',
        ]);
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'mutation',
            'tags' => ['foodalchemist', 'planung', 'kaskade', 'leitstelle', 'abbrechen', 'schliessen', 'lauf', 'ki', 'auftrag', 'mcp'],
            'read_only' => false,
            'idempotent' => true,
            'risk_level' => 'write',
            'requires_auth' => true,
            'requires_team' => true,
            'cost_class' => 'local_db',
            'related_tools' => ['foodalchemist.planung_kaskade.WEITER', 'foodalchemist.planung_kaskade.GET', 'foodalchemist.ki_auftraege.GET'],
            'examples' => ['Brich Kaskaden-Lauf 466 ab', 'Schließe die hängenden Testläufe', 'Lauf 470 steht am Tor, Rezepte sind gelöscht: schließen'],
        ];
    }
}
