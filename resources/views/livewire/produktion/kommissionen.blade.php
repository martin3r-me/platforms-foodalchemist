{{-- Packlisten je Veranstaltung (01.01.2027): am Rechner planen, auf dem Handy abhaken. --}}
@php
    use Platform\FoodAlchemist\Services\Produktion\KommissionService as K;
    $zahl = fn ($n) => $n === null ? '–' : rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
    $tag = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->format('d.m.Y') : '–';
    $ton = ['geplant' => 'neutral', 'freigegeben' => 'info', 'kommissioniert' => 'ok', 'verladen' => 'ok', 'uebergeben' => 'ok', 'zurueck' => 'neutral', 'storniert' => 'neutral'];
@endphp
<x-ui-page>
    <x-slot:navbar>
        <x-foodalchemist::shell.page-navbar title="Packlisten" icon="heroicon-o-clipboard-document-check" />
    </x-slot:navbar>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Food Alchemist', 'href' => route('foodalchemist.dashboard'), 'icon' => 'cube'],
            ['label' => 'Produktion', 'href' => route('foodalchemist.produktion.index')],
            ['label' => 'Packlisten'],
        ]" />
    </x-slot>

    <x-ui-page-container padding="px-4 py-4 sm:px-6 sm:py-6" spacing="space-y-4">
        @if($fehler)
            <x-fa::notice tone="crit" role="alert" data-packliste-fehler>{{ $fehler }}</x-fa::notice>
        @endif

        @if($team === null)
            <x-fa::card><x-fa::empty icon="heroicon-o-user-group" title="Kein Team zugeordnet">Wähle oben ein Team aus.</x-fa::empty></x-fa::card>
        @elseif($d === null)
            <x-fa::page-header title="Packlisten" subtitle="Was für welche Veranstaltung gepackt wird.">
                <x-slot:actions>
                    @if($schreibbar)<x-fa::button variant="primary" icon="heroicon-m-plus" wire:click="$toggle('anlegenOffen')" data-packliste-neu>Neue Packliste</x-fa::button>@endif
                </x-slot:actions>
            </x-fa::page-header>

            @if($anlegenOffen && $schreibbar)
                <x-fa::card class="p-4">
                    <form wire:submit="anlegen" class="grid gap-3 sm:grid-cols-2">
                        <x-fa::field label="Veranstaltung" for="pl-name" required><x-fa::input id="pl-name" wire:model="neu.name" /></x-fa::field>
                        <x-fa::field label="Datum" for="pl-datum" required><x-fa::input id="pl-datum" type="date" wire:model="neu.datum" /></x-fa::field>
                        <x-fa::field label="Konzept suchen" for="pl-suche"><x-fa::input id="pl-suche" wire:model.live.debounce.300ms="konzeptSuche" placeholder="Name" /></x-fa::field>
                        <x-fa::field label="Konzept" for="pl-konzept" required>
                            <x-fa::select id="pl-konzept" wire:model="neu.concept_id"><option value="">Bitte wählen</option>@foreach($konzepte as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</x-fa::select>
                        </x-fa::field>
                        <x-fa::field label="Personen" for="pl-pers" required><x-fa::input id="pl-pers" inputmode="numeric" wire:model="neu.persons" /></x-fa::field>
                        <x-fa::field label="Ort" for="pl-ort"><x-fa::input id="pl-ort" wire:model="neu.ort" /></x-fa::field>
                        <div><x-fa::button type="submit" variant="primary" data-packliste-anlegen>Anlegen</x-fa::button></div>
                    </form>
                </x-fa::card>
            @endif

            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Status wählen">
                @foreach(['' => 'Alle'] + K::STATUS as $s => $label)
                    <x-fa::button size="sm" :variant="$statusFilter === $s ? 'primary' : 'secondary'" wire:click="$set('statusFilter', '{{ $s }}')" aria-pressed="{{ $statusFilter === $s ? 'true' : 'false' }}">{{ $label }}</x-fa::button>
                @endforeach
            </div>

            <x-fa::card>
                @if($listen->isEmpty())
                    <x-fa::empty icon="heroicon-o-clipboard-document-check" title="Keine Packliste">Lege eine Packliste aus einem Konzept und der Personenzahl an.</x-fa::empty>
                @else
                    <ul class="divide-y divide-[var(--fa-line)]">
                        @foreach($listen as $l)
                            <li wire:key="pl-{{ $l['id'] }}">
                                <button type="button" wire:click="oeffnen({{ $l['id'] }})" class="flex w-full flex-wrap items-center gap-2 px-4 py-3 text-left hover:bg-[var(--fa-hover)]" data-packliste="{{ $l['id'] }}">
                                    <span class="min-w-0 flex-1"><span class="font-medium">{{ $l['name'] }}</span><span class="fa-t-muted block">{{ $tag($l['datum']) }}{{ $l['ort'] ? ' · '.$l['ort'] : '' }}</span></span>
                                    @if($l['gesperrt'] > 0)<x-fa::badge tone="crit">{{ $l['gesperrt'] }} gesperrt</x-fa::badge>@endif
                                    <span class="fa-t-muted tabular-nums">{{ $l['gepackt'] }} von {{ $l['gesamt'] }} gepackt</span>
                                    <x-fa::badge :tone="$ton[$l['status']] ?? 'neutral'">{{ $l['status_label'] }}</x-fa::badge>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-fa::card>
        @else
            @php
                $planbar = $schreibbar && $d['status'] === 'geplant';
                $packbar = $schreibbar && $d['status'] === 'freigegeben';
                $messbar = $schreibbar && in_array($d['status'], ['freigegeben', 'kommissioniert', 'verladen'], true);
                $aenderbar = $schreibbar && in_array($d['status'], ['geplant', 'freigegeben', 'kommissioniert'], true);
                $gruppen = collect($d['positionen'])->groupBy(fn ($p) => ! $p['lebensmittel'] ? 'material' : ($p['zone'] ?? 'offen'));
                $titel = ['offen' => 'Zone offen'] + K::ZONEN + ['material' => 'Geschirr und Geräte'];
            @endphp
            <x-fa::page-header :title="$d['name']" :subtitle="$tag($d['datum']).($d['ort'] ? ' · '.$d['ort'] : '').' · '.$d['gepackt'].' von '.$d['gesamt'].' gepackt'">
                <x-slot:actions>
                    <x-fa::badge :tone="$ton[$d['status']] ?? 'neutral'">{{ $d['status_label'] }}</x-fa::badge>
                    <x-fa::button size="sm" variant="ghost" wire:click="schliessen">Alle Packlisten</x-fa::button>
                    <x-fa::button size="sm" variant="secondary" icon="heroicon-o-printer" :href="route('foodalchemist.produktion.kommissionen.dokument', ['kommission' => $d['id']])" target="_blank">Drucken</x-fa::button>
                </x-slot:actions>
            </x-fa::page-header>

            <x-fa::notice tone="warn" data-hygiene-hinweis>{{ $d['hygiene_hinweis'] }}</x-fa::notice>
            @foreach($d['warnungen'] as $w)<p class="fa-t-muted" wire:key="w-{{ md5($w) }}">{{ $w }}</p>@endforeach

            <x-fa::card class="p-4">
                <details @if($d['status'] === 'geplant') open @endif wire:ignore.self>
                    <summary class="cursor-pointer font-medium">Angaben zur Veranstaltung</summary>
                    <form wire:submit="kopfSpeichern" class="grid gap-3 pt-3 sm:grid-cols-3">
                        <x-fa::field label="Lieferart" for="pk-art" hint="Kein Standard, für jede Veranstaltung wählen.">
                            <x-fa::select id="pk-art" wire:model="kopf.lieferart" :disabled="! $planbar"><option value="">Bitte wählen</option>@foreach(K::LIEFERARTEN as $s => $l)<option value="{{ $s }}">{{ $l }}</option>@endforeach</x-fa::select>
                        </x-fa::field>
                        <x-fa::field label="Ort" for="pk-ort"><x-fa::input id="pk-ort" wire:model="kopf.ort" :disabled="! $schreibbar" /></x-fa::field>
                        <x-fa::field label="Verantwortlich" for="pk-ver"><x-fa::input id="pk-ver" wire:model="kopf.verantwortlich" :disabled="! $schreibbar" /></x-fa::field>
                        <x-fa::field label="Abfahrt" for="pk-ab"><x-fa::input id="pk-ab" type="time" wire:model="kopf.abfahrt_zeit" :disabled="! $schreibbar" /></x-fa::field>
                        <x-fa::field label="Aufbau" for="pk-auf"><x-fa::input id="pk-auf" type="time" wire:model="kopf.aufbau_zeit" :disabled="! $schreibbar" /></x-fa::field>
                        <x-fa::field label="Ausgabe" for="pk-aus"><x-fa::input id="pk-aus" type="time" wire:model="kopf.ausgabe_zeit" :disabled="! $schreibbar" /></x-fa::field>
                        <x-fa::field label="Packtag in der Küche" for="pk-tag"><x-fa::input id="pk-tag" type="date" wire:model="kopf.plan_date" :disabled="! $schreibbar" /></x-fa::field>
                        <x-fa::field label="Posten" for="pk-posten"><x-fa::select id="pk-posten" wire:model="kopf.station_id" :disabled="! $schreibbar"><option value="">Nicht zugeteilt</option>@foreach($posten as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</x-fa::select></x-fa::field>
                        <x-fa::field label="Zusätzliche Packzeit (Minuten)" for="pk-min" hint="Nur, was nicht schon als Packzeit am Gericht steht. Zählt nicht in den Preis."><x-fa::input id="pk-min" inputmode="numeric" wire:model="kopf.arbeitszeit_min" :disabled="! $schreibbar" /></x-fa::field>
                        @if($schreibbar)<div class="sm:col-span-3"><x-fa::button type="submit" size="sm" variant="secondary" data-packliste-kopf>Angaben speichern</x-fa::button></div>@endif
                    </form>
                </details>
            </x-fa::card>

            @foreach($titel as $zone => $name)
                @continue(! $gruppen->has($zone))
                <x-fa::card as="section" wire:key="zone-{{ $zone }}" data-packliste-zone="{{ $zone }}">
                    <h3 class="fa-t-h2 border-b border-[var(--fa-line)] px-4 py-3">{{ $name }}</h3>
                    <ul class="divide-y divide-[var(--fa-line)]">
                        @foreach($gruppen[$zone] as $p)
                            <li class="space-y-2 px-4 py-3 {{ $p['gestrichen'] ? 'opacity-60' : '' }}" wire:key="p-{{ $p['id'] }}" data-position="{{ $p['id'] }}">
                                <div class="flex items-start gap-3">
                                    @if($packbar && ! $p['gestrichen'] && ! $p['gesperrt'])
                                        <button type="button" wire:click="abhaken({{ $p['id'] }})" role="checkbox" aria-checked="{{ $p['gepackt'] !== null ? 'true' : 'false' }}" aria-label="{{ $p['name'] }} gepackt" data-abhaken
                                                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[var(--fa-radius-control)] border border-[var(--fa-line)] {{ $p['gepackt'] !== null ? 'bg-[var(--fa-accent)] text-[var(--fa-surface)]' : '' }}">@if($p['gepackt'] !== null)@svg('heroicon-m-check', 'h-6 w-6')@endif</button>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="font-medium {{ $p['gestrichen'] ? 'line-through' : '' }}">{{ $p['name'] }}</div>
                                        <div class="tabular-nums">{{ $p['soll'] === null ? 'Menge fehlt' : $zahl($p['soll']).' '.$p['einheit'] }}
                                            @if($p['einheit'] !== 'kg' && $p['verbrauch_kg'] !== null)<span class="fa-t-muted">({{ $zahl($p['verbrauch_kg']) }} kg)</span>@endif
                                            @if($p['gefaess'])<span class="fa-t-muted">im {{ $p['gefaess'] }}</span>@endif
                                        </div>
                                        @if($p['gepackt'] !== null)<div class="fa-t-muted">Gepackt: {{ $zahl($p['gepackt']) }} {{ $p['einheit'] }}{{ $p['fehl_grund'] ? ', fehlt '.$zahl($p['fehlmenge']).': '.$p['fehl_grund'] : '' }}</div>@endif
                                        @foreach($p['hinweise'] as $h)<div class="text-[var(--fa-warn)]">{{ $h }}</div>@endforeach
                                        @foreach($p['temperaturen'] as $t)
                                            <div class="{{ $t['in_ordnung'] === false ? 'text-[var(--fa-crit)]' : 'fa-t-muted' }}">{{ K::MOMENTE[$t['moment']] ?? $t['moment'] }}: {{ $zahl($t['temperatur_c']) }} °C, {{ \Illuminate\Support\Carbon::parse($t['gemessen_um'])->format('d.m. H:i') }}, {{ $t['gemessen_von'] }}{{ $t['in_ordnung'] === null ? ', nicht bewertet' : '' }}</div>
                                        @endforeach
                                    </div>
                                    <div class="flex flex-wrap justify-end gap-1">
                                        @if($p['nachtrag'])<x-fa::badge tone="info">Nachtrag</x-fa::badge>@endif
                                        @if($p['gesperrt'])<x-fa::badge tone="crit">Gesperrt</x-fa::badge>@endif
                                        @if($p['soll_von_hand'] && $p['soll_berechnet'] !== null)<x-fa::badge tone="neutral">von Hand</x-fa::badge>@endif
                                    </div>
                                </div>

                                @if($p['gesperrt'] && $schreibbar)
                                    <div class="space-y-2 rounded-[var(--fa-radius-control)] border border-[var(--fa-crit)] p-3" data-sperre>
                                        <p>{{ $p['sperr_grund'] }}. Die Ware bleibt stehen, bis du entscheidest.</p>
                                        <x-fa::input size="sm" wire:model="eingabe.{{ $p['id'] }}.entscheid_grund" placeholder="Grund" aria-label="Grund der Entscheidung" />
                                        <div class="flex flex-wrap gap-2">
                                            <x-fa::button size="sm" variant="secondary" wire:click="sperre({{ $p['id'] }}, 'verwerfen')">Verwerfen</x-fa::button>
                                            <x-fa::button size="sm" variant="secondary" wire:click="sperre({{ $p['id'] }}, 'freigeben')" wire:confirm="Trotz Temperatur außerhalb der Regel freigeben? Dein Name und der Grund werden festgehalten.">Trotzdem freigeben</x-fa::button>
                                        </div>
                                    </div>
                                @endif

                                @if(! $p['gestrichen'] && ! $p['gesperrt'] && ($packbar || ($messbar && $p['braucht_temperatur'])))
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if($messbar && $p['braucht_temperatur'])
                                            <x-fa::input size="sm" inputmode="text" class="w-20" wire:model="eingabe.{{ $p['id'] }}.temp" placeholder="°C" aria-label="Temperatur {{ $p['name'] }}" />
                                            <span class="w-36"><x-fa::select id="mo-{{ $p['id'] }}" size="sm" wire:model="eingabe.{{ $p['id'] }}.moment" aria-label="Zeitpunkt der Messung">@foreach(K::MOMENTE as $s => $l)<option value="{{ $s }}">{{ $l }}</option>@endforeach</x-fa::select></span>
                                            <x-fa::button size="sm" variant="secondary" wire:click="temperaturSpeichern({{ $p['id'] }})" data-temperatur>Temperatur speichern</x-fa::button>
                                        @endif
                                        @if($packbar)
                                            <details wire:ignore.self><summary class="cursor-pointer fa-t-muted">Andere Menge</summary>
                                                <div class="flex flex-wrap items-center gap-2 pt-2">
                                                    <x-fa::input size="sm" inputmode="decimal" class="w-24" wire:model="eingabe.{{ $p['id'] }}.gepackt" placeholder="{{ $p['einheit'] }}" aria-label="Gepackte Menge" />
                                                    <x-fa::input size="sm" class="w-44" wire:model="eingabe.{{ $p['id'] }}.grund" placeholder="Grund, wenn etwas fehlt" aria-label="Grund der Fehlmenge" />
                                                    <x-fa::button size="sm" variant="secondary" wire:click="teilmenge({{ $p['id'] }})" data-teilmenge>Speichern</x-fa::button>
                                                </div>
                                            </details>
                                        @endif
                                    </div>
                                @endif

                                <details class="fa-t-muted" wire:ignore.self>
                                    <summary class="cursor-pointer">Mehr</summary>
                                    <div class="space-y-2 pt-2">
                                        @if($p['komponenten'] !== [])
                                            <ul>@foreach($p['komponenten'] as $c)<li>{{ $c['name'] }}: {{ isset($c['stueck']) ? $zahl($c['stueck']).' Stück' : (($c['kg'] ?? null) === null ? 'Menge fehlt' : $zahl($c['kg']).' kg') }}</li>@endforeach</ul>
                                        @endif
                                        @forelse($p['produktion'] as $h)<div>Produktion am {{ $tag($h['tag']) }}: {{ $h['auftrag'] ?: 'Auftrag '.$h['order_id'] }}</div>@empty @if($p['recipe_id'])<div>Kein Produktionsauftrag in den sieben Tagen davor.</div>@endif @endforelse
                                        @if($aenderbar)
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if($p['lebensmittel'])
                                                    @foreach(K::ZONEN as $s => $l)<x-fa::button size="sm" :variant="$p['zone'] === $s ? 'primary' : 'secondary'" wire:click="zoneSetzen({{ $p['id'] }}, '{{ $s }}')">{{ $l }}</x-fa::button>@endforeach
                                                @endif
                                                <x-fa::button size="sm" variant="ghost" wire:click="streichen({{ $p['id'] }}, {{ $p['gestrichen'] ? 'false' : 'true' }})">{{ $p['gestrichen'] ? 'Wieder aufnehmen' : 'Streichen' }}</x-fa::button>
                                            </div>
                                            @if($planbar || ($p['nachtrag'] && $p['gepackt'] === null))
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <x-fa::input size="sm" inputmode="decimal" class="w-24" wire:model="eingabe.{{ $p['id'] }}.soll" placeholder="{{ $zahl($p['soll']) }}" aria-label="Menge" />
                                                    <x-fa::input size="sm" class="w-28" wire:model="eingabe.{{ $p['id'] }}.einheit" placeholder="{{ $p['einheit'] }}" aria-label="Einheit" />
                                                    <x-fa::button size="sm" variant="secondary" wire:click="sollSetzen({{ $p['id'] }})" data-soll>Menge ändern</x-fa::button>
                                                    @if($p['warm'])
                                                        @foreach(K::LIEFERARTEN as $s => $l)<x-fa::button size="sm" :variant="$p['lieferart'] === $s ? 'primary' : 'secondary'" wire:click="lieferartSetzen({{ $p['id'] }}, '{{ $p['lieferart'] === $s ? '' : $s }}')">{{ $s === 'heiss' ? 'Diese heiß' : 'Diese kalt' }}</x-fa::button>@endforeach
                                                    @endif
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </details>
                            </li>
                        @endforeach
                    </ul>
                </x-fa::card>
            @endforeach

            @if($aenderbar)
                <x-fa::card class="p-4">
                    <details wire:ignore.self>
                        <summary class="cursor-pointer font-medium">Gerät oder Material ergänzen</summary>
                        <form wire:submit="zusatzHinzu" class="flex flex-wrap items-end gap-3 pt-3">
                            <x-fa::field label="Art" for="pz-art"><x-fa::select id="pz-art" wire:model.live="zusatz.art"><option value="equipment">Gerät aus dem Gerätepark</option><option value="frei">Anderes Material</option></x-fa::select></x-fa::field>
                            @if(($zusatz['art'] ?? '') === 'equipment')
                                <x-fa::field label="Gerät" for="pz-g"><x-fa::select id="pz-g" wire:model="zusatz.equipment_id"><option value="">Bitte wählen</option>@foreach($geraete as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</x-fa::select></x-fa::field>
                            @else
                                <x-fa::field label="Bezeichnung" for="pz-n"><x-fa::input id="pz-n" wire:model="zusatz.name" /></x-fa::field>
                            @endif
                            <x-fa::field label="Anzahl" for="pz-m"><x-fa::input id="pz-m" class="w-24" inputmode="decimal" wire:model="zusatz.soll" /></x-fa::field>
                            <x-fa::button type="submit" variant="secondary" data-zusatz>Ergänzen</x-fa::button>
                        </form>
                    </details>
                </x-fa::card>
            @endif

            @if($d['ruecklauf'] !== [])
                <x-fa::card class="p-4" data-ruecklauf>
                    <h3 class="fa-t-h2">Kommt zurück</h3>
                    <ul>@foreach($d['ruecklauf'] as $r)<li class="tabular-nums">{{ $zahl($r['stueck']) }} × {{ $r['name'] }}</li>@endforeach</ul>
                </x-fa::card>
            @endif

            @if($d['ohne_temperatur'] !== [])<p class="text-[var(--fa-warn)]" data-ohne-temperatur>Ohne Temperatur: {{ implode(', ', $d['ohne_temperatur']) }}.</p>@endif

            @if($schreibbar)
                <x-fa::card class="space-y-3 p-4">
                    @if($messbar)<x-fa::field label="Name für Messung und Entscheidung" for="pl-messer"><x-fa::input id="pl-messer" wire:model="messer" /></x-fa::field>@endif
                    <div class="flex flex-wrap gap-2">
                        @foreach($d['naechste_schritte'] as $i => $s)
                            @if($s['status'] === 'storniert')
                                <x-fa::button variant="ghost" wire:click="statusSetzen('storniert')" wire:confirm="Packliste stornieren? Sie lässt sich danach nicht wieder öffnen.">Stornieren</x-fa::button>
                            @else
                                <x-fa::button :variant="$i === 0 ? 'primary' : 'ghost'" wire:click="statusSetzen('{{ $s['status'] }}')" :disabled="$s['hindernisse'] !== []" data-status="{{ $s['status'] }}">{{ $i === 0 ? $s['label'] : 'Zurück auf '.$s['label'] }}</x-fa::button>
                            @endif
                        @endforeach
                        @if($aenderbar)<x-fa::button variant="ghost" wire:click="neuRechnen">Mengen neu berechnen</x-fa::button>@endif
                    </div>
                    @foreach($d['naechste_schritte'][0]['hindernisse'] ?? [] as $h)<p class="fa-t-muted" data-hindernis>{{ $h }}</p>@endforeach
                </x-fa::card>
            @endif
        @endif
    </x-ui-page-container>
</x-ui-page>
