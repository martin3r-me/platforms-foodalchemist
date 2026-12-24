{{-- Finder: Gäste, Bereich und Budget → passende Konzepte mit Preis, ein Tipp springt hin. Rechnet nur im Browser, es wird
     nichts verschickt. Ohne JavaScript oder ohne Preise bleibt der Block unsichtbar. --}}
@php
    $funde = \Platform\FoodAlchemist\Support\PraesentationsFinder::eintraege($content['sections'] ?? []);
    $bereiche = array_values(array_unique(array_filter(array_column($funde, 'bereich'))));
    $gaeste = is_numeric($style['gaeste'] ?? null) ? max(1, min(9999, (int) $style['gaeste'])) : \Platform\FoodAlchemist\Support\PraesentationsFinder::GAESTE;
@endphp
@if($funde !== [])
    <section class="pt-finder" data-pt-finder="{{ json_encode($funde, JSON_UNESCAPED_UNICODE) }}" hidden>
        <div class="pt-wide">
            <h2 class="pt-finder-titel">{{ trim((string) ($style['titel'] ?? '')) ?: 'Was passt zu Ihrer Veranstaltung?' }}</h2>
            <div class="pt-finder-felder">
                <label>Gäste<input type="number" min="1" max="9999" inputmode="numeric" value="{{ $gaeste }}" data-pt-finder-gaeste></label>
                @if(count($bereiche) > 1)
                    <label>Bereich<select data-pt-finder-bereich><option value="">Alle Bereiche</option>@foreach($bereiche as $br)<option>{{ $br }}</option>@endforeach</select></label>
                @endif
                <label>Budget pro Person<select data-pt-finder-budget><option value="">Egal</option>@foreach(\Platform\FoodAlchemist\Support\PraesentationsFinder::stufen($funde) as $st)<option value="{{ $st }}">bis {{ $st }} €</option>@endforeach</select></label>
            </div>
            <p class="pt-finder-stand" role="status" data-pt-finder-stand></p>
            <div class="pt-finder-liste" data-pt-finder-liste></div>
        </div>
    </section>
@endif
