{{-- Preise gegen Vollkosten (20.12.2026): Gewinn nach Vollkosten je Darreichung. Nur lesend, Festpreise bleiben fest. --}}
@php
    $pct = fn ($v) => $v === null ? '–' : number_format((float) $v, 1, ',', '.') . ' %';
    $ton = ['gruen' => 'ok', 'gelb' => 'warn', 'rot' => 'crit', 'offen' => 'neutral', 'ohne_vk' => 'neutral'];
    $text = ['gruen' => 'im Ziel', 'gelb' => 'unter Ziel', 'rot' => 'zu niedrig', 'offen' => 'offen', 'ohne_vk' => 'ohne VK'];
@endphp
<div class="flex flex-col gap-4" data-ctrl-gewinn-liste>
    @if($daten === null)
        <x-fa::signal tone="info">Kein Team gewählt.</x-fa::signal>
    @else
        <p class="fa-t-muted max-w-[80ch]">
            Gewinn nach Vollkosten = VK netto minus Vollkosten der Darreichung, in % vom VK. Grün ab {{ $pct($daten['ziel_db_pct']) }},
            rot unter {{ $pct($daten['min_margin_pct']) }} (Einstellungen, Herstellkosten). Die Liste ändert keine Preise.
            @if($daten['stand']) Stand der Vollkosten: {{ \Illuminate\Support\Carbon::parse($daten['stand'])->format('d.m.Y H:i') }}. @endif
        </p>
        @if($daten['vk_methode'] !== 'vollkosten')
            <x-fa::signal tone="info">Das Team rechnet nach Basissatz. Vollkosten gibt es erst nach der Umstellung auf Vollkosten.</x-fa::signal>
        @endif

        <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,16rem),1fr))] gap-3" data-ctrl-gewinn-zaehler>
            @foreach(['fixed' => 'Festpreise', 'auto' => 'Gerechnete Preise'] as $m => $label)
                <div class="rounded-[var(--fa-radius-card)] border border-[var(--fa-line)] p-3">
                    <p class="fa-t-label">{{ $label }}</p>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach(['rot', 'gelb', 'gruen', 'offen'] as $a)
                            <x-fa::button variant="ghost" size="sm" wire:click="$set('modus', '{{ $m }}'); $set('ampel', '{{ $a }}')" data-zaehler="{{ $m }}-{{ $a }}">
                                <x-fa::badge :tone="$ton[$a]">{{ $daten['zaehler'][$m][$a] }} {{ $text[$a] }}</x-fa::badge>
                            </x-fa::button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <x-fa::field label="Preise" for="gw-modus">
                <x-fa::select id="gw-modus" wire:model.live="modus" size="sm" class="w-auto">
                    <option value="fixed">Festpreise</option>
                    <option value="auto">Gerechnete Preise</option>
                    <option value="alle">Alle</option>
                </x-fa::select>
            </x-fa::field>
            <x-fa::field label="Ampel" for="gw-ampel">
                <x-fa::select id="gw-ampel" wire:model.live="ampel" size="sm" class="w-auto">
                    <option value="">Alle</option>
                    <option value="rot">Rot: zu niedrig</option>
                    <option value="gelb">Gelb: unter Ziel</option>
                    <option value="gruen">Grün: im Ziel</option>
                    <option value="offen">Offen: Vollkosten fehlen</option>
                    <option value="ohne_vk">Ohne VK</option>
                </x-fa::select>
            </x-fa::field>
            <p class="fa-t-muted pb-1.5">{{ $daten['treffer'] }} Darreichungen, schwächster Gewinn zuerst</p>
        </div>

        @if($daten['treffer'] === 0)
            <x-fa::signal tone="ok">Keine Darreichung in dieser Auswahl.</x-fa::signal>
        @else
            <div class="max-h-[60vh] overflow-auto">
                <x-fa::table>
                    <thead class="sticky top-0 z-10 bg-[var(--fa-surface)]">
                        <tr>
                            <th>Gericht</th>
                            <th>Form</th>
                            <th class="num">VK netto</th>
                            <th class="num">Vollkosten</th>
                            <th class="num">Gewinn</th>
                            <th class="num">Gewinn %</th>
                            <th>Ampel</th>
                            <th class="num" title="Negativ: so viel fehlt am VK netto bis zum Ziel-Gewinn">Abstand zum Ziel</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($daten['zeilen'] as $z)
                            <tr wire:key="gw-{{ $z['darreichung_id'] }}" data-gewinn-zeile="{{ $z['darreichung_id'] }}">
                                <td class="min-w-[12rem]">
                                    <a href="{{ route('foodalchemist.verkauf.index', ['rezept' => $z['recipe_id']]) }}" class="font-medium text-[var(--fa-accent)] hover:underline" wire:navigate>{{ $z['gericht'] }}</a>
                                    <span class="fa-t-muted">#{{ $z['recipe_id'] }}</span>
                                </td>
                                <td class="whitespace-nowrap fa-t-muted">{{ $z['form'] }}@if($z['preis_modus'] === 'fixed') <x-fa::badge tone="neutral">fest</x-fa::badge>@endif</td>
                                <td class="num"><x-fa::money :value="$z['vk']" missing="–" /></td>
                                <td class="num fa-t-muted"><x-fa::money :value="$z['vollkosten']" missing="–" /></td>
                                <td class="num font-medium"><x-fa::money :value="$z['gewinn_eur']" missing="–" /></td>
                                <td class="num">{{ $pct($z['gewinn_pct']) }}</td>
                                <td class="whitespace-nowrap" @if($z['grund']) title="{{ $z['grund'] }}" @endif><x-fa::badge :tone="$ton[$z['ampel']]">{{ $text[$z['ampel']] }}</x-fa::badge></td>
                                <td class="num" @if($z['vk_fuer_ziel'] !== null) title="VK netto für das Ziel: {{ number_format((float) $z['vk_fuer_ziel'], 2, ',', '.') }} €" @endif>
                                    @if($z['abstand_ziel_eur'] !== null)
                                        <span class="{{ $z['abstand_ziel_eur'] < 0 ? 'text-[var(--fa-crit)]' : 'fa-t-muted' }}">{{ $z['abstand_ziel_eur'] > 0 ? '+' : '' }}{{ number_format((float) $z['abstand_ziel_eur'], 2, ',', '.') }} €</span>
                                    @else – @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-fa::table>
            </div>
            @if($daten['bereich']['next_offset'] !== null)
                <div><x-fa::button variant="ghost" size="sm" wire:click="mehr" data-gewinn-mehr>Weitere 100 zeigen</x-fa::button></div>
            @endif
        @endif
    @endif
</div>
