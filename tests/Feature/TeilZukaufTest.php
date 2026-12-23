<?php

use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipeIngredient;
use Platform\FoodAlchemist\Models\FoodAlchemistVocabEinheit;
use Platform\FoodAlchemist\Services\Conformance\RecipeConformanceAdapter;
use Platform\FoodAlchemist\Services\Matching\MatchHeuristics;
use Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService;
use Platform\FoodAlchemist\Services\Rezept\RecipeService;
use Platform\FoodAlchemist\Services\Rezept\ZukaufBasisrezeptService;
use Platform\FoodAlchemist\Support\TeilZukaufPruefung;
use Platform\FoodAlchemist\Support\ZukaufMarker;
use Platform\FoodAlchemist\Tests\Support\SeedsTeamHierarchy;
use Platform\FoodAlchemist\Tests\TestCase;

uses(TestCase::class, SeedsTeamHierarchy::class);

/**
 * Namenszusatz „(Teil-Zukauf)“ (Dominique 23.12.2026, BR §1.5a): ein Fertigprodukt ist die Basis, von uns verfeinert.
 * Fällig ab 50 % Fertigprodukt-Masse ohne Leitungswasser; „(Teil-Zukauf)“ ist KEIN Zukauf (Falle \bZukauf\b).
 */
beforeEach(function () {
    $this->seedTeamHierarchy();
    $this->actingAs($this->makeUser($this->rootTeam));
    foreach ([['g', 'Gramm', 'mass', 1, null], ['ml', 'Milliliter', 'volume', null, 1], ['stk', 'Stück', 'count', null, null]] as [$slug, $de, $dim, $g, $ml]) {
        FoodAlchemistVocabEinheit::firstOrCreate(['slug' => $slug], ['team_id' => $this->rootTeam->id, 'display_de' => $de, 'dimension' => $dim,
            'default_in_g' => $g, 'default_in_ml' => $ml]);
    }
    $this->gp = function (string $name, string $wg, array $attrs = []) {
        return tap($this->makeGp($this->rootTeam, $name))->update(['commodity_group_code' => $wg, ...$attrs]);
    };
    // Rezept mit Zeilen [text, gp|recipe|null, menge, einheit]
    $this->rezept = function (string $name, array $zeilen, array $attrs = []): FoodAlchemistRecipe {
        $r = $this->makeRecipe($this->rootTeam, $name, ['status' => 'draft', ...$attrs]);
        foreach ($zeilen as $i => [$text, $ziel, $menge, $einheit]) {
            FoodAlchemistRecipeIngredient::create(['team_id' => $this->rootTeam->id, 'recipe_id' => $r->id, 'position' => $i + 1,
                'raw_text' => $text, 'quantity' => (string) $menge,
                'gp_id' => $ziel instanceof \Platform\FoodAlchemist\Models\FoodAlchemistGp ? $ziel->id : null,
                'referenced_recipe_id' => $ziel instanceof FoodAlchemistRecipe ? $ziel->id : null,
                'unit_vocab_id' => FoodAlchemistVocabEinheit::where('slug', $einheit)->value('id')]);
        }

        return $r->fresh();
    };
    $this->befunde = fn (FoodAlchemistRecipe $r) => collect(app(RecipeConformanceAdapter::class)->deterministischeBefunde($this->rootTeam, (int) $r->id))
        ->where('paragraph', '§1.5a')->values();
});

it('Marker: „(Teil-Zukauf)“ ist kein Zukauf, die Altformen bleiben Zukauf', function () {
    $ist = fn (string $name) => GeraeteAnsatzService::istZukauf($this->makeRecipe($this->rootTeam, $name, ['production_depth' => null]));

    expect($ist('Béarnaise: Estragon-Kerbel (Teil-Zukauf)'))->toBeFalse()
        ->and($ist('Jus: Rind (Zukauf)'))->toBeTrue()
        ->and($ist('Brot: Brötchen, 70 g (TK, Zukauf)'))->toBeTrue()
        ->and($ist('Brot: Dinkel (vegan, TK, Zukauf)'))->toBeTrue()
        ->and(ZukaufMarker::aus('Béarnaise: Estragon-Kerbel (Teil-Zukauf)'))->toBe(ZukaufMarker::TEIL_ZUKAUF)
        ->and(ZukaufMarker::aus('Brot: Dinkel (vegan, TK, Zukauf)'))->toBe(ZukaufMarker::ZUKAUF)
        ->and(ZukaufMarker::aus('Béarnaise: Estragon-Kerbel'))->toBeNull()
        ->and(ZukaufMarker::mit('Jus: Braten (vegan) (Zukauf)', ZukaufMarker::TEIL_ZUKAUF))->toBe('Jus: Braten (vegan) (Teil-Zukauf)')
        ->and(ZukaufMarker::teilZukaufFormRichtig('Jus: Braten (vegan) (Teil-Zukauf)'))->toBeTrue()
        ->and(ZukaufMarker::teilZukaufFormRichtig('Jus: Braten (vegan, Teil-Zukauf)'))->toBeFalse()
        ->and(ZukaufMarker::teilZukaufFormRichtig('Jus: Braten (Teil-Zukauf) (Zukauf)'))->toBeFalse();
});

it('Nachbau Rezept 588: 990 g Fertighollandaise mit Kräutern, Essig und Pfeffer → Zusatz fällig, Hinweis mit Vorschlag', function () {
    $hollandaise = ($this->gp)('Sauce Hollandaise: konserviert', '13');
    $r = ($this->rezept)('Béarnaise: Estragon-Kerbel', [
        ['Sauce Hollandaise', $hollandaise, 990, 'g'],
        ['Estragon', ($this->gp)('Estragon: frisch', '03'), 10, 'g'],
        ['Kerbel', ($this->gp)('Kerbel: frisch', '03'), 10, 'g'],
        ['Estragonessig', ($this->gp)('Essig: Estragon', '11'), 20, 'ml'],
        ['Pfeffer', ($this->gp)('Pfeffer: schwarz, gemahlen', '10'), 1, 'g'],
    ], ['production_depth' => 'teilfertig']);

    expect(TeilZukaufPruefung::faellig($r))->toBeTrue()
        ->and(round(TeilZukaufPruefung::anteil($r)['anteil'], 2))->toBe(0.96)
        ->and(TeilZukaufPruefung::nameMitZusatz($r))->toBe('Béarnaise: Estragon-Kerbel (Teil-Zukauf)')
        ->and(($this->befunde)($r))->toHaveCount(1)
        ->and(($this->befunde)($r)[0]['vorschlag'])->toBe('Béarnaise: Estragon-Kerbel (Teil-Zukauf)')
        ->and(($this->befunde)($r)[0]['schweregrad'])->toBe('weich')
        ->and($r->fresh()->name)->toBe('Béarnaise: Estragon-Kerbel');   // nur Hinweis, keine Umbenennung

    // mit Zusatz und teilfertig: kein Hinweis
    $r->forceFill(['name' => 'Béarnaise: Estragon-Kerbel (Teil-Zukauf)'])->save();
    expect(($this->befunde)($r->fresh()))->toHaveCount(0);
});

it('Chutney mit 15 g Ingwerpaste → nicht fällig; trägt es den Zusatz trotzdem, kommt ein Hinweis', function () {
    $r = ($this->rezept)('Chutney: Mango', [
        ['Mango', ($this->gp)('Mango: frisch', '02'), 600, 'g'],
        ['Zucker', ($this->gp)('Zucker: weiß', '10'), 150, 'g'],
        ['Essig', ($this->gp)('Essig: Weißwein', '11'), 85, 'ml'],
        ['Ingwerpaste', ($this->gp)('Ingwerpaste', '13'), 15, 'g'],
    ], ['production_depth' => 'teilfertig']);

    expect(TeilZukaufPruefung::faellig($r))->toBeFalse()
        ->and(($this->befunde)($r))->toHaveCount(0);

    $r->forceFill(['name' => 'Chutney: Mango (Teil-Zukauf)'])->save();
    $b = ($this->befunde)($r->fresh());
    expect($b)->toHaveCount(1)->and($b[0]['vorschlag'])->toBe('Chutney: Mango');
});

it('Saucenpulver mit viel Leitungswasser → fällig (Wasser zählt nicht mit)', function () {
    $wasser = ($this->gp)('Leitungswasser (neutral)', '12', ['is_platzhalter' => true, 'main_ingredient_slug' => 'platzhalter_leitungswasser']);
    $r = ($this->rezept)('Sauce: Rahm', [
        ['Saucenpulver hell', ($this->gp)('Sauce: Rahm, Pulver', '13'), 100, 'g'],
        ['Wasser', $wasser, 1000, 'ml'],
        ['Sahne', ($this->gp)('Sahne: 30 %', '05'), 80, 'ml'],
    ]);

    expect(round(TeilZukaufPruefung::anteil($r)['anteil'], 2))->toBe(0.56)
        ->and(TeilZukaufPruefung::faellig($r))->toBeTrue();
});

it('Jus auf Basis von „Jus: Grundjus (Zukauf)“ → fällig', function () {
    $grundjus = ($this->rezept)('Jus: Grundjus (Zukauf)', [['Jus-Basis', ($this->gp)('Jus: Basis, Pulver', '13'), 100, 'g']], ['production_depth' => 'convenience']);
    $r = ($this->rezept)('Jus: Rotwein', [
        ['Grundjus', $grundjus, 1000, 'g'],
        ['Rotwein', ($this->gp)('Rotwein: trocken', '12'), 200, 'ml'],
        ['Schalotte', ($this->gp)('Schalotte: frisch', '01'), 50, 'g'],
    ]);

    expect(TeilZukaufPruefung::faellig($r))->toBeTrue()
        ->and(\Platform\FoodAlchemist\Support\FertigungstiefeAusInhalt::ableiten($r))->toBe('teilfertig');
});

it('Püree aus TK-Gemüse → nicht fällig, obwohl das Feld teilfertig ist', function () {
    $r = ($this->rezept)('Püree: Erbse', [
        ['Erbsen TK', ($this->gp)('Erbsen: TK', '01', ['condition' => 'TK']), 900, 'g'],
        ['Butter', ($this->gp)('Butter', '05'), 100, 'g'],
    ], ['production_depth' => 'teilfertig']);

    expect(\Platform\FoodAlchemist\Support\FertigungstiefeAusInhalt::ableiten($r))->toBe('teilfertig')
        ->and(TeilZukaufPruefung::faellig($r))->toBeFalse()
        ->and(($this->befunde)($r))->toHaveCount(0);
});

it('Menge ohne Masse (Stück ohne Gewicht) → kein Urteil statt geraten', function () {
    $r = ($this->rezept)('Sauce: Test', [
        ['Fertigsauce', ($this->gp)('Sauce: Fertig', '13'), 500, 'g'],
        ['Zitrone', ($this->gp)('Zitrone: frisch', '02'), 2, 'stk'],
    ]);

    expect(TeilZukaufPruefung::anteil($r))->toBeNull()
        ->and(TeilZukaufPruefung::faellig($r))->toBeNull()
        ->and(($this->befunde)($r))->toHaveCount(0);
});

it('Zukauf-Rezept und Gericht: nie fällig', function () {
    $zukauf = ($this->rezept)('Sauce: Hollandaise (Zukauf)', [['Hollandaise', ($this->gp)('Sauce Hollandaise: konserviert', '13'), 1000, 'g']], ['production_depth' => 'convenience']);

    expect(TeilZukaufPruefung::faellig($zukauf))->toBeFalse()
        ->and(($this->befunde)($zukauf))->toHaveCount(0);
});

it('Schwelle aus der Konfiguration: 60 % macht die Rahmsauce (56 %) nicht mehr fällig', function () {
    config(['foodalchemist.conformance.teil_zukauf_anteil_min' => 0.60]);
    $r = ($this->rezept)('Sauce: Rahm 2', [
        ['Saucenpulver', ($this->gp)('Sauce: Rahm, Pulver 2', '13'), 100, 'g'],
        ['Sahne', ($this->gp)('Sahne: 30 % 2', '05'), 80, 'ml'],
    ]);

    expect(TeilZukaufPruefung::faellig($r))->toBeFalse();
});

it('Form: falsche Schreibweisen und Feld ≠ teilfertig geben je einen Hinweis', function () {
    $hollandaise = ($this->gp)('Sauce Hollandaise: konserviert', '13');
    $zeilen = [['Hollandaise', $hollandaise, 900, 'g'], ['Kräuter', ($this->gp)('Estragon: frisch', '03'), 20, 'g']];

    $komma = ($this->rezept)('Jus: Braten (vegan, Teil-Zukauf)', $zeilen, ['production_depth' => 'teilfertig']);
    $doppelt = ($this->rezept)('Jus: Braten (Teil-Zukauf) (Zukauf)', $zeilen, ['production_depth' => 'teilfertig']);
    $feld = ($this->rezept)('Jus: Kalb (Teil-Zukauf)', $zeilen, ['production_depth' => 'from_scratch']);

    expect(($this->befunde)($komma)->pluck('feld')->all())->toBe(['name'])
        ->and(($this->befunde)($doppelt)->pluck('feld')->all())->toBe(['name'])
        ->and(($this->befunde)($doppelt)[0]['vorschlag'])->toBe('Jus: Braten (Teil-Zukauf)')
        ->and(($this->befunde)($feld)->pluck('feld')->all())->toBe(['production_depth']);
});

it('KI-Prüfung: ein §1.5-Befund über „(Teil-Zukauf)“ gilt als Hausentscheidung', function () {
    $a = app(RecipeConformanceAdapter::class);

    expect($a->istBekannteAusnahme(['paragraph' => '§1.5', 'feld' => 'name', 'begruendung' => 'Klammerzusatz „(Teil-Zukauf)“ ist nicht im Vokabular.', 'vorschlag' => '']))->toBeTrue()
        ->and($a->istBekannteAusnahme(['paragraph' => '§1.5', 'feld' => 'name', 'begruendung' => 'Klammerzusatz „(fein)“ ist nicht im Vokabular.', 'vorschlag' => '']))->toBeFalse();
});

it('Suche: bestehendFuerGp findet „(Teil-Zukauf)“ nicht; istBasisrezeptZeile erkennt ihn sicher', function () {
    $ware = ($this->gp)('Sauce Hollandaise: konserviert', '13');
    $teil = ($this->rezept)('Sauce: Hollandaise (Teil-Zukauf)', [['Hollandaise', $ware, 1000, 'g']]);

    expect(app(ZukaufBasisrezeptService::class)->bestehendFuerGp($this->rootTeam, (int) $ware->id))->toBeNull();
    $zukauf = ($this->rezept)('Sauce: Hollandaise (Zukauf)', [['Hollandaise', $ware, 1000, 'g']]);
    expect(app(ZukaufBasisrezeptService::class)->bestehendFuerGp($this->rootTeam, (int) $ware->id)?->id)->toBe($zukauf->id)
        ->and(app(MatchHeuristics::class)->istBasisrezeptZeile('Béarnaise: Estragon-Kerbel (Teil-Zukauf)'))->toBeTrue()
        ->and(app(MatchHeuristics::class)->istBasisrezeptZeile('Hollandaise, konserviert (Teil-Zukauf)'))->toBeTrue();
});

it('Dubletten: „Jus: Rind“, „… (Teil-Zukauf)“ und „… (Zukauf)“ bleiben drei Rezepte, ein exakter Treffer gewinnt', function () {
    $selbst = $this->makeRecipe($this->rootTeam, 'Jus: Rind');
    $teil = $this->makeRecipe($this->rootTeam, 'Jus: Rind (Teil-Zukauf)');
    $zukauf = $this->makeRecipe($this->rootTeam, 'Jus: Rind (Zukauf)');
    $rs = app(RecipeService::class);

    expect($rs->findByTokenSet($this->rootTeam, 'Jus: Rind')?->id)->toBe($selbst->id)
        ->and($rs->findByTokenSet($this->rootTeam, 'Jus: Rind (Teil-Zukauf)')?->id)->toBe($teil->id)
        ->and($rs->findByTokenSet($this->rootTeam, 'Jus: Rind (Zukauf)')?->id)->toBe($zukauf->id)
        ->and($rs->findByTokenSetMitReife($this->rootTeam, 'Jus: Rind (Teil-Zukauf)')['recipe']->id ?? null)->toBe($teil->id);
});

it('Namens-KI: „Name putzen“ behält das Kennzeichen', function () {
    expect(ZukaufMarker::uebertrage('bearnaise estragon kerbel (Teil-Zukauf)', 'Béarnaise: Estragon-Kerbel'))->toBe('Béarnaise: Estragon-Kerbel (Teil-Zukauf)')
        ->and(ZukaufMarker::uebertrage('jus rind (Zukauf)', 'Jus: Rind (Zukauf)'))->toBe('Jus: Rind (Zukauf)')
        ->and(ZukaufMarker::uebertrage('jus rind', 'Jus: Rind'))->toBe('Jus: Rind');
});
