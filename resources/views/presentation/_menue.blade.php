{{-- Einträge des Kapitelmenüs (Seitenleiste und Sprungmenü). Ohne `nav_aufklappen` die flache Liste wie bisher, mit ihm je
     Hauptkapitel eine Gruppe. Ohne JavaScript bleiben alles normale Links; das Skript im Layout macht aus Hauptkapiteln mit
     Unterpunkten Knöpfe (aria-expanded, aria-controls) und klappt sie zu. --}}
@if(! $navAufklappen)
    @foreach($navItems as $ni)
        <a href="#{{ $ni['id'] }}" data-pt-navlink="{{ $ni['id'] }}" class="pt-d{{ $ni['depth'] }}">{{ $ni['title'] }}</a>
    @endforeach
@else
    @foreach(array_values(collect($navItems)->groupBy('gruppe')->all()) as $gi => $gruppe)
        @php($kopf = $gruppe->first())
        @php($unter = $gruppe->slice(1))
        <div class="pt-nav-gruppe" data-pt-gruppe>
            <a href="#{{ $kopf['id'] }}" data-pt-navlink="{{ $kopf['id'] }}" class="pt-d{{ $kopf['depth'] }} pt-nav-kopf"@if($unter->isNotEmpty()) data-pt-falt="pt-falt-{{ $gi }}"@endif><span>{{ $kopf['title'] }}</span>@if($unter->isNotEmpty())<svg class="pt-nav-pfeil" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 5l4.5 4.5L11.5 5"/></svg>@endif</a>
            @if($unter->isNotEmpty())
                <div class="pt-nav-falt" id="pt-falt-{{ $gi }}"><div>
                    @foreach($unter as $ni)
                        <a href="#{{ $ni['id'] }}" data-pt-navlink="{{ $ni['id'] }}" class="pt-d{{ $ni['depth'] }}">{{ $ni['title'] }}</a>
                    @endforeach
                </div></div>
            @endif
        </div>
    @endforeach
@endif
