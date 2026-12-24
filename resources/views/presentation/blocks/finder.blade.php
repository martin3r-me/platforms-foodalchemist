{{-- Finder: Gäste, Bereich, Budget (von bis) und Tags → passende Konzepte mit Preis, ein Tipp springt hin. Rechnet nur im Browser, es wird
     nichts verschickt. Ohne JavaScript oder ohne Preise bleibt der Block unsichtbar. --}}
@php
    $funde = \Platform\FoodAlchemist\Support\PraesentationsFinder::eintraege($content['sections'] ?? [], ! empty($style['kalkulation']));
    // Kalkulation: der Verkaufspreis rechnet im Browser; Selbstkosten holt das Skript nur, wenn Vorlage UND öffentlicher Link sie hergeben.
    $kalk = empty($style['kalkulation']) ? null : ['mwst' => $content['total']['mwst_satz'] ?? null, 'intern' => ! empty($style['selbstkosten']),
        'url' => ! empty($style['selbstkosten']) && isset($publicUrl) ? $publicUrl . '/kalkulation' : null];
    $bereiche = array_values(array_unique(array_filter(array_column($funde, 'bereich'))));
    $stufen = \Platform\FoodAlchemist\Support\PraesentationsFinder::stufen($funde);
    $gruppen = array_map(fn ($g, $tags) => ['key' => $g, 'titel' => \Platform\FoodAlchemist\Support\PraesentationsFinder::GRUPPEN[$g], 'tags' => $tags], array_keys($tg = \Platform\FoodAlchemist\Support\PraesentationsFinder::gruppen($funde, $style)), $tg);
    $gaeste = is_numeric($style['gaeste'] ?? null) ? max(1, min(9999, (int) $style['gaeste'])) : \Platform\FoodAlchemist\Support\PraesentationsFinder::GAESTE;
@endphp
@if($funde !== [])
    <section class="pt-finder" id="pt-finder" @if(($style['ansicht'] ?? 'block') === 'reiter') data-pt-reiter="Finder" @endif @if($kalk) data-pt-finder-kalk="{{ json_encode($kalk) }}" @endif data-pt-finder="{{ json_encode($funde, JSON_UNESCAPED_UNICODE) }}" hidden>
        <div class="pt-wide">
            <h2 class="pt-finder-titel">{{ trim((string) ($style['titel'] ?? '')) ?: 'Was passt zu Ihrer Veranstaltung?' }}</h2>
            <div class="pt-finder-felder">
                <label>Gäste<input type="number" min="1" max="9999" inputmode="numeric" value="{{ $gaeste }}" data-pt-finder-gaeste></label>
                @if(count($bereiche) > 1 && ($style['show_bereich'] ?? true))
                    <label>Bereich<select data-pt-finder-bereich><option value="">Alle Bereiche</option>@foreach($bereiche as $br)<option>{{ $br }}</option>@endforeach</select></label>
                @endif
                <div class="pt-finder-budget" role="group" aria-label="Budget pro Person"><span>Budget pro Person</span>
                    <select aria-label="Budget von" data-pt-finder-von><option value="">von beliebig</option>@foreach($stufen['von'] as $st)<option value="{{ $st }}">von {{ $st }} €</option>@endforeach</select>
                    <select aria-label="Budget bis" data-pt-finder-bis><option value="">bis beliebig</option>@foreach($stufen['bis'] as $st)<option value="{{ $st }}">bis {{ $st }} €</option>@endforeach</select>
                </div>
            </div>
            {{-- Tags als Knöpfe, baut das Skript im Layout --}}
            <div data-pt-finder-tags="{{ json_encode($gruppen, JSON_UNESCAPED_UNICODE) }}"></div>
            <p class="pt-finder-stand" role="status" data-pt-finder-stand></p>
            <div class="pt-finder-liste" data-pt-finder-liste></div>
        </div>
    </section>
@endif
