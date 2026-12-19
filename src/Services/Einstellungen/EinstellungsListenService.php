<?php

namespace Platform\FoodAlchemist\Services\Einstellungen;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Exceptions\NichtGefundenException;
use Platform\FoodAlchemist\Services\Konfigurator\LeistungsKategorieService;
use Platform\FoodAlchemist\Support\TeamScope;

/**
 * Einstellungen per MCP pflegen (Dominique 17.12.2026): EIN Zugang für die einfachen Listen aus
 * Einstellungen, die bisher nur die Oberfläche schreiben konnte (Koch-Equipment, Behälter, Preisklassen, …).
 *
 * Bewusst KEINE eigene Logik: jede Schreibaktion geht durch denselben Service wie die Einstellungsseite
 * (Pflichtfelder, Dubletten-Schutz, nur Besitzer-Team schreibt, Kaskaden). Gelöscht wird hier nie,
 * nur deaktiviert — das Löschen mit Verwendungsprüfung bleibt in der Oberfläche.
 *
 * Fehler kommen als die Exceptions der Services (InvalidArgumentException, GeerbtNurLesenException,
 * NichtGefundenException, NochVerwendetException); die Tools reichen die Meldung durch.
 */
class EinstellungsListenService
{
    /**
     * key => Beschreibung. tabelle/name/aktiv beschreiben die Tabelle fürs Lesen; felder nennt, was
     * anlegen/ändern annimmt (Pflichtfelder mit *); aendern=false heißt: die Oberfläche kann es auch nicht.
     */
    public const LISTEN = [
        'equipment' => ['label' => 'Koch-Equipment (Basisrezepte)', 'seite' => 'behaelter', 'tabelle' => 'foodalchemist_vocab_kitchen_equipment', 'name' => 'name', 'gruppe' => 'group_name', 'aktiv' => 'is_inactive',
            'felder' => 'name*, group_name (Bereich) · Größen-Variante: typ_id* + groesse* (Liter bzw. Einschübe GN 1/1), name optional · ändern (nur eigene): kapazitaet_art volumen|einschuebe, zuschlag_je_durchgang_min + zuschlag_rolle_id (Typ: wer den Zuschlag macht, z. B. Reinigen durch die Küchenhilfe), volumen_l / einschuebe (Variante)', 'aendern' => true],
        'behaelter' => ['label' => 'Behälter (GN & Co.)', 'seite' => 'behaelter', 'tabelle' => 'foodalchemist_vocab_containers', 'name' => 'name', 'gruppe' => 'group_name', 'aktiv' => 'is_inactive',
            'felder' => 'name*, group_name, kapazitaet_kg, familie, format_code, laenge_mm, breite_mm, tiefe_mm, volumen_l, nutzfaktor, max_fuellgewicht_kg, ist_traeger, traeger_plaetze, traeger_format, eignung (Liste)', 'aendern' => true],
        'regenerationsgeraete' => ['label' => 'Regenerations-Geräte', 'seite' => 'behaelter', 'tabelle' => 'foodalchemist_vocab_regeneration_devices', 'name' => 'name', 'gruppe' => 'group_name', 'aktiv' => 'is_inactive',
            'felder' => 'name*, group_name', 'aendern' => false],
        'servier_vehikel' => ['label' => 'Servier-Vehikel', 'seite' => 'behaelter', 'tabelle' => 'foodalchemist_vocab_serving_vehicles', 'name' => 'name', 'gruppe' => 'group_name', 'aktiv' => 'is_inactive',
            'felder' => 'name*, group_name', 'aendern' => false],
        'preisklassen' => ['label' => 'Preisklassen', 'seite' => 'aufschlagsklassen', 'tabelle' => 'foodalchemist_markup_classes', 'name' => 'label', 'gruppe' => 'bereich', 'aktiv' => 'is_inactive',
            'felder' => 'code* (nur anlegen), label*, class_factor_pct* (> 0; 100 = Vollkosten plus Marge, also kostendeckend mit Marge; mehr = bewusster Aufschlag, weniger = bewusster Verzicht), service_inkludiert ja/nein (ja = Lohn vor Ort steckt im Speisenpreis), bereich speisen|leistungen (nur anlegen), note, vat_profile_key regulaer|ermaessigt, rounding_decimals 0–4, rounding_mode', 'aendern' => true],
        'leistungskategorien' => ['label' => 'Leistungskategorien', 'seite' => 'leistungskategorien', 'tabelle' => 'foodalchemist_vocab_leistungskategorien', 'name' => 'name', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*, sort_order (nur ändern)', 'aendern' => true],
        'schreibstile' => ['label' => 'Schreibstile', 'seite' => 'schreibstile', 'tabelle' => 'foodalchemist_writing_styles', 'name' => 'name', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*, sprach_duktus*, beispiele_md, description, sort_order (nur ändern)', 'aendern' => true],
        'kuechenrollen' => ['label' => 'Küchenrollen & Stundensätze', 'seite' => 'rollen', 'tabelle' => 'foodalchemist_kitchen_roles', 'name' => 'name', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*, satz (€/Std ohne Lohnnebenkosten, leer = Team-Satz)', 'aendern' => true],
        'wissenskategorien' => ['label' => 'Wissens-Kategorien', 'seite' => 'wissenskategorien', 'tabelle' => 'foodalchemist_knowledge_categories', 'name' => 'label', 'gruppe' => null, 'aktiv' => 'active',
            'felder' => 'label*, description, sort_order (nur ändern)', 'aendern' => true],
        'einsatzmomente' => ['label' => 'Konzept-Merkmal Einsatzmomente', 'seite' => 'concepter-dimensionen', 'tabelle' => 'foodalchemist_service_moments', 'name' => 'name', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*', 'aendern' => false],
        'eventtypen' => ['label' => 'Konzept-Merkmal Eventtypen', 'seite' => 'concepter-dimensionen', 'tabelle' => 'foodalchemist_event_types', 'name' => 'name', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*', 'aendern' => false],
        'saisons' => ['label' => 'Konzept-Merkmal Saisons', 'seite' => 'concepter-dimensionen', 'tabelle' => 'foodalchemist_seasons', 'name' => 'name', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*', 'aendern' => false],
        'servierformen' => ['label' => 'Konzept-Merkmal Servierformen', 'seite' => 'concepter-dimensionen', 'tabelle' => 'foodalchemist_serving_forms', 'name' => 'label', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*', 'aendern' => false],
        'servicearten' => ['label' => 'Konzept-Merkmal Service-Arten', 'seite' => 'concepter-dimensionen', 'tabelle' => 'foodalchemist_service_arten', 'name' => 'name', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*', 'aendern' => false],
        'zielgruppen' => ['label' => 'Konzept-Merkmal Zielgruppen', 'seite' => 'concepter-dimensionen', 'tabelle' => 'foodalchemist_target_groups', 'name' => 'name', 'gruppe' => null, 'aktiv' => 'is_inactive',
            'felder' => 'name*', 'aendern' => false],
    ];

    /** Unsere Schlüssel → Schlüssel der bestehenden Services. */
    private const BEHAELTER_KEY = ['equipment' => 'equipment', 'behaelter' => 'behaelter', 'regenerationsgeraete' => 'regen', 'servier_vehikel' => 'vehikel'];

    private const MERKMALE = ['einsatzmomente', 'eventtypen', 'saisons', 'servierformen', 'servicearten', 'zielgruppen'];

    /** @return list<array{liste: string, label: string, felder: string, aendern: bool}> */
    public function listen(): array
    {
        return array_map(fn ($k, $m) => ['liste' => $k, 'label' => $m['label'], 'felder' => $m['felder'], 'aendern' => $m['aendern']],
            array_keys(self::LISTEN), self::LISTEN);
    }

    /** Alle für das Team sichtbaren Einträge einer Liste, auch inaktive. @return list<array<string, mixed>> */
    public function zeilen(Team $team, string $liste): array
    {
        $m = $this->meta($liste);
        if ($liste === 'leistungskategorien') {
            return app(LeistungsKategorieService::class)->liste($team)->map(fn ($z) => [
                'id' => (int) $z->kategorie->id, 'name' => $z->kategorie->name, 'gruppe' => null,
                'aktiv' => ! $z->kategorie->is_inactive && ! $z->aus_hier && ! $z->aus_oben, 'eigen' => $z->eigen,
            ])->values()->all();
        }

        $q = TeamScope::applyVisible(DB::table($m['tabelle']), 'team_id', $team);
        if (Schema::hasColumn($m['tabelle'], 'deleted_at')) {
            $q->whereNull('deleted_at');
        }
        $spalten = array_values(array_filter(['id', 'team_id', $m['name'], $m['gruppe'], $m['aktiv'], $liste === 'preisklassen' ? 'code' : null,
            $liste === 'kuechenrollen' ? 'stundensatz_eur' : null]));
        if ($liste === 'preisklassen') {   // Preisklassen neu (19.12.2026): Faktor, Service, MwSt.-Profil und Rundung lesbar
            $spalten = [...$spalten, 'class_factor_pct', 'service_inkludiert', 'vat_profile_key', 'rounding_decimals', 'rounding_mode'];
        }
        if ($liste === 'equipment') {   // Spec Geräte/Ansatz §9: Typen und Größen-Varianten mit Kapazität
            $spalten = [...$spalten, 'parent_id', 'kapazitaet_art', 'volumen_l', 'einschuebe', 'zuschlag_je_durchgang_min', 'zuschlag_rolle_id'];
        }

        return $q->orderBy($m['name'])->get($spalten)->map(fn ($z) => array_filter([
            'id' => (int) $z->id,
            'name' => $z->{$m['name']},
            'code' => $liste === 'preisklassen' ? $z->code : null,
            'class_factor_pct' => $liste === 'preisklassen' ? (float) $z->class_factor_pct : null,
            'service_inkludiert' => $liste === 'preisklassen' ? (bool) $z->service_inkludiert : null,
            'vat_profile_key' => $liste === 'preisklassen' ? $z->vat_profile_key : null,
            'rounding_decimals' => $liste === 'preisklassen' && $z->rounding_decimals !== null ? (int) $z->rounding_decimals : null,
            'rounding_mode' => $liste === 'preisklassen' ? $z->rounding_mode : null,
            'typ_id' => $liste === 'equipment' && $z->parent_id !== null ? (int) $z->parent_id : null,
            'kapazitaet_art' => $liste === 'equipment' ? $z->kapazitaet_art : null,
            'volumen_l' => $liste === 'equipment' && $z->volumen_l !== null ? (float) $z->volumen_l : null,
            'einschuebe' => $liste === 'equipment' && $z->einschuebe !== null ? (int) $z->einschuebe : null,
            'zuschlag_je_durchgang_min' => $liste === 'equipment' && $z->parent_id === null && (float) $z->zuschlag_je_durchgang_min > 0 ? (float) $z->zuschlag_je_durchgang_min : null,
            'zuschlag_rolle_id' => $liste === 'equipment' && $z->zuschlag_rolle_id !== null ? (int) $z->zuschlag_rolle_id : null,
            // Lohn nach Küchenrolle: Satz ohne Lohnnebenkosten; leer = Team-Satz (dann fehlt das Feld)
            'satz' => $liste === 'kuechenrollen' && $z->stundensatz_eur !== null ? (float) $z->stundensatz_eur : null,
            'gruppe' => $m['gruppe'] !== null ? $z->{$m['gruppe']} : null,
            'aktiv' => $this->istAktiv($m, $z),
            'eigen' => TeamScope::owns($z->team_id, $team),
            // Preisklassen: MwSt.-Profil und Rundung auch leer zeigen (leer = Verkaufsform bzw. Team-Rundung entscheidet)
        ], fn ($v, $k) => $v !== null || ($liste === 'preisklassen' && in_array($k, ['vat_profile_key', 'rounding_decimals', 'rounding_mode'], true)),
            ARRAY_FILTER_USE_BOTH))->values()->all();
    }

    /** @return array{id: int|null, name: string} */
    public function anlegen(Team $team, string $liste, array $felder): array
    {
        $this->meta($liste);
        $text = fn (string $k) => trim((string) ($felder[$k] ?? ''));

        if ($liste === 'equipment' && isset($felder['typ_id'])) {   // Größen-Variante eines Gerätetyps
            if (! is_numeric($felder['groesse'] ?? null) || (float) $felder['groesse'] <= 0) {
                throw new \InvalidArgumentException('Größen-Variante: groesse (Liter bzw. Einschübe) ist Pflicht und > 0.');
            }
            $v = app(\Platform\FoodAlchemist\Services\Produktion\GeraeteKatalogService::class)
                ->varianteAnlegen($team, (int) $felder['typ_id'], (float) $felder['groesse'], $text('name') ?: null);

            return ['id' => (int) $v->id, 'name' => $v->name];
        }
        if (isset(self::BEHAELTER_KEY[$liste])) {
            $name = app(BehaelterService::class)->anlegen($team, self::BEHAELTER_KEY[$liste], $felder);

            return ['id' => $this->eigeneId($team, $liste, $name), 'name' => $name];
        }
        if (in_array($liste, self::MERKMALE, true)) {
            $name = app(ConcepterDimensionenService::class)->anlegen($team, $liste, $text('name'));

            return ['id' => $this->eigeneId($team, $liste, $name), 'name' => $name];
        }

        return match ($liste) {
            'preisklassen' => (fn ($ak) => ['id' => (int) $ak->id, 'name' => $ak->label])(app(AufschlagsklassenService::class)->anlegen($team, $felder)),
            'leistungskategorien' => (fn ($k) => ['id' => (int) $k->id, 'name' => $k->name])(app(LeistungsKategorieService::class)->anlegen($team, $text('name'))),
            'schreibstile' => ['id' => app(SchreibstileService::class)->anlegen($team, $felder), 'name' => $text('name')],
            'kuechenrollen' => (fn ($r) => ['id' => (int) $r->id, 'name' => $r->name])(app(KuechenRollenService::class)->anlegen($team, ['name' => $text('name'), 'satz' => (string) ($felder['satz'] ?? '')])),
            'wissenskategorien' => (function () use ($team, $felder, $text) {
                $slug = app(WissenskategorienService::class)->anlegen($team, $felder);

                return ['id' => (int) DB::table('foodalchemist_knowledge_categories')->where('team_id', $team->id)->where('slug', $slug)->value('id'), 'name' => $text('label')];
            })(),
        };
    }

    /** Nur die genannten Felder ändern; der Rest bleibt, wie er ist. @return array{id: int, name: string} */
    public function aendern(Team $team, string $liste, int $id, array $felder): array
    {
        $m = $this->meta($liste);
        if (! $m['aendern']) {
            throw new \InvalidArgumentException("{$m['label']}: Ändern gibt es dafür nicht, auch nicht in der Oberfläche. Neuen Eintrag anlegen und den alten deaktivieren.");
        }
        $zeile = DB::table($m['tabelle'])->where('id', $id)->first();
        if ($zeile === null) {
            throw new NichtGefundenException('Diesen Eintrag gibt es nicht.');
        }
        $alt = (array) $zeile;

        switch ($liste) {
            case 'equipment':
                if (! TeamScope::owns($zeile->team_id, $team)) {
                    throw new \InvalidArgumentException('Geräte aus dem Standard-Vokabular pflegt das Plattform-Team; eigene Varianten kannst du ändern.');
                }
                $upd = [];
                if (array_key_exists('kapazitaet_art', $felder)) {
                    if (! in_array($felder['kapazitaet_art'], [null, 'volumen', 'einschuebe'], true)) {
                        throw new \InvalidArgumentException('kapazitaet_art: volumen | einschuebe | null.');
                    }
                    $upd['kapazitaet_art'] = $felder['kapazitaet_art'];
                }
                foreach (['zuschlag_je_durchgang_min' => 600, 'volumen_l' => 5000, 'einschuebe' => 100] as $feld => $max) {
                    if (array_key_exists($feld, $felder)) {
                        $w = $felder[$feld];
                        if ($w !== null && (! is_numeric($w) || (float) $w < 0 || (float) $w > $max)) {
                            throw new \InvalidArgumentException("{$feld}: Zahl von 0 bis {$max}.");
                        }
                        $upd[$feld] = $w === null ? ($feld === 'zuschlag_je_durchgang_min' ? 0 : null) : ($feld === 'einschuebe' ? (int) $w : (float) $w);
                    }
                }
                if (array_key_exists('zuschlag_rolle_id', $felder)) {
                    $rid = $felder['zuschlag_rolle_id'];
                    if ($rid !== null && $rid !== '' && ! \Platform\FoodAlchemist\Models\FoodAlchemistKitchenRole::visibleToTeam($team)->where('is_inactive', false)->whereKey((int) $rid)->exists()) {
                        throw new \InvalidArgumentException("zuschlag_rolle_id: Küchenrolle {$rid} nicht sichtbar (liste=kuechenrollen).");
                    }
                    $upd['zuschlag_rolle_id'] = $rid === null || $rid === '' ? null : (int) $rid;
                }
                if ($upd === []) {
                    throw new \InvalidArgumentException("{$m['label']}: Ändern gibt es dafür nicht für Name und Bereich (neuen Eintrag anlegen, alten deaktivieren). Änderbar sind kapazitaet_art, zuschlag_je_durchgang_min, zuschlag_rolle_id, volumen_l, einschuebe.");
                }
                DB::table($m['tabelle'])->where('id', $id)->update($upd + ['updated_at' => now()]);
                app(\Platform\FoodAlchemist\Services\Produktion\GeraeteAnsatzService::class)->vergiss();
                $name = (string) $alt['name'];
                break;
            case 'behaelter':
                $form = array_map(fn ($v) => is_bool($v) || $v === null ? $v : (string) $v, $alt);
                $form['eignung'] = json_decode((string) ($alt['eignung'] ?? ''), true) ?: [];
                $name = app(BehaelterService::class)->aktualisieren($team, $id, $felder + $form);
                break;
            case 'preisklassen':
                $name = app(AufschlagsklassenService::class)->aktualisieren($team, $id, $felder + $alt)->label;
                break;
            case 'leistungskategorien':
                $name = app(LeistungsKategorieService::class)->aendern($team, $id, array_intersect_key($felder, array_flip(['name', 'sort_order'])))->name;
                break;
            case 'schreibstile':
                app(SchreibstileService::class)->aktualisieren($team, $id, $felder + $alt);
                $name = (string) ($felder['name'] ?? $alt['name']);
                break;
            case 'kuechenrollen':
                $svc = app(KuechenRollenService::class);
                $rolle = $svc->eigene($team, $id);
                foreach (['name', 'satz'] as $feld) {
                    if (array_key_exists($feld, $felder)) {
                        $rolle = $svc->feldSetzen($team, $id, $feld, (string) ($felder[$feld] ?? ''));
                    }
                }
                $name = $rolle->name;
                break;
            case 'wissenskategorien':
                app(WissenskategorienService::class)->aktualisieren($team, $id, $felder + $alt);
                $name = (string) ($felder['label'] ?? $alt['label']);
                break;
            default:
                throw new \InvalidArgumentException('Ändern gibt es für diese Liste nicht.');
        }

        return ['id' => $id, 'name' => $name];
    }

    /** Aktiv setzen (idempotent): schaltet nur um, wenn der Stand abweicht. @return array{id: int, aktiv: bool, geaendert: bool} */
    public function aktivSetzen(Team $team, string $liste, int $id, bool $aktiv, ?int $ersatzRolleId = null): array
    {
        $m = $this->meta($liste);
        if ($liste === 'leistungskategorien') {
            app(LeistungsKategorieService::class)->schalten($team, $id, $aktiv);

            return ['id' => $id, 'aktiv' => $aktiv, 'geaendert' => true];
        }
        $zeile = DB::table($m['tabelle'])->where('id', $id)->first();
        if ($zeile === null || ! TeamScope::applyVisible(DB::table($m['tabelle'])->where('id', $id), 'team_id', $team)->exists()) {
            throw new NichtGefundenException('Diesen Eintrag gibt es nicht oder er ist für dein Team nicht sichtbar.');
        }
        if ($this->istAktiv($m, $zeile) === $aktiv) {
            return ['id' => $id, 'aktiv' => $aktiv, 'geaendert' => false];
        }

        if (isset(self::BEHAELTER_KEY[$liste])) {
            app(BehaelterService::class)->aktivUmschalten($team, self::BEHAELTER_KEY[$liste], $id);
        } elseif (in_array($liste, self::MERKMALE, true)) {
            app(ConcepterDimensionenService::class)->aktivUmschalten($team, $liste, $id);
        } else {
            match ($liste) {
                'preisklassen' => app(AufschlagsklassenService::class)->aktivUmschalten($team, $id),
                'schreibstile' => app(SchreibstileService::class)->aktivUmschalten($team, $id),
                'kuechenrollen' => app(KuechenRollenService::class)->aktivUmschalten($team, $id, $ersatzRolleId),
                'wissenskategorien' => app(WissenskategorienService::class)->aktivUmschalten($team, $id),
            };
        }

        return ['id' => $id, 'aktiv' => $aktiv, 'geaendert' => true];
    }

    private function meta(string $liste): array
    {
        return self::LISTEN[$liste] ?? throw new \InvalidArgumentException(
            "Unbekannte Liste «{$liste}». Möglich: ".implode(', ', array_keys(self::LISTEN)).'.'
        );
    }

    private function istAktiv(array $m, object $z): bool
    {
        return $m['aktiv'] === 'active' ? (bool) $z->active : ! (bool) $z->{$m['aktiv']};
    }

    private function eigeneId(Team $team, string $liste, string $name): ?int
    {
        $m = self::LISTEN[$liste];
        $id = DB::table($m['tabelle'])->where('team_id', $team->id)->where($m['name'], $name)->orderByDesc('id')->value('id');

        return $id !== null ? (int) $id : null;
    }
}
