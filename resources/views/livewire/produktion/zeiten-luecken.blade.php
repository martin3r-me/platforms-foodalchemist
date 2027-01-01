{{-- Lückenbericht Zeiten und Behälter (01.01.2027): Arbeitsliste zum Nachtragen, nur lesend. --}}
@php $zahl = fn ($n) => number_format((int) $n, 0, ',', '.'); @endphp
<x-ui-page>
    <x-slot:navbar>
        <x-foodalchemist::shell.page-navbar title="Zeiten nachtragen" icon="heroicon-o-clock" />
    </x-slot:navbar>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Food Alchemist', 'href' => route('foodalchemist.dashboard'), 'icon' => 'cube'],
            ['label' => 'Produktion', 'href' => route('foodalchemist.produktion.index')],
            ['label' => 'Zeiten nachtragen'],
        ]" />
    </x-slot>

    <x-ui-page-container padding="px-6 py-6" spacing="space-y-5">
        <x-fa::page-header title="Zeiten nachtragen" subtitle="Wo Angaben für Produktion, Packen und Preis noch fehlen." />

        @if($bericht === null)
            <x-fa::card><x-fa::empty icon="heroicon-o-user-group" title="Kein Team zugeordnet">Wähle oben ein Team aus.</x-fa::empty></x-fa::card>
        @else
            <p class="fa-t-muted">
                Geprüft: {{ $zahl($bericht['rezepte_geprueft']['basisrezepte']) }} Basisrezepte und {{ $zahl($bericht['rezepte_geprueft']['gerichte']) }} Gerichte.
                Schrittzeiten: {{ $zahl($bericht['schritte']['ki']) }} von der KI geschätzt, {{ $zahl($bericht['schritte']['manual']) }} von Hand, {{ $zahl($bericht['schritte']['gemessen']) }} gemessen, {{ $zahl($bericht['schritte']['ohne_zeit']) }} ohne Zeit.
                Geräte im Teamprofil ohne Anzahl: {{ $zahl($bericht['geraete']['ohne_anzahl']) }} von {{ $zahl($bericht['geraete']['vorhanden']) }}.
            </p>

            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Lücke wählen">
                @foreach($bericht['luecken'] as $l)
                    <x-fa::button size="sm" :variant="$luecke === $l['code'] ? 'primary' : 'secondary'" wire:click="waehle('{{ $l['code'] }}')" wire:key="l-{{ $l['code'] }}"
                                  aria-pressed="{{ $luecke === $l['code'] ? 'true' : 'false' }}" title="{{ $l['was'] }}" data-luecke="{{ $l['code'] }}">{{ \Platform\FoodAlchemist\Services\Produktion\ZeitenLueckenService::LUECKEN[$l['code']][3] }}: {{ $zahl($l['anzahl']) }}</x-fa::button>
                @endforeach
            </div>

            <x-fa::card>
                @if($bericht['rezepte'] === [])
                    <x-fa::empty icon="heroicon-o-check-circle" title="Keine Lücken">Hier ist nichts nachzutragen.</x-fa::empty>
                @else
                    <ul class="divide-y divide-[var(--fa-line)]">
                        @foreach($bericht['rezepte'] as $r)
                            <li class="px-4 py-3" wire:key="r-{{ $r['id'] }}" data-luecken-rezept="{{ $r['id'] }}">
                                <a class="font-medium text-[var(--fa-accent)]" href="{{ $r['ebene'] === 'gericht' ? route('foodalchemist.verkauf.index', ['rezept' => $r['id']]) : route('foodalchemist.recipes.index', ['rezept' => $r['id']]) }}">{{ $r['name'] }}</a>
                                <span class="fa-t-muted">{{ $r['ebene'] === 'gericht' ? 'Gericht' : 'Basisrezept' }} {{ $r['id'] }}</span>
                                <div class="fa-t-muted">{{ implode(' · ', array_map(fn ($c) => \Platform\FoodAlchemist\Services\Produktion\ZeitenLueckenService::LUECKEN[$c][1], $r['luecken'])) }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-fa::card>

            <div class="flex items-center gap-2">
                <x-fa::button size="sm" variant="secondary" wire:click="blaettern(-1)" :disabled="$seite <= 1">Zurück</x-fa::button>
                <span class="fa-t-muted">Seite {{ $seite }} von {{ max(1, (int) ceil($bericht['gesamt'] / $jeSeite)) }}, {{ $zahl($bericht['gesamt']) }} Rezepte</span>
                <x-fa::button size="sm" variant="secondary" wire:click="blaettern(1)" :disabled="$seite * $jeSeite >= $bericht['gesamt']">Weiter</x-fa::button>
            </div>
        @endif
    </x-ui-page-container>
</x-ui-page>
