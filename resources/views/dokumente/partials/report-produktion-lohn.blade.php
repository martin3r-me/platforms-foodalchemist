{{-- Produktion & Lohn für die Zielmenge (Basisrezept-PDF mit Preisen, 21.12.2026). Werte aus produktionszeit.PREVIEW;
     bewusst NICHT in der Kalkulation — der Lohn des Basisrezepts zählt sonst im Gericht doppelt. --}}
@php
    $pl = $produktionLohn;
    $eur = fn ($v) => $v !== null ? number_format((float) $v, 2, ',', '.') . ' €' : '—';
    $min = fn ($v) => $v !== null ? rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',') . ' min' : '—';
    $kg = fn ($v) => $v !== null ? rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',') . ' kg' : '—';
    $art = $pl['lohnzeit_je_art_min'] ?? null;
@endphp
<section class="recipe-node depth-0 keep" data-produktion-lohn>
    <h3>Produktion &amp; Lohn für {{ $kg($pl['menge_kg'] ?? null) }}{{ ($pl['ziel'] ?? false) ? '' : ' (Ansatz)' }}</h3>
    @if(($pl['hinweis'] ?? null) && ! array_key_exists('lohn_eur', $pl))
        <p class="muted">{{ $pl['hinweis'] }}</p>
    @else
        <div class="grid meta keep">
            <div><span>Gerät</span>{{ trim(($pl['geraet'] ?? '—') . (($pl['variante'] ?? null) ? ' · ' . $pl['variante'] : '')) }}</div>
            <div><span>Ansatz je Durchgang</span>{{ $kg($pl['ansatz_kg'] ?? null) }}</div>
            <div><span>Durchgänge</span>{{ $pl['durchgaenge'] ?? '—' }}</div>
            <div><span>Lohnzeit</span>{{ $min($pl['lohnzeit_min'] ?? null) }}</div>
            @if($art)
                <div><span>davon je Durchgang</span>{{ $min($art['je_durchgang'] ?? null) }}</div>
                <div><span>davon einmal</span>{{ $min($art['einmal'] ?? null) }}</div>
                <div><span>passiv (kein Lohn)</span>{{ $min($art['passiv'] ?? null) }}</div>
            @endif
            <div><span>Durchlaufzeit</span>{{ $min($pl['durchlauf_min'] ?? null) }}</div>
            <div><span>Lohn gesamt</span>{{ $eur($pl['lohn_eur'] ?? null) }}</div>
            <div><span>Lohn je kg</span>{{ $eur($pl['lohn_je_kg_eur'] ?? null) }}</div>
            @if(($pl['hk2_per_kg'] ?? null) !== null)
                <div><span>HK2 je kg (EK + {{ rtrim(rtrim(number_format((float) $pl['hk2_pct'], 1, ',', '.'), '0'), ',') }} % Material-GK)</span>{{ $eur($pl['hk2_per_kg']) }}{{ ($pl['ek_vollstaendig'] ?? true) ? '' : ' (EK unvollständig)' }}</div>
                <div><span>HK2 + Lohn je kg</span>{{ $eur($pl['vollkosten_per_kg'] ?? null) }}</div>
            @endif
        </div>
        @if(count($pl['lohn_je_rolle'] ?? []))
            <h4>Lohn je Rolle</h4>
            <div class="grid meta keep">
                @foreach($pl['lohn_je_rolle'] as $rz)
                    <div><span>{{ $rz['rolle'] }}{{ ($rz['art'] ?? 'arbeit') === 'aufsicht' ? ' (Aufsicht)' : '' }}</span>{{ $min($rz['minuten'] ?? null) }} · {{ $eur($rz['satz'] ?? null) }}/h · {{ $eur($rz['eur'] ?? null) }}</div>
                @endforeach
            </div>
        @endif
        <p class="muted">Durchgänge nacheinander, ohne Parallelbetrieb. Der Lohn ist nicht in der Katalog-Kalkulation des Basisrezepts enthalten (sonst doppelt im Gericht).
            @foreach($pl['hinweise'] ?? [] as $h) · {{ $h }}@endforeach</p>
    @endif
</section>
