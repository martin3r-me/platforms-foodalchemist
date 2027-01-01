<?php

namespace Platform\FoodAlchemist\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeStep;
use Platform\FoodAlchemist\Services\Rezept\RecipeStepService;

/**
 * Spec 27: die Schrittfolge eines Rezepts setzen — NUR stub/draft (Draft-Quarantäne
 * wie recipes.PUT). Ersetzt die Liste als Ganzes; Zeilen MIT `id` behalten ihre
 * Identität und damit ihre verknüpften Fotos, fehlende Zeilen werden gelöscht.
 * `recipes.preparation` wird danach automatisch als Spiegel neu gerendert.
 */
class RecipeStepsPutTool extends FoodAlchemistTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'foodalchemist.recipe_steps.PUT';
    }

    public function getDescription(): string
    {
        return 'Setzt die Anleitung eines Rezepts als Schrittfolge (nur Status stub/draft). `ebene` '
            . 'waehlt die Anleitungs-Ebene: produktion (Default: Herstellung bzw. Fertigstellen) oder '
            . 'anrichten (Teller-Aufbau am Pass). Die '
            . 'Reihenfolge im Array IST die Nummerierung — position wird nicht übergeben. Eine Zeile '
            . 'mit `id` aktualisiert genau diesen Schritt und behält seine Fotos; weggelassene '
            . 'Schritte werden gelöscht. Alternativ `preparation_markdown` senden: `##` wird zum '
            . 'Abschnitt, `1.`/`-` zum Schritt. Gepflegte Rezepte (review/approved/archived) sind '
            . 'für den MCP-Pfad locked. '
            . 'ZEITEN (Spec Geräte/Ansatz, nur Basisrezepte, Ebene produktion): je Schritt zeit_art einmal (einmal je Auftrag, wächst mit '
            . 'den kg: Schneiden, Schälen, Abwiegen) | je_durchgang (in jedem Geräte-Durchgang: Anbraten, Ablöschen, Abfüllen in '
            . 'Produktions-GN) | passiv (Schmoren, Garen, Abkühlen — kein Lohn), dazu zeit_fix_min und zeit_je_kg_min. Passiv mit belegt_geraet: true = belegt das Gerät (Schmoren im Kipper, zählt im Durchlauf je Durchgang), false = läuft parallel (Kühlen, Ruhen, Durchziehen: einmal je Lauf); ohne Angabe aus dem Text abgeleitet. Gerät reinigen ist KEIN Schritt: das rechnet der Gerätezuschlag je Durchgang am Gerätetyp. Abfüllen meint '
            . 'nur Produktions-GN; das Abfüllen in Ausgabe- oder Kundenbehälter gehört zur Darreichung. Nur Zeiten ändern, ohne die Liste zu '
            . 'ersetzen: `zeiten` [{id, zeit_art, zeit_fix_min, zeit_je_kg_min, rolle_id, personen, aufsicht_pct, aufsicht_rolle_id, equipment_id, geraet_zwingend, haengt_ab_von}] (Teil-Update je Schritt-id, auch bei freigegebenen Rezepten; '
            . 'dry_run=true zeigt nur die neuen Summen). Mit der Uhr gemessen: zeit_quelle=gemessen neben zeiten (sonst manual); beides überschreibt die KI nie. Danach rechnet das Rezept Rüstzeit, Zeit je kg, Zeit je Durchgang und Standzeit '
            . 'aus den Schritten (außer zeiten_quelle=manuell). '
            . 'LOHN NACH ROLLE: je Produktionsschritt rolle_id (Küchenrolle, Satz aus kuechenrollen) und personen (Standard 1); Lohn = Zeit × '
            . 'Personen × Satz. Ohne Rolle gilt die Standardrolle des Postens, sonst der Team-Satz. Passive Schritte: aufsicht_pct (0–100) mit '
            . 'aufsicht_rolle_id — dieser Anteil der passiven Zeit kostet Lohn. Faustregel: Putzen, Schälen, Schneiden, Abwiegen, Abfüllen → '
            . 'Küchenhilfe; Anbraten, Garen steuern, Abschmecken, Binden, Emulgieren, Anrichten → Koch; Freigabe, Qualitätskontrolle → Küchenchef.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'recipe_id' => ['type' => 'integer'],
                'ebene' => ['type' => 'string', 'description' => 'produktion (Default: Herstellung/Fertigstellen) oder anrichten (Teller-Aufbau am Pass)'],
                'steps' => [
                    'type' => 'array',
                    'description' => 'Schrittfolge in Reihenfolge. Entweder dieses Feld ODER preparation_markdown.',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'id' => ['type' => 'integer', 'description' => 'bestehenden Schritt aktualisieren (behält seine Fotos)'],
                            'phase' => ['type' => 'string', 'description' => 'Abschnitt, z. B. „Mise en Place"; leer = kein Abschnitt'],
                            'text' => ['type' => 'string', 'description' => 'die Anweisung — eine Handlung pro Schritt'],
                            'zeit_art' => ['type' => 'string', 'enum' => ['einmal', 'je_durchgang', 'passiv'], 'description' => 'nur Ebene produktion'],
                            'zeit_fix_min' => ['type' => 'number', 'description' => 'feste Minuten (je Auftrag bzw. je Durchgang bzw. passive Dauer)'],
                            'zeit_je_kg_min' => ['type' => 'number', 'description' => 'Minuten je kg (nicht bei passiv)'],
                            'belegt_geraet' => ['type' => 'boolean', 'description' => 'nur passiv: true = belegt das Gerät (zählt je Durchgang), false = läuft parallel (einmal je Lauf), null = aus dem Text'],
                            'rolle_id' => ['type' => 'integer', 'description' => 'Küchenrolle, die den Schritt macht (einstellungs_listen liste=kuechenrollen); leer = Standardrolle des Postens, sonst Team-Satz'],
                            'personen' => ['type' => 'number', 'description' => 'Personen gleichzeitig (Standard 1): Lohn = Zeit × Personen × Satz'],
                            'aufsicht_pct' => ['type' => 'integer', 'description' => 'nur passiv: Anteil der passiven Zeit mit Aufsicht, 0–100 (Standard 0)'],
                            'aufsicht_rolle_id' => ['type' => 'integer', 'description' => 'nur passiv: Rolle der Aufsicht; leer = Rückfall-Kette'],
                        ],
                        'required' => ['text'],
                    ],
                ],
                'preparation_markdown' => [
                    'type' => 'string',
                    'description' => 'Markdown-Zubereitung; wird deterministisch in Schritte geparst (ersetzt die Liste).',
                ],
                'zeiten' => [
                    'type' => 'array',
                    'description' => 'Nur Zeiten setzen (Teil-Update je Schritt-id), die Schrittliste bleibt.',
                    'items' => ['type' => 'object', 'properties' => [
                        'id' => ['type' => 'integer'], 'zeit_art' => ['type' => 'string', 'enum' => ['einmal', 'je_durchgang', 'passiv']],
                        'zeit_fix_min' => ['type' => 'number'], 'zeit_je_kg_min' => ['type' => 'number'],
                        'belegt_geraet' => ['type' => 'boolean', 'description' => 'nur passiv: true = belegt das Gerät, false = parallel; null = aus dem Text'],
                        'rolle_id' => ['type' => 'integer', 'description' => 'Küchenrolle, die den Schritt macht (einstellungs_listen liste=kuechenrollen); leer = Standardrolle des Postens, sonst Team-Satz'],
                        'personen' => ['type' => 'number', 'description' => 'Personen gleichzeitig (Standard 1): Lohn = Zeit × Personen × Satz'],
                        'aufsicht_pct' => ['type' => 'integer', 'description' => 'nur passiv: Anteil der passiven Zeit mit Aufsicht, 0–100 (Standard 0)'],
                        'aufsicht_rolle_id' => ['type' => 'integer', 'description' => 'nur passiv: Rolle der Aufsicht; leer = Rückfall-Kette'],
                        'equipment_id' => ['type' => 'integer', 'description' => 'Küchengerät des Schritts; 0 = leeren'],
                        'geraet_zwingend' => ['type' => 'boolean', 'description' => 'true = nur mit diesem Gerät'],
                        'haengt_ab_von' => ['type' => 'integer', 'description' => 'Schritt-id desselben Rezepts, der vorher fertig sein muss; 0 = leeren'],
                    ], 'required' => ['id']],
                ],
                'zeit_quelle' => ['type' => 'string', 'enum' => ['manual', 'gemessen'], 'description' => 'Nur mit zeiten: gemessen = mit der Uhr gemessen, sonst manual'],
                'dry_run' => ['type' => 'boolean', 'description' => 'Nur mit zeiten: nichts speichern, nur die neuen Summen zeigen'],
            ],
            'required' => ['recipe_id'],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        $team = $this->team($context);
        if ($team === null) {
            return ToolResult::error('Kein Team im Kontext.', 'NO_TEAM');
        }
        $recipe = FoodAlchemistRecipe::visibleToTeam($team)->whereKey((int) ($arguments['recipe_id'] ?? 0))->first();
        if ($recipe === null) {
            return ToolResult::error('Rezept nicht sichtbar/vorhanden.', 'NOT_FOUND');
        }
        // Schreibrecht: Besitzer-Team (D1) …
        if ((int) $recipe->team_id !== (int) $team->id) {
            return ToolResult::error('Geerbtes Rezept — Pflege nur durchs Besitzer-Team (D1).', 'ACCESS_DENIED');
        }
        // Spec Geräte/Ansatz §10a: Zeiten-Teil-Update — operative Daten, kein Rezeptinhalt; darum auch an freigegebenen Rezepten.
        if (is_array($arguments['zeiten'] ?? null) && ! isset($arguments['steps']) && ! isset($arguments['preparation_markdown'])) {
            return $this->zeitenSetzen($recipe, $arguments['zeiten'], (bool) ($arguments['dry_run'] ?? false),
                ($arguments['zeit_quelle'] ?? null) === FoodAlchemistRecipeStep::QUELLE_GEMESSEN ? FoodAlchemistRecipeStep::QUELLE_GEMESSEN : FoodAlchemistRecipeStep::QUELLE_MANUAL);
        }
        // … und Draft-Quarantäne wie bei recipes.PUT
        if (($sperre = $this->kiEditGesperrt($recipe)) !== null) {
            return ToolResult::error($sperre, 'ACCESS_DENIED');
        }

        $svc = app(RecipeStepService::class);
        $markdown = trim((string) ($arguments['preparation_markdown'] ?? ''));
        // Default `produktion` = unverändertes Bestandsverhalten; `anrichten` schreibt die
        // Teller-Aufbau-Schritte (Regelwerk §3.3), damit das Tool kann, was die UI kann.
        $ebene = in_array($arguments['ebene'] ?? null, FoodAlchemistRecipeStep::EBENEN, true)
            ? $arguments['ebene']
            : FoodAlchemistRecipeStep::EBENE_PRODUKTION;

        $rohSteps = $arguments['steps'] ?? null;

        if (is_array($rohSteps) && $rohSteps !== []) {
            $rows = [];
            foreach ($rohSteps as $s) {
                if (! is_array($s)) {
                    continue;
                }
                $text = trim((string) ($s['text'] ?? ''));
                if ($text === '') {
                    continue;
                }
                $rows[] = [
                    'id' => isset($s['id']) ? (int) $s['id'] : null,
                    'phase' => trim((string) ($s['phase'] ?? '')) ?: null,
                    'text' => $text,
                ] + array_intersect_key($s, array_flip(['zeit_art', 'zeit_fix_min', 'zeit_je_kg_min', 'belegt_geraet', 'rolle_id', 'personen', 'aufsicht_pct', 'aufsicht_rolle_id']));
            }
            if ($rows === []) {
                return ToolResult::error('Kein Schritt mit Text übergeben.', 'VALIDATION_ERROR');
            }
            try {
                $svc->sync($recipe, $rows, $ebene);
            } catch (\InvalidArgumentException $e) {
                return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
            }
        } elseif ($markdown !== '') {
            if ($svc->ausMarkdown($recipe, $markdown, ueberschreiben: true, ebene: $ebene) === 0) {
                return ToolResult::error('Im Markdown war kein Schritt erkennbar.', 'VALIDATION_ERROR');
            }
        } else {
            return ToolResult::error('Entweder steps[] oder preparation_markdown angeben.', 'VALIDATION_ERROR');
        }

        $steps = FoodAlchemistRecipeStep::where('recipe_id', $recipe->id)->ebene($ebene)->orderBy('position')->get();

        return ToolResult::success([
            'recipe' => ['id' => $recipe->id, 'name' => $recipe->name, 'status' => $this->statusWert($recipe)],
            'ebene' => $ebene,
            'n_steps' => $steps->count(),
            'steps' => $steps->map(fn (FoodAlchemistRecipeStep $s) => [
                'id' => $s->id, 'position' => (int) $s->position, 'phase' => $s->phase, 'text' => $s->text,
                'zeit_art' => $s->zeit_art, 'zeit_fix_min' => $s->zeit_fix_min, 'zeit_je_kg_min' => $s->zeit_je_kg_min, 'zeit_quelle' => $s->zeit_quelle,
                'belegt_geraet' => $s->zeit_art === FoodAlchemistRecipeStep::ZEIT_PASSIV ? $s->belegtGeraet() : null,
            ] + ($ebene === FoodAlchemistRecipeStep::EBENE_PRODUKTION ? $s->lohnFelder() + $s->geraeteFelder() : []))->values()->all(),
            'zeiten' => $this->zeitenStand($recipe->fresh()),
            // Der gerenderte Spiegel — das ist, was Produktionsdruck und Suche sehen.
            'preparation' => $recipe->fresh()->preparation,
        ]);
    }

    private function zeitenSetzen(FoodAlchemistRecipe $recipe, array $zeilen, bool $dryRun, string $quelle = FoodAlchemistRecipeStep::QUELLE_MANUAL): ToolResult
    {
        if ($recipe->is_sales_recipe) {
            return ToolResult::error('Schrittzeiten gibt es nur an Basisrezepten (die Zeit eines Gerichts steht an seiner Darreichung).', 'VALIDATION_ERROR');
        }
        $svc = app(\Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService::class);
        try {
            \Illuminate\Support\Facades\DB::beginTransaction();
            $r = $svc->setzeSchrittZeiten($recipe, array_values(array_filter($zeilen, 'is_array')), $quelle);
            $stand = $this->zeitenStand($recipe->fresh());
            $dryRun ? \Illuminate\Support\Facades\DB::rollBack() : \Illuminate\Support\Facades\DB::commit();
        } catch (\InvalidArgumentException $e) {
            \Illuminate\Support\Facades\DB::rollBack();

            return ToolResult::error($e->getMessage(), 'VALIDATION_ERROR');
        }
        if ($r['unbekannt'] !== []) {
            $stand['hinweis'] = 'Unbekannte Schritt-ids (nicht Ebene produktion dieses Rezepts): '.implode(', ', $r['unbekannt']).'.';
        }

        return ToolResult::success(['recipe' => ['id' => $recipe->id, 'name' => $recipe->name], 'dry_run' => $dryRun,
            'gesetzt' => $r['gesetzt'], 'zeiten' => $stand]);
    }

    /** @return array<string, mixed>|null */
    private function zeitenStand(?FoodAlchemistRecipe $recipe): ?array
    {
        if ($recipe === null || $recipe->is_sales_recipe) {
            return null;
        }
        $svc = app(\Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService::class);
        $s = $svc->summen($recipe);

        return [
            'summen' => $s !== null ? ['setup_min' => round($s['setup'], 2), 'je_kg_min' => round($s['je_kg'], 3),
                'je_durchgang_min' => round($s['je_durchgang'], 2), 'passiv_min' => round($s['passiv'], 2), 'schritte_ohne_zeit' => $s['ohne_zeit']] : null,
            'zeiten_quelle' => $recipe->zeiten_quelle,
            'abweichung' => $svc->abweichung($recipe, $s),
        ];
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['foodalchemist', 'rezept', 'recipe', 'zubereitung', 'steps', 'anleitung', 'update', 'draft', 'arbeitszeit', 'produktion', 'ansatz'],
            'read_only' => false,
            'idempotent' => true,
            'risk_level' => 'write',
            'requires_auth' => true,
            'requires_team' => true,
            'side_effects' => ['updates', 'deletes'],
            'cost_class' => 'local_db',
            'related_tools' => ['foodalchemist.recipe_steps.GET', 'foodalchemist.recipes.PUT', 'foodalchemist.produktionszeit.PREVIEW'],
            'examples' => [
                'Setze für Rezept 4711 die Arbeitsschritte: Mise en Place → Garen → Finish',
                'Übernimm diese getippte Zubereitung als Schritte für Rezept 4711',
            ],
        ];
    }
}
