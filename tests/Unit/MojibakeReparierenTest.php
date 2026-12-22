<?php

use Platform\FoodAlchemist\Support\Text;

/** Doppelt kodiertes UTF-8 aus Necta (Befund 22.12.2026: Broscheit, Hanos Venlo). */
it('dreht doppelt kodiertes UTF-8 zurück', function (string $kaputt, string $richtig) {
    expect(Text::mojibakeReparieren($kaputt))->toBe($richtig);
})->with([
    'Ü und Ä' => ['30% KÃœMMELKÃ„SE 50X20G SCHEIBEN 1 KG', '30% KÜMMELKÄSE 50X20G SCHEIBEN 1 KG'],
    'ß' => ['AMB. KLOÃŸTEIG THÃœRINGER ART (95) 2,', 'AMB. KLOßTEIG THÜRINGER ART (95) 2,'],
    'Ö' => ['AMB. KARTOFFELKNÃ–DEL 90G/120 STK. (', 'AMB. KARTOFFELKNÖDEL 90G/120 STK. ('],
    'Kleinbuchstaben' => ['GemÃ¼se mit KrÃ¤utern', 'Gemüse mit Kräutern'],
    '± (Â)' => ['Â± 75 STÃœCK', '± 75 STÜCK'],
    'zweifach kaputt' => ['STÃƒÅ“CK', 'STÜCK'],
]);

it('lässt korrekten und fremden Text stehen', function (string $text) {
    expect(Text::mojibakeReparieren($text))->toBe($text);
})->with([
    'korrekte Umlaute' => ['KÜMMELKÄSE 30% SCHEIBEN'],
    'ohne Sonderzeichen' => ['BUTTER STUECK VEGAN'],
    'echtes Ã' => ['CAFÉ SÃO PAULO'],
    'gemischt mit Zeichen außerhalb Windows-1252' => ['KÃœMMEL → Käse'],
    'leer' => [''],
]);
