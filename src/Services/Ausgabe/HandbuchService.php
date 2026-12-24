<?php

namespace Platform\FoodAlchemist\Services\Ausgabe;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Platform\Core\Models\Team;
use Platform\FoodAlchemist\Models\FoodAlchemistAngebot;
use Platform\FoodAlchemist\Models\FoodAlchemistFoodbook;
use Platform\FoodAlchemist\Models\FoodAlchemistHandbuch;
use Platform\FoodAlchemist\Models\FoodAlchemistRecipe;
use Platform\FoodAlchemist\Models\FoodAlchemistSpeisekarte;
use Platform\FoodAlchemist\Models\FoodAlchemistSpeiseplan;

/**
 * Spec 86 — Handbuch (Standards zum Nachschlagen). Friert zu einem Ausgabe-Dokument einen
 * kundentauglichen Snapshot ein: je Gericht Zubereitung, Anrichten, Regeneration, Gefäß (mit Zubehör),
 * Portion/Geschirr, Allergene. ALLOWLIST-Aufbau — Preise, EK, Lieferant, KI-Lineage und
 * interne Notizen gelangen nie in den Snapshot. Eigener Token/Ablauf/Widerruf, unabhängig vom
 * Kundenlink der Präsentation (Spec 43).
 *
 * Aufbau des Snapshots: `sections` spiegeln die Struktur des Quelldokuments (Kapitel/Rubriken/Tage),
 * jedes Item verweist per `key` auf eine eigene Positionskarte in `gerichte` (Mengen und Darreichung bleiben getrennt).
 */
class HandbuchService
{
    public const TYPE_FOODBOOK = 'foodbook';

    public const TYPE_SPEISEKARTE = 'speisekarte';

    public const TYPE_SPEISEPLAN = 'speiseplan';

    public const TYPE_ANGEBOT = 'angebot';

    public const SCHEMA_VERSION = 1;

    /** Erstellung im Hintergrund (Coding-Auftrag 24.12.2026, große Foodbooks). */
    public const ERSTELLUNG_IN_ARBEIT = 'in_arbeit';

    public const ERSTELLUNG_FERTIG = 'fertig';

    public const ERSTELLUNG_FEHLER = 'fehler';

    /** So viele Gerichte werden beim Aufbau gleichzeitig geladen (Speicher). */
    private const PORTION = 20;

    /** Läuft eine Erstellung länger, gilt sie als hängengeblieben und darf neu angestoßen werden (Job-Zeitlimit 30 min). */
    private const ERSTELLUNG_HAENGT_NACH_MIN = 35;

    /** Quelltypen des Handbuchs (gleiche vier Ausgabe-Dokumente wie die Präsentation, Spec 43). */
    public const TYPEN = [self::TYPE_FOODBOOK, self::TYPE_SPEISEKARTE, self::TYPE_SPEISEPLAN, self::TYPE_ANGEBOT];

    public function __construct(
        private \Platform\FoodAlchemist\Services\Plattform\FoodAlchemistMediaService $media,
        private \Platform\FoodAlchemist\Services\Produktion\RegenerationCascadeService $regeneration,
        private HandbuchQuellenService $quellen,
        private HandbuchZutatenService $zutaten,
    ) {
    }

    // ── Publish / Withdraw ─────────────────────────────────────────────────

    /**
     * Stößt die Veröffentlichung an. Der Snapshot entsteht im Hintergrund ({@see \Platform\FoodAlchemist\Jobs\HandbuchErstellenJob});
     * ein vorhandener Link zeigt bis dahin den alten Stand, ein neuer Link wird erst mit dem fertigen Snapshot erreichbar.
     * Mit Sync-Queue (Sandbox/Tests) ist die Erstellung bei der Antwort schon fertig.
     *
     * @param  array<string,mixed>  $settings  expires_at (Pflicht), kapitel (optional)
     * @return array<string,mixed>  token, url, status (in_arbeit|fertig|fehler), published_at, expires_at, luecken (null solange in Arbeit), hinweis
     */
    public function publish(Team $team, string $type, int $id, array $settings): array
    {
        $expiresAt = $this->parseExpiry($settings['expires_at'] ?? null);
        if ($expiresAt === null) {
            throw new \RuntimeException('Ein gültig-bis-Datum ist Pflicht (kein Link ohne Ablauf).');
        }
        $entity = $this->resolveEntity($team, $type, $id, forWrite: true);
        $hb = FoodAlchemistHandbuch::firstOrNew(['quelle_type' => $type, 'quelle_id' => $entity->getKey()]);
        $hb->team_id = $team->id;
        if (! $hb->exists) {
            $hb->enabled = false;   // erst mit fertigem Snapshot erreichbar
        }
        $hb->token = $hb->token ?: $this->neuerToken();
        // Freie Kapitel (Hygiene, Ausgabe-Regeln …): ohne Angabe bleiben die zuletzt veröffentlichten stehen.
        $kapitel = array_key_exists('kapitel', $settings)
            ? $this->bereinigeKapitel((array) $settings['kapitel'])
            : (array) ($hb->settings_json['kapitel'] ?? []);

        $laeuftSchon = $hb->erstellung_status === self::ERSTELLUNG_IN_ARBEIT
            && $hb->erstellung_gestartet_at !== null
            && $hb->erstellung_gestartet_at->gt(now()->subMinutes(self::ERSTELLUNG_HAENGT_NACH_MIN));
        $hb->forceFill([
            'erstellung_status' => self::ERSTELLUNG_IN_ARBEIT,
            'erstellung_auftrag' => ['expires_at' => $expiresAt->toIso8601String(), 'kapitel' => $kapitel, 'by' => auth()->id()],
            'erstellung_fehler' => null,
            'erstellung_gestartet_at' => $laeuftSchon ? $hb->erstellung_gestartet_at : now(),
        ])->save();
        // Läuft schon ein Job, übernimmt er beim Speichern den jüngsten Auftrag (Ablauf, Kapitel; erstelle() lädt neu).
        // Ein zweiter Job für dasselbe Handbuch wäre doppelte Last.
        if (! $laeuftSchon) {
            \Platform\FoodAlchemist\Jobs\HandbuchErstellenJob::dispatch((int) $hb->id, auth()->id())
                ->onQueue(\Platform\FoodAlchemist\Support\Warteschlange::interaktiv());   // ein Mensch wartet auf den Link, nicht hinter Massenläufen anstellen
        }

        return $this->publishAntwort($hb->fresh());
    }

    /**
     * Baut den Snapshot zum offenen Auftrag und macht ihn zum veröffentlichten Stand (vom Job aufgerufen).
     * Wurde das Handbuch zwischendurch zurückgezogen, bleibt es zurückgezogen.
     */
    public function erstelle(FoodAlchemistHandbuch $hb): void
    {
        $team = Team::findOrFail($hb->team_id);
        $entity = $this->resolveEntity($team, (string) $hb->quelle_type, (int) $hb->quelle_id, forWrite: true);
        // Merker „läuft“: unterscheidet im Status einen wartenden Auftrag von einem laufenden oder abgebrochenen
        $auftrag = ['laeuft_seit' => now()->toIso8601String()] + (array) $hb->erstellung_auftrag;
        $hb->forceFill(['erstellung_auftrag' => $auftrag])->save();
        $snapshot = $this->buildSnapshot($team, $entity, (string) $hb->quelle_type, (array) ($auftrag['kapitel'] ?? []));

        $hb->refresh();
        if ($hb->erstellung_auftrag === null) {
            return;   // inzwischen zurückgezogen
        }
        // Bewusst am Auftrag geprüft, nicht am Status: Die Warteschlange vergibt einen langen Job nach `retry_after`
        // (Standard 90 s) erneut und meldet den zweiten Versuch als Fehler, während dieser Lauf noch arbeitet.
        // Das fertige Ergebnis zählt dann trotzdem.
        $auftrag = (array) $hb->erstellung_auftrag;   // jüngster Auftrag (Ablauf/Kapitel), falls während des Laufs neu veröffentlicht
        $expiresAt = $this->parseExpiry($auftrag['expires_at'] ?? null) ?? $hb->expires_at;
        $snapshot['freie_kapitel'] = (array) ($auftrag['kapitel'] ?? $snapshot['freie_kapitel']);
        $hb->forceFill([
            'enabled' => true,
            'snapshot_json' => $snapshot,
            'settings_json' => ['expires_at' => $expiresAt?->toIso8601String(), 'kapitel' => (array) ($auftrag['kapitel'] ?? [])],
            'published_at' => now(),
            'published_by' => $auftrag['by'] ?? auth()->id(),
            'expires_at' => $expiresAt,
            'erstellung_status' => self::ERSTELLUNG_FERTIG,
            'erstellung_auftrag' => null,
            'erstellung_fehler' => null,
            'erstellung_fertig_at' => now(),
        ])->save();
    }

    /** Fehler der Erstellung festhalten; ein vorhandener Snapshot und Link bleiben unverändert. */
    public function erstellungFehlgeschlagen(FoodAlchemistHandbuch $hb, \Throwable $e): void
    {
        $hb->refresh();
        if ($hb->erstellung_status !== self::ERSTELLUNG_IN_ARBEIT) {
            return;
        }
        $hb->forceFill([
            'erstellung_status' => self::ERSTELLUNG_FEHLER,
            'erstellung_fehler' => $e instanceof \Illuminate\Queue\MaxAttemptsExceededException
                ? 'Die Erstellung dauert ungewöhnlich lange oder wurde abgebrochen (Zeitlimit oder Speicher). Wird sie noch fertig, verschwindet diese Meldung von selbst.'
                : mb_substr($e->getMessage(), 0, 2000),
            'erstellung_fertig_at' => now(),
        ])->save();
    }

    /** @return array<string,mixed> */
    private function publishAntwort(FoodAlchemistHandbuch $hb): array
    {
        $status = (string) $hb->erstellung_status;

        return [
            'token' => (string) $hb->token,
            'url' => $this->publicUrl((string) $hb->token),
            'status' => $status,
            'published_at' => $hb->published_at?->toIso8601String(),
            'expires_at' => $hb->expires_at?->toIso8601String(),
            'luecken' => $status === self::ERSTELLUNG_FERTIG ? (array) ($hb->snapshot_json['luecken'] ?? []) : null,
            'fehler' => $status === self::ERSTELLUNG_FEHLER ? $hb->erstellung_fehler : null,
            'hinweis' => match ($status) {
                self::ERSTELLUNG_FERTIG => 'Handbuch veröffentlicht, der Link ist aktiv.',
                self::ERSTELLUNG_FEHLER => 'Erstellung fehlgeschlagen; ein bisher veröffentlichter Stand bleibt erreichbar.',
                default => $hb->published_at !== null
                    ? 'Handbuch wird im Hintergrund neu erstellt. Bis es fertig ist, zeigt der Link den bisherigen Stand. Stand abfragen: handbuch.GET.'
                    : 'Handbuch wird im Hintergrund erstellt. Der Link wird erreichbar, sobald es fertig ist. Stand abfragen: handbuch.GET.',
            },
        ];
    }

    /** Nimmt das Handbuch vom Netz (Snapshot + Token bleiben — Wieder-Freigabe möglich). */
    public function withdraw(Team $team, string $type, int $id): void
    {
        $entity = $this->resolveEntity($team, $type, $id, forWrite: true);
        // Eine laufende Erstellung verwerfen, sonst schaltet ihr Abschluss den Link wieder frei.
        FoodAlchemistHandbuch::where('quelle_type', $type)->where('quelle_id', $entity->getKey())
            ->update(['enabled' => false, 'erstellung_status' => null, 'erstellung_auftrag' => null]);
    }

    /**
     * Link-Status für den Editor. Bewusst OHNE Snapshot-Aufbau: läuft bei jedem Render des Editors,
     * die Komposition (Preise/Zeilen) darf dafür nicht ein zweites Mal gerechnet werden.
     *
     * @return array{veroeffentlicht:bool, live:bool, url:?string, expires_at:?string, published_at:?string}
     */
    public function status(Team $team, string $type, int $id): array
    {
        $entity = $this->resolveEntity($team, $type, $id, forWrite: false);
        $hb = FoodAlchemistHandbuch::where('quelle_type', $type)->where('quelle_id', $entity->getKey())->first();

        $veroeffentlicht = $hb !== null && $hb->published_at !== null;

        return [
            'veroeffentlicht' => $veroeffentlicht,
            'live' => $veroeffentlicht && $hb->istLive(),
            'url' => $veroeffentlicht ? $this->publicUrl((string) $hb->token) : null,
            'expires_at' => $veroeffentlicht ? $hb->expires_at?->toIso8601String() : null,
            'published_at' => $hb?->published_at?->toIso8601String(),
            'kapitel' => (array) ($hb?->erstellung_auftrag['kapitel'] ?? $hb?->settings_json['kapitel'] ?? []),
            // Erstellung im Hintergrund: null = nie angestoßen
            'erstellung' => $hb?->erstellung_status !== null ? [
                'status' => $hb->erstellung_status,
                'gestartet_at' => $hb->erstellung_gestartet_at?->toIso8601String(),
                // null bei in_arbeit = wartet noch auf den Hintergrunddienst (Queue-Worker)
                'laeuft_seit' => $hb->erstellung_auftrag['laeuft_seit'] ?? null,
                'fertig_at' => $hb->erstellung_fertig_at?->toIso8601String(),
                'fehler' => $hb->erstellung_fehler,
            ] : null,
        ];
    }

    /**
     * Freie Kapitel auf Titel + Klartext reduzieren (kein HTML, begrenzt) — das Handbuch rendert sie escaped.
     *
     * @param  list<array<string,mixed>>  $roh
     * @return list<array{title:string, text:string}>
     */
    public function bereinigeKapitel(array $roh): array
    {
        $out = [];
        foreach (array_slice($roh, 0, 20) as $k) {
            $titel = trim(mb_substr(strip_tags((string) ($k['title'] ?? '')), 0, 120));
            $text = trim(mb_substr(strip_tags((string) ($k['text'] ?? '')), 0, 4000));
            if ($titel !== '' || $text !== '') {
                $out[] = ['title' => $titel !== '' ? $titel : 'Allgemein', 'text' => $text];
            }
        }

        return $out;
    }

    /**
     * Lücken des AKTUELLEN Standes (live gerechnet, nicht persistiert) — nur auf Knopfdruck, weil der
     * Aufbau die ganze Komposition rechnet.
     *
     * @return list<array{gericht:string, fehlt:list<string>}>
     */
    public function luecken(Team $team, string $type, int $id): array
    {
        return $this->lueckenMitStand($team, $type, $id)['luecken'];
    }

    /**
     * Lücken ohne Abbruch bei großen Dokumenten: liegt ein Snapshot vor, kommen sie aus ihm (Stand der letzten
     * Veröffentlichung); nur ohne Snapshot wird live gerechnet.
     *
     * @return array{luecken:list<array{gericht:string, fehlt:list<string>}>, quelle:string, stand:?string}
     */
    public function lueckenMitStand(Team $team, string $type, int $id): array
    {
        $entity = $this->resolveEntity($team, $type, $id, forWrite: false);
        $hb = FoodAlchemistHandbuch::where('quelle_type', $type)->where('quelle_id', $entity->getKey())->first();
        if ($hb !== null && is_array($hb->snapshot_json) && array_key_exists('luecken', $hb->snapshot_json)) {
            return ['luecken' => (array) $hb->snapshot_json['luecken'], 'quelle' => 'veroeffentlichung', 'stand' => $hb->published_at?->toIso8601String()];
        }

        return ['luecken' => $this->buildSnapshot($team, $entity, $type)['luecken'], 'quelle' => 'live', 'stand' => now()->toIso8601String()];
    }

    // ── Public-Auflösung (KEIN Team-Scope) ─────────────────────────────────

    /**
     * Öffentliche Auflösung per Token. Rendert NUR aus dem eingefrorenen Snapshot; null → 404.
     *
     * @return array<string,mixed>|null
     */
    public function resolveByToken(string $token): ?array
    {
        $hb = FoodAlchemistHandbuch::query()->where('token', $token)->first();
        if ($hb === null || ! $hb->istLive() || ! is_array($hb->snapshot_json) || $hb->snapshot_json === []) {
            return null;
        }

        return $this->hydrateImages($hb->snapshot_json);
    }

    // ── Snapshot ───────────────────────────────────────────────────────────

    /** @return array<string,mixed> */
    public function buildSnapshot(Team $team, Model $entity, string $type, array $kapitel = []): array
    {
        $quelle = $this->quellen->lies($team, $type, $entity);
        $this->zutaten->zuruecksetzen();

        // Je Positionskarte die erste Fundstelle; Reihenfolge = Reihenfolge im Dokument.
        $positionen = [];
        foreach ($quelle['sections'] as $sec) {
            foreach ($sec['items'] as $it) {
                $positionen[$it['key']] ??= $it;
            }
        }

        // In Portionen aufbauen: je Portion gebündelt laden, danach den Speicher freigeben. Alles auf einmal zu halten sprengt
        // bei großen Foodbooks (Foodbook 7, 68 Kapitel) das Speicherlimit des Queue-Workers; behalten werden nur die fertigen Karten.
        $gerichte = [];
        $luecken = [];
        foreach (array_chunk($positionen, self::PORTION, true) as $portion) {
            $ids = array_values(array_unique(array_column($portion, 'recipe_id')));
            $this->zutaten->vorladen($team, $ids);
            $recipes = FoodAlchemistRecipe::visibleToTeam($team)->whereIn('id', $ids)
                ->with([
                    'steps.photos', 'platingSteps.photos',
                    'ingredients' => fn ($q) => $q->whereNull('deleted_at')->orderBy('position'),
                    'ingredients.gp:id,name', 'ingredients.referencedRecipe:id,name',
                    'standardPresentation.servingForm', 'standardPresentation.vessel:id,name', 'containers.container',
                ])->get()->keyBy('id');
            foreach ($portion as $key => $it) {
                $recipe = $recipes->get($it['recipe_id']);
                if ($recipe === null) {
                    continue;
                }
                $dar = ! empty($it['presentation_id']) ? \Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung::visibleToTeam($team)->where('recipe_id', $recipe->id)->find($it['presentation_id']) : null;
                $karte = $this->gerichtKarte($team, $recipe, $it['label'], true, $dar);
                $karte['codes'] = $it['codes'];
                $gerichte[$key] = $karte;
                $fehlt = $this->fehlendeAbschnitte($karte);
                if ($fehlt !== []) {
                    $luecken[] = ['gericht' => $karte['name'], 'fehlt' => $fehlt];
                }
            }
            unset($recipes, $recipe, $dar);
            $this->zutaten->portionFreigeben();
        }

        $sections = [];
        foreach ($quelle['sections'] as $sec) {
            $items = [];
            foreach ($sec['items'] as $it) {
                if (! isset($gerichte[$it['key']])) {
                    continue;
                }
                $items[] = ['key' => $it['key'], 'label' => $it['label'], 'indent' => $it['indent'] ?? 0]
                    + array_intersect_key($it, array_flip(['menge_pro_gast', 'einheit', 'portionen_pro_gast']));
            }
            if ($items !== []) {
                $gruppen = [];
                foreach ($sec['groups'] ?? [] as $gruppe) {
                    $index = array_column($items, null, 'key');
                    $gueltig = array_values(array_filter(array_map(fn ($it) => $index[$it['key']] ?? null, $gruppe['items'])));
                    if ($gueltig !== []) {
                        $gruppen[] = ['title' => $gruppe['title'], 'items' => $gueltig, 'nodes' => $this->navigationsKnoten($gruppe['nodes'] ?? [], $index)];
                    }
                }
                $sections[] = ['title' => $sec['title'], 'text' => $sec['text'] ?? null, 'items' => $items, 'groups' => $gruppen];
            }
        }

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'type' => 'handbuch',
            'quelle' => $type,
            'title' => $quelle['title'],
            'subtitle' => $quelle['subtitle'],
            'freigabe' => ['at' => now()->toIso8601String(), 'by' => auth()->id(), 'datum' => now()->format('d.m.Y')],
            'sections' => $sections,
            'gerichte' => $gerichte,
            'basisrezepte' => $this->zutaten->basisrezepte(),
            'freie_kapitel' => $kapitel,
            'personen' => isset($quelle['personen']) && (int) $quelle['personen'] > 0 ? (int) $quelle['personen'] : null,
            'legende' => $quelle['legende'] ?? null,
            'luecken' => $luecken,
        ];
    }

    /**
     * Allowlist-Karte eines Gerichts. Keine Mengen, Preise, Lieferanten, KI-Felder.
     *
     * @return array<string,mixed>
     */
    public function gerichtKarte(Team $team, FoodAlchemistRecipe $recipe, string $label, bool $mitZutaten = true, ?\Platform\FoodAlchemist\Models\FoodAlchemistRecipeDarreichung $dar = null): array
    {
        $dar ??= $recipe->standardPresentation;
        $regen = $this->regeneration->fuerRezept($recipe);
        $regenZeilen = [];
        foreach ([...$regen['gesamt'], ...$regen['komponenten']] as $z) {
            if (($z['herkunft'] ?? null) === \Platform\FoodAlchemist\Services\Produktion\RegenerationCascadeService::HERKUNFT_FEHLT) {
                continue;
            }
            $kalt = (bool) ($z['ist_kalt'] ?? false);
            if (! $kalt && $z['device'] === null && $z['temp_c'] === null && $z['duration_min'] === null) {
                continue;
            }
            $regenZeilen[] = [
                'komponente' => (string) $z['label'],
                'kalt' => $kalt,
                'geraet' => $z['device'],
                'temp_c' => $z['temp_c'],
                'dauer_min' => $z['duration_min'],
                'kern_c' => $z['core_temp_c'],
                'hinweis' => $z['note'],
            ];
        }

        return [
            'name' => $label !== '' ? $label : (string) $recipe->name,
            'foto' => self::rezeptFotoSnapshot($recipe),
            'portion' => [
                'gramm' => $dar?->quantity_per_unit_g !== null ? (float) $dar->quantity_per_unit_g : null,
                'form' => $dar?->bezeichnung(),
                'geschirr' => $dar?->vessel?->name,
                'vehikel' => $dar?->serving_vehicle_vocab_id !== null
                    ? \Illuminate\Support\Facades\DB::table('foodalchemist_vocab_serving_vehicles')->where('id', $dar->serving_vehicle_vocab_id)->value('name')
                    : null,
            ],
            'bilder' => self::rezeptBilderSnapshot($recipe),
            'behaelter' => $this->behaelter($recipe),
            // #1003 Handy-Detail: zeigt die Zutaten selbst (aus dem Rezept) und spart den Report-Lauf
            'zutaten' => $mitZutaten ? $this->zutaten->fuerGericht($team, $recipe, $dar) : null,
            'zubereitung' => self::schritteSnapshot($recipe->steps),
            'anrichten' => self::schritteSnapshot($recipe->platingSteps),
            'regeneration' => $regenZeilen,
            // 20.11.2026 (Dominique): Reiter „Gefäß“ statt „Bestandteile“ — Gefäß + Zubehör je Portion dieser Darreichung, ohne Preise
            // (gleiche Quelle wie Kosten und Logistik). Leere Liste = kein Gefäß hinterlegt.
            'gefaess' => $dar !== null ? app(\Platform\FoodAlchemist\Services\Rezept\DarreichungService::class)->gefaessZeilenJePortion($dar, $team) : [],
            'codes' => [],
        ];
    }

    /** Kennzeichnung genau dieses Rezepts; niemals die Angaben des übergeordneten Gerichts übernehmen. */
    public static function kennzeichnungSnapshot(FoodAlchemistRecipe $recipe, ?Team $team = null): array
    {
        $agg = app(\Platform\FoodAlchemist\Services\Concepter\ConcepterAggregateService::class);
        $daten = $agg->kennzeichnungFromGerichte(collect([$recipe]));
        $katalog = $agg->kennzeichnungKatalog($team)['allergene'];
        $out = ['enthalten' => [], 'spuren' => [], 'offen' => false];
        foreach ($daten['allergene'] as $a) {
            if (in_array($a['status'], ['enthalten', 'spuren'], true)) {
                $out[$a['status']][] = ['code' => $katalog[$a['slug']]['code'], 'label' => $a['label']];
            } elseif ($a['status'] === 'unbekannt') { $out['offen'] = true; }
        }
        return $out;
    }

    /** Nur bekannte Karten und öffentliche Mengenangaben in den Navigationsbaum übernehmen. */
    private function navigationsKnoten(array $nodes, array $index): array
    {
        $out = [];
        foreach ($nodes as $node) {
            if (($node['kind'] ?? '') === 'gericht' && isset($index[$node['key']])) {
                $out[] = ['kind' => 'gericht'] + $index[$node['key']];
            } elseif (($node['kind'] ?? '') === 'paket') {
                $children = $this->navigationsKnoten($node['children'], $index);
                if (array_filter($children, fn ($child) => $child['kind'] !== 'header') !== []) { $out[] = ['kind' => 'paket', 'label' => $node['label'], 'children' => $children]; }
            } elseif (($node['kind'] ?? '') === 'header') {
                $out[] = ['kind' => 'header', 'label' => $node['label']];
            }
        }
        return $out;
    }

    /** @return list<array{zweck:string, name:string}> Behälter zum Regenerieren und zur Ausgabe (Eigene Zeilen des Gerichts). */
    private function behaelter(FoodAlchemistRecipe $recipe): array
    {
        $labels = ['regenerieren' => 'Regenerieren', 'ausgabe' => 'Ausgabe'];
        $out = [];
        foreach ($recipe->containers as $c) {
            if (isset($labels[$c->zweck]) && $c->container?->name) {
                $out[] = ['zweck' => $labels[$c->zweck], 'name' => (string) $c->container->name];
            }
        }

        return $out;
    }

    /** @return list<array{nr:int, text:string, fotos:list<array{context_file_id:?int, path:?string, caption:?string}>}> */
    public static function schritteSnapshot(iterable $steps): array
    {
        $out = [];
        $nr = 0;
        foreach ($steps as $s) {
            $nr++;
            $fotos = [];
            foreach ($s->photos as $p) {
                $fotos[] = ['context_file_id' => $p->context_file_id ?? null, 'path' => $p->pfad, 'caption' => $p->caption];
            }
            $out[] = ['nr' => $nr, 'text' => (string) $s->text, 'fotos' => $fotos];
        }

        return $out;
    }

    /** Allgemeine Bilder einschließlich des Ergebnisbilds; Schrittfotos bleiben beim jeweiligen Schritt. */
    private static function allgemeineBilder(FoodAlchemistRecipe $recipe): \Illuminate\Support\Collection
    {
        $recipe->loadMissing('stepPhotos.steps');
        return $recipe->stepPhotos->filter(fn ($p) => $p->is_result || $p->steps->isEmpty())->sortByDesc('is_result')->values();
    }

    public static function rezeptFotoSnapshot(FoodAlchemistRecipe $recipe): ?array
    {
        if ($recipe->image_context_file_id || $recipe->image_path) {
            return ['context_file_id' => $recipe->image_context_file_id, 'path' => $recipe->image_path];
        }
        $p = self::allgemeineBilder($recipe)->first();
        return $p ? ['context_file_id' => $p->context_file_id, 'path' => $p->pfad, 'caption' => $p->caption] : null;
    }

    public static function rezeptBilderSnapshot(FoodAlchemistRecipe $recipe): array
    {
        $hero = self::rezeptFotoSnapshot($recipe);
        return self::allgemeineBilder($recipe)
            ->reject(fn ($p) => ($p->context_file_id && $p->context_file_id == ($hero['context_file_id'] ?? null))
                || ($p->pfad && $p->pfad === ($hero['path'] ?? null)))
            ->map(fn ($p) => ['context_file_id' => $p->context_file_id, 'path' => $p->pfad, 'caption' => $p->caption])
            ->values()->all();
    }

    /** @return list<string> */
    private function fehlendeAbschnitte(array $karte): array
    {
        $fehlt = [];
        foreach (['zutaten' => 'Zutaten', 'zubereitung' => 'Zubereitung', 'anrichten' => 'Anrichten', 'regeneration' => 'Regeneration'] as $k => $l) {
            if (($k === 'zutaten' ? $karte[$k]['zeilen'] : $karte[$k]) === []) {
                $fehlt[] = $l;
            }
        }

        return $fehlt;
    }

    // ── Bilder ─────────────────────────────────────────────────────────────

    /** Identifier → frisch signierte URL (Snapshot speichert nur Identifier). */
    public function hydrateImages(array $snapshot): array
    {
        foreach ($snapshot['gerichte'] ?? [] as $key => $g) {
            $snapshot['gerichte'][$key] = $this->hydrateKarte($g);
        }

        foreach ($snapshot['basisrezepte'] ?? [] as $key => $b) {
            $snapshot['basisrezepte'][$key] = $this->hydrateKarte($b);
        }

        return $snapshot;
    }

    /** Bilder EINER Gericht-Karte (Foto, Schritt-Fotos) → frisch signierte URLs. */
    public function hydrateKarte(array $g): array
    {
        $url = fn (?array $img) => (is_array($img) && (($img['context_file_id'] ?? null) || ($img['path'] ?? null)))
            ? $this->media->url($img['context_file_id'] ?? null, $img['path'] ?? null) : null;
        $g['foto_url'] = $url($g['foto'] ?? null);
        foreach ($g['bilder'] ?? [] as $i => $bild) {
            $g['bilder'][$i]['url'] = $url($bild);
        }
        foreach (['zubereitung', 'anrichten'] as $abschnitt) {
            foreach ($g[$abschnitt] ?? [] as $i => $s) {
                foreach ($s['fotos'] ?? [] as $j => $f) {
                    $g[$abschnitt][$i]['fotos'][$j]['url'] = $url($f);
                }
            }
        }

        return $g;
    }

    // ── intern ─────────────────────────────────────────────────────────────

    private function resolveEntity(Team $team, string $type, int $id, bool $forWrite): Model
    {
        $class = match ($type) {
            self::TYPE_FOODBOOK => FoodAlchemistFoodbook::class,
            self::TYPE_SPEISEKARTE => FoodAlchemistSpeisekarte::class,
            self::TYPE_SPEISEPLAN => FoodAlchemistSpeiseplan::class,
            self::TYPE_ANGEBOT => FoodAlchemistAngebot::class,
            default => throw new \InvalidArgumentException("Unbekannter Handbuch-Typ '{$type}'."),
        };
        $entity = $class::visibleToTeam($team)->findOrFail($id);
        if ($forWrite && ! $entity->isOwnedBy($team)) {
            throw new \RuntimeException('Diese Ausgabe gehört einem anderen Team und kann nicht veröffentlicht werden.');
        }

        return $entity;
    }

    private function neuerToken(): string
    {
        do {
            $token = bin2hex(random_bytes(16));
        } while (FoodAlchemistHandbuch::withTrashed()->where('token', $token)->exists());

        return $token;
    }

    private function publicUrl(string $token): string
    {
        return route('foodalchemist.presentation.handbuch', ['token' => $token]);
    }

    private function parseExpiry(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
