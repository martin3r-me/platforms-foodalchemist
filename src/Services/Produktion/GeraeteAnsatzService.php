<?php

namespace Platform\FoodAlchemist\Services\Produktion;

use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistProductionStation;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabKochequipment;
use Platform\FoodAlchemist\Support\Profiltraeger;

/**
 * Spec „Geräte, Ansatz und Arbeitszeit je Arbeitsschritt" §6 — welches Gerät, welcher Ansatz, wie viele Durchgänge.
 *
 * Die Zahl der Durchgänge ergibt sich aus den Geräten, die die Küche wirklich hat:
 *  1. Gerätetypen des Rezepts (Pivot recipe_equipment, nur Typen mit Kapazitätsart) → Varianten, die das Teamprofil ausdrücklich
 *     als vorhanden führt (Zeile mit status vorhanden; Standardausstattung zählt hier NICHT).
 *  2. Ansatz je Variante: Volumen = volumen_l × Füllgrad (Standard 80 %) × Dichte (Dichteklasse, sonst 1,0 + Hinweis);
 *     Einschübe (Kombidämpfer) = über die GN-Behälter des Rezepts ({@see kombiDurchgaenge}). Danach gedeckelt durch die
 *     technische Höchstmenge am Rezept (`batch_max_kg`) und das Posten-Limit.
 *  3. Gewählt wird die kleinste Variante, deren Ansatz die Menge in einem Durchgang schafft, sonst die größte.
 *  4. Kein passendes Gerät: die ganze Menge in einem Ansatz (1 Durchgang je Lauf), Hinweis „Gerät fehlt". Testbefund 19.12.2026:
 *     der Ertrag (bei necta-Rezepten ~1 kg Bezugsmenge) als Ansatz ergab 540 Durchgänge für 600 kg. Eine technische Höchstmenge
 *     (batch_max_kg) oder ein Posten-Limit deckelt weiterhin.
 *
 * Der Team-Standard („Topf-Deckel", default_topf_deckel_kg) zählt nicht mehr (E10). Mehrere gleiche Geräte gleichzeitig
 * (Parallelbetrieb) kommen später (E6): gerechnet wird nacheinander.
 */
class GeraeteAnsatzService
{
    public const FUELLGRAD_STANDARD = 80;

    /** GN 1/1 = 530 × 325 mm — Bezugsfläche für die Einschübe. */
    private const GN11_FLAECHE_MM2 = 530 * 325;

    /** @var array<string, \Illuminate\Support\Collection> Teamprofil-Varianten je Team (je Anfrage zwischengespeichert). */
    private array $profilCache = [];

    private array $statusCache = [];

    public function __construct(private readonly RezeptBehaelterRechnung $behaelter) {}

    /**
     * @return array{geraet:?string, geraet_id:?int, variante:?string, variante_id:?int, kapazitaet_art:?string, kapazitaet_info:?string,
     *   ansatz_kg:?float, durchgaenge:int, zuschlag_je_durchgang_min:float, fuellgrad_pct:?int, dichte:?float, deckel:?array,
     *   quelle:string, kandidaten:list<array<string,mixed>>, hinweise:list<string>}
     */
    public function waehle(Team $team, FoodAlchemistRecipe $recipe, float $mengeKg, ?FoodAlchemistProductionStation $station = null): array
    {
        $mengeKg = max(0.0, $mengeKg);
        if (self::istZukauf($recipe)) {
            // Testbefund 19.12.2026: Zukaufware wird nicht produziert — kein Gerät, kein Deckel, ein Vorgang für die ganze Menge
            return ['geraet' => null, 'geraet_id' => null, 'variante' => null, 'variante_id' => null, 'kapazitaet_art' => null,
                'kapazitaet_info' => null, 'ansatz_kg' => $mengeKg > 0 ? round($mengeKg, 3) : null, 'durchgaenge' => 1,
                'zuschlag_je_durchgang_min' => 0.0, 'fuellgrad_pct' => null, 'dichte' => null, 'fuellfaktor' => null, 'fuellmenge_kg' => null, 'deckel' => null,
                'quelle' => 'zukauf', 'kandidaten' => [], 'hinweise' => []];
        }
        $hinweise = [];
        $kandidaten = $this->kandidaten($team, $recipe, $station, $hinweise, $mengeKg);

        if ($kandidaten === []) {
            return $this->ohneGeraet($recipe, $mengeKg, $station, $hinweise);
        }

        usort($kandidaten, fn ($a, $b) => [$a['ansatz_kg'], $a['groesse']] <=> [$b['ansatz_kg'], $b['groesse']]);
        $gewaehlt = null;
        foreach ($kandidaten as $k) {
            if ($k['ansatz_kg'] + 1e-6 >= $mengeKg) {
                $gewaehlt = $k;
                break;
            }
        }
        $gewaehlt ??= $kandidaten[array_key_last($kandidaten)];
        $durchgaenge = $gewaehlt['durchgaenge_fest'] ?? ($mengeKg > 0 ? max(1, (int) ceil($mengeKg / $gewaehlt['ansatz_kg'] - 1e-9)) : 1);

        return [
            'geraet' => $gewaehlt['typ'], 'geraet_id' => $gewaehlt['typ_id'],
            'variante' => $gewaehlt['variante'], 'variante_id' => $gewaehlt['variante_id'],
            'kapazitaet_art' => $gewaehlt['art'], 'kapazitaet_info' => $gewaehlt['info'],
            'ansatz_kg' => round($gewaehlt['ansatz_kg'], 3), 'durchgaenge' => $durchgaenge,
            // Füllmenge je Durchgang: was real in das Gerät kommt (Ertrag je Durchgang × Füllfaktor)
            'fuellfaktor' => $gewaehlt['fuellfaktor'],
            'fuellmenge_kg' => round(($mengeKg > 0 ? min($gewaehlt['ansatz_kg'], $mengeKg / $durchgaenge) : $gewaehlt['ansatz_kg']) * $gewaehlt['fuellfaktor'], 3),
            'zuschlag_je_durchgang_min' => $gewaehlt['zuschlag'], 'fuellgrad_pct' => $gewaehlt['fuellgrad_pct'],
            'dichte' => $gewaehlt['dichte'], 'deckel' => $gewaehlt['deckel'], 'quelle' => 'geraet',
            'kandidaten' => array_map(fn ($k) => ['variante' => $k['variante'], 'variante_id' => $k['variante_id'], 'geraet' => $k['typ'],
                'ansatz_kg' => round($k['ansatz_kg'], 3), 'info' => $k['info']], $kandidaten),
            'hinweise' => array_values(array_unique(array_merge($hinweise, $gewaehlt['hinweise']))),
        ];
    }

    /**
     * Standardansatz: Standard-Gerätetyp des Rezepts → größte Variante im Teamprofil, sonst die größte globale Variante.
     * Ohne Standardtyp: die größte Variante aller Gerätetypen des Rezepts. Ein Durchgang.
     *
     * @return array<string, mixed>|null  wie {@see waehle}, NULL ohne Gerätetyp mit Kapazität
     */
    public function standard(Team $team, FoodAlchemistRecipe $recipe): ?array
    {
        $typen = $this->rezeptTypen($recipe);
        if ($typen->isEmpty()) {
            return null;
        }
        $std = $typen->firstWhere('ist_standard', true);
        $pool = $std !== null ? collect([$std]) : $typen;
        $hinweise = [];
        $team_ = $this->teamVarianten($team)->whereIn('parent_id', $pool->pluck('id'));
        $global = false;
        if ($team_->isEmpty()) {
            $team_ = FoodAlchemistVocabKochequipment::visibleToTeam($team)->whereIn('parent_id', $pool->pluck('id'))
                ->where('is_inactive', false)->get();
            $global = true;
        }
        $beste = null;
        foreach ($team_ as $v) {
            $typ = $pool->firstWhere('id', $v->parent_id);
            $k = $this->kandidat($team, $recipe, $typ, $v, null, 0.0, $hinweise);
            if ($k !== null && ($beste === null || $k['ansatz_kg'] > $beste['ansatz_kg'])) {
                $beste = $k;
            }
        }
        if ($beste === null) {
            return null;
        }

        return [
            'geraet' => $beste['typ'], 'geraet_id' => $beste['typ_id'], 'variante' => $beste['variante'], 'variante_id' => $beste['variante_id'],
            'kapazitaet_art' => $beste['art'], 'kapazitaet_info' => $beste['info'], 'ansatz_kg' => round($beste['ansatz_kg'], 3),
            'ansatz_geraet_kg' => round($beste['ansatz_geraet_kg'], 3),   // ohne Topfgrenze (REIFE „Topfgrenze deckelt Gerät“)
            'fuellfaktor' => $beste['fuellfaktor'], 'fuellmenge_kg' => round($beste['ansatz_kg'] * $beste['fuellfaktor'], 3),
            'durchgaenge' => 1, 'zuschlag_je_durchgang_min' => $beste['zuschlag'], 'fuellgrad_pct' => $beste['fuellgrad_pct'],
            'dichte' => $beste['dichte'], 'deckel' => $beste['deckel'], 'quelle' => $global ? 'global' : 'teamprofil',
            'kandidaten' => [], 'hinweise' => array_values(array_unique(array_merge($hinweise, $beste['hinweise'],
                $global ? ['Standardgerät nicht im Teamprofil — gerechnet mit der größten globalen Variante.'] : []))),
        ];
    }

    /**
     * Spec §6.1 (E4/E5): Durchgänge im Kombidämpfer über GN-Behälter und Einschübe. Wiederverwendbar (später Regeneration).
     *
     * Behälter: beim Zweck `garen` zuerst der Garbehälter, sonst der Abfüllbehälter; sonst der Behälter des Zwecks.
     * Anzahl aus der vorhandenen Behälter-Rechnung. Einschübe je Behälter aus Format (Fläche relativ zu GN 1/1) und Höhe
     * (bis 65 mm = 1, bis 100 = 2, bis 150 = 3, darüber 4); belegt = ⌈Behälter × Fläche⌉ × Höhenfaktor.
     *
     * @return array{durchgaenge:?int, behaelter:?string, behaelter_anzahl:?int, kg_je_behaelter:?float, einschuebe_je_behaelter:?float,
     *   einschuebe_belegt:?int, einschuebe_variante:int, ansatz_kg:?float, zweck:?string, hinweise:list<string>}
     */
    public function kombiDurchgaenge(Team $team, FoodAlchemistRecipe $recipe, float $mengeKg, string $zweck, int $einschuebeVariante, float $maxFlaeche = 1.0): array
    {
        $leer = ['durchgaenge' => null, 'behaelter' => null, 'behaelter_anzahl' => null, 'kg_je_behaelter' => null,
            'einschuebe_je_behaelter' => null, 'einschuebe_belegt' => null, 'einschuebe_variante' => $einschuebeVariante,
            'ansatz_kg' => null, 'zweck' => null, 'hinweise' => []];
        $reihe = $zweck === 'garen' ? ['garen', 'abfuellen'] : [$zweck];
        $bedarf = null;
        $genutzt = null;
        foreach ($reihe as $z) {
            $b = $this->behaelter->fuerRezeptZweck($team, $recipe, $z, max($mengeKg, 0.001));
            if ($b !== null && ($b['berechenbar'] ?? false) && ($b['varianten'][0] ?? null) !== null) {
                [$bedarf, $genutzt] = [$b, $z];
                break;
            }
        }
        if ($bedarf === null || $einschuebeVariante <= 0) {
            return ['hinweise' => [sprintf('Behälter fehlt: „%s" hat keinen Behälter zum Garen (oder Abfüllen) — Kombidämpfer nicht berechenbar.', $recipe->name)]] + $leer;
        }
        // Testbefund 20.12.2026: der am Rezept hinterlegte Behälter bestimmt die Kapazität — nicht die Variante mit den wenigsten
        // Behältern aus der Rangliste (die war oft GN 2/1). Passt er nicht ins Gerät (GN 2/1 im 1/1-Gerät), die beste Variante, die passt.
        $passt = function (array $v) use ($team, $maxFlaeche): bool {
            $c = $v['container_id'] !== null ? $this->behaelter->behaelter($team, (int) $v['container_id']) : null;

            return $this->einschubMass($c)[0] <= $maxFlaeche + 1e-6;
        };
        $varianten = $bedarf['varianten'];
        $referenz = collect($varianten)->first(fn ($v) => ($v['ist_referenz'] ?? false) === true);
        $basis = $referenz !== null && $passt($referenz) ? $referenz : collect($varianten)->first($passt);
        if ($basis === null) {
            return ['hinweise' => [sprintf('Behälter passt nicht: „%s" — der Garbehälter ist größer als GN %s, das Gerät fasst ihn nicht.',
                $recipe->name, $maxFlaeche >= 2 ? '2/1' : '1/1')]] + $leer;
        }
        $c = $basis['container_id'] !== null ? $this->behaelter->behaelter($team, (int) $basis['container_id']) : null;
        [$flaeche, $hoehe, $formatHinweise] = $this->einschubMass($c);
        if ($referenz !== null && $basis !== $referenz) {
            $formatHinweise[] = sprintf('Garbehälter „%s" passt nicht ins Gerät — gerechnet mit „%s".', $referenz['behaelter'], $basis['behaelter']);
        }
        $anzahl = (int) $basis['anzahl'];
        $belegt = (int) ceil($anzahl * $flaeche - 1e-9) * $hoehe;
        $durchgaenge = $mengeKg > 0 ? max(1, (int) ceil($belegt / $einschuebeVariante - 1e-9)) : 1;
        $reihenJeDurchgang = intdiv($einschuebeVariante, $hoehe);
        $ansatz = $flaeche > 0 ? floor($reihenJeDurchgang / $flaeche + 1e-9) * (float) $basis['kg_je_behaelter'] : null;

        return [
            'durchgaenge' => $durchgaenge, 'behaelter' => $basis['behaelter'], 'behaelter_anzahl' => $anzahl,
            'kg_je_behaelter' => (float) $basis['kg_je_behaelter'], 'einschuebe_je_behaelter' => round($flaeche * $hoehe, 2),
            'einschuebe_belegt' => $belegt, 'einschuebe_variante' => $einschuebeVariante,
            'ansatz_kg' => $ansatz !== null && $ansatz > 0 ? round($ansatz, 3) : null, 'zweck' => $genutzt, 'hinweise' => $formatHinweise,
        ];
    }

    /**
     * Varianten der Rezept-Gerätetypen im Teamprofil, mit Ansatz.
     *
     * @param  list<string>  $hinweise
     * @return list<array<string, mixed>>
     */
    private function kandidaten(Team $team, FoodAlchemistRecipe $recipe, ?FoodAlchemistProductionStation $station, array &$hinweise, float $mengeKg): array
    {
        $typen = $this->rezeptTypen($recipe);
        if ($typen->isEmpty()) {
            $hinweise[] = sprintf('Gerät fehlt: „%s" hat keinen Gerätetyp mit Kapazität — gerechnet mit einem Ansatz für die ganze Menge.', $recipe->name);

            return [];
        }
        $varianten = $this->teamVarianten($team)->whereIn('parent_id', $typen->pluck('id'));
        // Entscheid Dominique 19.12.2026: Typ im Teamprofil vorhanden (oder Standardausstattung), aber keine Größe angehakt →
        // mit der Standardgröße des Typs rechnen statt „Gerät fehlt“.
        $mitGroesse = $varianten->pluck('parent_id')->unique();
        $ohne = $typen->reject(fn ($t) => $mitGroesse->contains($t->id));
        if ($ohne->isNotEmpty()) {
            $status = $this->teamTypStatus($team);
            foreach ($ohne as $t) {
                if (($status[(int) $t->id] ?? null) !== 'vorhanden') {
                    continue;
                }
                $v = $this->standardGroesse($team, $t);
                if ($v !== null) {
                    $varianten->push($v);
                    $hinweise[] = sprintf('Größe nicht gepflegt: %s ist im Teamprofil vorhanden, aber ohne Größe — gerechnet mit der Standardgröße %s.', $t->name, $v->name);
                }
            }
        }
        if ($varianten->isEmpty()) {
            $hinweise[] = sprintf('Gerät fehlt: keine Variante von %s im Teamprofil angehakt — gerechnet mit einem Ansatz für die ganze Menge.',
                $typen->pluck('name')->implode(', '));

            return [];
        }
        $raus = [];
        foreach ($varianten as $v) {
            $k = $this->kandidat($team, $recipe, $typen->firstWhere('id', $v->parent_id), $v, $station, $mengeKg, $hinweise);
            if ($k !== null) {
                $raus[] = $k;
            }
        }

        return $raus;
    }

    /** @param  list<string>  $hinweise */
    private function kandidat(Team $team, FoodAlchemistRecipe $recipe, ?object $typ, object $v, ?FoodAlchemistProductionStation $station, float $mengeKg, array &$hinweise): ?array
    {
        if ($typ === null) {
            return null;
        }
        $art = $typ->kapazitaet_art;
        $eigene = [];
        $durchgaengeFest = null;
        $fuellgrad = null;
        $dichte = null;
        $fuellfaktor = 1.0;
        if ($art === GeraeteKatalogService::ART_EINSCHUEBE) {
            // Testbefund 20.12.2026: auch im Kombidämpfer liegt die FÜLLMENGE (Rohmasse vor Garverlust) in den Behältern, nicht der Ertrag —
            // Behälter und Einschübe aus Menge × Füllfaktor, die Kapazität zurück in Ertrags-kg (÷ Füllfaktor), wie bei Kipper und iVario.
            // Den Füllgrad des Gerätetyps nicht zusätzlich: die Füllgrenze steckt schon im Nutzvolumen der Behälter.
            $ff = $this->fuellfaktor($recipe);
            $fuellfaktor = $ff['faktor'];
            // GN 2/1 passt nur in 2/1-Geräte (Variante „…-2/1“); 1/1-Geräte fassen höchstens GN 1/1
            $maxFlaeche = preg_match('~-\s*2/1~', (string) $v->name) ? 2.0 : 1.0;
            $k = $this->kombiDurchgaenge($team, $recipe, ($mengeKg > 0 ? $mengeKg : (float) ($recipe->yield_kg ?? 1)) * $fuellfaktor, 'garen', (int) ($v->einschuebe ?? 0), $maxFlaeche);
            if ($k['durchgaenge'] === null || $k['ansatz_kg'] === null) {
                $hinweise = array_merge($hinweise, $k['hinweise']);

                return null;
            }
            $ansatz = (float) $k['ansatz_kg'] / $fuellfaktor;
            $durchgaengeFest = $mengeKg > 0 ? $k['durchgaenge'] : null;
            $eigene = $k['hinweise'];
            if ($ff['unsicher']) {
                $eigene[] = sprintf('Füllmenge unsicher: „%s" hat Zutaten ohne Gewicht — gerechnet mit Füllfaktor 1 (Füllmenge = Ertrag).', $recipe->name);
            }
            $info = sprintf('%d Einschübe · %d × %s', (int) $v->einschuebe, $k['behaelter_anzahl'], $k['behaelter'])
                .($fuellfaktor > 1.0 ? ' ÷ '.rtrim(rtrim(number_format($fuellfaktor, 2, ',', ''), '0'), ',').' Füllfaktor' : '');
        } else {
            $volumen = (float) ($v->volumen_l ?? 0);
            if ($volumen <= 0) {
                return null;
            }
            $fuellgrad = $typ->fuellgrad_pct !== null ? (int) $typ->fuellgrad_pct : self::FUELLGRAD_STANDARD;
            $dichte = BehaelterRechner::DICHTE[$recipe->dichteklasse ?? ''] ?? null;
            // Testbefund 19.12.2026: die Herkunft der Dichte gehört in die Ausgabe (Dichteklasse des Rezepts oder Ersatzwert 1,0)
            $herkunft = $dichte !== null ? 'Dichteklasse '.$recipe->dichteklasse : 'ohne Dichteklasse';
            if ($dichte === null) {
                $eigene[] = sprintf('Dichte fehlt: „%s" ohne Dichteklasse — gerechnet mit 1,0 kg/l.', $recipe->name);
                $dichte = 1.0;
            }
            // Plausibilitätstest 19.12.2026: das Gerät fasst die FÜLLMENGE (Rohmasse vor Garverlust), nicht den Ertrag.
            $ff = $this->fuellfaktor($recipe);
            $fuellfaktor = $ff['faktor'];
            $ansatz = $volumen * $fuellgrad / 100 * $dichte / $fuellfaktor;
            $info = sprintf('%s × %d %% × %s kg/l (%s)', GeraeteKatalogService::kapazitaetText($v, $art), $fuellgrad,
                rtrim(rtrim(number_format($dichte, 2, ',', ''), '0'), ','), $herkunft)
                .($fuellfaktor > 1.0 ? ' ÷ '.rtrim(rtrim(number_format($fuellfaktor, 2, ',', ''), '0'), ',').' Füllfaktor' : '');
            if ($ff['unsicher']) {
                $eigene[] = sprintf('Füllmenge unsicher: „%s" hat Zutaten ohne Gewicht — gerechnet mit Füllfaktor 1 (Füllmenge = Ertrag).', $recipe->name);
            }
        }

        $ansatzGeraet = $ansatz;
        $deckel = $this->deckel($recipe, $station);
        if ($deckel !== null && $deckel['wert'] < $ansatz) {
            $ansatz = $deckel['wert'];
            $durchgaengeFest = null;     // die Höchstmenge bestimmt die Durchgänge, nicht die Einschübe
        } else {
            $deckel = null;
        }

        return ['typ' => (string) $typ->name, 'typ_id' => (int) $typ->id, 'variante' => (string) $v->name, 'variante_id' => (int) $v->id,
            'art' => $art, 'groesse' => (float) ($v->volumen_l ?? $v->einschuebe ?? 0), 'ansatz_kg' => $ansatz, 'ansatz_geraet_kg' => $ansatzGeraet, 'info' => $info,
            'zuschlag' => (float) ($typ->zuschlag_je_durchgang_min ?? 0), 'fuellgrad_pct' => $fuellgrad, 'dichte' => $dichte, 'fuellfaktor' => $fuellfaktor,
            'deckel' => $deckel, 'durchgaenge_fest' => $durchgaengeFest, 'hinweise' => $eigene];
    }

    /**
     * Kein Gerät: die ganze Menge in einem Ansatz (ein Durchgang je Lauf), gedeckelt durch Höchstmenge/Posten-Limit.
     * Nicht mehr der Ertrag: der ist bei Bezugsrezepten die Rechengröße (~1 kg), kein Topf (Testbefund 19.12.2026, #2860: 540 Durchgänge).
     */
    private function ohneGeraet(FoodAlchemistRecipe $recipe, float $mengeKg, ?FoodAlchemistProductionStation $station, array $hinweise): array
    {
        $ansatz = $mengeKg > 0 ? $mengeKg : null;
        $deckel = $this->deckel($recipe, $station);
        if ($deckel !== null && ($ansatz === null || $deckel['wert'] < $ansatz)) {
            $ansatz = $deckel['wert'];
        } else {
            $deckel = null;
        }
        $durchgaenge = $ansatz !== null && $mengeKg > 0 ? max(1, (int) ceil($mengeKg / $ansatz - 1e-9)) : 1;

        return ['geraet' => null, 'geraet_id' => null, 'variante' => null, 'variante_id' => null, 'kapazitaet_art' => null,
            'kapazitaet_info' => null, 'ansatz_kg' => $ansatz !== null ? round($ansatz, 3) : null, 'durchgaenge' => $durchgaenge,
            'zuschlag_je_durchgang_min' => 0.0, 'fuellgrad_pct' => null, 'dichte' => null, 'fuellfaktor' => null, 'fuellmenge_kg' => null, 'deckel' => $deckel,
            'quelle' => $deckel !== null ? 'deckel' : 'ohne_geraet', 'kandidaten' => [], 'hinweise' => $hinweise];
    }

    /**
     * Zukauf-Basisrezept (gekaufte Ware, {@see \Platform\FoodAlchemist\Services\Rezept\ZukaufBasisrezeptService}).
     * Zukauf ist: „Zukauf“ im Namen (auch „(TK, Zukauf)“, nicht „(Teil-Zukauf)“) ODER Fertigungstiefe convenience mit höchstens einer Zutat.
     * Testbefund 19.12.2026: convenience allein reicht nicht — „Bavarois: Klassisch“ (Pulver + Sahne + Wasser) ist convenience,
     * wird aber in der Küche im Planetenrührwerk aufgeschlagen und braucht Gerät und Durchgänge.
     */
    public static function istZukauf(FoodAlchemistRecipe $recipe): bool
    {
        if ($recipe->is_sales_recipe) {
            return false;
        }
        // 23.12.2026: über ZukaufMarker — „(Teil-Zukauf)“ ist KEIN Zukauf (der Bindestrich ist eine Wortgrenze, \bZukauf\b traf ihn).
        if (\Platform\FoodAlchemist\Support\ZukaufMarker::istZukauf((string) $recipe->name)) {
            return true;
        }

        return $recipe->production_depth === 'convenience' && $recipe->ingredients()->count() <= 1;
    }

    /** Technische Höchstmenge am Rezept und Posten-Limit — der kleinere gilt. @return array{wert:float, quelle:string}|null */
    private function deckel(FoodAlchemistRecipe $recipe, ?FoodAlchemistProductionStation $station): ?array
    {
        $caps = array_filter([
            ['wert' => (float) ($recipe->batch_max_kg ?? 0), 'quelle' => 'recipe'],
            ['wert' => (float) ($station?->batch_max_kg ?? 0), 'quelle' => 'station'],
        ], fn ($c) => $c['wert'] > 0);
        usort($caps, fn ($a, $b) => $a['wert'] <=> $b['wert']);

        return $caps[0] ?? null;
    }

    /**
     * Gerätetypen des Rezepts mit Kapazitätsart, samt Füllgrad und Standard-Kennzeichen aus dem Pivot.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function rezeptTypen(FoodAlchemistRecipe $recipe): \Illuminate\Support\Collection
    {
        if (! $recipe->exists) {
            return collect();
        }

        return DB::table('foodalchemist_recipe_equipment as re')
            ->join('foodalchemist_vocab_kitchen_equipment as e', 'e.id', '=', 're.equipment_id')
            ->where('re.recipe_id', $recipe->id)->whereNull('e.deleted_at')->whereNull('e.parent_id')->whereNotNull('e.kapazitaet_art')
            ->get(['e.id', 'e.name', 'e.kapazitaet_art', 'e.zuschlag_je_durchgang_min', 're.fuellgrad_pct', 're.ist_standard'])
            ->map(function ($z) {
                $z->ist_standard = (bool) $z->ist_standard;

                return $z;
            });
    }

    /**
     * Standardgröße je Gerätetyp (Entscheid 19.12.2026), wenn ein Team den Typ hat, aber keine Größe angehakt ist.
     * Wert = Liter bzw. Einschübe GN 1/1; gewählt wird die sichtbare Variante, die dem Wert am nächsten liegt.
     */
    public const STANDARD_GROESSE = [
        'topf' => 20, 'ivario' => 100, 'kippbratpfanne' => 150, 'kochkessel' => 100,
        'kombidaempfer' => 10, 'kuechenmaschineplanetenruehrwerk' => 20, 'thermomix' => 2,
    ];

    private function standardGroesse(Team $team, object $typ): ?FoodAlchemistVocabKochequipment
    {
        $alle = FoodAlchemistVocabKochequipment::visibleToTeam($team)->where('parent_id', $typ->id)->where('is_inactive', false)->get();
        $mass = fn ($v) => (float) ($typ->kapazitaet_art === GeraeteKatalogService::ART_EINSCHUEBE ? ($v->einschuebe ?? 0) : ($v->volumen_l ?? 0));
        $alle = $alle->filter(fn ($v) => $mass($v) > 0)->sortBy($mass)->values();
        if ($alle->isEmpty()) {
            return null;
        }
        $ziel = self::STANDARD_GROESSE[\Platform\FoodAlchemist\Support\Text::falte((string) $typ->name, \Platform\FoodAlchemist\Support\Text::KOMPAKT)] ?? null;
        if ($ziel === null) {
            return $alle->get(intdiv($alle->count() - 1, 2));   // ohne Vorgabe: die mittlere Größe
        }

        return $alle->sortBy(fn ($v) => [abs($mass($v) - $ziel), $mass($v)])->first();
    }

    /** Wirksamer Status der Gerätetypen im Teamprofil (vorhanden auch über Standardausstattung). @return array<int, string> */
    private function teamTypStatus(Team $team): array
    {
        // Direkt aus der Tabelle (wie teamVarianten), nicht über TeamProfilService: der hängt selbst an Produktion (Kreis-Abhängigkeit).
        return $this->statusCache[(string) $team->id] ??= (function () use ($team) {
            $gepflegt = DB::table('foodalchemist_team_profile_equipment')->where(Profiltraeger::team($team)->schluessel())
                ->whereNull('deleted_at')->pluck('status', 'equipment_id')->map(fn ($s) => (string) $s)->all();
            $standard = DB::table('foodalchemist_vocab_kitchen_equipment')->whereNull('deleted_at')->whereNull('parent_id')
                ->where('is_standard', true)->pluck('id')->all();
            foreach ($standard as $id) {
                if (($gepflegt[(int) $id] ?? 'unbekannt') === 'unbekannt') {
                    $gepflegt[(int) $id] = 'vorhanden';   // Standardausstattung gilt ohne Gegenangabe als vorhanden
                }
            }

            return $gepflegt;
        })();
    }

    /** Ausdrücklich angehakte Varianten des Teamprofils (status vorhanden, Varianten sichtbar und aktiv). */
    private function teamVarianten(Team $team): \Illuminate\Support\Collection
    {
        return $this->profilCache[(string) $team->id] ??= (function () use ($team) {
            $ids = DB::table('foodalchemist_team_profile_equipment')->where(Profiltraeger::team($team)->schluessel())
                ->whereNull('deleted_at')->where('status', 'vorhanden')->pluck('equipment_id');

            return $ids->isEmpty() ? collect() : FoodAlchemistVocabKochequipment::visibleToTeam($team)->whereNotNull('parent_id')
                ->where('is_inactive', false)->whereIn('id', $ids)->get();
        })();
    }

    /**
     * Füllfaktor = Rohmasse (Spalte recipes.rohmasse_kg aus dem Recompute, wie yield_kg) ÷ Ertrag (manuell vor berechnet).
     * Rohmasse NULL bei vorhandenem Ertrag = eine Zutat ohne Gewicht → Faktor 1, unsicher. Zunehmende Rezepte (Reis) → ≥ 1 gedeckelt.
     *
     * @return array{faktor: float, unsicher: bool}
     */
    private function fuellfaktor(FoodAlchemistRecipe $recipe): array
    {
        $ertrag = (float) ($recipe->yield_kg_manual ?? $recipe->yield_kg ?? 0);
        if ($recipe->rohmasse_kg === null || $ertrag <= 0) {
            return ['faktor' => 1.0, 'unsicher' => $ertrag > 0 && $recipe->yield_kg !== null];
        }

        return ['faktor' => round(max(1.0, (float) $recipe->rohmasse_kg / $ertrag), 3), 'unsicher' => false];
    }

    /** Cache leeren (Tests, nach Teamprofil-Änderung in derselben Anfrage). */
    public function vergiss(): void
    {
        $this->profilCache = [];
        $this->statusCache = [];
    }

    /**
     * Format und Höhe eines GN-Behälters → [Fläche relativ zu GN 1/1, Höhenfaktor, Hinweise].
     *
     * @return array{0: float, 1: int, 2: list<string>}
     */
    private function einschubMass(?object $c): array
    {
        $hinweise = [];
        $laenge = (float) ($c->laenge_mm ?? 0);
        $breite = (float) ($c->breite_mm ?? 0);
        if ($laenge > 0 && $breite > 0) {
            $flaeche = round($laenge * $breite / self::GN11_FLAECHE_MM2, 2);
            $flaeche = abs($flaeche - round($flaeche)) < 0.05 ? round($flaeche) : $flaeche;   // 1/1, 2/1 glatt
        } else {
            $flaeche = 1.0;
            $hinweise[] = sprintf('Behälter „%s" ohne Format — gerechnet als GN 1/1.', $c->name ?? '?');
        }
        $tiefe = (float) ($c->tiefe_mm ?? 0);
        if ($tiefe <= 0) {
            $hinweise[] = sprintf('Behälter „%s" ohne Höhe — gerechnet mit 1 Einschub.', $c->name ?? '?');
        }
        $hoehe = match (true) {
            $tiefe <= 65 => 1,
            $tiefe <= 100 => 2,
            $tiefe <= 150 => 3,
            default => 4,
        };

        return [max(0.01, (float) $flaeche), $hoehe, $hinweise];
    }
}
