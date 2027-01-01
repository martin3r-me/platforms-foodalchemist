{{-- Packliste zum Abhaken auf Papier, im Rahmen von dokumente/blatt. Gleiche Zahlen wie Seite und MCP: KommissionService::zeigen. --}}
@php
    use Platform\FoodAlchemist\Services\Produktion\KommissionService as K;
    $wert = fn ($n) => $n === null ? 'fehlt' : $zahl($n);
    $gruppen = collect($d['positionen'])->where('gestrichen', false)->groupBy(fn ($p) => ! $p['lebensmittel'] ? 'material' : ($p['zone'] ?? 'offen'));
@endphp
<p class="ausgabe">Abfahrt {{ $d['abfahrt_zeit'] ?? '–' }} · Aufbau {{ $d['aufbau_zeit'] ?? '–' }} · Ausgabe {{ $d['ausgabe_zeit'] ?? '–' }} · Posten {{ $d['posten'] ?? '–' }} · Verantwortlich {{ $d['verantwortlich'] ?? '–' }}</p>
@foreach(['offen' => 'Zone offen'] + K::ZONEN + ['material' => 'Geschirr und Geräte'] as $zone => $name)
    @continue(! $gruppen->has($zone))
    <div class="rez">
        <h2>{{ $name }}</h2>
        <x-fa::druck-tabelle>
            <x-slot:kopf>
                <th class="c-kurz">Gepackt</th><th>Position</th><th class="right c-menge">Soll</th><th class="right c-menge">Ist</th>
                @if($zone !== 'material')<th class="c-bestellen">Temperatur, Uhrzeit, Name</th>@endif
            </x-slot:kopf>
            @foreach($gruppen[$zone] as $p)
                <tr>
                    <td class="menge">{{ $p['gepackt'] !== null ? 'x' : '□' }}</td>
                    <td>{{ $p['name'] }}@if($p['nachtrag']) <span class="tag info">Nachtrag</span>@endif
                        @if($p['gesperrt']) <span class="tag warn">GESPERRT: {{ $p['sperr_grund'] }}</span>@endif
                        @if($p['gefaess'])<br><span class="muted">im {{ $p['gefaess'] }}</span>@endif
                        @if($p['fehl_grund'])<br>Fehlt {{ $wert($p['fehlmenge']) }} {{ $p['einheit'] }}: {{ $p['fehl_grund'] }}@endif</td>
                    <td class="right menge">{{ $wert($p['soll']) }} {{ $p['einheit'] }}@if($p['einheit'] !== 'kg' && $p['verbrauch_kg'] !== null)<br><span class="muted">{{ $wert($p['verbrauch_kg']) }} kg</span>@endif</td>
                    <td class="right menge">{{ $p['gepackt'] !== null ? $wert($p['gepackt']).' '.$p['einheit'] : '' }}</td>
                    @if($zone !== 'material')<td>@foreach($p['temperaturen'] as $t)<div>{{ $zahl($t['temperatur_c']) }} °C, {{ \Illuminate\Support\Carbon::parse($t['gemessen_um'])->format('H:i') }}, {{ $t['gemessen_von'] }}</div>@endforeach</td>@endif
                </tr>
            @endforeach
        </x-fa::druck-tabelle>
    </div>
@endforeach
@if($d['ruecklauf'] !== [])
    <div class="rez">
        <h2>Kommt zurück</h2>
        @foreach($d['ruecklauf'] as $r)<div>{{ $zahl($r['stueck']) }} × {{ $r['name'] }}</div>@endforeach
    </div>
@endif
