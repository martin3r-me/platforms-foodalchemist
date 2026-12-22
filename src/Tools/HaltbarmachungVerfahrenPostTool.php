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
 * Stufe 4 · Verfahren anlegen, ändern oder sperren. Agenten legen höchstens Entwürfe an: freigeben kann nur ein Mensch
 * in den Einstellungen. Wer Grenzen an einem freigegebenen Verfahren ändert, setzt es zurück auf Entwurf.
 */
class HaltbarmachungVerfahrenPostTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.haltbarmachung_verfahren.POST';
    }

    public function getDescription(): string
    {
        return 'Legt ein Verfahren der Haltbarmachung an (immer als Entwurf) oder ändert es (mit id). sperren=true sperrt es. '
            . 'Freigeben geht hier nicht: nur ein Mensch mit Freigabe-Recht in den Einstellungen. Ändern von Grenzen (Haltbarkeit, Lagerart, '
            . 'Temperatur, pH) an einem freigegebenen Verfahren setzt es zurück auf Entwurf. Keine Frist erfinden: Werte nur aus einer Quelle (quelle angeben). '
            . 'vorlage_schritte = Standard-Arbeitsschritte nach der Herstellung (z. B. Kerntemperatur messen, abkühlen, vakuumieren, etikettieren); '
            . 'sie werden beim Anhängen an ein Rezept vorausgefüllt und ändern das Verfahren nicht zurück auf Entwurf.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'id' => ['type' => 'integer', 'description' => 'Ändern statt anlegen'],
            'name' => ['type' => 'string'],
            'lagerart' => ['type' => 'string', 'enum' => ['gekuehlt', 'tiefgekuehlt', 'trocken']],
            'max_temp_c' => ['type' => 'number', 'description' => 'höchste Lagertemperatur in °C'],
            'max_haltbarkeit_tage' => ['type' => 'integer', 'description' => 'Grenze für jede Variante'],
            'nach_oeffnen_tage' => ['type' => 'integer', 'description' => 'Frist nach dem Öffnen bzw. Auftauen'],
            'auftau_tage' => ['type' => 'integer', 'description' => 'Tage vor dem Liefertag fürs Auftauen (TK)'],
            'erhitzung' => ['type' => 'string', 'description' => 'Kerntemperatur und Haltezeit, P- oder F-Wert'],
            'ph_pflicht' => ['type' => 'boolean'],
            'ph_grenzwert' => ['type' => 'number', 'description' => 'gemessener Wert muss darunter liegen'],
            'quelle' => ['type' => 'string', 'maxLength' => 255],
            'vorlage_schritte' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'text' => ['type' => 'string'],
                'zeit_art' => ['type' => 'string', 'enum' => ['einmal', 'je_durchgang', 'passiv']],
                'zeit_min' => ['type' => 'number'],
                'zeit_je_kg_min' => ['type' => 'number'],
            ], 'required' => ['text']], 'description' => 'Vorlage: füllt die Schritte vor, wenn das Verfahren neu an ein Rezept gehängt wird. Ersetzt die ganze Vorlage; [] leert sie.'],
            'sperren' => ['type' => 'boolean', 'description' => 'Nur mit id: Verfahren sperren'],
        ]];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        if (array_intersect(['status', 'freigeben', 'freigegeben'], array_keys($arguments)) !== []) {
            return ToolResult::error('Freigeben geht nicht per Werkzeug: nur ein Mensch mit Freigabe-Recht in Einstellungen → Küche → Haltbarmachung.', 'FORBIDDEN');
        }
        $svc = app(HaltbarmachungService::class);
        $id = isset($arguments['id']) ? (int) $arguments['id'] : null;

        try {
            if (($arguments['sperren'] ?? false) === true) {
                if ($id === null) {
                    return ToolResult::error('Zum Sperren id angeben.', 'VALIDATION');
                }

                return ToolResult::success(['verfahren' => $svc->verfahrenArr($svc->sperren($team, $id))]);
            }
            $v = $svc->verfahrenSpeichern($team, array_diff_key($arguments, array_flip(['id', 'sperren'])), $id, 'mcp');
        } catch (NichtGefundenException $e) {
            return ToolResult::error($e->getMessage(), 'NOT_FOUND');
        } catch (GeerbtNurLesenException $e) {
            return ToolResult::error('Geerbtes Verfahren: nur das Besitzer-Team ändert es.', 'ACCESS_DENIED');
        } catch (\InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION');
        }

        return ToolResult::success([
            'verfahren' => $svc->verfahrenArr($v),
            'hinweis' => $v->status === 'freigegeben' ? null : 'Entwurf: wirkt erst nach Freigabe durch einen Menschen in den Einstellungen.',
        ]);
    }

    public function getMetadata(): array
    {
        return ['category' => 'command', 'read_only' => false, 'idempotent' => false,
            'risk_level' => 'low', 'requires_auth' => true, 'requires_team' => true,
            'cost_class' => 'local_db', 'tags' => ['foodalchemist', 'haltbarmachung', 'haltbarkeit', 'produktion'],
            'related_tools' => ['foodalchemist.haltbarmachung_verfahren.GET']];
    }
}
