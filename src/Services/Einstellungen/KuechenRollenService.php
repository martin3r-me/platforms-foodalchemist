<?php

namespace Platform\FoodAlchemist\Services\Einstellungen;

use Illuminate\Support\Str;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Exceptions\GeerbtNurLesenException;
use Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole;

/**
 * 98 · 2.3a — Küchen-Rollen (Einstellungen › Rollen, Stufe 3 P3.1) headless anlegen, ändern, stilllegen.
 * Team-eigene Betriebsstammdaten: nur Rollen des EIGENEN Teams sind editierbar (geerbte sind Vorlagen), Slug je Team
 * eindeutig, gelöscht wird nie (nur stilllegen). Betriebs-Overrides der Sätze laufen über den OutletSettingsService.
 *
 * Fehler: GeerbtNurLesenException (RuntimeException) und \InvalidArgumentException — die Meldungen werden so angezeigt.
 */
class KuechenRollenService
{
    /** Nur Rollen des EIGENEN Teams — sonst wirft es mit der Meldung, die die Oberfläche zeigt. */
    public function eigene(Team $team, int $id): FoodAlchemistKitchenRole
    {
        $rolle = FoodAlchemistKitchenRole::where('team_id', $team->id)->find($id);
        if ($rolle === null) {
            throw new GeerbtNurLesenException('Rolle', 'Rolle nicht im Schreibzugriff.');
        }

        return $rolle;
    }

    /** @param array{name?: string, satz?: string} $eingabe */
    public function anlegen(Team $team, array $eingabe): FoodAlchemistKitchenRole
    {
        $name = trim((string) ($eingabe['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Name ist Pflicht.');
        }
        $slug = Str::slug($name, '_');
        if (FoodAlchemistKitchenRole::where('team_id', $team->id)->where('slug', $slug)->exists()) {
            throw new \InvalidArgumentException("«{$name}» gibt es schon.");
        }

        return FoodAlchemistKitchenRole::create([
            'team_id' => $team->id,
            'slug' => $slug,
            'name' => $name,
            'stundensatz_eur' => self::satz((string) ($eingabe['satz'] ?? '')),
            'sort_order' => (int) FoodAlchemistKitchenRole::where('team_id', $team->id)->max('sort_order') + 10,
        ]);
    }

    /** Inline-Edit (Name oder €/Std-Satz); unbekannte Felder ändern nichts. */
    public function feldSetzen(Team $team, int $id, string $feld, string $wert): FoodAlchemistKitchenRole
    {
        $rolle = $this->eigene($team, $id);
        if ($feld === 'name' && trim($wert) === '') {
            throw new \InvalidArgumentException('Name darf nicht leer sein.');
        }
        match ($feld) {
            'name' => $rolle->name = trim($wert),
            'satz' => $rolle->stundensatz_eur = self::satz($wert),
            default => null,
        };
        $rolle->save();

        return $rolle;
    }

    /**
     * Lösch-Schutz: nur stilllegen / wieder aktivieren. Entscheid Dominique 19.12.2026 (wie GP tauschen): steckt die Rolle noch in
     * Schritten, Aufsicht, Posten, Gerätetypen oder Darreichungs-Zeitposten, geht Stilllegen nur mit Ersatzrolle — alle Verweise
     * wandern auf sie über, der Lohn rechnet danach mit dem Satz der Ersatzrolle.
     */
    public function aktivUmschalten(Team $team, int $id, ?int $ersatzId = null): FoodAlchemistKitchenRole
    {
        $rolle = $this->eigene($team, $id);
        if (! $rolle->is_inactive) {
            $n = $this->verweise($id);
            if (array_sum($n) > 0) {
                if ($ersatzId === null || $ersatzId === $id) {
                    throw new \InvalidArgumentException(sprintf('«%s» steckt noch in %s — zum Stilllegen eine Ersatzrolle angeben (ersatz_rolle_id), alle Verweise gehen auf sie über.',
                        $rolle->name, $this->verweisText($n)));
                }
                $ersatz = FoodAlchemistKitchenRole::visibleToTeam($team)->where('is_inactive', false)->find($ersatzId);
                if ($ersatz === null) {
                    throw new \InvalidArgumentException('Ersatzrolle nicht sichtbar oder stillgelegt.');
                }
                \Illuminate\Support\Facades\DB::transaction(fn () => $this->uebergeben($id, (int) $ersatz->id));
            }
        }
        $rolle->is_inactive = ! $rolle->is_inactive;
        $rolle->save();

        return $rolle;
    }

    /** Wo die Rolle steckt (Zählung). @return array{schritte:int, aufsicht:int, posten:int, geraete:int, darreichungen:int} */
    public function verweise(int $id): array
    {
        $db = fn (string $t) => \Illuminate\Support\Facades\DB::table($t);

        return [
            'schritte' => $db('foodalchemist_recipe_steps')->whereNull('deleted_at')->where('rolle_id', $id)->count(),
            'aufsicht' => $db('foodalchemist_recipe_steps')->whereNull('deleted_at')->where('aufsicht_rolle_id', $id)->count(),
            'posten' => $db('foodalchemist_production_stations')->whereNull('deleted_at')->where('standard_rolle_id', $id)->count()
                + $this->postenMitBesetzung($id)->count(),
            'geraete' => $db('foodalchemist_vocab_kitchen_equipment')->whereNull('deleted_at')->where('zuschlag_rolle_id', $id)->count(),
            'darreichungen' => $this->darreichungenMit($id)->count(),
        ];
    }

    private function uebergeben(int $alt, int $neu): void
    {
        $db = fn (string $t) => \Illuminate\Support\Facades\DB::table($t);
        $db('foodalchemist_recipe_steps')->where('rolle_id', $alt)->update(['rolle_id' => $neu]);
        $db('foodalchemist_recipe_steps')->where('aufsicht_rolle_id', $alt)->update(['aufsicht_rolle_id' => $neu]);
        $db('foodalchemist_production_stations')->where('standard_rolle_id', $alt)->update(['standard_rolle_id' => $neu]);
        $db('foodalchemist_vocab_kitchen_equipment')->where('zuschlag_rolle_id', $alt)->update(['zuschlag_rolle_id' => $neu]);
        foreach ($this->postenMitBesetzung($alt) as $p) {   // Posten-Besetzung (Modus station_roles): Köpfe zusammenlegen
            $b = json_decode((string) $p->besetzung, true) ?: [];
            $b[(string) $neu] = (int) ($b[(string) $neu] ?? 0) + (int) $b[(string) $alt];
            unset($b[(string) $alt]);
            $db('foodalchemist_production_stations')->where('id', $p->id)->update(['besetzung' => json_encode($b)]);
        }
        foreach ($this->darreichungenMit($alt) as $d) {
            $zeilen = json_decode((string) $d->arbeitszeiten, true) ?: [];
            $zeilen = array_map(fn ($z) => (int) ($z['rolle_id'] ?? 0) === $alt ? array_replace($z, ['rolle_id' => $neu]) : $z, $zeilen);
            $db('foodalchemist_recipe_presentations')->where('id', $d->id)->update(['arbeitszeiten' => json_encode($zeilen, JSON_UNESCAPED_UNICODE)]);
        }
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    private function postenMitBesetzung(int $id): \Illuminate\Support\Collection
    {
        return \Illuminate\Support\Facades\DB::table('foodalchemist_production_stations')->whereNull('deleted_at')->whereNotNull('besetzung')
            ->where('besetzung', 'like', '%"'.$id.'"%')->get(['id', 'besetzung'])
            ->filter(fn ($p) => array_key_exists((string) $id, json_decode((string) $p->besetzung, true) ?: []))->values();
    }

    /** @return \Illuminate\Support\Collection<int, object> */
    private function darreichungenMit(int $id): \Illuminate\Support\Collection
    {
        return \Illuminate\Support\Facades\DB::table('foodalchemist_recipe_presentations')->whereNotNull('arbeitszeiten')
            ->where('arbeitszeiten', 'like', '%rolle_id%')->get(['id', 'arbeitszeiten'])
            ->filter(fn ($d) => collect(json_decode((string) $d->arbeitszeiten, true) ?: [])->contains(fn ($z) => (int) ($z['rolle_id'] ?? 0) === $id))->values();
    }

    private function verweisText(array $n): string
    {
        $label = ['schritte' => 'Schritt(en)', 'aufsicht' => 'Aufsicht(en)', 'posten' => 'Posten', 'geraete' => 'Gerätetyp(en)', 'darreichungen' => 'Darreichung(en)'];

        return implode(', ', array_map(fn ($k) => $n[$k].' '.$label[$k], array_keys(array_filter($n))));
    }

    /** €/Std robust lesen: leer ⇒ null (= flacher Team-Satz greift), sonst ≥ 0, Komma erlaubt. */
    public static function satz(string $roh): ?float
    {
        $roh = trim(str_replace(',', '.', $roh));

        return $roh === '' ? null : max(0.0, (float) $roh);
    }
}
