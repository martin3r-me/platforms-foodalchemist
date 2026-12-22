<?php

namespace Platform\FoodAlchemist\Services\Reife;

use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Services\Plattform\BulkEnrichService;
use Platform\FoodAlchemist\Services\Pruefung\DataQualityService;
use Platform\FoodAlchemist\Services\Rezept\RecipeOneShotService;

/**
 * Spec 50 · Schicht 4 — Reife eines Basisrezepts oder Verkaufsgerichts.
 *
 * Komponiert die vorhandenen Messer, statt neu zu rechnen:
 *  · {@see BulkEnrichService::luecken()} — die Zielfelder der Schrittfolge
 *  · {@see RecipeOneShotService::vkVorbedingungen()} — VK-Vorbedingungen, read-only (Etappe 2)
 *  · {@see DataQualityService::trifftObjekt()} — die Live-Ampel-Metriken je Objekt
 *  · Satelliten-Tabellen — was `complete_coverage` füllen würde
 *
 * Zwei Felder ohne Schrittfolge bekommen eigene Codes, weil sie je eine Kette tragen und
 * die Etappe-0-Messung sie als Massenphänomen ausgewiesen hat (§9):
 *  · `work_time_min` fehlt → `KalkulationService::recipeHk` rechnet FEK und FGK = 0
 *    (912 von 950 Gerichten auf demo).
 *  · `dichteklasse` fehlt → `BehaelterBedarfService` kann den Bedarf nicht rechnen (Basisrezept: seit B-10 Schrittfolge)
 *    (100 % auf beiden Ebenen — das Feld ist neu aus Spec 51).
 */
class RecipeReifeAdapter implements ReifeAdapter
{
    /** Metriken aus der Datenqualitäts-Ampel, die auf dieser Ebene etwas aussagen. */
    private const DQ_BASIS = ['br_ek_null', 'br_ek_teil', 'br_anker_fehlt'];

    private const DQ_VK = ['vk_ek_null', 'vk_ek_teil', 'vk_anker_fehlt', 'vk_servierform_unbestimmt'];

    /**
     * Metriken, die dieselbe Aussage tragen wie ein Satelliten-Code — sie würden den Report
     * verdoppeln. `*_anker_fehlt` und `aromaanker` sind derselbe Befund unter zwei Namen;
     * ein Agent, der beide sieht, hält sie für zwei Aufgaben.
     */
    private const DQ_DUBLETTE = ['br_anker_fehlt' => 'aromaanker', 'vk_anker_fehlt' => 'aromaanker'];

    /** Satellit → [Code, Beschreibung, Tool zum Schliessen]. */
    private const SATELLITEN = [
        'foodalchemist_recipe_steps' => ['steps', 'Keine Zubereitungsschritte', 'foodalchemist.recipe_steps.PUT'],
        'foodalchemist_recipe_taste_vectors' => ['sensorik', 'Keine Sensorik-Bewertung', 'foodalchemist.recipe_sensorik.POST'],
        // Spec 60: Aromenprofil statt KI-Anker/Pairing-Chips — entsteht aus den Zutaten-Ankern (GP→Anker).
        'foodalchemist_recipe_profile_anker' => ['aromaanker', 'Kein Aromenprofil (keine Zutat mit Aroma-Anker)', null],
        'foodalchemist_recipe_equipment' => ['equipment', 'Kein Equipment hinterlegt', null],
    ];

    /** Umbau-Weg für `gp_im_gericht`: Basisrezept aus der GP-Zeile anlegen und umhängen. */
    public const TOOL_GP_UMBAU = 'foodalchemist.recipe_gp_zu_basisrezept.POST';

    public function __construct(
        private BulkEnrichService $bulk,
        private RecipeOneShotService $oneShot,
        private DataQualityService $dq,
    ) {}

    public function artifactType(): string
    {
        return 'recipe';
    }

    public function aliase(): array
    {
        return ['basisrezept', 'sales_recipe', 'vk', 'gericht'];
    }

    public function messe(Team $team, int $id): ?array
    {
        $r = FoodAlchemistRecipe::visibleToTeam($team)->find($id);
        if ($r === null) {
            return null;
        }

        $istVk = (bool) $r->is_sales_recipe;
        $luecken = [];
        $erfuellt = [];
        $nichtMessbar = [];
        $kennzahlen = [];
        $vorlaeufig = false;

        // ── 1. Zielfelder der Schrittfolge ───────────────────────────────────────────
        $schritte = $istVk ? BulkEnrichService::SCHRITTE_VK : BulkEnrichService::SCHRITTE;
        $offen = $this->bulk->luecken($r, $schritte);
        // Testbefund 19.12.2026: Zukaufware hat kein Gerät — die Dichteklasse (Gerätefüllung) ist dort nicht nötig
        $zukaufWare = ! $istVk && \Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::istZukauf($r);
        foreach ($schritte as $schritt) {
            if ($zukaufWare && $schritt === 'dichteklasse') {
                continue;
            }
            if (in_array($schritt, $offen, true)) {
                $luecken[] = $this->luecke(
                    $schritt, $istVk ? 'gericht' : 'basisrezept', 'wichtig',
                    "Zielfeld des Anreicherungs-Schritts «{$schritt}» ist leer.",
                    $schritt === 'garverlust' ? 'foodalchemist.recipe_ingredients.PUT'
                        : ($istVk ? 'foodalchemist.verkaufsrezepte.PUT' : 'foodalchemist.recipes.PUT')
                );
            } else {
                $erfuellt[] = $schritt;
            }
        }

        // ── 2. Felder ohne Schrittfolge, die je eine Kette tragen ────────────────────
        if ($r->work_time_min === null) {
            $luecken[] = $this->luecke('work_time_min', $istVk ? 'gericht' : 'basisrezept', 'blockiert',
                'Ohne Arbeitszeit kann der Produktionslauf keine Lohnkosten rechnen (FEK). '
                    . 'Die Kalkulation (kalkulation.GET) rechnet den Lohn am Gericht je Portion bei 100 Portionen; das Basisrezept zeigt ihn als Produktionslohn bei Standardansatz.',
                $istVk ? 'foodalchemist.verkaufsrezepte.PUT' : 'foodalchemist.recipes.PUT');
        } else {
            $erfuellt[] = 'work_time_min';
        }
        // `dichteklasse` läuft seit B-10 über die Basisrezept-Schrittfolge (Block 1). Am Gericht steht
        // der Schritt nicht — dort bleibt die Klasse eine Lücke ohne Schrittfolge, damit der Behälterbedarf
        // eines Gerichts nicht still unrechenbar bleibt.
        if ($istVk) {
            if ($r->dichteklasse === null) {
                $luecken[] = $this->luecke('dichteklasse', 'gericht', 'wichtig',
                    'Ohne Dichteklasse lässt sich der Behälterbedarf nicht rechnen (Spec 51).',
                    null);
            } else {
                $erfuellt[] = 'dichteklasse';
            }
        }

        // Weg-B-Befund 2 (2026-10-12): Lagerung war in keinem Soll-Aspekt — ein Rezept stand auf grün, obwohl
        // weder Lagerart noch Haltbarkeit gepflegt waren. Hinweis-Schwere (Etikett/Einlagerung, Spec 70/76),
        // beide Ebenen, je mit dem passenden Schreib-Tool.
        if ($r->storage_type === null && $r->lagerarten() === []) {       // lagerarten() leitet auch aus shelf_life_* ab
            $luecken[] = $this->luecke('lagerung', $istVk ? 'gericht' : 'basisrezept', 'hinweis',
                'Keine Lagerart gepflegt (storage_type / storage_types: gekuehlt, tiefgekuehlt, trocken) — Etikett und Einlagerung haben keine Vorgabe; Haltbarkeit (shelf_life_*_days) dazu.',
                $istVk ? 'foodalchemist.verkaufsrezepte.PUT' : 'foodalchemist.recipes.PUT');
        } else {
            $erfuellt[] = 'lagerung';
        }

        // Stufe 4 (22.12.2026): Basisrezept ohne Haltbarmachung, obwohl das Team freigegebene Verfahren hat — der Planer kennt dann
        // nur „frisch“ (max_vorlauf_tage). Hinweis-Schwere: nicht jedes Rezept lässt sich haltbar machen (Salat, Mayonnaise).
        if (! $istVk && \Platform\FoodAlchemist\Models\FoodAlchemistPreservationMethod::visibleToTeam($team)->where('status', 'freigegeben')->exists()) {
            if (\Platform\FoodAlchemist\Models\FoodAlchemistRecipePreservation::where('recipe_id', $r->id)->exists()) {
                $erfuellt[] = 'haltbarmachung';
            } else {
                $luecken[] = $this->luecke('haltbarmachung', 'basisrezept', 'hinweis',
                    'Keine Haltbarmachung hinterlegt (z. B. vakuumiert, sous-vide gegart, tiefgekühlt) — der Produktionsplaner rechnet nur mit „frisch“. '
                        . 'Passt keins der freigegebenen Verfahren, bewusst so lassen.',
                    'foodalchemist.recipe_haltbarmachungen.PUT');
            }
        }

        // Neuabgleich der Pilot-Rezepte (05.11.): eine OFFENE Zeile (kein GP, kein Unterrezept) fiel aus jeder Messung heraus — die EK-Zähler
        // kennen nur zugeordnete Zeilen, die Ampel stand auf grün. Offene Pflicht-Zutaten sind eine Lücke; der Weg ist das Erden.
        $offeneZutaten = self::offeneZutaten($r);
        if ($offeneZutaten !== []) {
            $luecken[] = $this->luecke('zutaten_offen', $istVk ? 'gericht' : 'basisrezept', 'wichtig',
                count($offeneZutaten) . ' Zutat(en) ohne Grundprodukt und ohne Unterrezept: ' . implode(', ', $offeneZutaten)
                    . '. Sie fehlen in EK, Allergenen und Ausbeute.',
                'foodalchemist.gps.MATCH');
        } else {
            $erfuellt[] = 'zutaten_offen';
        }

        // Übergabe A1.5 (18.12.2026): eine Stück-/Zähl-Zeile ohne Gewicht stand still in der Reife — Grammatur, Produktionsmenge und EK
        // je kg bleiben vorläufig. Jetzt eine Lücke mit Namen und Pflege-Weg (gp_forms.PUT bzw. Ertrag/Stückzahl am Basisrezept).
        $ohneGewicht = \Platform\FoodAlchemist\Services\GpStamm\StueckOhneGewicht::zeilen($r, $team);
        if ($ohneGewicht !== []) {
            $luecken[] = $this->luecke('stueckgewicht_fehlt', $istVk ? 'gericht' : 'basisrezept', 'wichtig',
                'Stück ohne Gewicht: ' . \Platform\FoodAlchemist\Services\GpStamm\StueckOhneGewicht::text($ohneGewicht)
                    . '. EK, Grammatur und Produktionsmenge bleiben vorläufig. Stückgewicht am Grundprodukt (Form) bzw. Ertrag/Stückzahl am Basisrezept pflegen.',
                'foodalchemist.gp_forms.PUT');
        } else {
            $erfuellt[] = 'stueckgewicht_fehlt';
        }

        // Entscheid Dominique 17.11.2026: ein Gericht besteht nur aus Basisrezepten. Altbestand mit GP direkt im Gericht wird
        // nicht automatisch umgebaut — je Gericht ein Befund mit dem Umbau-Weg (Basisrezept anlegen, Zeile umhängen).
        if ($istVk) {
            $direkt = app(\Platform\FoodAlchemist\Services\Gericht\GerichtGpUmbauService::class)->direkteGpZeilen($r);
            if ($direkt->isNotEmpty()) {
                $luecken[] = $this->luecke('gp_im_gericht', 'gericht', 'wichtig',
                    'GP direkt im Gericht — Basisrezept anlegen: '
                        . $direkt->map(fn ($z) => (string) ($z->gp?->name ?? $z->display_name ?? $z->raw_text) . ' (Zeile ' . (int) $z->id . ')')->implode(', ')
                        . '. Ein Gericht enthält nur Basisrezepte (Zukauf oder Garnitur).',
                    self::TOOL_GP_UMBAU);
            } else {
                $erfuellt[] = 'gp_im_gericht';
            }
        }

        // Spec 96: ein Zweck-Derivat (Saft, Abrieb) ohne Ausbeute bleibt unbepreist und unbestellbar — sichtbar statt geraten
        $ohneAusbeute = \Platform\FoodAlchemist\Models\FoodAlchemistGp::query()->whereIn('id', $r->ingredients()->whereNotNull('gp_id')->pluck('gp_id'))
            ->where('is_derivat', true)->whereNotNull('derivat_von_gp_id')->get()
            ->filter(fn ($gp) => \Platform\FoodAlchemist\Support\Derivat\DerivatAusbeute::fehlt($gp))->pluck('name')->values()->all();
        if ($ohneAusbeute !== []) {
            $luecken[] = $this->luecke('derivat_ausbeute', $istVk ? 'gericht' : 'basisrezept', 'wichtig',
                'Ausbeute fehlt: ' . implode(', ', $ohneAusbeute) . '. Ohne sie bleibt die Zeile ohne Preis und ohne Bestellung über das Ausgangsprodukt.',
                'foodalchemist.gp_derivat.ESTIMATE');
        } else {
            $erfuellt[] = 'derivat_ausbeute';
        }

        // Spec 83 B2: der Posten kommt aus dem Rezept in die Auftragszeile (ProductionOrderService::recomputeOrder) — das gilt für Basisrezepte UND
        // Gerichte (auch das Gericht hat eine eigene Zeile im Auftrag). Ohne Posten bleibt die Zeile „Kein Posten".
        // Gerichte gehen an den Pass: mit gesetzter Team-Vorgabe "Posten für Gerichte" ist die Lücke keine (die Zeile bekommt den Pass).
        $gerichteVorgabe = $istVk && app(\Platform\FoodAlchemist\Services\TeamSettingsService::class)->gerichtePostenId($team) !== null;
        if ($r->default_station_id === null && ! $gerichteVorgabe) {
            $luecken[] = $this->luecke('default_station_id', $istVk ? 'gericht' : 'basisrezept', 'wichtig',
                'Kein Default-Posten für die Herstellung zugeordnet. Verfügbare IDs liefert production_stations.GET.',
                'foodalchemist.recipes.PUT');
        } else {
            $erfuellt[] = 'default_station_id';
        }

        // ── 3. Satelliten — was complete_coverage füllen würde ───────────────────────
        foreach (self::SATELLITEN as $tabelle => [$code, $text, $tool]) {
            $hat = \Illuminate\Support\Facades\DB::table($tabelle)->where('recipe_id', $r->id)->exists();
            if ($hat) {
                $erfuellt[] = $code;

                continue;
            }
            $luecken[] = $this->luecke($code, $istVk ? 'gericht' : 'basisrezept', 'hinweis', $text, $tool);
        }

        // ── 3b. Geräte, Ansatz und Schrittzeiten (Spec Geräte/Ansatz §10a) — nur Basisrezepte auf kg-Basis ─────────
        if (! $istVk && ! $r->istStueckErtrag()) {
            foreach ($this->geraeteLuecken($team, $r) as [$code, $schwere, $text, $tool, $offen]) {
                if ($offen) {
                    $luecken[] = $this->luecke($code, 'basisrezept', $schwere, $text, $tool);
                } else {
                    $erfuellt[] = $code;
                }
            }
        }

        // ── 3c. Mindestmenge je Basisrezept (Wareneinsatz nach Bedarf, 19.12.2026) ──────────────────────────────────
        // Pflichtangabe: 0 = beliebig teilbar ist eine gültige Antwort. Zukauf: das Gebinde des Leit-Artikels (automatisch).
        if (! $istVk) {
            $mm = app(\Platform\FoodAlchemist\Services\Produktion\MindestmengeService::class)->fuer($team, $r);
            if ($mm['kg'] === null) {
                $luecken[] = $this->luecke('mindestmenge', 'basisrezept', 'wichtig', $mm['zukauf']
                    ? 'Zukauf ohne Gebinde am Leit-Lieferantenartikel — die Kalkulation kann keine vollen Gebinde anrechnen und rechnet nach Bedarf. Gebinde am Artikel pflegen oder ansatz_min_kg setzen.'
                    : 'Mindestmenge fehlt (ansatz_min_kg): kleinste Menge, die technisch gelingt (Emulsion, Gel, Karamell, Biskuit); 0 = beliebig teilbar. Ohne Angabe rechnet die Kalkulation genau nach Bedarf.',
                    'foodalchemist.recipes.PUT');
            } else {
                $erfuellt[] = 'mindestmenge';
            }
        }

        // ── 4. VK-Vorbedingungen (read-only, Etappe 2) ───────────────────────────────
        if ($istVk) {
            $vk = $this->oneShot->vkVorbedingungen($team, $r);
            if ($vk !== null && ($vk['fehler'] ?? null) === null) {
                $kennzahlen = [
                    'vk_netto' => $vk['sales_net'], 'ek_pro_portion' => $vk['ek_pro_portion'],
                    'wareneinsatz_pct' => $vk['wareneinsatz_pct'], 'ziel_pct' => $vk['ziel_pct'],
                    'food_cost_ampel' => $vk['ampel'], 'aufschlagsklasse' => $vk['aufschlagsklasse'],
                    'aufschlagsklasse_quelle' => $vk['aufschlagsklasse_quelle'],
                ];
                foreach ($vk['luecken'] as $code) {
                    $luecken[] = match ($code) {
                        'portion' => $this->luecke('portion', 'gericht', 'blockiert',
                            'Ohne Portionsgrösse kein Auto-VK — die Grammatur wird bewusst nicht geraten.',
                            'foodalchemist.recipe_darreichung.PUT'),
                        'darreichung' => $this->luecke('darreichung', 'gericht', 'blockiert',
                            'Keine Standard-Darreichung — sie ist die Preis-Wahrheit, ohne sie gibt es keinen VK.',
                            'foodalchemist.recipe_darreichung.POST'),
                        default => $this->luecke($code, 'gericht', 'wichtig', "Offene VK-Vorbedingung «{$code}».", null),
                    };
                }
                // Die Aufschlagsklasse blockiert den Preis nicht (neutraler Faktor 100 %),
                // aber „nur ableitbar" ist etwas anderes als „gesetzt" — und genau das
                // verwischt der Schreib-Pfad, weil er sie festschreibt.
                // Preisklassen neu (19.12.2026): greift der Team-Standard, ist das keine Lücke
                if (! in_array($vk['aufschlagsklasse_quelle'], ['gesetzt', 'team'], true)) {
                    $luecken[] = $this->luecke('aufschlagsklasse', 'gericht',
                        $vk['aufschlagsklasse_quelle'] === 'keine' ? 'wichtig' : 'hinweis',
                        $vk['aufschlagsklasse_quelle'] === 'keine'
                            ? 'Keine Aufschlagsklasse und kein Default ableitbar — der Preis rechnet mit neutralem Faktor 100 %.'
                            : "Aufschlagsklasse nur aus dem Default «{$vk['aufschlagsklasse_quelle']}» abgeleitet, nicht am Gericht gesetzt.",
                        'foodalchemist.verkaufsrezepte.PUT');
                }
                $vorlaeufig = (bool) $vk['vorlaeufig'];
                if ($vorlaeufig) {
                    $nichtMessbar[] = ['code' => 'wareneinsatz', 'warum' => 'EK unvollständig (Zutaten ohne Preis) — die Quote ist vorläufig.'];
                }
            } else {
                $nichtMessbar[] = ['code' => 'vk_vorbedingungen', 'warum' => $vk['fehler'] ?? 'VK-Vorbedingungen nicht ermittelbar.'];
            }
        }

        // ── 5. Datenqualitäts-Ampel je Objekt ───────────────────────────────────────
        $gemeldet = array_column($luecken, 'code');
        foreach ($istVk ? self::DQ_VK : self::DQ_BASIS as $metrik) {
            $dublette = self::DQ_DUBLETTE[$metrik] ?? null;
            if ($dublette !== null && in_array($dublette, $gemeldet, true)) {
                continue;                                          // schon als Satelliten-Lücke gemeldet
            }
            if ($this->dq->trifftObjekt($team, $metrik, 'recipe', $r->id)) {
                $luecken[] = $this->luecke($metrik, $istVk ? 'gericht' : 'basisrezept', 'wichtig',
                    'Datenqualitäts-Ampel meldet diesen Befund.', null);
            }
        }

        return [
            'name' => (string) $r->name,
            // `status` ist ein RecipeStatus-Enum — ->value, nicht (string).
            'status' => $r->status instanceof \BackedEnum ? (string) $r->status->value : ($r->status !== null ? (string) $r->status : null),
            'luecken' => $luecken,
            'erfuellt' => $erfuellt,
            'nicht_messbar' => $nichtMessbar,
            'vorlaeufig' => $vorlaeufig,
            'kennzahlen' => $kennzahlen,
        ];
    }

    /**
     * Namen der offenen Pflicht-Zutaten (kein GP, kein Unterrezept, nicht optional, nicht bewusst ignoriert).
     * Liegt seit 98 · 3.3 S7 P1 in {@see \Platform\FoodAlchemist\Support\OffeneZutaten::namen}.
     *
     * @return list<string>
     */
    public static function offeneZutaten(FoodAlchemistRecipe $r): array
    {
        return \Platform\FoodAlchemist\Support\OffeneZutaten::namen($r);
    }

    /**
     * Spec Geräte/Ansatz §10a — die fünf Prüfungen am Basisrezept. Je Zeile [code, schwere, Text, Tool, offen].
     *
     * @return list<array{0:string, 1:string, 2:string, 3:?string, 4:bool}>
     */
    private function geraeteLuecken(Team $team, FoodAlchemistRecipe $r): array
    {
        $db = \Illuminate\Support\Facades\DB::class;
        $typen = $db::table('foodalchemist_recipe_equipment as re')
            ->join('foodalchemist_vocab_kitchen_equipment as e', 'e.id', '=', 're.equipment_id')
            ->where('re.recipe_id', $r->id)->whereNotNull('e.kapazitaet_art')->get(['e.kapazitaet_art', 're.ist_standard']);
        $kombi = $typen->contains(fn ($t) => $t->kapazitaet_art === \Platform\FoodAlchemist\Services\Produktion\GeraeteKatalogService::ART_EINSCHUEBE);
        $steps = $db::table('foodalchemist_recipe_steps')->where('recipe_id', $r->id)->where('ebene', 'produktion')->whereNull('deleted_at');
        $nSteps = (clone $steps)->count();
        $ohneZeit = (clone $steps)->whereNull('zeit_art')->count();
        $zeiten = app(\Platform\FoodAlchemist\Services\Produktion\RezeptZeitenService::class);
        $abweichung = $r->zeiten_quelle === 'manuell' ? $zeiten->abweichung($r) : [];
        $behaelter = $kombi && $db::table('foodalchemist_recipe_containers')->where('recipe_id', $r->id)->whereNull('deleted_at')
            ->whereIn('zweck', ['garen', 'abfuellen'])->whereNotNull('container_vocab_id')->exists();

        // Testbefund 19.12.2026: ohne Schritte UND ohne Zeit je kg galt die Prüfung als erfüllt — dann fehlt jede mengenabhängige Zeit
        $ohneJeKg = $nSteps === 0 && ! ((float) ($r->variable_work_time_min ?? 0) > 0);
        $zeitText = $nSteps === 0 ? 'Keine Zeit je kg und keine Schrittzeiten — die Lohnzeit wächst nicht mit der Menge.'
            : ($ohneZeit > 0 ? "{$ohneZeit} von {$nSteps} Produktionsschritten ohne Zeit (einmal | je_durchgang | passiv)." : 'Schritte ohne Zeit.');

        $zukauf = \Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::istZukauf($r);   // Zukaufware braucht kein Gerät
        $ohneJeKg = $ohneJeKg && ! $zukauf;   // Zukauf: keine mengenabhängige Zeit nötig (Auspacken, Portionieren in festen Minuten)

        // Plausibilitätstest 19.12.2026 (#2863 Krautsalat): kalte Küche ohne Garschritt braucht kein Gerät mit Kapazität —
        // dann nur ein Hinweis „bewusst ohne Gerät?“ statt einer wichtigen Lücke.
        $kalt = self::istKalteKueche($r);
        $geraetText = $kalt
            ? 'Kalte Küche ohne Gerät mit Kapazität — bewusst ohne Gerät (Schüssel, GN)? Die Produktion rechnet dann die ganze Menge in einem Ansatz.'
            : 'Kein Gerätetyp mit Kapazität (Topf, iVario, Kippbratpfanne, Kochkessel, Kombidämpfer) — die Produktion rechnet die ganze Menge in einem Durchgang („Gerät fehlt“).';

        // Plausibilitätstest 19.12.2026 (#2862): eine alte Topfgrenze (batch_max_kg) deckelt den Ansatz des Standardgeräts.
        $topfgrenze = null;
        if ($typen->isNotEmpty() && (float) ($r->batch_max_kg ?? 0) > 0) {
            $std = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->standard($team, $r);
            if ($std !== null && ($std['deckel']['quelle'] ?? null) === 'recipe' && ($std['ansatz_geraet_kg'] ?? null) !== null) {
                $topfgrenze = sprintf('Topfgrenze deckelt Gerät: batch_max_kg %s kg am Rezept, %s schafft %s kg (%s). Ohne Grund zurücksetzen (batch_max_kg = null), sonst rechnet die Produktion unnötig viele Durchgänge.',
                    self::kg((float) $r->batch_max_kg), $std['variante'], self::kg((float) $std['ansatz_geraet_kg']), $std['kapazitaet_info']);
            }
        }

        return [
            ['geraetetyp', $kalt ? 'hinweis' : 'wichtig', $geraetText,
                'foodalchemist.recipes.PUT', $typen->isEmpty() && ! $zukauf],
            ['topfgrenze_deckelt_geraet', 'wichtig', $topfgrenze ?? 'Topfgrenze deckelt Gerät.', 'foodalchemist.recipes.PUT', $topfgrenze !== null],
            ['standardgeraet', 'hinweis', 'Kein Standardgerät — der Produktionslohn bei Standardansatz nimmt das größte Gerät des Teamprofils.',
                'foodalchemist.recipes.PUT', $typen->isNotEmpty() && ! $typen->contains(fn ($t) => (bool) $t->ist_standard)],
            ['schrittzeiten', 'wichtig', $zeitText, 'foodalchemist.recipe_steps.PUT', ($nSteps > 0 && $ohneZeit > 0) || $ohneJeKg],
            ['kombi_behaelter', 'wichtig', 'Kombidämpfer ohne Behälter zum Garen oder Abfüllen — die Einschübe und Durchgänge sind nicht rechenbar („Behälter fehlt“).',
                'foodalchemist.recipe_container.PUT', $kombi && ! $behaelter],
            ['schrittzeiten_abweichung', 'hinweis', 'Schrittzeiten weichen von den Feldern ab (Felder von Hand gesetzt): '.implode('; ', $abweichung).'. Mit zeiten_quelle=schritte zurück auf die Schritte.',
                'foodalchemist.recipes.PUT', $abweichung !== []],
        ];
    }

    /**
     * Kalte Küche: Temperatur „kalt“ (ohne warm/heiß) ODER vollständig erfasste Produktionsschritte, von denen keiner gart. Ohne Schritte und ohne
     * Temperatur gilt das Rezept nicht als kalt (lieber eine Lücke zu viel als ein still fehlendes Gerät).
     */
    public static function istKalteKueche(FoodAlchemistRecipe $r): bool
    {
        $temp = mb_strtolower((string) ($r->temperature ?? ''));
        if (preg_match('/kalt/u', $temp) === 1 && preg_match('/warm|hei(ß|ss)/u', $temp) !== 1) {
            return true;
        }
        $steps = \Illuminate\Support\Facades\DB::table('foodalchemist_recipe_steps')->where('recipe_id', $r->id)
            ->where('ebene', 'produktion')->whereNull('deleted_at')->get(['text', 'zeit_art']);
        // Nur vollständig erfasste Schritte (jeder mit Zeit-Art) sagen etwas über das Fehlen eines Garschritts aus.
        if ($steps->isEmpty() || $steps->contains(fn ($st) => $st->zeit_art === null)) {
            return false;
        }
        $texte = $steps->pluck('text');

        return ! $texte->contains(fn ($t) => preg_match(self::GAR_MUSTER, mb_strtolower((string) $t)) === 1);
    }

    /** Wortstämme eines Garschritts (Hitze im Spiel). */
    private const GAR_MUSTER = '/gar(en|t|zeit|stufe)|koch|brat|back|schmor|dämpf|dampf|dünst|frittier|grill|röst|blanchier|sied|pochier|erhitz|karamell|reduzier|einkoch|confit|sous.?vide|kombidämpfer|ivario|kipp|ofen|°c/u';

    private static function kg(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',');
    }

    /** @return array{code: string, ebene: string, schwere: string, was: string, wie: ?array} */
    private function luecke(string $code, string $ebene, string $schwere, string $was, ?string $tool): array
    {
        return [
            'code' => $code, 'ebene' => $ebene, 'schwere' => $schwere, 'was' => $was,
            'wie' => $tool !== null ? ['tool' => $tool] : null,
        ];
    }

    /**
     * Spec 50 · E-3 — {@see ReifeAdapter::sollAspekte()}.
     *
     * Die Schrittfolgen werden aus {@see BulkEnrichService::SCHRITTE} bzw. `SCHRITTE_VK`
     * ABGELEITET, nicht abgeschrieben: kommt ein Anreicherungs-Schritt dazu, taucht er hier
     * automatisch auf. Genau das ist der Unterschied zu einer gepflegten Markdown-Liste, die
     * still veraltet.
     *
     * `ebene` unterscheidet Basisrezept und Gericht, weil derselbe Code je Ebene ein anderes
     * Werkzeug hat (`recipes.PUT` vs. `verkaufsrezepte.PUT`) — und weil es Aspekte gibt, die
     * es nur am Gericht gibt (Portion, Darreichung, Aufschlagsklasse).
     */
    public function sollAspekte(): array
    {
        $br = 'foodalchemist.recipes.PUT';
        $vk = 'foodalchemist.verkaufsrezepte.PUT';
        $aspekt = fn (string $code, string $schwere, ?string $wie, string $ebene, ?string $bedingt = null) => array_filter([
            'code' => $code, 'schwere' => $schwere, 'wie' => $wie, 'ebene' => $ebene, 'bedingt' => $bedingt,
        ], fn ($v, $k) => $v !== null || $k === 'wie', ARRAY_FILTER_USE_BOTH);

        $aus = [];
        foreach (BulkEnrichService::SCHRITTE as $schritt) {
            $aus[] = $aspekt($schritt, 'wichtig', $schritt === 'garverlust' ? 'foodalchemist.recipe_ingredients.PUT' : $br, 'basisrezept');
        }
        foreach (BulkEnrichService::SCHRITTE_VK as $schritt) {
            $aus[] = $aspekt($schritt, 'wichtig', $vk, 'gericht');
        }

        // Beide Ebenen
        foreach (['basisrezept' => $br, 'gericht' => $vk] as $ebene => $tool) {
            $aus[] = $aspekt('work_time_min', 'blockiert', $tool, $ebene);
            $aus[] = $aspekt('lagerung', 'hinweis', $tool, $ebene);      // Weg-B-Befund 2
            $aus[] = $aspekt('steps', 'hinweis', 'foodalchemist.recipe_steps.PUT', $ebene);
            $aus[] = $aspekt('sensorik', 'hinweis', 'foodalchemist.recipe_sensorik.POST', $ebene);
            $aus[] = $aspekt('aromaanker', 'hinweis', null, $ebene);
            // Equipment haengt an Stammdaten, nicht am Rezept-Schreibpfad — kein Werkzeug.
            $aus[] = $aspekt('equipment', 'hinweis', null, $ebene);
        }

        $aus[] = $aspekt('default_station_id', 'wichtig', $br, 'basisrezept');
        // Spec Geräte/Ansatz §10a: Gerät, Ansatz und Schrittzeiten (nur Basisrezepte auf kg-Basis)
        $aus[] = $aspekt('geraetetyp', 'wichtig', $br, 'basisrezept');
        $aus[] = $aspekt('standardgeraet', 'hinweis', $br, 'basisrezept');
        $aus[] = $aspekt('topfgrenze_deckelt_geraet', 'wichtig', $br, 'basisrezept', 'batch_max_kg');
        $aus[] = $aspekt('schrittzeiten', 'wichtig', 'foodalchemist.recipe_steps.PUT', 'basisrezept');
        $aus[] = $aspekt('kombi_behaelter', 'wichtig', 'foodalchemist.recipe_container.PUT', 'basisrezept', 'kombidaempfer');
        $aus[] = $aspekt('schrittzeiten_abweichung', 'hinweis', $br, 'basisrezept', 'zeiten_quelle_manuell');
        $aus[] = $aspekt('mindestmenge', 'wichtig', $br, 'basisrezept');   // Wareneinsatz nach Bedarf (19.12.2026)
        $aus[] = $aspekt('haltbarmachung', 'hinweis', 'foodalchemist.recipe_haltbarmachungen.PUT', 'basisrezept', 'freigegebene_verfahren');   // Stufe 4
        $aus[] = $aspekt('default_station_id', 'wichtig', $br, 'gericht');   // Spec 83 B2: auch am Gericht (recipes.PUT gilt für beide Ebenen)

        // Nur am Gericht: die VK-Vorbedingungen (T2) und die Dichteklasse fuer den Behaelter.
        $aus[] = $aspekt('portion', 'blockiert', 'foodalchemist.recipe_darreichung.PUT', 'gericht');
        $aus[] = $aspekt('darreichung', 'blockiert', 'foodalchemist.recipe_darreichung.POST', 'gericht');
        $aus[] = $aspekt('aufschlagsklasse', 'wichtig', $vk, 'gericht');
        $aus[] = $aspekt('dichteklasse', 'wichtig', null, 'gericht');
        $aus[] = $aspekt('gp_im_gericht', 'wichtig', self::TOOL_GP_UMBAU, 'gericht');   // Gericht = nur Basisrezepte (17.11.2026)
        $aus[] = $aspekt('stueckgewicht_fehlt', 'wichtig', 'foodalchemist.gp_forms.PUT', 'basisrezept');   // Übergabe A1.5
        $aus[] = $aspekt('stueckgewicht_fehlt', 'wichtig', 'foodalchemist.gp_forms.PUT', 'gericht');

        // Aus der Datenqualitaets-Ampel gespiegelt — kein eigenes Werkzeug.
        foreach (['br_ek_null', 'br_ek_teil', 'br_anker_fehlt'] as $code) {
            $aus[] = $aspekt($code, 'wichtig', null, 'basisrezept', 'ampel');
        }
        foreach (['vk_ek_null', 'vk_ek_teil', 'vk_anker_fehlt', 'vk_servierform_unbestimmt'] as $code) {
            $aus[] = $aspekt($code, 'wichtig', null, 'gericht', 'ampel');
        }

        return $aus;
    }

}
