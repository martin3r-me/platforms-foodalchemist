<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Rezept\RecipeService;

/**
 * Zutaten-Schreibweg für stub/draft: Voll-Sync oder schmale Garverlust-Korrektur.
 */
class RecipeIngredientsPutTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    use Concerns\AnreicherungNachAnlage;

    public function getName(): string
    {
        return 'foodalchemist.recipe_ingredients.PUT';
    }

    public function getDescription(): string
    {
        return 'Pflegt Zutaten eines stub/draft-Rezepts. EINZELNE ZEILEN (empfohlen): `aendern` [{ingredient_id, quantity, unit?}], '
            . '`hinzufuegen` [Zeilen wie unten, werden angehängt; findet die Zuordnung kein Grundprodukt/Basisrezept → ZUORDNUNG_FEHLT, außer offen_halten] und `entfernen` [ingredient_id] — beliebig kombinierbar, alle anderen '
            . 'Zeilen bleiben unberührt; eine unbekannte ingredient_id wird mit UNKNOWN_INGREDIENT abgelehnt. `dry_run` = true speichert '
            . 'nichts und zeigt alt → neu (Ausbeute, EK, Allergene, geänderte Zeilen). Für einen Garverlust ausschließlich `garverluste` '
            . 'mit ingredient_id + cooking_loss_pct senden; das ändert keine anderen Zutatenfelder. Alternativ '
            . 'ersetzt `zutaten` die KOMPLETTE Zutatenliste (Voll-Sync: Reihenfolge = Array-Reihenfolge). Würde der Voll-Sync '
            . 'bestehende Zeilen löschen, wird NICHTS gespeichert (ZEILEN_WUERDEN_GELOESCHT mit Liste), außer loeschen_bestaetigt = true. '
            . 'Pro Zeile: name + quantity + unit '
            . '(Slug wie g/kg/ml/stk) + gp_id ODER referenced_recipe_id (XOR; via foodalchemist.gps.MATCH erden). '
            . 'GERICHT (is_sales_recipe): nur Basisrezepte — eine neue Zeile mit gp_id (oder ein Wechsel auf ein anderes GP) wird mit '
            . 'Fehlercode GP_IM_GERICHT abgelehnt; Fertigware als Zukauf-Basisrezept, Garnitur als Garnitur-Basisrezept. Bestehende GP-Zeilen '
            . '(Altbestand, gleiche id + gp_id) bleiben editier- und löschbar; Umbau über foodalchemist.recipe_gp_zu_basisrezept.POST. '
            . 'Bestehende Zeilen mit id aus recipes.GET senden: ausgelassene optionale Felder (z.B. cooking_loss_pct) bleiben erhalten. '
            . 'Offene Zeilen bleiben offen: eine bestehende Zeile (mit id) ohne gp_id/referenced_recipe_id wird NIE still neu geerdet; '
            . 'eine NEUE Zeile ohne Zuordnung erdet der Resolver automatisch, außer offen_halten = true. '
            . 'Kochmedien (Nudelwasser, Frittieröl, Lake) als zeilenart = medium (§18.7). '
            . 'Aggregate (Yield/Allergene/EK/Nährwerte je 100 g Ausbeute) werden automatisch neu gerechnet und in Eltern-Rezepte propagiert.';
    }

    public function getSchema(): array
    {
        $zeile = $this->zeilenSchema();

        return [
            'type' => 'object',
            'properties' => [
                'anreichern' => $this->anreichernSchema(),
                'recipe_id' => ['type' => 'integer'],
                'aendern' => [
                    'type' => 'array', 'minItems' => 1,
                    'description' => 'Teil-Update: Menge (und optional Einheit) bestehender Zeilen ändern; alle übrigen Felder und Zeilen bleiben.',
                    'items' => ['type' => 'object', 'properties' => [
                        'ingredient_id' => ['type' => 'integer', 'description' => 'Zutaten-ID aus recipes.GET'],
                        'quantity' => ['type' => 'number', 'exclusiveMinimum' => 0],
                        'unit' => ['type' => 'string', 'description' => 'Einheiten-Slug (g/kg/ml/stk); weggelassen = Einheit bleibt'],
                    ], 'required' => ['ingredient_id', 'quantity']],
                ],
                'hinzufuegen' => ['type' => 'array', 'minItems' => 1, 'items' => $zeile,
                    'description' => 'Teil-Update: neue Zeilen ans Ende anhängen (ohne id; Felder wie bei zutaten).'],
                'entfernen' => ['type' => 'array', 'minItems' => 1, 'items' => ['type' => 'integer'],
                    'description' => 'Teil-Update: diese Zutaten-IDs löschen.'],
                'dry_run' => ['type' => 'boolean', 'description' => 'Nichts speichern, nur alt → neu zeigen (Ausbeute, EK, Allergene, Zeilen). Nicht mit garverluste.'],
                'loeschen_bestaetigt' => ['type' => 'boolean', 'description' => 'Nur für zutaten (Voll-Sync): true erlaubt, dass nicht mehr '
                    . 'gesendete Bestandszeilen gelöscht werden. Ohne diese Bestätigung wird ein Voll-Sync, der Zeilen löschen würde, abgelehnt.'],
                'zutaten' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'items' => $zeile,
                ],
                'garverluste' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'description' => 'Teilaktualisierung: nur Garverlust vorhandener Zutaten ändern; null löscht den Wert.',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'ingredient_id' => ['type' => 'integer'],
                            'cooking_loss_pct' => ['minimum' => 0, 'maximum' => 100, 'description' => 'Zahl 0–100 oder null (null hebt auf)'],
                        ],
                        'required' => ['ingredient_id', 'cooking_loss_pct'],
                    ],
                ],
            ],
            'required' => ['recipe_id'],
            'anyOf' => [
                ['required' => ['zutaten']],
                ['required' => ['garverluste']],
                ['required' => ['aendern']],
                ['required' => ['hinzufuegen']],
                ['required' => ['entfernen']],
            ],
        ];
    }

    /** Schema einer Zutatenzeile (zutaten, hinzufuegen). */
    private function zeilenSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer', 'description' => 'Bestehende Zutaten-ID aus recipes.GET. Weggelassene optionale Felder bleiben bei dieser ID erhalten; null löscht sie. Ohne ID wird eine neue Zeile angelegt.'],
                'name' => ['type' => 'string'],
                'gp_id' => ['type' => 'integer'],
                'referenced_recipe_id' => ['type' => 'integer'],
                'quantity' => ['type' => 'number'],
                'quantity_max' => ['type' => 'number'],
                'unit' => ['type' => 'string'],
                'trimming_loss_pct' => ['type' => 'number'],
                'cooking_loss_pct' => ['minimum' => 0, 'maximum' => 100, 'description' => 'Zahl 0–100 oder null (null hebt auf)'],
                'is_optional' => ['type' => 'boolean'],
                'zeilenart' => ['description' => 'zutat | medium | null. Zeilenart (Regelwerk Basisrezepte §18.7): '
                    . 'medium = Kochmedium (Frittieröl, Confit-Öl, Lake, Nudelwasser): wird verworfen, Nährstoffe zählen nur zum Anteil (1 − Garverlust), '
                    . 'ohne Garverlust ganz verworfen (100 %); Kosten zählen voll. Was am Produkt bleibt, ist eine eigene Zeile mit zutat. '
                    . 'null/weggelassen = ungesetzt (Vorschlag des GP is_kochmedium, wirkt nur bei Garverlust).'],
                'offen_halten' => ['type' => 'boolean', 'description' => 'Nur für NEUE Zeilen ohne gp_id/referenced_recipe_id: true = '
                    . 'nicht automatisch erden, die Zeile bleibt offen. Bestehende offene Zeilen bleiben ohnehin offen.'],
                'note' => ['type' => 'string'],
                'role' => ['type' => 'string'],
                'role_source' => ['type' => 'string', 'enum' => ['manuell'], 'description' => 'Optional: manuell nur bei '
                    . 'ausdrücklicher menschlicher Vorgabe („Dominique sagt: das ist Sauce“). Ohne Angabe gilt die Rolle als KI-gesetzt '
                    . '(ki) und darf von einer späteren Neu-Zuordnung überschrieben werden; manuell schützt sie davor.'],
            ],
            'required' => ['name', 'quantity', 'unit'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $recipe = FoodAlchemistRecipe::visibleToTeam($team)->whereKey((int) $arguments['recipe_id'])->first();
        if ($recipe === null) {
            return ToolResult::error('Rezept nicht sichtbar/vorhanden.', 'NOT_FOUND');
        }
        if (($sperre = $this->kiEditGesperrt($recipe)) !== null) {
            return ToolResult::error($sperre, 'ACCESS_DENIED');
        }

        $hatZutaten = array_key_exists('zutaten', $arguments);
        $hatVerluste = array_key_exists('garverluste', $arguments);
        $hatTeil = array_intersect(['aendern', 'hinzufuegen', 'entfernen'], array_keys($arguments)) !== [];
        if ((int) $hatZutaten + (int) $hatVerluste + (int) $hatTeil !== 1) {
            return ToolResult::error('Genau einer der Wege ist Pflicht: zutaten (Voll-Sync), garverluste oder aendern/hinzufuegen/entfernen (Teil-Update).', 'VALIDATION_ERROR');
        }
        $dryRun = (bool) ($arguments['dry_run'] ?? false);
        if ($hatVerluste && $dryRun) {
            return ToolResult::error('dry_run gibt es für zutaten und aendern/hinzufuegen/entfernen, nicht für garverluste.', 'VALIDATION_ERROR');
        }

        $zeilenRegeln = static fn (string $f) => [
            "{$f}.*.name" => 'required|string', "{$f}.*.quantity" => 'required|numeric|gt:0', "{$f}.*.unit" => 'required|string',
            "{$f}.*.cooking_loss_pct" => 'nullable|numeric|between:0,100', "{$f}.*.role_source" => 'nullable|in:manuell',
            "{$f}.*.zeilenart" => 'nullable|in:zutat,medium',
        ];
        $validator = \Illuminate\Support\Facades\Validator::make($arguments, [
            'zutaten' => 'sometimes|array|min:1',
            'zutaten.*.id' => 'sometimes|integer|min:1|distinct',
            ...$zeilenRegeln('zutaten'),
            'hinzufuegen' => 'sometimes|array|min:1',
            'hinzufuegen.*.id' => 'prohibited',
            ...$zeilenRegeln('hinzufuegen'),
            'aendern' => 'sometimes|array|min:1',
            'aendern.*.ingredient_id' => 'required|integer|min:1|distinct',
            'aendern.*.quantity' => 'required|numeric|gt:0',
            'aendern.*.unit' => 'sometimes|string',
            'entfernen' => 'sometimes|array|min:1',
            'entfernen.*' => 'integer|min:1|distinct',
            'garverluste' => 'sometimes|array|min:1',
            'garverluste.*.ingredient_id' => 'required_with:garverluste|integer|min:1|distinct',
            'garverluste.*.cooking_loss_pct' => 'present|nullable|numeric|between:0,100',
            'dry_run' => 'sometimes|boolean',
            'loeschen_bestaetigt' => 'sometimes|boolean',
        ]);
        if ($validator->fails()) {
            return ToolResult::error($validator->errors()->first(), 'VALIDATION_ERROR');
        }

        $vorherOhneZutaten = ! \Platform\FoodAlchemist\Models\FoodAlchemistRecipeIngredient::where('recipe_id', $recipe->id)->whereNull('deleted_at')->exists();
        $teil = app(\Platform\FoodAlchemist\Services\Rezept\ZutatenTeilUpdate::class);
        $lauf = null;
        try {
            if ($hatVerluste) {
                $recipe = app(RecipeService::class)->updateCookingLosses($team, $recipe->id, $arguments['garverluste']);
            } else {
                $zeilen = $hatZutaten
                    ? $this->ohneStilleErdung($arguments['zutaten'], $this->normalisiereZutatZeilen($team, $arguments['zutaten']))
                    : $teil->zeilen($recipe, $this->aenderungen($team, $arguments['aendern'] ?? []),
                        $this->ohneStilleErdung($arguments['hinzufuegen'] ?? [], $this->normalisiereZutatZeilen($team, $arguments['hinzufuegen'] ?? [])),
                        $arguments['entfernen'] ?? []);
                $lauf = $teil->ausfuehren($team, $recipe, $zeilen, $dryRun, loeschenErlaubt: $hatTeil || (bool) ($arguments['loeschen_bestaetigt'] ?? false),
                    offenErlaubt: array_map(static fn ($z) => (bool) ($z['offen_halten'] ?? false), array_values($arguments['hinzufuegen'] ?? [])));
                $recipe = $lauf['recipe'];
            }
        } catch (\Platform\FoodAlchemist\Services\Rezept\ZutatenTeilUpdateFehler $e) {
            return ToolResult::error($e->getMessage(), $e->fehlercode);
        } catch (\Platform\FoodAlchemist\Exceptions\GpImGerichtException $e) {
            return ToolResult::error($e->getMessage(), \Platform\FoodAlchemist\Exceptions\GpImGerichtException::CODE);
        } catch (\RuntimeException $e) {
            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }

        if ($lauf !== null && ! $lauf['gespeichert']) {
            $vergleich = $teil->vergleich($lauf['vorher'], $lauf['nachher']);
            if ($dryRun) {
                return ToolResult::success(['recipe' => ['id' => $recipe->id, 'name' => $recipe->name], 'dry_run' => true,
                    'gespeichert' => false, 'vergleich' => $vergleich]
                    + ($lauf['geloescht'] !== [] && $hatZutaten && ! ($arguments['loeschen_bestaetigt'] ?? false)
                        ? ['hinweis' => 'Dieser Voll-Sync würde '.count($lauf['geloescht']).' Zeile(n) löschen und braucht dafür loeschen_bestaetigt = true.'] : []));
            }

            // Dominique 21.12.2026: ein versehentlich gekürztes zutaten löscht nichts mehr still.
            return ToolResult::error('Der Voll-Sync würde '.count($lauf['geloescht']).' bestehende Zeile(n) löschen: '
                .implode(', ', array_map(static fn ($z) => "#{$z['id']} {$z['name']}", $lauf['geloescht']))
                .'. Nichts gespeichert. Einzelne Zeilen besser mit aendern/hinzufuegen/entfernen pflegen; '
                .'wenn das Löschen gewollt ist, mit loeschen_bestaetigt = true wiederholen.', 'ZEILEN_WUERDEN_GELOESCHT', ['geloescht' => $lauf['geloescht']]);
        }
        $hatZutaten = $hatZutaten || $hatTeil;
        $extra = $lauf !== null ? ['vergleich' => $teil->vergleich($lauf['vorher'], $lauf['nachher'])] : [];

        return ToolResult::success($this->mitReife([
            'recipe' => [
                'id' => $recipe->id, 'name' => $recipe->name, 'status' => $this->statusWert($recipe),
                'yield_kg' => $recipe->yield_kg, 'ek_total_eur' => $recipe->ek_total_eur,
                'n_ingredients_total' => $recipe->n_ingredients_total, 'n_ingredients_unmapped' => $recipe->n_ingredients_unmapped,
            ],
        ] + $extra + ($hatZutaten && $vorherOhneZutaten   // „Anlegen heißt Anreichern": das zutatenlos angelegte Rezept startet mit den ersten Zutaten
            ? $this->anreicherungStarten($context, $team, (int) $recipe->id, (bool) $recipe->is_sales_recipe, $arguments)
            : ($hatZutaten ? $this->laufHinweis((int) $recipe->id) : [])),
            $team, (int) $recipe->id, (bool) $recipe->is_sales_recipe));
    }

    /**
     * aendern-Einträge mit aufgelöster Einheit (Slug → unit_vocab_id); ohne unit bleibt die Einheit der Zeile.
     *
     * @return list<array{ingredient_id:int, quantity:float, unit_vocab_id?:int}>
     */
    private function aenderungen(\Platform\Core\Models\Team $team, array $aendern): array
    {
        $vocab = app(\Platform\FoodAlchemist\Services\GpStamm\VocabularyService::class);

        return array_map(static function (array $z) use ($team, $vocab): array {
            $out = ['ingredient_id' => (int) $z['ingredient_id'], 'quantity' => (float) $z['quantity']];
            if (($z['unit'] ?? '') !== '') {
                $unit = $vocab->findEinheit($team, (string) $z['unit'])
                    ?? throw new \RuntimeException('Unbekannte Einheit "'.$z['unit'].'". Verfügbar: '.$vocab->listEinheiten($team)->pluck('slug')->implode(', '));
                $out['unit_vocab_id'] = (int) $unit->id;
            }

            return $out;
        }, array_values($aendern));
    }

    /**
     * Kurator/Dominique 03.11. (Korrektur der Pilot-Rezepte): ein Voll-Sync einer einzigen Zeile erdete jede andere offene Zeile still mit
     * („Gelbes Paprikapulver“ → „Paprikapulver: scharf“) — eine offene Zeile ließ sich so weder offen halten noch zurücksetzen. Darum
     * erdet der Resolver nur noch NEUE Zeilen und auch die nur ohne offen_halten; bestehende Zeilen behalten ihren Stand.
     *
     * @param  list<array>  $roh  die Zeilen, wie sie gesendet wurden
     * @param  list<array>  $zeilen  dieselben Zeilen normalisiert (gleiche Reihenfolge)
     * @return list<array>
     */
    private function ohneStilleErdung(array $roh, array $zeilen): array
    {
        foreach (array_values($roh) as $i => $z) {
            if (! empty($z['id']) || ! empty($z['offen_halten'])) {
                $zeilen[$i]['auto_ground'] = false;
            }
        }

        return $zeilen;
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'rezept', 'zutaten', 'ingredients', 'sync', 'draft'],
            'read_only' => false,
            'idempotent' => true,
            'risk_level' => 'write',
            'requires_auth' => true,
            'requires_team' => true,
            'side_effects' => ['creates', 'updates', 'deletes'],
            'cost_class' => 'local_db',
            'related_tools' => ['foodalchemist.gps.MATCH', 'foodalchemist.recipes.POST'],
            'examples' => [
                'Ändere bei Rezept 419 nur die Menge von Zutat 812 auf 250 g',
                'Setze die Zutatenliste von Entwurf 4711 auf diese 6 Positionen',
                'Setze bei Zutaten-ID 812 den Garverlust auf 12 Prozent',
            ],
        ];
    }

    /**
     * Live-Test 18.12.2026: eine Zutaten-Änderung während einer laufenden Anreicherung lässt deren offene Fragen mit neuem Kontext neu entstehen —
     * die bisherigen Antworten passen nicht mehr. Kein Umbau, ein Hinweis: erst alle Zutaten setzen, dann weiter beantworten.
     *
     * @return array{lauf_hinweis?: array<string, mixed>}
     */
    private function laufHinweis(int $recipeId): array
    {
        $offen = \Illuminate\Support\Facades\DB::table('foodalchemist_ki_auftraege')
            ->whereIn('target_table', KiAuftraegeGetTool::REZEPT_ZIELE)->where('target_id', $recipeId)
            ->where('status', 'offen')->where('laeuft_ab_at', '>', now())
            ->get(['feature', 'lauf_key']);
        if ($offen->isEmpty()) {
            return [];
        }

        return ['lauf_hinweis' => [
            'offene_fragen' => $offen->count(),
            'features' => $offen->pluck('feature')->unique()->values()->all(),
            'hinweis' => 'Für dieses Rezept läuft noch eine Anreicherung mit offenen Fragen. Die Zutaten-Änderung führt dazu, dass betroffene Fragen '
                .'mit dem neuen Stand neu gestellt werden; bisherige Antworten dazu verfallen. Am besten zuerst alle Zutaten setzen, dann mit '
                .'foodalchemist.planung_kaskade.WEITER weiter beantworten.',
        ]];
    }
}
