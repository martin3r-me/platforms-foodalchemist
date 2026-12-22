{{-- Stufe 4 · Haltbarmachungen am Basisrezept: Verfahren, Haltbarkeit, Standard, Schritte nach der Herstellung. --}}
@php
    $lagerLabel = ['gekuehlt' => 'gekühlt', 'tiefgekuehlt' => 'tiefgekühlt', 'trocken' => 'ungekühlt'];
    $artLabel = ['einmal' => 'einmal je Auftrag', 'je_durchgang' => 'je Ansatz', 'passiv' => 'passiv (läuft nebenher)'];
@endphp
<div data-haltbar-editor class="flex flex-col gap-3">
    @if($fehler)
        <x-fa::notice tone="crit" data-haltbar-fehler>{{ $fehler }}</x-fa::notice>
    @endif

    @if($recipeId === null)
        <p class="fa-t-muted">Rezept erst speichern, danach lässt sich die Haltbarmachung pflegen.</p>
    @else
        @forelse($varianten as $v)
            <div wire:key="haltbar-variante-{{ $v['id'] }}" data-haltbar-variante="{{ $v['id'] }}" class="rounded-[var(--fa-radius-control)] border border-[var(--fa-line)] px-3 py-2.5 flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="fa-t-strong">{{ $v['verfahren'] }}</span>
                    @if($v['is_standard'])<x-fa::badge tone="accent">Standard</x-fa::badge>@endif
                    @if($v['nutzbar'])
                        <x-fa::badge tone="ok">nutzbar · {{ $v['vorlauf_tage'] }} Tage Vorlauf</x-fa::badge>
                    @else
                        <x-fa::badge tone="warn" data-haltbar-nicht-nutzbar>{{ $v['nicht_nutzbar_weil'] }}</x-fa::badge>
                    @endif
                    <span class="fa-t-muted">{{ $lagerLabel[$v['lagerart']] ?? $v['lagerart'] }}@if($v['max_temp_c'] !== null), höchstens {{ rtrim(rtrim(number_format($v['max_temp_c'], 1, ',', ''), '0'), ',') }} °C @endif @if($v['auftau_tage'] > 0)· {{ $v['auftau_tage'] }} Tag(e) auftauen @endif</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="fa-t-label">haltbar</span>
                    <x-fa::input type="number" min="1" size="sm" class="w-20" wire:model="tage.{{ $v['id'] }}" aria-label="Haltbarkeit in Tagen" data-haltbar-tage />
                    <span class="fa-t-muted">Tage</span>
                    <x-fa::button size="sm" variant="ghost" wire:click="tageSpeichern({{ $v['id'] }})">Übernehmen</x-fa::button>
                    @unless($v['is_standard'])
                        <x-fa::button size="sm" variant="ghost" wire:click="standardSetzen({{ $v['id'] }})" data-haltbar-standard>Als Standard</x-fa::button>
                    @endunless
                    <x-fa::button size="sm" variant="ghost" wire:click="entfernen({{ $v['id'] }})" wire:confirm="Haltbarmachung „{{ $v['verfahren'] }}“ vom Rezept entfernen?">Entfernen</x-fa::button>
                    @if(($v['zeit']['quelle'] ?? null) === 'schritte')
                        <span class="fa-t-muted">Zusatzzeit: {{ (int) $v['zeit']['einmal_min'] }} min je Auftrag + {{ (int) $v['zeit']['je_ansatz_min'] }} min je Ansatz</span>
                    @endif
                </div>
                @if($v['note'])<p class="fa-t-muted">{{ $v['note'] }}</p>@endif

                <div class="flex flex-col gap-1.5" data-haltbar-schritte>
                    <span class="fa-t-label">Schritte nach der Herstellung</span>
                    @foreach($schritte[$v['id']] ?? [] as $i => $s)
                        <div wire:key="haltbar-schritt-{{ $v['id'] }}-{{ $i }}" class="flex flex-wrap items-center gap-2">
                            <span class="fa-t-muted w-5 text-right">{{ $i + 1 }}</span>
                            <x-fa::input size="sm" class="flex-1 min-w-48" wire:model="schritte.{{ $v['id'] }}.{{ $i }}.text" aria-label="Schritt {{ $i + 1 }}" />
                            <x-fa::select size="sm" wire:model="schritte.{{ $v['id'] }}.{{ $i }}.zeit_art" :options="$artLabel" aria-label="Zeit-Art" />
                            <x-fa::input type="number" min="0" size="sm" class="w-20" wire:model="schritte.{{ $v['id'] }}.{{ $i }}.zeit_min" placeholder="min" aria-label="Minuten" />
                            <x-fa::button size="sm" variant="ghost" wire:click="schrittEntfernen({{ $v['id'] }}, {{ $i }})" aria-label="Schritt entfernen">×</x-fa::button>
                        </div>
                    @endforeach
                    <div class="flex gap-2">
                        <x-fa::button size="sm" variant="ghost" wire:click="schrittHinzufuegen({{ $v['id'] }})">Schritt hinzufügen</x-fa::button>
                        <x-fa::button size="sm" variant="secondary" wire:click="schritteSpeichern({{ $v['id'] }})" data-haltbar-schritte-speichern>Schritte speichern</x-fa::button>
                    </div>
                </div>
            </div>
        @empty
            <p class="fa-t-muted" data-haltbar-leer>Noch keine Haltbarmachung. Ohne sie rechnet der Produktionsplaner nur mit „frisch“.</p>
        @endforelse

        @if($verfahrenFrei->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">
                <x-fa::select size="sm" wire:model="neuesVerfahren" placeholder="Verfahren wählen …" aria-label="Verfahren" data-haltbar-neu>
                    @foreach($verfahrenFrei as $vf)
                        <option value="{{ $vf->id }}">{{ $vf->name }} (bis {{ $vf->max_haltbarkeit_tage }} T.{{ $vf->status !== 'freigegeben' ? ', Entwurf' : '' }})</option>
                    @endforeach
                </x-fa::select>
                <x-fa::button size="sm" variant="secondary" icon="heroicon-m-plus" wire:click="hinzufuegen" data-haltbar-hinzufuegen>Hinzufügen</x-fa::button>
            </div>
        @endif
        <p class="fa-t-muted">Verfahren und ihre Grenzen pflegst du unter Einstellungen → Küche → Haltbarmachung. Nur freigegebene Verfahren wirken im Planer.</p>
    @endif
</div>
