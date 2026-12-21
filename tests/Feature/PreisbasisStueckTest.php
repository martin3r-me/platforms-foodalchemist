<?php

use Illuminate\Support\Facades\DB;
use Platform\FoodAlchemist\Models\FoodAlchemistGp;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplier;
use Platform\FoodAlchemist\Models\FoodAlchemistSupplierItem;
use Platform\FoodAlchemist\Services\Necta\NectaAbgleichService;
use Platform\FoodAlchemist\Services\Necta\NectaQuelle;
use Platform\FoodAlchemist\Services\Preis\PreisbasisService;
use Platform\FoodAlchemist\Services\Preis\PriceService;
use Platform\FoodAlchemist\Support\PreisbasisAusBezeichnung;
use Platform\FoodAlchemist\Support\StammPaket;
use Platform\FoodAlchemist\Tests\Support\NectaAttrappe;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;
use Symfony\Component\Uid\UuidV7;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Preisbasis „je Stück“ (Dominique 21.12.2026): Delta Fleisch liefert 1,17 € je Stück für „Kartoffelwaffel, ST (85 GR)“, Necta führt
 * den Karton mit 48 Stk. Gespeichert wird der Preis je Bestelleinheit (56,16 €), der gelieferte Wert bleibt in price_geliefert.
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    config(['foodalchemist.master_team_id' => $this->rootTeam->id]);
    $this->delta = FoodAlchemistSupplier::create(['team_id' => null, 'legacy_id' => 7123, 'name' => 'Delta Fleisch', 'stamm_class' => StammPaket::PAKET]);
    $this->artikel = fn (string $bez, ?float $qty, ?string $einheit, ?int $legacy = null) => FoodAlchemistSupplierItem::create([
        'team_id' => null, 'legacy_id' => $legacy, 'supplier_id' => $this->delta->id, 'designation' => $bez, 'qty' => $qty,
        'unit_code' => $einheit, 'ordering_unit' => 'ST', 'stamm_class' => StammPaket::PAKET]);
    $this->necta = fn (int $itemId, int $legacy, float $preis) => DB::table('foodalchemist_prices')->insertGetId([
        'uuid' => (string) UuidV7::generate(), 'team_id' => $this->rootTeam->id, 'legacy_id' => $legacy, 'supplier_item_id' => $itemId,
        'status' => '0', 'price' => $preis, 'price_partial' => $preis, 'status_valid_from' => '2026-10-01 00:00:00', 'is_blocked' => false,
        'created_at' => now(), 'updated_at' => now()]);
});

it('Regel: nur Bestelleinheit ST mit „, ST (85 GR)“ und Karton-Menge ist ein Stückpreis', function () {
    $r = fn (string $bez, ?float $qty, ?string $einheit, ?string $be = 'ST') => PreisbasisAusBezeichnung::stueckJeBestelleinheit($bez, $qty, $einheit, $be);
    expect($r('Kartoffelwaffel, ST (85 GR)', 48, 'Stk'))->toBe(48.0)
        ->and($r('Kartoffelwaffel, ST (85 GR)', 4.08, 'kg'))->toBe(48.0)
        ->and($r('Edelstahlgabel 103 mm, ST (2 GR)', 100, 'Stk'))->toBe(100.0)
        ->and($r('Absolute chocolate Törtchen, ST (90 GR)', 0.09, 'kg'))->toBeNull()        // genau ein Stück
        ->and($r('Acryl-Ständer, ST (295 GR)', 1, 'Stk'))->toBeNull()
        ->and($r('TK TdP Kartoffelwaffel 48x85g', 48, 'Stk'))->toBeNull()                  // kein Delta-Muster
        ->and($r('Kartoffelwaffel, ST (85 GR)', 4.5, 'kg'))->toBeNull()                    // kein Vielfaches
        // live 21.12.: Bestelleinheit KG = Preis je kg, PK/KT = Preis je Packung → nie umrechnen
        ->and($r('Deutsche Markenbutter, ST (250 GR)', 1, 'kg', 'KG'))->toBeNull()
        ->and($r('Salami Salamella Napoli Picante, ST (500 GR)', 1, 'kg', 'KG'))->toBeNull()
        ->and($r('Gänseleber-Pralinen-Erdbeer, ST (20 GR)', 10, 'Stk', 'PK'))->toBeNull()
        ->and($r('Kartoffelwaffel, ST (85 GR)', 48, 'Stk', null))->toBeNull();
});

it('Modell erkennt beim Anlegen; Entscheidung von Hand bleibt bei späteren Änderungen stehen', function () {
    $waffel = ($this->artikel)('Kartoffelwaffel, ST (85 GR)', 48, 'Stk');
    expect($waffel->fresh()->preisbasis)->toBe('stueck')->and((float) $waffel->fresh()->stueck_je_bestelleinheit)->toBe(48.0)
        ->and($waffel->fresh()->preisbasis_quelle)->toBe('erkannt');

    app(PreisbasisService::class)->setzen($waffel->fresh(), 'bestelleinheit');
    $waffel->fresh()->update(['qty' => 24]);
    expect($waffel->fresh()->preisbasis)->toBeNull()->and($waffel->fresh()->preisbasis_quelle)->toBe('manuell');
});

it('Bestand: Trefferliste lesend, anwenden nur mit IDs; Necta-Preis × 48, gelieferter Wert bleibt, Hand-Preis unberührt', function () {
    $waffel = ($this->artikel)('Kartoffelwaffel, ST (85 GR)', 48, 'Stk', 401984);
    DB::table('foodalchemist_supplier_items')->where('id', $waffel->id)->update(['preisbasis' => null, 'preisbasis_quelle' => null, 'stueck_je_bestelleinheit' => null]);
    $necta = ($this->necta)($waffel->id, 5001, 1.17);
    DB::table('foodalchemist_price_history')->insert(['uuid' => (string) UuidV7::generate(), 'supplier_item_id' => $waffel->id, 'team_id' => $this->rootTeam->id,
        'legacy_id' => 5000, 'status' => '0', 'price' => 1.14, 'quelle' => 'necta_historie', 'created_at' => now(), 'updated_at' => now()]);
    $hand = DB::table('foodalchemist_prices')->insertGetId(['uuid' => (string) UuidV7::generate(), 'team_id' => $this->rootTeam->id, 'legacy_id' => null,
        'supplier_item_id' => $waffel->id, 'status' => '0', 'price' => 56.16, 'is_blocked' => false, 'created_at' => now(), 'updated_at' => now()]);

    $svc = app(PreisbasisService::class);
    $lesend = $svc->bestand();
    expect($lesend['kandidaten'])->toBe(1)->and($lesend['liste'][0]['id'])->toBe($waffel->id)
        ->and((float) DB::table('foodalchemist_prices')->where('id', $necta)->value('price'))->toBe(1.17);   // nichts geändert
    expect(fn () => $svc->bestand(null, true))->toThrow(InvalidArgumentException::class);

    $r = $svc->bestand([$waffel->id], true);
    $p = DB::table('foodalchemist_prices')->where('id', $necta)->first();
    expect($r['angewendet'])->toBe(1)->and($r['preise_neu_gerechnet'])->toBe(2)
        ->and((float) $p->price)->toBe(56.16)->and((float) $p->price_geliefert)->toBe(1.17)
        ->and((float) DB::table('foodalchemist_price_history')->where('legacy_id', 5000)->value('price'))->toBe(54.72)
        ->and((float) DB::table('foodalchemist_prices')->where('id', $hand)->value('price'))->toBe(56.16)
        ->and(DB::table('foodalchemist_prices')->where('id', $hand)->value('price_geliefert'))->toBeNull();

    // idempotent; zurück auf Bestelleinheit stellt den gelieferten Wert wieder her
    expect($svc->preiseNeuRechnen($waffel->id))->toBe(0);
    $svc->setzen($waffel->fresh(), 'bestelleinheit');
    $p = DB::table('foodalchemist_prices')->where('id', $necta)->first();
    expect((float) $p->price)->toBe(1.17)->and($p->price_geliefert)->toBeNull();

    // Vergleichspreis je Stück stimmt nach der Umrechnung
    $svc->setzen($waffel->fresh(), 'stueck', 48);
    $vp = app(PriceService::class)->vergleichspreis($waffel->fresh(), (float) DB::table('foodalchemist_prices')->where('id', $necta)->value('price'));
    expect(round($vp['value'], 2))->toBe(1.17)->and($vp['unit'])->toBe('€/Stk');
});

it('Necta-Abgleich rechnet neue und geänderte Preise eines Stückpreis-Artikels um, ohne Dauer-Diff', function () {
    $waffel = ($this->artikel)('Kartoffelwaffel, ST (85 GR)', 48, 'Stk', 36000001);
    $alt = ($this->necta)($waffel->id, 900, 1.14);
    DB::table('foodalchemist_prices')->where('id', $alt)->update(['price' => 54.72, 'price_geliefert' => 1.14]);
    $attrappe = new NectaAttrappe([
        'suppliers' => [['id' => 7123, 'name' => 'Delta Fleisch']],
        'supplier-items' => [NectaAttrappe::artikel(36000001, 7123, 'Kartoffelwaffel, ST (85 GR)', ['quantity' => 48, 'unitId' => 1005])],
        'supplier-item-prices' => [NectaAttrappe::preis(900, 36000001, 1.17, ['statusValidFrom' => '2026-10-01T00:00:00'])],
        'supplier-item-allergens' => [], 'supplier-item-nutritional-values' => [], 'supplier-item-declaration-substances' => [],
    ], [36000001 => 7123]);
    $this->app->instance(NectaQuelle::class, $attrappe);

    app(NectaAbgleichService::class)->lauf(1, ['pause_ms' => 0, 'seit' => '2026-01-01T00:00:00']);
    $p = DB::table('foodalchemist_prices')->where('id', $alt)->first();
    $h = DB::table('foodalchemist_price_history')->where('price_id', $alt)->first();
    expect((float) $p->price)->toBe(56.16)->and((float) $p->price_geliefert)->toBe(1.17)
        ->and((float) $h->price)->toBe(54.72)->and((float) $h->price_geliefert)->toBe(1.14);

    // zweiter Lauf mit gleichem Necta-Wert: kein Update, keine weitere Historie
    $r = app(NectaAbgleichService::class)->lauf(1, ['pause_ms' => 0, 'seit' => '2026-01-01T00:00:00']);
    expect($r['zaehler']['preise_aktualisiert'])->toBe(0)
        ->and(DB::table('foodalchemist_price_history')->where('price_id', $alt)->count())->toBe(1);
});

it('Prüfung: Artikel unter 10 % des GP-Durchschnitts, mit Regel-Kennzeichen', function () {
    $gp = FoodAlchemistGp::create(['team_id' => null, 'gp_key' => 'kartoffelwaffel_tk_85g', 'name' => 'Kartoffelwaffel: TK, 85 g pro Stück', 'status' => 'approved', 'stamm_class' => StammPaket::PAKET]);
    $chefs = FoodAlchemistSupplier::create(['team_id' => null, 'name' => 'Chefs Culinar', 'stamm_class' => StammPaket::PAKET]);
    $waffel = ($this->artikel)('Kartoffelwaffel, ST (85 GR)', 48, 'Stk', 401984);
    DB::table('foodalchemist_supplier_items')->where('id', $waffel->id)->update(['preisbasis' => null, 'preisbasis_quelle' => null, 'stueck_je_bestelleinheit' => null]);
    $tdp = FoodAlchemistSupplierItem::create(['team_id' => null, 'supplier_id' => $chefs->id, 'designation' => 'TK TdP Kartoffelwaffel 48x85g',
        'qty' => 48, 'unit_code' => 'Stk', 'stamm_class' => StammPaket::PAKET]);
    foreach ([$waffel, $tdp] as $la) {
        DB::table('foodalchemist_supplier_item_structures')->insert(['uuid' => (string) UuidV7::generate(), 'supplier_item_id' => $la->id, 'gp_id' => $gp->id,
            'created_at' => now(), 'updated_at' => now()]);
    }
    ($this->necta)($waffel->id, 5001, 1.17);
    ($this->necta)($tdp->id, 5002, 46.24);

    $r = app(PreisbasisService::class)->pruefen($this->rootTeam);
    expect($r['treffer'])->toBe(1)->and($r['regel_stueck'])->toBe(1)
        ->and($r['liste'][0]['id'])->toBe($waffel->id)->and($r['liste'][0]['regel_stueck'])->toBe(48.0)
        ->and($r['liste'][0]['anteil_pct'])->toBe(2.5);   // 0,0244 €/Stk zu 0,9633 €/Stk
});
