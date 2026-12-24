<?php

use Illuminate\Database\Migrations\Migration;
use Platform\FoodAlchemist\Models\FoodAlchemistRule;
use Platform\FoodAlchemist\Services\Regeln\RegelBuch;
use Platform\FoodAlchemist\Services\Regeln\RegelService;

/**
 * Neuer Basisrezept-Typ „Panade“ (Auftrag Dominique 24.12.2026, office #5292) in der Regel basisrezept.1.2.typ — derselbe Weg wie die 11 Typen
 * aus 2026_12_28_300000: neue Regel-Version, Aktiv-Status bleibt, keine Rechte geändert. Eigene Gruppe wie dort (Dossier §1.2). Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $r = FoodAlchemistRule::query()->whereNull('team_id')->where('schluessel', 'basisrezept.1.2.typ')->first();
        if ($r === null) {
            return;
        }
        $params = (array) $r->params;
        $werte = array_values((array) ($params['werte'] ?? []));
        if (in_array('panade', array_map(fn ($w) => mb_strtolower((string) ($w['wert'] ?? '')), $werte), true)) {
            return;
        }
        $params['werte'] = [...$werte, ['wert' => 'Panade', 'gruppe' => 'Hauptgruppe offen: Panade']];
        $beispiele = (array) ($r->beispiele ?? []);
        $beispiele['richtig'] = [...(array) ($beispiele['richtig'] ?? []), 'Panade'];

        app(RegelService::class)->speichere([...$r->only(['schluessel', 'regelwerk', 'paragraph', 'titel', 'art', 'ziel', 'wirkung', 'dossier_slug']),
            'params' => $params, 'beispiele' => $beispiele, 'notiz' => trim($r->notiz.' 24.12.2026: neuer Typ Panade.')],
            null, (bool) $r->aktiv, 'migration');
        RegelBuch::vergessen();
    }

    public function down(): void
    {
        // Bewusst leer: zurück über die Versionen der Regel (Einstellungen › Regeln).
    }
};
