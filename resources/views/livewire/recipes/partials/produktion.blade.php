{{--
    Spec Geräte/Ansatz §9 — „Produktion: Geräte, Zeiten, Lohn" an EINER Stelle (vorher drei Reiter: Equipment, Eigenschaften, Produktionsplanung).
    Oben die Gerätetypen mit Füllgrad und Standard und was davon in der eigenen Küche wie viel fasst; darunter die Zeiten
    (Master sind die Schritte, die Felder sind ihr Abbild oder eine bewusst manuelle Vorgabe); unten Vorschau und Lohn.
    Erwartet: $equipmentListe, $produktion (RezeptProduktionsSicht::fuer oder null), $form, $neu, $hinweis.
--}}
@php
    $eqGewaehlt = $equipmentListe->filter(fn ($g) => in_array((string) $g->id, $form['equipment_ids'], true));
    $mitVolumen = fn ($g) => in_array($g->kapazitaet_art, ['volumen', 'einschuebe'], true);
    $zahl = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $dauer = fn ($min) => $min >= 60 ? intdiv((int) round($min), 60) . ' h ' . str_pad((string) ((int) round($min) % 60), 2, '0', STR_PAD_LEFT) : $zahl($min) . ' min';
    $p = $produktion;
@endphp
<x-fa::section title="Produktion: Geräte, Zeiten, Lohn" icon="heroicon-o-wrench-screwdriver" :meta="$eqGewaehlt->count() . ' Geräte'" data-rezept-produktion>
    @if(!$neu)
        <x-slot:actions>
            <x-fa::ki-action action="kiEquipment" variant="ai" icon="heroicon-o-sparkles" label="Geräte vorschlagen"
                title="Gerätetypen, Füllgrad und Standardgerät aus Zutaten und Schritten. Landet in der Auswahl, gespeichert wird erst mit Speichern."
                busy="Wird ermittelt …" flash="Geräte ermittelt" />
        </x-slot:actions>
    @endif

    {{-- ── 1. Geräte ───────────────────────────────────────────── --}}
    <div class="flex flex-col gap-3" data-rezept-equipment>
        <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-3 pb-3 border-b border-[var(--fa-line)]" data-equipment-gewaehlt>
            <span class="sm:w-32 shrink-0 fa-t-label">Gewählt</span>
            @if($eqGewaehlt->isNotEmpty())
                <span class="fa-t-strong text-[var(--fa-accent)] leading-snug">{{ $eqGewaehlt->pluck('name')->join(' · ') }}</span>
            @else
                <span class="{{ $hinweis }}">Noch nichts gewählt.</span>
            @endif
        </div>
        @foreach($equipmentListe->groupBy(fn ($g) => $g->group_name ?? 'sonstig') as $gruppe => $geraete)
            <div class="flex flex-col sm:flex-row sm:items-start gap-1.5 sm:gap-3">
                <span class="sm:w-32 shrink-0 sm:pt-1.5 fa-t-label">{{ ucfirst($gruppe) }}</span>
                <div class="flex flex-wrap gap-1.5 min-w-0">
                    @foreach($geraete as $geraet)
                        @php $eqOn = in_array((string) $geraet->id, $form['equipment_ids'], true); @endphp
                        <label class="fa-chip" wire:key="eq-{{ $geraet->id }}">
                            <input type="checkbox" wire:model.live="form.equipment_ids" value="{{ $geraet->id }}" class="sr-only" />
                            <span class="gap-1">@if($eqOn)@svg('heroicon-m-check', 'w-3.5 h-3.5 shrink-0')@endif{{ $geraet->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach

        @php $kapGeraete = $eqGewaehlt->filter($mitVolumen); @endphp
        @if(!$neu && $kapGeraete->isNotEmpty())
            {{-- Füllgrad und Standard nur für Geräte mit Kapazität: daraus rechnet sich der Ansatz je Durchgang. --}}
            <x-fa::table compact data-geraete-ansatz>
                <thead><tr><th>Gerät</th><th>Füllgrad</th><th>Standard</th></tr></thead>
                <tbody>
                    @foreach($kapGeraete as $g)
                        <tr wire:key="eqp-{{ $g->id }}" data-geraet-zeile="{{ $g->id }}">
                            <td class="font-medium">{{ $g->name }}</td>
                            <td>
                                @if($g->kapazitaet_art === 'volumen')
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-fa::input size="sm" type="number" min="5" max="100" class="w-20" wire:model.blur="form.geraete_pivot.{{ $g->id }}.fuellgrad_pct" placeholder="80" aria-label="Füllgrad {{ $g->name }}" />
                                        <span class="{{ $hinweis }}">%</span>
                                    </span>
                                @else
                                    <span class="{{ $hinweis }}">über GN-Behälter und Einschübe</span>
                                @endif
                            </td>
                            <td><input type="radio" value="{{ $g->id }}" wire:model.live="form.standard_geraet" class="w-4 h-4 accent-[var(--fa-accent)]" aria-label="{{ $g->name }} als Standard" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-fa::table>
        @endif

        @if($p !== null && $p['aktiv'] && $p['kueche'] !== [])
            <p class="fa-t-body leading-snug" data-in-deiner-kueche>
                <span class="fa-t-label">In deiner Küche:</span>
                {{ collect($p['kueche'])->map(fn ($k) => $k['variante'] . ' = ' . $zahl($k['ansatz_kg']) . ' kg')->join(', ') }} je Durchgang
            </p>
        @elseif($p !== null && $p['aktiv'] && $kapGeraete->isNotEmpty())
            <x-fa::signal tone="warn" data-keine-varianten>Im Teamprofil ist keine Größe dieser Geräte angehakt. Unter Einstellungen, Teamprofil die Größen und Anzahl eintragen.</x-fa::signal>
        @endif
    </div>

    {{-- ── 2. Zeiten ───────────────────────────────────────────── --}}
    <div class="flex flex-col gap-3 pt-4 mt-1 border-t border-[var(--fa-line)]" data-rezept-zeiten>
        <div class="flex flex-wrap items-center gap-2">
            <span class="fa-t-label">Zeiten</span>
            @if($p !== null && $p['aktiv'])
                @if($p['zeiten_quelle'] === 'manuell')
                    <x-fa::badge tone="warn" data-zeiten-quelle="manuell">von Hand gesetzt</x-fa::badge>
                    <x-fa::button size="sm" variant="ghost" icon="heroicon-m-arrow-path" wire:click="zeitenAusSchritten" data-zeiten-aus-schritten
                        title="Die Felder wieder aus den Zeiten der Schritte rechnen">Aus den Schritten rechnen</x-fa::button>
                @elseif($p['summen'] !== null)
                    <x-fa::badge tone="info" data-zeiten-quelle="schritte">aus den Schritten</x-fa::badge>
                @else
                    <x-fa::badge data-zeiten-quelle="felder">Schritte ohne Zeiten</x-fa::badge>
                @endif
            @endif
        </div>
        @if($p !== null && $p['aktiv'] && $p['summen'] !== null)
            @php $s = $p['summen']; @endphp
            <p class="fa-t-body tabular-nums" data-zeiten-summe>
                Rüsten {{ $zahl($s['setup']) }} min · je kg {{ $zahl($s['je_kg'], 2) }} min · je Durchgang {{ $zahl($s['je_durchgang']) }} min · passiv {{ $zahl($s['passiv']) }} min
                <span class="{{ $hinweis }}">({{ $s['schritte'] - $s['ohne_zeit'] }} von {{ $s['schritte'] }} Schritten mit Zeit)</span>
            </p>
        @endif
        @foreach($p['abweichung'] ?? [] as $a)
            <x-fa::signal tone="warn" data-zeiten-abweichung>{{ $a }}</x-fa::signal>
        @endforeach
        <div class="grid gap-4 sm:grid-cols-3">
            <x-fa::field label="Rüstzeit (min)" for="rezept-ruestzeit" hint="Einmal je Lauf">
                <x-fa::input id="rezept-ruestzeit" type="number" min="0" wire:model="form.setup_time_min" numeric placeholder="0" data-recipe-setup />
            </x-fa::field>
            <x-fa::field label="Arbeitszeit je Durchgang (min)" for="rezept-arbeitszeit" hint="Aktiv, je Durchgang">
                <x-fa::input id="rezept-arbeitszeit" type="number" min="0" wire:model="form.work_time_min" numeric />
            </x-fa::field>
            <x-fa::field label="Gar- und Standzeit (min)" for="rezept-standzeit" hint="Passiv, kein Lohn (Durchlauf)">
                <x-fa::input id="rezept-standzeit" type="number" min="0" wire:model="form.standzeit_min" numeric placeholder="0" data-recipe-standzeit />
            </x-fa::field>
            <x-fa::field label="Personenminuten je Menge" for="rezept-var-zeit" hint="Wächst mit der Menge">
                <x-fa::input id="rezept-var-zeit" inputmode="decimal" wire:model="form.variable_work_time_min" numeric placeholder="0" />
            </x-fa::field>
            <x-fa::choice name="form.variable_work_time_basis" :live="false" label="je" :options="['kg' => 'kg', 'piece' => 'Stück', 'portion' => 'Portion']" />
            <x-fa::field label="Höchstmenge je Durchgang (kg)" for="rezept-topf-kg" hint="Nur bei technischer Grenze, sonst rechnet das Gerät">
                <x-fa::input id="rezept-topf-kg" inputmode="decimal" wire:model="form.batch_max_kg" numeric placeholder="offen" data-recipe-topf />
            </x-fa::field>
            <x-fa::field label="Höchstmenge je Durchgang (Stück)" for="rezept-topf-stueck" hint="Für Stückrezepte, leer = 200">
                <x-fa::input id="rezept-topf-stueck" inputmode="decimal" wire:model="form.batch_max_pieces" numeric placeholder="200" data-recipe-topf-stueck />
            </x-fa::field>
            @php
                $mm = $p['mindestmenge'] ?? null;
                $mmPlatzhalter = $mm !== null && $mm['kg'] !== null && ($mm['quelle'] ?? null) !== 'manuell'
                    ? $zahl($mm['kg'], 3) . ' (' . (['gebinde' => 'Gebinde', 'technik' => 'Technik', 'ki' => 'KI'][$mm['quelle']] ?? $mm['quelle']) . ')'
                    : 'fehlt';
            @endphp
            <x-fa::field label="Mindestmenge (kg Ertrag)" for="rezept-mindestmenge" hint="Kleinste sinnvolle Produktion. 0 = beliebig teilbar. Leer = Automatik (Zukauf: Gebinde).">
                <x-fa::input id="rezept-mindestmenge" inputmode="decimal" wire:model="form.ansatz_min_kg" numeric :placeholder="$mmPlatzhalter" data-recipe-mindestmenge />
            </x-fa::field>
        </div>
        <p class="{{ $hinweis }}">Die Zeiten pflegst du am besten an den Schritten (Art, min fest, min/kg). Ein Wert hier gilt als Vorgabe von Hand.</p>
        @if(($p['mindestmenge'] ?? null) !== null)
            @php $mm = $p['mindestmenge']; @endphp
            <p class="{{ $hinweis }}" data-recipe-mindestmenge-info>
                Produziert wird nach Bedarf, mindestens die Mindestmenge.
                @if($mm['volle_gebinde'] ?? false)
                    Zukauf: immer volle Gebinde zu {{ $zahl($mm['kg'], 3) }} kg{{ !empty($mm['gebinde']['artikel']) ? ' (' . $mm['gebinde']['artikel'] . ')' : '' }}.
                @elseif($mm['kg'] !== null)
                    Wirksam: {{ $zahl($mm['kg'], 3) }} kg, Quelle {{ $mm['quelle'] }}.
                @endif
                @if(!empty($mm['hinweis'])) {{ $mm['hinweis'] }} @endif
            </p>
        @endif
    </div>

    {{-- ── 3. Vorschau und Lohn ────────────────────────────────── --}}
    @if($p !== null && $p['aktiv'])
        <div class="flex flex-col gap-3 pt-4 mt-1 border-t border-[var(--fa-line)]" data-rezept-vorschau>
            @if($p['standard_lohn'] !== null)
                <div class="rounded-[var(--fa-radius-control)] bg-[var(--fa-accent-soft)] px-3 py-2.5 flex flex-wrap items-baseline gap-x-3 gap-y-1" data-standard-lohn>
                    <span class="fa-t-strong font-semibold">{{ $p['standard_lohn']['text'] }}</span>
                    <span class="{{ $hinweis }} tabular-nums">{{ $dauer($p['standard_lohn']['lohnzeit_min']) }} Lohnzeit · {{ $zahl($p['standard_lohn']['lohn_eur'], 2) }} € je Ansatz{{ $p['standard_lohn']['lohn_je_portion'] !== null ? ' · ' . $zahl($p['standard_lohn']['lohn_je_portion'], 2) . ' € je Portion' : '' }}</span>
                </div>
            @else
                <x-fa::signal tone="warn" data-standard-lohn-fehlt>Kein Standardansatz: ein Gerät mit Kapazität wählen (und im Teamprofil eine Größe anhaken).</x-fa::signal>
            @endif
            <div class="flex flex-wrap items-end gap-3">
                <span class="fa-t-label">Vorschau</span>
                <x-fa::field label="Eigene Menge (kg)" for="rezept-vorschau-kg">
                    <x-fa::input id="rezept-vorschau-kg" inputmode="decimal" size="sm" class="w-28" wire:model.live.debounce.500ms="vorschauKg" placeholder="z. B. 120" data-vorschau-kg />
                </x-fa::field>
            </div>
            <x-fa::table compact data-vorschau-tabelle>
                <thead><tr><th>Menge</th><th>Gerät</th><th>Durchgänge</th><th>Lohnzeit</th><th>Durchlauf</th><th>Lohn</th><th>€/kg</th></tr></thead>
                <tbody class="tabular-nums">
                    @foreach($p['vorschau'] as $v)
                        <tr wire:key="vs-{{ $v['kg'] }}" data-vorschau-zeile="{{ $v['kg'] }}">
                            <td class="font-medium">{{ $zahl($v['kg'], $v['kg'] == (int) $v['kg'] ? 0 : 1) }} kg @if($v['label'])<span class="{{ $hinweis }}">{{ $v['label'] }}</span>@endif</td>
                            <td>{{ $v['geraet'] }}@if($v['ansatz_kg'] !== null) <span class="{{ $hinweis }}">({{ $zahl($v['ansatz_kg']) }} kg)</span>@endif</td>
                            <td>{{ $v['durchgaenge'] }}</td>
                            <td>{{ $dauer($v['lohnzeit_min']) }}</td>
                            <td>{{ $dauer($v['durchlauf_min']) }}</td>
                            <td>{{ $zahl($v['lohn_eur'], 2) }} €</td>
                            <td>{{ $v['lohn_je_kg'] !== null ? $zahl($v['lohn_je_kg'], 2) . ' €' : '–' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-fa::table>
            <p class="{{ $hinweis }}">Gerechnet mit {{ $zahl($p['satz'], 2) }} € je Stunde inkl. Lohnnebenkosten, Durchgänge nacheinander. Der Lohn geht so in Vorkalkulation und Produktionsauftrag; die Herstellkosten des Rezepts bleiben reiner Wareneinsatz.</p>
            @foreach($p['hinweise'] as $h)
                <x-fa::signal tone="info">{{ $h }}</x-fa::signal>
            @endforeach
        </div>
    @elseif(!$neu && $p !== null)
        <p class="{{ $hinweis }}">Geräte-Ansatz und Lohnvorschau gibt es für Basisrezepte mit Ertrag in kg.</p>
    @endif
</x-fa::section>
