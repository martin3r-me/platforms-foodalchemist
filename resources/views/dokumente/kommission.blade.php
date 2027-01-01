{{-- Packliste zum Abhaken auf Papier (feste Werte: DomPDF kann keine CSS-Variablen). Gleiche Zahlen wie Seite und MCP: KommissionService::zeigen. --}}
@php
    use Platform\FoodAlchemist\Services\Produktion\KommissionService as K;
    $zahl = fn ($n) => $n === null ? 'fehlt' : rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
    $tag = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->format('d.m.Y') : '–';
    $gruppen = collect($d['positionen'])->where('gestrichen', false)->groupBy(fn ($p) => ! $p['lebensmittel'] ? 'material' : ($p['zone'] ?? 'offen'));
    $titel = ['offen' => 'Zone offen'] + K::ZONEN + ['material' => 'Geschirr und Geräte'];
@endphp
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Packliste {{ $d['name'] }}</title>
    <style>
        @page { size: A4 portrait; margin: 1.4cm; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; color: #131a26; font-size: 10px; line-height: 1.35; margin: {{ $istPdf ? '0' : '1.4cm auto' }}; max-width: 18.2cm; }
        h1 { font-size: 20px; margin: 0 0 4px; } h2 { font-size: 13px; margin: 12px 0 4px; page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; } tr { page-break-inside: avoid; }
        th, td { border: 1px solid #c5ccd8; padding: 4px 5px; text-align: left; vertical-align: top; } th { background: #f3f5f8; font-size: 9px; }
        .num { text-align: right; } .box { width: 4%; } .muted { color: #657084; } .hinweis { border: 1px solid #f0d49a; background: #fbefd9; padding: 6px 8px; margin: 8px 0; }
        .kaestchen { display: inline-block; width: 11px; height: 11px; border: 1px solid #131a26; }
    </style>
</head>
<body>
    <h1>{{ $d['name'] }}</h1>
    <div>{{ $tag($d['datum']) }}{{ $d['ort'] ? ' · '.$d['ort'] : '' }} · {{ $d['status_label'] }}{{ $d['lieferart'] ? ' · '.K::LIEFERARTEN[$d['lieferart']] : ' · Lieferart offen' }}</div>
    <div class="muted">Abfahrt {{ $d['abfahrt_zeit'] ?? '–' }} · Aufbau {{ $d['aufbau_zeit'] ?? '–' }} · Ausgabe {{ $d['ausgabe_zeit'] ?? '–' }} · Posten {{ $d['posten'] ?? '–' }} · Verantwortlich {{ $d['verantwortlich'] ?? '–' }}</div>
    <div class="hinweis">{{ $d['hygiene_hinweis'] }}</div>
    @foreach($titel as $zone => $name)
        @continue(! $gruppen->has($zone))
        <h2>{{ $name }}</h2>
        <table>
            <thead><tr><th class="box"></th><th>Position</th><th class="num" style="width:17%">Soll</th><th class="num" style="width:13%">Gepackt</th>@if($zone !== 'material')<th style="width:22%">Temperatur, Uhrzeit, Name</th>@endif</tr></thead>
            <tbody>
            @foreach($gruppen[$zone] as $p)
                <tr>
                    <td class="box">@if($p['gepackt'] !== null)x @else<span class="kaestchen"></span>@endif</td>
                    <td>{{ $p['name'] }}{{ $p['nachtrag'] ? ' (Nachtrag)' : '' }}{{ $p['gesperrt'] ? ' – GESPERRT: '.$p['sperr_grund'] : '' }}
                        @if($p['gefaess'])<div class="muted">im {{ $p['gefaess'] }}</div>@endif
                        @if($p['fehl_grund'])<div>Fehlt {{ $zahl($p['fehlmenge']) }} {{ $p['einheit'] }}: {{ $p['fehl_grund'] }}</div>@endif</td>
                    <td class="num">{{ $zahl($p['soll']) }} {{ $p['einheit'] }}@if($p['einheit'] !== 'kg' && $p['verbrauch_kg'] !== null)<div class="muted">{{ $zahl($p['verbrauch_kg']) }} kg</div>@endif</td>
                    <td class="num">{{ $p['gepackt'] !== null ? $zahl($p['gepackt']).' '.$p['einheit'] : '' }}</td>
                    @if($zone !== 'material')<td>@foreach($p['temperaturen'] as $t)<div>{{ $zahl($t['temperatur_c']) }} °C, {{ \Illuminate\Support\Carbon::parse($t['gemessen_um'])->format('H:i') }}, {{ $t['gemessen_von'] }}</div>@endforeach</td>@endif
                </tr>
            @endforeach
            </tbody>
        </table>
    @endforeach
    @if($d['ruecklauf'] !== [])
        <h2>Kommt zurück</h2>
        @foreach($d['ruecklauf'] as $r)<div>{{ $zahl($r['stueck']) }} × {{ $r['name'] }}</div>@endforeach
    @endif
</body>
</html>
