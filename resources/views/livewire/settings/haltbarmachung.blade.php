{{-- Stufe 4 Auto-Produktionsplaner · Verfahren der Haltbarmachung. Nur freigegebene Verfahren wirken im Planer;
     freigeben kann nur ein Mensch mit Recht „freigeben“ (hier, nie über MCP). --}}
<div class="flex flex-col gap-4" data-settings-haltbarmachung>
    @php $sperrLesen = in_array($sperr['modus'] ?? 'aus', ['lesen', 'fremd'], true); @endphp
    @include('foodalchemist::livewire.settings.partials.sperr-leiste', ['sofort' => true])
    @if($fehler)<x-fa::notice tone="crit" data-haltbar-fehler>{{ $fehler }}</x-fa::notice>@endif
    @if($meldung)<x-fa::notice tone="ok" data-haltbar-meldung>{{ $meldung }}</x-fa::notice>@endif

    <x-fa::section title="Verfahren der Haltbarmachung"
        description="Ein Verfahren legt fest, wie lange ein Basisrezept höchstens hält, zum Beispiel vakuumiert und nachgegart 14 Tage. Am Rezept hängt ihr das Verfahren als Variante an. Der Produktionsplaner darf ein Rezept dann so weit vorziehen, wie die Haltbarkeit reicht, abzüglich einem Tag Rest am Liefertag. Er nutzt nur freigegebene Verfahren.">

        <x-fa::lese-sperre :an="$sperrLesen">
        <div class="overflow-x-auto -mx-4">
            <x-fa::table>
                <thead>
                    <tr>
                        <th class="w-full">Verfahren</th>
                        <th>Lagerung</th>
                        <th class="num">Haltbar</th>
                        <th>Status</th>
                        <th><span class="sr-only">Aktionen</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($verfahren as $v)
                        @php($eigen = (int) $v->team_id === (int) $eigenesTeamId)
                        <tr wire:key="verfahren-{{ $v->id }}" data-verfahren="{{ $v->id }}" class="{{ $v->status === 'gesperrt' ? 'opacity-60' : '' }}">
                            <td>
                                <span class="inline-flex flex-wrap items-center gap-1.5">
                                    {{ $v->name }}
                                    @unless($eigen)<x-fa::badge title="Vorlage aus dem Oberteam">geerbt</x-fa::badge>@endunless
                                    @if($v->ph_pflicht)<x-fa::badge title="Ohne Messung unter dem Grenzwert bleibt die Variante gesperrt">pH unter {{ rtrim(rtrim(number_format((float) $v->ph_grenzwert, 2, ',', ''), '0'), ',') }}</x-fa::badge>@endif
                                </span>
                                @if($v->quelle)<span class="block fa-t-muted">Quelle: {{ $v->quelle }}</span>@endif
                                @if(! empty($v->vorlage_schritte))<span class="block fa-t-muted" data-verfahren-vorlage-anzahl>Vorlage: {{ count($v->vorlage_schritte) }} {{ count($v->vorlage_schritte) === 1 ? 'Schritt' : 'Schritte' }}</span>@endif
                            </td>
                            <td class="whitespace-nowrap">
                                {{ $lagerarten[$v->lagerart] ?? $v->lagerart }}@if($v->max_temp_c !== null), höchstens {{ rtrim(rtrim(number_format((float) $v->max_temp_c, 1, ',', ''), '0'), ',') }} °C @endif
                                @if($v->auftau_tage > 0)<span class="block fa-t-muted">Auftauen {{ $v->auftau_tage }} {{ $v->auftau_tage === 1 ? 'Tag' : 'Tage' }} vorher</span>@endif
                            </td>
                            <td class="num whitespace-nowrap">{{ $v->max_haltbarkeit_tage }} Tage</td>
                            <td class="whitespace-nowrap" data-verfahren-status="{{ $v->status }}">
                                @if($v->status === 'freigegeben')
                                    <x-fa::badge tone="ok" title="{{ $v->freigegeben_am?->format('d.m.Y') }}">freigegeben</x-fa::badge>
                                @elseif($v->status === 'gesperrt')
                                    <x-fa::badge tone="crit">gesperrt</x-fa::badge>
                                @else
                                    <x-fa::badge tone="warn">Entwurf</x-fa::badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <x-fa::button size="sm" variant="ghost" wire:click="betroffeneZeigen({{ $v->id }})" data-verfahren-betroffene>Betroffene</x-fa::button>
                                @if($eigen)
                                    <x-fa::button size="sm" variant="ghost" wire:click="bearbeiten({{ $v->id }})" data-verfahren-bearbeiten>Bearbeiten</x-fa::button>
                                    @if($v->status !== 'freigegeben' && $darfFreigeben)
                                        <x-fa::button size="sm" variant="secondary" icon="heroicon-m-check" wire:click="freigeben({{ $v->id }})"
                                            wire:confirm="„{{ $v->name }}“ freigeben? Der Produktionsplaner nutzt dann bis zu {{ $v->max_haltbarkeit_tage }} Tage Haltbarkeit." data-verfahren-freigeben>Freigeben</x-fa::button>
                                    @endif
                                    @if($v->status !== 'gesperrt')
                                        <x-fa::button size="sm" variant="ghost" wire:click="sperren({{ $v->id }})"
                                            wire:confirm="„{{ $v->name }}“ sperren? Der Planer nutzt es dann nicht mehr." data-verfahren-sperren>Sperren</x-fa::button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                        @if($betroffen !== null && $betroffen['verfahren']['id'] === $v->id)
                            <tr data-verfahren-betroffen-liste>
                                <td colspan="5" class="bg-[var(--fa-neutral-soft)]">
                                    <p class="font-semibold">Rezepte mit diesem Verfahren: {{ count($betroffen['rezepte']) }}</p>
                                    <ul class="list-disc pl-5">
                                        @foreach($betroffen['rezepte'] as $r)
                                            <li>{{ $r['rezept'] }}: {{ $r['haltbarkeit_tage'] }} Tage @if($r['ueber_grenze'])<x-fa::badge tone="warn">über der Grenze, gilt gekürzt</x-fa::badge>@endif</li>
                                        @endforeach
                                    </ul>
                                    <p class="mt-2 font-semibold">Offene Auftragszeilen ab heute: {{ count($betroffen['auftragszeilen']) }}</p>
                                    <ul class="list-disc pl-5">
                                        @foreach($betroffen['auftragszeilen'] as $z)
                                            <li>{{ $z['rezept'] }} für „{{ $z['auftrag'] }}“, Liefertag {{ \Illuminate\Support\Carbon::parse($z['liefertag'])->format('d.m.Y') }}, Vorlauf {{ $z['vorlauf_tage'] }} Tage</li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-fa::empty compact icon="heroicon-o-archive-box" title="Noch keine Verfahren">Unten das erste Verfahren anlegen, zum Beispiel „Vakuumiert und sous-vide gegart“, 14 Tage, höchstens 4 °C.</x-fa::empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-fa::table>
        </div>

        <div class="grid grid-cols-1 gap-3 pt-3 border-t border-[var(--fa-line)] md:grid-cols-3" data-verfahren-form>
            <p class="md:col-span-3 font-semibold">{{ $bearbeitenId ? 'Verfahren bearbeiten' : 'Neues Verfahren' }}</p>
            <x-fa::field label="Name" for="hv-name"><x-fa::input id="hv-name" wire:model="form.name" placeholder="Vakuumiert und sous-vide gegart" data-hv-name /></x-fa::field>
            <x-fa::field label="Lagerung" for="hv-lagerart">
                <x-fa::select id="hv-lagerart" wire:model="form.lagerart">
                    @foreach($lagerarten as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </x-fa::select>
            </x-fa::field>
            <x-fa::field label="Höchstens °C" for="hv-temp" optional><x-fa::input id="hv-temp" numeric inputmode="decimal" wire:model="form.max_temp_c" placeholder="4" /></x-fa::field>
            <x-fa::field label="Höchste Haltbarkeit in Tagen" for="hv-tage"><x-fa::input id="hv-tage" numeric inputmode="numeric" wire:model="form.max_haltbarkeit_tage" placeholder="14" data-hv-tage /></x-fa::field>
            <x-fa::field label="Frist nach Öffnen/Auftauen in Tagen" for="hv-offen" optional><x-fa::input id="hv-offen" numeric inputmode="numeric" wire:model="form.nach_oeffnen_tage" /></x-fa::field>
            <x-fa::field label="Auftauen: Tage vor dem Liefertag" for="hv-auftau" optional><x-fa::input id="hv-auftau" numeric inputmode="numeric" wire:model="form.auftau_tage" placeholder="0" /></x-fa::field>
            <x-fa::field label="Erhitzung (Kerntemperatur, Haltezeit, P- oder F-Wert)" for="hv-erh" optional class="md:col-span-2"><x-fa::input id="hv-erh" wire:model="form.erhitzung" /></x-fa::field>
            <x-fa::field label="pH-Grenzwert (Messung muss darunter liegen)" for="hv-ph" optional>
                <span class="inline-flex items-center gap-2">
                    <x-fa::checkbox wire:model="form.ph_pflicht" aria-label="pH-Messung nötig" />
                    <x-fa::input id="hv-ph" numeric inputmode="decimal" wire:model="form.ph_grenzwert" placeholder="4,5" />
                </span>
            </x-fa::field>
            <x-fa::field label="Quelle" for="hv-quelle" class="md:col-span-3"><x-fa::input id="hv-quelle" wire:model="form.quelle" maxlength="255" placeholder="Wissens-Dossier, Herstellerwert oder Entscheid mit Datum" /></x-fa::field>
            <div class="md:col-span-3 flex flex-col gap-2" data-hv-vorlage>
                <p class="font-semibold">Vorlage-Schritte</p>
                <p class="fa-t-muted">Arbeit nach der Herstellung, die bei diesem Verfahren immer dazugehört, zum Beispiel Kerntemperatur messen, abkühlen, vakuumieren, etikettieren. Wird ein Rezept neu mit diesem Verfahren haltbar gemacht, stehen diese Schritte schon drin und lassen sich dort anpassen. Bestehende Rezepte ändern sich nicht.</p>
                @foreach(($form['vorlage_schritte'] ?? []) as $i => $s)
                    <div class="flex flex-wrap items-center gap-2" wire:key="hv-vorlage-{{ $i }}" data-hv-vorlage-zeile>
                        <span class="fa-t-muted w-6 text-right">{{ $i + 1 }}.</span>
                        <x-fa::input class="flex-1 min-w-[14rem]" wire:model="form.vorlage_schritte.{{ $i }}.text" placeholder="z. B. Kerntemperatur messen und dokumentieren" aria-label="Schritt {{ $i + 1 }}" />
                        <x-fa::select wire:model="form.vorlage_schritte.{{ $i }}.zeit_art" aria-label="Zeit-Art Schritt {{ $i + 1 }}">
                            <option value="einmal">einmal je Auftrag</option>
                            <option value="je_durchgang">je Ansatz</option>
                            <option value="passiv">passiv (ohne Arbeit)</option>
                        </x-fa::select>
                        <x-fa::input class="w-20" numeric inputmode="decimal" wire:model="form.vorlage_schritte.{{ $i }}.zeit_min" placeholder="min" aria-label="Minuten Schritt {{ $i + 1 }}" />
                        <x-fa::input class="w-24" numeric inputmode="decimal" wire:model="form.vorlage_schritte.{{ $i }}.zeit_je_kg_min" placeholder="min/kg" aria-label="Minuten je kg Schritt {{ $i + 1 }}" />
                        @if($i > 0)<x-fa::button size="sm" variant="ghost" icon="heroicon-m-arrow-up" wire:click="vorlageHoch({{ $i }})" aria-label="nach oben" />@endif
                        <x-fa::button size="sm" variant="ghost" icon="heroicon-m-x-mark" wire:click="vorlageEntfernen({{ $i }})" aria-label="Schritt entfernen" />
                    </div>
                @endforeach
                <div><x-fa::button size="sm" variant="secondary" icon="heroicon-m-plus" wire:click="vorlageHinzufuegen" data-hv-vorlage-plus>Schritt hinzufügen</x-fa::button></div>
            </div>
            <div class="md:col-span-3 flex gap-2">
                <x-fa::button variant="primary" icon="heroicon-m-check" wire:click="speichern" data-hv-speichern>{{ $bearbeitenId ? 'Speichern' : 'Als Entwurf anlegen' }}</x-fa::button>
                @if($bearbeitenId)<x-fa::button variant="ghost" wire:click="abbrechen">Abbrechen</x-fa::button>@endif
            </div>
        </div>
        </x-fa::lese-sperre>
    </x-fa::section>
</div>
