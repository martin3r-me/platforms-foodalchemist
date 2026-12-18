<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Rezept\SalesRecipeService;

/**
 * MCP-Steuerbarkeit · D3: Verkaufsrezept (Gericht) anlegen — leer oder aus einem sichtbaren Basisrezept
 * (das dann als erste Komponente eingehängt wird). Team-eigen.
 */
class VerkaufsrezeptePostTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    use Concerns\ExternalRefAnlage;
    use Concerns\AnreicherungNachAnlage;

    public function getName(): string
    {
        return 'foodalchemist.verkaufsrezepte.POST';
    }

    public function getDescription(): string
    {
        return 'Legt ein Verkaufsrezept (Gericht) an. Mit basis_recipe_id wird das (sichtbare) Basisrezept '
            . 'als erste Komponente eingehängt; ohne wird ein leeres Gericht erzeugt.'
            . ' Name = [HG] Leitkomponente | Baustein | Baustein … (VK §1), z. B. „[HG] Rinderfilet | Portwein-Jus | Selleriepüree“. Nicht in den Namen: Gefäß/Darreichung, Deko, Öle, Garnitur, Herkunft, Diät-Tags, Grammatur, Marketingname, Füllwörter (mit, auf). Verstöße kommen als warnungen zurück.'
            . ' Ablauf, Soll-Aspekte und geltende Regelwerke vorher: foodalchemist.ablauf.GET(vorgang="gericht_anlegen").';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string', 'description' => 'Name des Gerichts: [HG] Leitkomponente | Baustein | Baustein (VK §1).'],
                'anreichern' => $this->anreichernSchema(),
                'external_ref' => ['type' => 'string', 'description' => 'Optionaler Fremdschlüssel aus dem Import, z. B. "necta:9183493". Gibt es ihn im Team schon, wird nichts angelegt und das bestehende Objekt zurückgegeben (bereits_vorhanden=true).'],
                'basis_recipe_id' => ['type' => 'integer', 'description' => 'Optionales Basisrezept als erste Komponente (sichtbar).'],
            ],
            'required' => ['name'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        [$externalRef, $treffer] = $this->externalRefVorab($team, 'recipe', $arguments);
        if ($treffer !== null) {
            return $treffer;
        }
        $name = trim((string) ($arguments['name'] ?? ''));
        if ($name === '') {
            return ToolResult::error('name ist Pflicht.', 'VALIDATION_ERROR');
        }

        $svc = app(SalesRecipeService::class);
        $basisId = isset($arguments['basis_recipe_id']) ? (int) $arguments['basis_recipe_id'] : 0;
        try {
            if ($basisId > 0 && ! FoodAlchemistRecipe::visibleToTeam($team)->where('is_sales_recipe', false)->whereKey($basisId)->exists()) {
                return ToolResult::error('basis_recipe_id nicht sichtbar/vorhanden.', 'NOT_FOUND');
            }
            // Übergabe A1.1: alles oder nichts — eine Ablehnung unterwegs hinterlässt kein Rumpf-Gericht
            $vk = \Illuminate\Support\Facades\DB::transaction(fn () => $basisId > 0
                ? $svc->createFromBasis($team, $basisId, $name)
                : $svc->createLeer($team, $name));
            $this->externalRefMerken($team, 'recipe', $externalRef, (int) $vk->id);
        } catch (\RuntimeException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }

        // Agentenpfad 13.11.2026: gespeichert ist — jetzt Name gegen VK §1 prüfen (warnen, nicht blockieren) und den Weg weisen.
        return ToolResult::success($this->mitReife(
            ['id' => (int) $vk->id, 'name' => $vk->name, 'status' => $this->statusWert($vk),
                'warnungen' => $this->gerichtNamensWarnungen($team, (int) $vk->id, (string) $vk->name),
                'naechste_schritte' => $this->gerichtNaechsteSchritte($context, $team, (int) $vk->id)]
                + $this->anreicherungStarten($context, $team, (int) $vk->id, true, $arguments),
            $team, (int) $vk->id, true
        ));
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'verkaufsrezept', 'gericht', 'anlegen', 'write'],
            'read_only' => false, 'idempotent' => false, 'risk_level' => 'write',
            'requires_auth' => true, 'requires_team' => true, 'cost_class' => 'local_db',
            'side_effects' => ['creates'],
            'related_tools' => ['foodalchemist.verkaufsrezepte.PUT', 'foodalchemist.verkaufsrezepte.GET'],
            'examples' => ['Lege ein Gericht „[HG] Wolfsbarsch | Fenchel | Safranjus" aus Basisrezept 12 an.'],
        ];
    }
}
