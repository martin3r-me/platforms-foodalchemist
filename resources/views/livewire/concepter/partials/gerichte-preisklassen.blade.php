{{-- Preisklasse je Gericht (Dominique 20.12.2026): die Gerichte sind die Basis, jedes mit eigener Klasse und eigenem VK.
     Erwartet $sim = OrderCostingService::costConcept()-Ergebnis. Summe der Gericht-VKs neben dem Katalogpreis des Konzepts. --}}
@php
    $gpEuro = fn ($v) => $v === null ? '–' : number_format((float) $v, 2, ',', '.').' €';
    $gpGerichte = $sim['gerichte'] ?? [];
@endphp
@if(count($gpGerichte))
    <div class="overflow-x-auto pt-2" data-gerichte-preisklassen>
        <x-fa::table compact class="min-w-[44rem]">
            <thead><tr>
                <th>Gericht</th><th>Preisklasse</th><th class="num">Portionen</th><th class="num" title="Anteil an den Küchen-Vollkosten des Konzepts">Anteil</th>
                <th class="num">Service</th><th class="num">Zielpreis</th><th class="num">VK (Katalog)</th>
            </tr></thead>
            <tbody>
            @foreach($gpGerichte as $g)
                <tr>
                    <td>{{ $g['gericht'] }} @if(($g['form'] ?? 'Standard') !== 'Standard') <span class="fa-t-muted">· {{ $g['form'] }}</span> @endif</td>
                    <td>{{ $g['klasse']['label'] }} <span class="fa-t-muted">{{ number_format((float) $g['klasse']['class_factor_pct'], 0, ',', '.') }} % @if(($g['klasse']['quelle'] ?? null) === 'team_standard') · Team-Standard @endif</span></td>
                    <td class="num">{{ $g['portionen'] }}</td>
                    <td class="num">{{ number_format((float) ($g['anteil_pct'] ?? 0), 1, ',', '.') }} %</td>
                    <td class="num">@if(($g['service_eur'] ?? 0) > 0){{ $gpEuro($g['service_eur']) }} <span class="fa-t-muted">{{ $g['service_im_preis'] ? 'im Preis' : 'separat' }}</span>@else – @endif</td>
                    <td class="num">{{ $gpEuro($g['zielpreis'] ?? null) }}</td>
                    <td class="num">{{ $gpEuro($g['vk_eur'] ?? null) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr class="font-semibold [&>td]:border-t [&>td]:border-[var(--fa-line-strong)]">
                    <td colspan="5">Summe der Gerichte</td>
                    <td class="num">{{ $gpEuro($sim['target_price'] ?? null) }}</td>
                    <td class="num">{{ $gpEuro($sim['summe_gericht_vk'] ?? null) }}</td>
                </tr>
                <tr>
                    <td colspan="6">Katalogpreis des Konzepts @if(($sim['paket_vs_gerichte'] ?? null) !== null)<span class="fa-t-muted">({{ $sim['paket_vs_gerichte'] >= 0 ? '+' : '' }}{{ $gpEuro($sim['paket_vs_gerichte']) }} gegenüber der Summe)</span> @endif</td>
                    <td class="num">{{ $gpEuro($sim['catalog_price_total'] ?? null) }}</td>
                </tr>
            </tfoot>
        </x-fa::table>
    </div>
@endif
