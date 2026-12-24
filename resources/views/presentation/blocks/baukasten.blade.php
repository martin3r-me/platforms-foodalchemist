{{-- Baukasten: aus Paketen und einzelnen Speisen ein Food-Angebot zusammenstellen, eigener Reiter in der Leiste oben. Die Auswahl
     bleibt im Browser; Selbstkosten holt das Skript nur, wenn Vorlage UND öffentlicher Link sie hergeben. Ohne JavaScript oder
     ohne Preise bleibt der Block unsichtbar. --}}
@php
    $bkWahl = \Platform\FoodAlchemist\Support\PraesentationsBaukasten::eintraege($content['sections'] ?? []);
    $bkGruppen = \Platform\FoodAlchemist\Support\PraesentationsFinder::gruppen($bkWahl, $style);
    $bkIntern = ! empty($style['selbstkosten']);
    $bkDaten = [
        'titel' => trim((string) ($style['titel'] ?? '')) ?: 'Angebot zusammenstellen',
        'gaeste' => is_numeric($style['gaeste'] ?? null) ? max(1, min(5000, (int) $style['gaeste'])) : \Platform\FoodAlchemist\Support\PraesentationsFinder::GAESTE,
        'bereich' => (bool) ($style['show_bereich'] ?? true),
        'budget' => (bool) ($style['show_budget'] ?? true),
        'mwst' => $content['total']['mwst_satz'] ?? null,
        'intern' => $bkIntern,
        'url' => $bkIntern && isset($publicUrl) ? $publicUrl . '/auswahl-kalkulation' : null,
        'max' => \Platform\FoodAlchemist\Support\PraesentationsBaukasten::MAX_POSITIONEN,
        'tags' => array_map(fn ($g) => ['key' => $g, 'titel' => \Platform\FoodAlchemist\Support\PraesentationsFinder::GRUPPEN[$g], 'tags' => $bkGruppen[$g]], array_keys($bkGruppen)),
        'wahl' => $bkWahl,
    ];
@endphp
@if($bkWahl !== [])
    <section class="pt-bk pt-finder" id="pt-baukasten" data-pt-reiter="{{ ($snap['type'] ?? '') === 'angebot' ? 'Zusammenstellen' : 'Angebot' }}" data-pt-baukasten hidden>
        <script type="application/json">{!! json_encode($bkDaten, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        <div class="pt-wide"></div>
    </section>
@endif
