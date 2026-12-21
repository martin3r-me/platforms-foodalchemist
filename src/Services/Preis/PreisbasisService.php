<?php

namespace Platform\FoodAlchemist\Services\Preis;

use Illuminate\Support\Facades\DB;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistGp;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItem;
use Platform\FoodAlchemist\Support\PreisbasisAusBezeichnung;

/**
 * Preisbasis „je Stück“ (Dominique 21.12.2026). Gespeichert wird immer der Preis je Bestelleinheit: Liefert der Lieferant
 * (über Necta) den Preis je Stück, rechnet der Import ihn × `stueck_je_bestelleinheit` um und hält den gelieferten Wert in
 * `price_geliefert`. So rechnen Rezept-EK, Bestellung, Mindestmenge und Gebinde-Rest unverändert mit dem Karton.
 *
 * Umgerechnet werden nur Necta-Stände (Preiszeilen mit legacy_id, Historie aus Necta); Preise von Hand oder aus Dateien
 * gelten wie eingegeben je Bestelleinheit.
 */
class PreisbasisService
{
    public const STUECK = 'stueck';

    /** Historie-Quellen, die Necta-Werte tragen (umzurechnen). */
    public const NECTA_HISTORIE = ['necta_abgleich', 'necta_historie', 'necta_eingestellt'];

    /**
     * Artikel-Spalten aus der Erkennungsregel. Eine Entscheidung von Hand (`preisbasis_quelle` manuell) bleibt stehen.
     *
     * @return array{preisbasis?: ?string, preisbasis_quelle?: ?string, stueck_je_bestelleinheit?: ?float}
     */
    public static function erkannteSpalten(?string $bezeichnung, mixed $qty, ?string $einheit, ?string $bestelleinheit, ?string $quelle = null): array
    {
        if ($quelle === 'manuell') {
            return [];
        }
        $n = PreisbasisAusBezeichnung::stueckJeBestelleinheit($bezeichnung, $qty, $einheit, $bestelleinheit);

        return $n === null
            ? ['preisbasis' => null, 'preisbasis_quelle' => null, 'stueck_je_bestelleinheit' => null]
            : ['preisbasis' => self::STUECK, 'preisbasis_quelle' => 'erkannt', 'stueck_je_bestelleinheit' => $n];
    }

    /** Faktor Stückpreis → Preis je Bestelleinheit eines Artikels (Modell oder Zeile), sonst null. */
    public static function faktor(object $item): ?float
    {
        $n = $item->stueck_je_bestelleinheit ?? null;

        return ($item->preisbasis ?? null) === self::STUECK && $n !== null && (float) $n > 0 ? (float) $n : null;
    }

    public function faktorFuer(int $itemId): ?float
    {
        $item = DB::table('foodalchemist_supplier_items')->where('id', $itemId)->first(['preisbasis', 'stueck_je_bestelleinheit']);

        return $item === null ? null : self::faktor($item);
    }

    /**
     * Necta-Preiszeile in den Preis je Bestelleinheit umrechnen (price_geliefert = gelieferter Wert). Ohne Faktor bleibt der
     * Preis, price_geliefert ist NULL.
     *
     * @param  array<string,mixed>  $zeile
     * @return array<string,mixed>
     */
    public static function umrechnen(array $zeile, ?float $faktor): array
    {
        $preis = $zeile['price'] ?? null;
        if ($faktor === null || $preis === null || $preis === '') {
            return ['price_geliefert' => null] + $zeile;
        }

        return ['price' => round((float) $preis * $faktor, 4), 'price_geliefert' => round((float) $preis, 4)] + $zeile;
    }

    /**
     * Necta-Stände eines Artikels nach seiner aktuellen Preisbasis neu rechnen (idempotent: Grundlage ist der gelieferte Wert,
     * price_geliefert ?? price). Nach jeder Änderung der Preisbasis aufrufen.
     *
     * @return int geänderte Zeilen (Preise + Historie)
     */
    public function preiseNeuRechnen(int $itemId): int
    {
        $faktor = $this->faktorFuer($itemId);
        $n = 0;
        $tabellen = [
            'foodalchemist_prices' => fn ($q) => $q->whereNotNull('legacy_id'),
            'foodalchemist_price_history' => fn ($q) => $q->whereIn('quelle', self::NECTA_HISTORIE),
        ];
        foreach ($tabellen as $tabelle => $necta) {
            $zeilen = $necta(DB::table($tabelle)->where('supplier_item_id', $itemId)->whereNotNull('price'))
                ->get(['id', 'price', 'price_geliefert']);
            foreach ($zeilen as $z) {
                $geliefert = (float) ($z->price_geliefert ?? $z->price);
                $soll = $faktor === null ? ['price' => round($geliefert, 4), 'price_geliefert' => null]
                    : ['price' => round($geliefert * $faktor, 4), 'price_geliefert' => round($geliefert, 4)];
                $ist = ['price' => round((float) $z->price, 4), 'price_geliefert' => $z->price_geliefert === null ? null : round((float) $z->price_geliefert, 4)];
                if ($soll != $ist) {
                    DB::table($tabelle)->where('id', $z->id)->update($soll + ['updated_at' => now()]);
                    $n++;
                }
            }
        }
        if ($n > 0) {
            // wie der Necta-Abgleich nach einer Preisänderung: Zubehör an Darreichungen gezielt neu rechnen
            app(\Platform\FoodAlchemist\Services\Rezept\DarreichungService::class)->nachLaPreisAenderung($itemId);
        }

        return $n;
    }

    /**
     * Preisbasis von Hand setzen (bleibt bei späteren Importen stehen) und die Necta-Stände neu rechnen.
     *
     * @param  ?string  $basis  stueck | bestelleinheit
     * @return array{preisbasis: ?string, stueck_je_bestelleinheit: ?float, preise_neu_gerechnet: int}
     */
    public function setzen(FoodAlchemistSupplierItem $item, string $basis, ?float $stueck = null): array
    {
        if (! in_array($basis, [self::STUECK, 'bestelleinheit'], true)) {
            throw new \InvalidArgumentException('preisbasis muss stueck oder bestelleinheit sein.');
        }
        if ($basis === self::STUECK) {
            $stueck ??= PreisbasisAusBezeichnung::stueckJeBestelleinheit($item->designation, FoodAlchemistSupplierItem::mengeVon($item), $item->unit_code, $item->ordering_unit)
                ?? ($item->unit_code === 'Stk' ? FoodAlchemistSupplierItem::mengeVon($item) : null);
            if ($stueck === null || $stueck <= 0) {
                throw new \InvalidArgumentException('Stück je Bestelleinheit fehlt (stueck_je_bestelleinheit angeben).');
            }
        }
        DB::table('foodalchemist_supplier_items')->where('id', $item->id)->update([
            'preisbasis' => $basis === self::STUECK ? self::STUECK : null, 'preisbasis_quelle' => 'manuell',
            'stueck_je_bestelleinheit' => $basis === self::STUECK ? round($stueck, 3) : null, 'updated_at' => now(),
        ]);

        return ['preisbasis' => $basis === self::STUECK ? self::STUECK : null, 'stueck_je_bestelleinheit' => $basis === self::STUECK ? round($stueck, 3) : null,
            'preise_neu_gerechnet' => $this->preiseNeuRechnen((int) $item->id)];
    }

    /**
     * Prüfung „Preis je Basis-Einheit unter X % des Grundprodukt-Durchschnitts“ (Standard 10 %): lieferbare Artikel mit aktivem
     * Preis an freigegebenen GPs des Teams, Vergleichspreis wie überall ({@see PriceService::vergleichspreis}). Der Durchschnitt
     * zählt die übrigen Artikel desselben GP in derselben Einheit (mindestens einer). `regel_stueck` = die Erkennungsregel greift.
     *
     * @return array{schwelle_pct: float, artikel_geprueft: int, gps_geprueft: int, treffer: int, je_lieferant: list<array{supplier_id:int, supplier:string, treffer:int}>, regel_stueck: int, liste: list<array<string,mixed>>}
     */
    public function pruefen(Team $team, float $schwelle = 0.10, int $limit = 100): array
    {
        $prices = app(PriceService::class);
        $gpIds = FoodAlchemistGp::visibleToTeam($team)->where('status', 'approved')->pluck('id');
        $zeilen = collect();
        foreach ($gpIds->chunk(2000) as $teil) {
            $q = DB::table('foodalchemist_supplier_items as i')
                ->join('foodalchemist_supplier_item_structures as st', 'st.supplier_item_id', '=', 'i.id')
                ->leftJoin('foodalchemist_suppliers as s', 's.id', '=', 'i.supplier_id')
                ->whereIn('st.gp_id', $teil->all())->whereNull('i.deleted_at')->where('i.is_discontinued', false)
                ->where(fn ($w) => $w->whereNull('i.lieferstatus')->orWhere('i.lieferstatus', '!=', 'eingestellt'))
                ->select(['i.id', 'i.designation', 'i.supplier_id', 's.name as supplier', 'i.qty', 'i.qty_korrigiert', 'i.abtropfgewicht',
                    'i.unit_code', 'i.ordering_unit', 'i.preisbasis', 'i.stueck_je_bestelleinheit', 'st.gp_id'])
                ->selectSub($prices->activePriceSubquery('i.id', $team), 'preis');
            $zeilen = $zeilen->concat($q->get());
        }
        $mitPreis = $zeilen->map(function ($z) use ($prices) {
            $v = $prices->vergleichspreis($z, $z->preis !== null ? (float) $z->preis : null);
            $z->vp = $v['value'] ?? null;
            $z->vp_einheit = $v['unit'] ?? null;

            return $z;
        })->filter(fn ($z) => $z->vp !== null && $z->vp > 0)->values();

        $gruppen = $mitPreis->groupBy(fn ($z) => $z->gp_id.'|'.$z->vp_einheit);
        $treffer = [];
        foreach ($gruppen as $gruppe) {
            if ($gruppe->count() < 2) {
                continue;
            }
            $summe = $gruppe->sum('vp');
            foreach ($gruppe as $z) {
                $schnitt = ($summe - $z->vp) / ($gruppe->count() - 1);   // Durchschnitt der übrigen Artikel
                if ($schnitt > 0 && $z->vp < $schwelle * $schnitt) {
                    $treffer[] = ['id' => (int) $z->id, 'designation' => $z->designation, 'supplier_id' => (int) $z->supplier_id,
                        'supplier' => (string) $z->supplier, 'gp_id' => (int) $z->gp_id, 'ek' => round((float) $z->preis, 4),
                        'vergleichspreis' => round($z->vp, 4), 'einheit' => $z->vp_einheit, 'gp_durchschnitt' => round($schnitt, 4),
                        'anteil_pct' => round($z->vp / $schnitt * 100, 1), 'n_im_gp' => $gruppe->count(),
                        'preisbasis' => $z->preisbasis,
                        'regel_stueck' => PreisbasisAusBezeichnung::stueckJeBestelleinheit($z->designation, FoodAlchemistSupplierItem::mengeVon($z), $z->unit_code, $z->ordering_unit)];
                }
            }
        }
        usort($treffer, fn ($a, $b) => $a['anteil_pct'] <=> $b['anteil_pct']);
        $jeLieferant = collect($treffer)->groupBy('supplier_id')
            ->map(fn ($g, $id) => ['supplier_id' => (int) $id, 'supplier' => $g->first()['supplier'], 'treffer' => $g->count()])
            ->sortByDesc('treffer')->values()->all();

        return ['schwelle_pct' => round($schwelle * 100, 1), 'artikel_geprueft' => $mitPreis->count(), 'gps_geprueft' => $gruppen->keys()->map(fn ($k) => explode('|', $k)[0])->unique()->count(),
            'treffer' => count($treffer), 'je_lieferant' => $jeLieferant,
            'regel_stueck' => count(array_filter($treffer, fn ($t) => $t['regel_stueck'] !== null)),
            'liste' => array_slice($treffer, 0, $limit)];
    }

    /**
     * Bestand: Artikel, für die die Erkennungsregel „je Stück“ greift, deren Preisbasis aber noch nicht gesetzt ist (ohne
     * Entscheidung von Hand). Trefferliste lesend; `anwenden` setzt genau die übergebenen IDs und rechnet ihre Necta-Stände um.
     *
     * @param  list<int>|null  $ids
     * @return array{kandidaten: int, liste: list<array<string,mixed>>, angewendet?: int, preise_neu_gerechnet?: int}
     */
    public function bestand(?array $ids = null, bool $anwenden = false, int $limit = 500): array
    {
        $kandidaten = [];
        DB::table('foodalchemist_supplier_items')->whereNull('deleted_at')
            ->where('designation', 'like', '%, ST (%')->where(fn ($w) => $w->whereNull('preisbasis_quelle')->orWhere('preisbasis_quelle', '!=', 'manuell'))
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('id')->select(['id', 'designation', 'supplier_id', 'qty', 'qty_korrigiert', 'unit_code', 'ordering_unit', 'preisbasis', 'stueck_je_bestelleinheit'])
            ->chunk(5000, function ($teil) use (&$kandidaten) {
                foreach ($teil as $z) {
                    $n = PreisbasisAusBezeichnung::stueckJeBestelleinheit($z->designation, FoodAlchemistSupplierItem::mengeVon($z), $z->unit_code, $z->ordering_unit);
                    if ($n !== null && ($z->preisbasis !== self::STUECK || (float) $z->stueck_je_bestelleinheit !== (float) $n)) {
                        $kandidaten[] = ['id' => (int) $z->id, 'designation' => $z->designation, 'supplier_id' => (int) $z->supplier_id,
                            'qty' => $z->qty !== null ? (float) $z->qty : null, 'unit_code' => $z->unit_code, 'stueck_je_bestelleinheit' => $n];
                    }
                }
            });
        $out = ['kandidaten' => count($kandidaten), 'liste' => array_slice($kandidaten, 0, $limit)];
        if (! $anwenden) {
            return $out;
        }
        if ($ids === null) {
            throw new \InvalidArgumentException('anwenden nur mit ausdrücklicher ID-Liste.');
        }
        $preise = 0;
        foreach ($kandidaten as $k) {
            DB::table('foodalchemist_supplier_items')->where('id', $k['id'])->update(['preisbasis' => self::STUECK, 'preisbasis_quelle' => 'erkannt',
                'stueck_je_bestelleinheit' => $k['stueck_je_bestelleinheit'], 'updated_at' => now()]);
            $preise += $this->preiseNeuRechnen($k['id']);
        }

        return $out + ['angewendet' => count($kandidaten), 'preise_neu_gerechnet' => $preise];
    }
}
