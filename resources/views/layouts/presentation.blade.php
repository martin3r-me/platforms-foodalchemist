{{--
  Spec 43 — Chrome-freies, self-contained Layout fürs öffentliche digitale Kundenbuch.
  Editorial-Magazin-Qualität: Web-Fonts, Vollbild-Cover-Hero, großzügiger Rhythmus,
  Scroll-Reveal. Token-getrieben (aufgelöste Design-Tokens → CSS-Custom-Properties).
--}}
@php
    $tokens = $snapshot['resolved_design']['tokens'] ?? [];
    $pal = $tokens['palette'] ?? [];
    $druckFarben = \Platform\FoodAlchemist\Services\Ausgabe\PresentationDesignService::druckErsatzfarben($pal);   // Druck auf weißem Papier: zu blasse Farben ersetzen
    $typo = $tokens['typography'] ?? [];
    $fontMap = [
        'display-serif' => '"Fraunces", Georgia, "Times New Roman", serif',
        'serif'         => 'Georgia, "Times New Roman", serif',
        'sans'          => '"Inter", system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif',
        'mono'          => 'ui-monospace, SFMono-Regular, Menlo, monospace',
    ];
    // Generische Keys (display-serif|serif|sans|mono) ODER ein Google-Font aus der Whitelist (PresentationDesignService::GOOGLE_FONTS).
    $gfHeading = \Platform\FoodAlchemist\Services\Ausgabe\PresentationDesignService::googleFont(is_string($typo['heading'] ?? null) ? $typo['heading'] : null);
    $gfBody = \Platform\FoodAlchemist\Services\Ausgabe\PresentationDesignService::googleFont(is_string($typo['body'] ?? null) ? $typo['body'] : null);
    // Eigene Team-Schrift: "team:<Familie>" → @font-face aus resolved_design.fonts (Familienname bereinigt, s. PresentationFontService::familie).
    $teamFonts = array_values(array_filter($snapshot['resolved_design']['fonts'] ?? [], fn ($f) => ! empty($f['url'])));
    $teamFamilien = array_unique(array_map(fn ($f) => (string) $f['family'], $teamFonts));
    $teamStack = function ($wert, string $fallback) use ($teamFamilien) {
        if (! is_string($wert) || ! str_starts_with($wert, 'team:')) {
            return null;
        }
        $fam = \Platform\FoodAlchemist\Services\Ausgabe\PresentationFontService::familie(substr($wert, 5));

        return in_array($fam, $teamFamilien, true) ? '"' . $fam . '", ' . $fallback : null;
    };
    $headingFont = $teamStack($typo['heading'] ?? null, 'Georgia, "Times New Roman", serif')
        ?? $gfHeading[1] ?? ($fontMap[$typo['heading'] ?? 'display-serif'] ?? $fontMap['display-serif']);
    $bodyFont = $teamStack($typo['body'] ?? null, 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif')
        ?? $gfBody[1] ?? ($fontMap[$typo['body'] ?? 'sans'] ?? $fontMap['sans']);
    $extraFontFamilies = array_values(array_unique(array_filter([$gfHeading[2] ?? null, $gfBody[2] ?? null])));
    $scale = (float) ($typo['scale'] ?? 1.0);
    $gap = match ($tokens['spacing'] ?? 'comfortable') { 'compact' => '18px', 'roomy' => '56px', default => '34px' };
    // Fix 2026-11-19: Abstand zwischen den Kapiteln war fest 84 px — jetzt je Stufe (großzügig = wie bisher).
    $kapitelAbstand = match ($tokens['spacing'] ?? 'comfortable') { 'compact' => '40px', 'roomy' => '84px', default => '64px' };
    $auto = ! empty($tokens['auto_advance']);
    // Breiten-Raster (2026-11-13): eine Seitenbreite für alle Blöcke, Text darin links (Editorial) oder zentriert (Buch).
    $seitenBreite = match ($tokens['page_width'] ?? 'normal') { 'schmal' => '980px', 'breit' => '1440px', default => '1180px' };
    $textRaster = ($tokens['text_align'] ?? 'links') === 'zentriert' ? 'zentriert' : 'links';
    $leseBreite = match ($tokens['text_width'] ?? 'normal') { 'schmal' => '58ch', 'breit' => '80ch', default => '68ch' };
    // Fix 2026-11-19: Lesebreite wirkte nicht auf Gerichtslisten (fest mind. 760 px) und Kapiteltext (fest höchstens 60 Zeichen).
    // Jetzt drei Stufen für beide; „normal“ bleibt pixelgleich zum bisherigen Look.
    $zeilenBreite = match ($tokens['text_width'] ?? 'normal') { 'schmal' => '640px', 'breit' => '920px', default => '760px' };
    // Überschriften-Hierarchie (Größe/Schnitt/Laufweite) unabhängig vom Fließtext. „normal“ = bisheriger Look.
    $hFaktor = match ($typo['heading_size'] ?? 'normal') { 'zurueckhaltend' => '0.78', 'gross' => '1.18', default => '1' };
    $hGewicht = match ($typo['heading_weight'] ?? 'normal') { 'leicht' => 400, 'kraeftig' => 800, default => null };
    // Titelseite ist von Haus aus 900 — „leicht“ muss sie sichtbar zurücknehmen, „kräftig“ bleibt beim kräftigsten Schnitt.
    $heroGewicht = match ($typo['heading_weight'] ?? 'normal') { 'leicht' => 500, 'kraeftig' => 900, default => null };
    $hLaufweite = match ($typo['heading_tracking'] ?? 'normal') { 'eng' => '-0.035em', 'weit' => '0.02em', default => null };
    // Hinweistexte im Konzept (2026-11-19): „serviert im Schraubglas“ unter einer Gang-Überschrift kursiv bzw. kursiv und leiser.
    $konzeptText = in_array($typo['konzept_text'] ?? 'normal', ['kursiv', 'kursiv_leise'], true) ? $typo['konzept_text'] : null;

    // Punkt 3 (Spec 43): Navigation + Lightbox. nav ∈ none|anchor|sidebar; lohnt erst ab 2 Kapiteln.
    $nav = $tokens['nav'] ?? 'none';
    $lightbox = ! empty($tokens['lightbox']);
    $navItems = [];
    // Design-Wahl „Kapitel mit Paketen“ (nav_umfang=pakete, 2026-11-20): Pakete eines Kapitels als Unterpunkte.
    $navPakete = ($tokens['nav_umfang'] ?? 'kapitel') === 'pakete';
    // Kapitelbaum (24.12.2026): nur Hauptkapitel sichtbar, das geöffnete klappt seine Unterkapitel aus. Standard aus.
    $navAufklappen = ! empty($tokens['nav_aufklappen']);
    if ($nav !== 'none') {
        $navSecs = $snapshot['content']['sections'] ?? [];
        // Nur Kapitel, die das Design wirklich zeigt (Kapitel-Auswahl): ausgeblendete führten sonst ins Leere.
        // Links von vor Schema 2 behalten ihr Menü (bereits veröffentlicht).
        $navGezeigt = ($snapshot['schema_version'] ?? 1) >= 2
            ? \Platform\FoodAlchemist\Support\KapitelAuswahl::gezeigt($snapshot['resolved_design']['layout'] ?? [], $navSecs) : $navSecs;
        $navGruppe = \Platform\FoodAlchemist\Support\KapitelAuswahl::nummern($navSecs);   // Hauptkapitel, zu dem ein Eintrag gehört
        foreach (($navPakete ? \Platform\FoodAlchemist\Support\PraesentationsPaketAnker::ankern($navSecs) : $navSecs) as $i => $sec) {
            $t = trim((string) ($sec['title'] ?? ''));
            if ($t === '' || ! isset($navGezeigt[$i])) { continue; }
            $tiefe = min((int) ($sec['depth'] ?? 0), 2);
            $navItems[] = ['id' => ! empty($sec['anker']) ? $sec['anker'] : 'pt-sec-' . $i, 'title' => $t, 'depth' => $tiefe, 'gruppe' => $navGruppe[$i]];
            foreach ($navPakete ? \Platform\FoodAlchemist\Support\PraesentationsPaketAnker::unterpunkte($sec) : [] as $p) {
                $navItems[] = $p + ['depth' => min($tiefe + 1, 2), 'gruppe' => $navGruppe[$i]];
            }
            // Kapitelbaum: Konzepte klappen unter ihrem Kapitel auf; direkt im Hauptkapitel sind sie die Unterpunkte
            $konzepte = $navAufklappen && ! $navPakete ? \Platform\FoodAlchemist\Support\PraesentationsKonzeptMenue::unterpunkte((int) $i, $sec) : [];
            if ($tiefe > 0) {
                $navItems[array_key_last($navItems)]['konzepte'] = $konzepte;
            } else {
                foreach ($konzepte as $p) { $navItems[] = $p + ['depth' => 1, 'gruppe' => $navGruppe[$i]]; }
            }
        }
    }
    if (count($navItems) < 2) { $nav = 'none'; }
    $navLabel = ($snapshot['type'] ?? 'foodbook') === 'speisekarte' ? 'Rubriken' : 'Kapitel';
@endphp
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <script>document.documentElement.classList.add('pt-js');</script>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $snapshot['title'] ?? 'Präsentation' }}</title>

    {{-- Mobil / PWA / Teilen (Spec 43, rein additiv — ändert die Desktop-Ausgabe nicht) --}}
    @php
        $ptTitle = $snapshot['title'] ?? 'Präsentation';
        $ptImg = $snapshot['branding']['cover']['url'] ?? ($snapshot['branding']['logo']['url'] ?? null);
        if ($ptImg && ! preg_match('#^(https?:)?//#', $ptImg)) { $ptImg = url($ptImg); }
        $ptDesc = $snapshot['subtitle']
            ?? trim(($snapshot['meta']['customer'] ?? '') . ' · ' . ($snapshot['meta']['kicker'] ?? 'Kulinarisches Angebot'), " ·\t");
        // Vorschaubild: gerenderte Share-Card (Titel+Logo aufs Cover) auf dem Public-Pfad, sonst rohes Cover.
        $ogImage = ($shareCardUrl ?? null) ?: $ptImg;
        // Homescreen-Icon: gerendertes Marken-Quadrat (Logo mittig) auf dem Public-Pfad, sonst Cover/Logo.
        $appleIcon = ($appIconUrl ?? null) ?: $ptImg;
    @endphp
    <meta name="theme-color" content="{{ $pal['primary'] ?? '#6d28d9' }}">
    <meta name="color-scheme" content="light">
    <meta name="format-detection" content="telephone=no">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $ptTitle }}">
    @isset($manifestUrl)<link rel="manifest" href="{{ $manifestUrl }}">@endisset
    @if($appleIcon)<link rel="apple-touch-icon" href="{{ $appleIcon }}">@endif

    {{-- Open Graph / Twitter — schöne Link-Vorschau beim Teilen (WhatsApp/iMessage/Slack …) --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $snapshot['meta']['customer'] ?? 'Kundenbuch' }}">
    <meta property="og:title" content="{{ $ptTitle }}">
    @if($ptDesc)<meta property="og:description" content="{{ $ptDesc }}">@endif
    @isset($publicUrl)<meta property="og:url" content="{{ $publicUrl }}">@endisset
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        @isset($shareCardUrl)
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:type" content="image/png">
        @endisset
        <meta property="og:image:alt" content="{{ $ptTitle }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $ogImage }}">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $ptTitle }}">
    @if($ptDesc)<meta name="twitter:description" content="{{ $ptDesc }}">@endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @if($extraFontFamilies !== [])
        {{-- Design-Schriften aus der Whitelist (tokens.typography) --}}
        <link href="https://fonts.googleapis.com/css2?family={{ implode('&family=', $extraFontFamilies) }}&display=swap" rel="stylesheet">
    @endif
    <style>
        @foreach($teamFonts as $tf)
        @font-face { font-family: "{!! \Platform\FoodAlchemist\Services\Ausgabe\PresentationFontService::familie($tf['family']) !!}"; src: url("{!! str_replace(['"', '\\', '<'], '', (string) $tf['url']) !!}") format("{{ in_array($tf['format'] ?? '', ['woff2', 'woff', 'truetype', 'opentype'], true) ? $tf['format'] : 'woff2' }}"); font-weight: {{ (int) ($tf['weight'] ?? 400) }}; font-style: {{ ($tf['style'] ?? 'normal') === 'italic' ? 'italic' : 'normal' }}; font-display: swap; }
        @endforeach
        :root {
            --pt-primary: {{ $pal['primary'] ?? '#6d28d9' }};
            --pt-on-primary: {{ $pal['on_primary'] ?? 'white' }};   /* Spec 94: Schrift auf Primärflächen, aus resolveTokens mit Kontrast ≥ 4,5 */
            --pt-accent: {{ $pal['accent'] ?? '#b8874a' }};
            --pt-bg: {{ $pal['bg'] ?? '#fbfaf8' }};
            --pt-surface: {{ $pal['surface'] ?? 'rgba(0,0,0,0.02)' }};
            --pt-text: {{ $pal['text'] ?? '#1a1712' }};
            --pt-muted: {{ $pal['muted'] ?? '#8a8178' }};
            --pt-line: color-mix(in srgb, var(--pt-text) 14%, transparent);
            {{-- Unescaped: nur Werte aus $fontMap / GOOGLE_FONTS-Whitelist (kein Nutzer-Freitext). Mit {{ }} wurden die
                 Anführungszeichen zu &quot; → ungültige CSS-Variable, die Schrift fiel still auf den Browser-Default. --}}
            --pt-heading-font: {!! $headingFont !!};
            --pt-body-font: {!! $bodyFont !!};
            --pt-base: {{ round(16.5 * $scale, 2) }}px;
            --pt-gap: {{ $gap }};
            --pt-kapitel-abstand: {{ $kapitelAbstand }};
            --pt-measure: 720px;   /* nur noch Konfigurator-Formulare */
            --pt-wide: {{ $seitenBreite }};
            --pt-lese: {{ $leseBreite }};       /* Lesebreite in Zeichen: bleibt bei jeder Schriftgröße gleich lang */
            --pt-zeilen: {{ $zeilenBreite }};   /* Breite der Gerichtslisten (Punkte-Zeilen brauchen etwas mehr als Fließtext) */
            --pt-h-faktor: {{ $hFaktor }};
            --pt-rand: clamp(18px, 5vw, 48px);   /* EIN Seitenrand für alle Container (Handy 18 px) */
            --pt-seite: 100vw;
            --pt-intern: rgb(180 83 9);   /* interne Sicht (EK-Leiste/-Marken), nie im Kundenlink */
        }
        @if($druckFarben !== [])
        @media print {
            :root {   /* druck-ersatzfarben */
                @foreach($druckFarben as $rolle => $farbe)--pt-{{ $rolle }}: {{ $farbe }};
                @endforeach
            }
        }
        @endif
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            background: var(--pt-bg);
            color: var(--pt-text);
            font-family: var(--pt-body-font);
            font-size: var(--pt-base);
            line-height: 1.62;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }
        img { max-width: 100%; display: block; }
        .pt-wrap { overflow-x: hidden; }
        /* Ein Raster: .pt-measure und .pt-wide teilen Breite und Rand → gemeinsame linke Kante.
           Text wird innen auf die Lesebreite begrenzt — links im Raster oder zentriert (Design-Einstellung). */
        .pt-measure, .pt-wide { max-width: var(--pt-wide); margin-inline: auto; padding-inline: var(--pt-rand); }
        .pt-measure > * { max-width: var(--pt-lese); }
        .pt-text-zentriert .pt-measure > *,
        .pt-text-zentriert .pt-section-head,
        .pt-text-zentriert .pt-blocks:not(.pt-cols-2) { margin-inline: auto; }
        .pt-text-zentriert .pt-section-grid--split .pt-section-head { margin-inline: 0; }
        /* Fix 2026-11-19: „Zentriert“ hat nur die Kästen verschoben, der Text blieb linksbündig (sichtbar kein Unterschied).
           Jetzt stehen Köpfe, Überschriften und Texte mittig; Gericht-Zeilen mit Punkten und Preisen bleiben ausgerichtet. */
        .pt-text-zentriert .pt-section-head { max-width: var(--pt-lese); text-align: center; }
        .pt-text-zentriert .pt-section-text { margin-inline: auto; }
        .pt-text-zentriert .pt-section-grid--split .pt-section-head { text-align: left; }
        .pt-text-zentriert .pt-section-grid--split .pt-section-text { margin-inline: 0; }
        .pt-text-zentriert .pt-block-header, .pt-text-zentriert .pt-block-sub, .pt-text-zentriert .pt-subheader,
        .pt-text-zentriert .pt-text-block, .pt-text-zentriert .pt-heading, .pt-text-zentriert .pt-text,
        .pt-text-zentriert .pt-section-price, .pt-text-zentriert .pt-preis-tabelle-titel { text-align: center; }
        .pt-text-zentriert .pt-block-sub, .pt-text-zentriert .pt-text-block-body { margin-inline: auto; }
        /* Spec 94 · Konfigurator-Link (Stufe 5: PRO.KOPF-Aufbau). Nur Design-Tokens (--pt-*), keine festen Farben. */
        .pt-wrap { counter-reset: konfig-schritt; }
        .pt-konfig-seite { --pt-konfig-leiste: color-mix(in srgb, var(--pt-bg) 92%, var(--pt-text)); }
        .pt-konfig-seite .pt-hero.pt-hero { min-height: auto; padding-block: clamp(28px, 7vw, 72px); }   /* stärker als .pt-hero.no-media und die Höhen-Stufen */
        .pt-konfig-seite .pt-hero-title { font-size: clamp(2rem, 7vw, 4rem); }
        .pt-konfig-seite .pt-hero-sub { margin-top: 10px; }
        .pt-konfig-kopfleiste { position: sticky; top: 0; z-index: 30; background: var(--pt-konfig-leiste); border-bottom: 1px solid var(--pt-line); }
        .pt-konfig-schritte { display: flex; gap: 4px; overflow-x: auto; max-width: var(--pt-wide); margin-inline: auto; padding: 0 clamp(16px, 5vw, 48px); scrollbar-width: none; }
        .pt-konfig-schritt-knopf { flex: none; font: inherit; font-size: .72rem; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; padding: 14px 10px 12px; border: 0; border-bottom: 2px solid transparent; background: none; color: var(--pt-muted); cursor: pointer; }
        .pt-konfig-schritt-knopf[aria-current="step"] { color: var(--pt-text); border-bottom-color: var(--pt-accent); }
        .pt-konfig-preisleiste { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 10px clamp(16px, 5vw, 48px); background: var(--pt-konfig-leiste); }
        .pt-konfig-preisleiste--oben { max-width: var(--pt-wide); margin-inline: auto; border-top: 1px solid var(--pt-line); }
        .pt-konfig-preisleiste--unten { position: fixed; left: 0; right: 0; bottom: 0; z-index: 30; border-top: 1px solid var(--pt-line); }
        .pt-konfig-seite { padding-bottom: 72px; }
        @media (min-width: 900px) { .pt-konfig-preisleiste--unten { display: none; } .pt-konfig-seite { padding-bottom: 0; } }
        @media (max-width: 899px) { .pt-konfig-preisleiste--oben { display: none; } }
        .pt-konfig-stepper { display: flex; align-items: center; gap: 8px; }
        .pt-konfig-stepper-knopf { width: 32px; height: 32px; border: 1px solid var(--pt-line); border-radius: 6px; background: var(--pt-surface); color: var(--pt-text); font: inherit; font-size: 1.1rem; cursor: pointer; }
        .pt-konfig-stepper-zahl { width: 64px; text-align: center; font: inherit; padding: 5px 4px; border: 1px solid var(--pt-line); border-radius: 6px; background: var(--pt-bg); color: var(--pt-text); }
        .pt-konfig-summen { display: flex; gap: clamp(14px, 4vw, 36px); text-align: right; }
        .pt-konfig-summen p { margin: 0; display: flex; flex-direction: column; white-space: nowrap; }
        .pt-konfig-summen strong { font-family: var(--pt-heading-font); font-size: 1.05rem; color: var(--pt-text); }
        .pt-konfig-leise { font-size: .62rem; letter-spacing: .12em; text-transform: uppercase; color: var(--pt-muted); white-space: nowrap; }
        @media (max-width: 420px) { .pt-konfig-stepper > .pt-konfig-leise { display: none; } .pt-konfig-preisleiste { gap: 10px; padding-inline: 14px; } .pt-konfig-summen { gap: 14px; } }
        .pt-konfig-gaeste { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 16px; padding-block: 14px 4px; }
        .pt-konfig-regler { flex: 1 1 240px; max-width: 520px; accent-color: var(--pt-accent); }
        .pt-konfig-stufe { margin: 0; font-size: .85rem; color: var(--pt-muted); }
        .pt-konfig-schritt { padding-block: var(--pt-gap); counter-increment: konfig-schritt; }
        .pt-konfig-nr::before { content: "Schritt " counter(konfig-schritt); }   /* fortlaufend, auch wenn Zeitfenster oder Extras fehlen */
        .pt-konfig-nr[data-nr]::before { content: "Schritt " attr(data-nr); }     /* mit Skript: Nummer aus der Schritt-Leiste (ausgeblendete Schritte zählen sonst nicht mit) */
        /* Handy (Dominique 08.11.2026): fünf Schritte inkl. Getränke und die Summen unten passen auch mit breiter Android-Serif (gemessen 320/360/412 px, 106.860 €) */
        @media (max-width: 480px) {
            .pt-konfig-schritte { justify-content: flex-start; gap: 0; padding-inline: 6px; }
            .pt-konfig-schritt-knopf { flex: 1 0 auto; letter-spacing: .03em; font-size: .62rem; padding-inline: 5px; }
            .pt-konfig-preisleiste { gap: 8px; padding-inline: 12px; }
            .pt-konfig-stepper { gap: 5px; flex: none; }
            .pt-konfig-stepper-knopf { width: 30px; height: 30px; }
            .pt-konfig-stepper-zahl { width: 50px; }
            .pt-konfig-summen { flex: 1 1 auto; min-width: 0; justify-content: flex-end; gap: 10px; }
            .pt-konfig-summen p { min-width: 0; }
            .pt-konfig-summen strong { font-size: clamp(.8rem, 4.2vw, 1.05rem); }
            .pt-konfig-summen .pt-konfig-leise { font-size: .55rem; letter-spacing: .06em; }
        }
        @media (max-width: 340px) { .pt-konfig-schritte { padding-inline: 2px; } .pt-konfig-schritt-knopf { letter-spacing: 0; font-size: .58rem; padding-inline: 4px; } }
        .pt-konfig-schritt > :not(.pt-konfig-raster):not(.pt-konfig-liste):not(.pt-konfig-form):not(.pt-konfig-weiter):not(dialog) { max-width: var(--pt-measure); }
        .pt-konfig-schritt h2 { margin: 8px 0 14px; font-size: clamp(1.6rem, 5vw, 2.6rem); }
        .pt-konfig-raster { display: grid; gap: 14px; grid-template-columns: repeat(auto-fill, minmax(min(100%, 230px), 1fr)); margin-top: 20px; }
        .pt-konfig-liste { display: flex; flex-direction: column; gap: 10px; margin-top: 20px; }
        .pt-konfig-karte { position: relative; display: flex; flex-direction: column; text-align: left; padding: 0; overflow: hidden; border: 1px solid var(--pt-line); border-top: 3px solid var(--pt-accent); border-radius: 8px; background: var(--pt-surface); color: var(--pt-text); font: inherit; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
        .pt-konfig-karte:hover { border-color: var(--pt-accent); }
        .pt-konfig-karte[aria-pressed="true"], .pt-konfig-karte:has([aria-pressed="true"]), .pt-konfig-addon:has(input:checked) { border-color: var(--pt-accent); box-shadow: 0 0 0 2px var(--pt-accent); }
        .pt-konfig-karte-knopf { display: flex; flex-direction: column; flex: 1; width: 100%; padding: 0; border: 0; background: none; color: inherit; font: inherit; text-align: left; cursor: pointer; }
        .pt-konfig-details { margin: 0 18px 16px; align-self: flex-start; padding: 6px 14px; border-radius: 999px; border: 1px solid var(--pt-line); background: none; color: var(--pt-text); font: inherit; font-size: .85rem; cursor: pointer; }
        .pt-konfig-indikativ { align-self: flex-start; font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; color: var(--pt-muted); border: 1px dashed var(--pt-line); border-radius: 999px; padding: 2px 8px; }
        .pt-konfig-detail { width: min(1080px, calc(100vw - 32px)); max-height: calc(100vh - 32px); overflow: auto; padding: clamp(18px, 4vw, 36px); border: 1px solid var(--pt-line); border-top: 3px solid var(--pt-accent); border-radius: 12px; background: var(--pt-bg); color: var(--pt-text); }
        .pt-konfig-detail-kopf.pt-konfig-detail-kopf--bild { display: grid; grid-template-columns: minmax(0, 1fr); position: relative; margin: calc(clamp(18px, 4vw, 36px) * -1) calc(clamp(18px, 4vw, 36px) * -1) 18px; }
        .pt-konfig-detail-titelbild { width: 100%; height: clamp(180px, 32vh, 340px); object-fit: cover; grid-area: 1 / 1; }
        .pt-konfig-detail-kopf--bild .pt-konfig-detail-titel { grid-area: 1 / 1; align-self: end; padding: clamp(18px, 4vw, 36px); background: linear-gradient(to top, color-mix(in srgb, var(--pt-bg) 92%, transparent), transparent); }
        .pt-konfig-detail-kopf--bild .pt-konfig-detail-zu { position: absolute; top: 12px; right: 12px; background: var(--pt-bg); }
        .pt-konfig-detail-titel h3 { font-family: var(--pt-heading-font); font-size: clamp(1.5rem, 3.4vw, 2.2rem); margin: 2px 0 4px; }
        .pt-konfig-detail-zeiten { display: grid; gap: 8px clamp(24px, 4vw, 48px); }
        @media (min-width: 900px) { .pt-konfig-detail-zeiten--zwei { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .pt-konfig-detail-zeit > .pt-block { margin-top: 8px; }
        .pt-konfig-detail::backdrop { background: color-mix(in srgb, var(--pt-text) 45%, transparent); }
        @media (max-width: 640px) { .pt-konfig-detail { margin: auto 0 0; width: 100vw; max-width: 100vw; border-radius: 14px 14px 0 0; max-height: 88vh; } }
        .pt-konfig-detail-kopf { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .pt-konfig-detail-bilder { display: flex; gap: 8px; overflow-x: auto; margin: 14px 0; }
        .pt-konfig-detail-bilder img { height: 150px; border-radius: 8px; object-fit: cover; }
        .pt-konfig-legende { color: var(--pt-muted); font-size: .78rem; margin-top: 12px; }
        .pt-konfig-karte:disabled { opacity: .4; cursor: not-allowed; }
        .pt-konfig-bild { width: 100%; aspect-ratio: 4/3; object-fit: cover; display: block; }
        .pt-konfig-karte-text { display: flex; flex-direction: column; gap: 6px; padding: 18px; }
        .pt-konfig-karte--ohne-bild .pt-konfig-karte-text { min-height: 150px; }
        .pt-konfig-titel { font-family: var(--pt-heading-font); font-size: 1.35rem; font-weight: 600; line-height: 1.15; }
        .pt-konfig-claim, .pt-konfig-zeiten { color: var(--pt-muted); font-size: .92rem; }
        .pt-konfig-ab { color: var(--pt-accent); font-weight: 600; font-size: .95rem; margin-top: auto; padding-top: 8px; }
        .pt-konfig-ab small { color: var(--pt-muted); font-weight: 400; }
        .pt-konfig-kombi:not([hidden]) { display: block; font-size: .8rem; }
        .pt-konfig-aufteilung { list-style: none; margin: 4px 0 14px; padding: 0; max-width: 420px; }
        .pt-konfig-aufteilung li { display: flex; justify-content: space-between; gap: 16px; padding: 5px 0; border-bottom: 1px solid var(--pt-line); color: var(--pt-muted); font-size: .92rem; }
        .pt-konfig-aufteilung li span:last-child { color: var(--pt-text); font-variant-numeric: tabular-nums; }
        .pt-konfig-zzgl { margin: 4px 0 16px; max-width: 560px; }
        .pt-zzgl { margin-top: .9rem; padding-top: .5rem; border-top: 1px dashed var(--pt-line); font-size: .9rem; color: var(--pt-text); }
        .pt-zzgl-titel { font-weight: 700; margin-bottom: .2rem; }
        .pt-zzgl-zeile { display: flex; justify-content: space-between; gap: .75rem; padding: .15rem 0; color: var(--pt-muted); }
        .pt-zzgl-zeile > span:last-child { text-align: right; white-space: nowrap; }
        .pt-zzgl-summe { margin-top: .2rem; padding-top: .35rem; border-top: 1px solid var(--pt-line); font-weight: 700; color: var(--pt-text); }
        .pt-zzgl-hinweis { display: block; margin-top: .4rem; font-size: .8rem; color: var(--pt-muted); }
        .pt-konfig-zzgl ul { list-style: none; margin: 4px 0; padding: 0; }
        .pt-konfig-zzgl li { padding: 4px 0; border-bottom: 1px solid var(--pt-line); font-size: .92rem; }
        @media (max-width: 420px) { .pt-konfig-summen .pt-konfig-zzgl-leiste { display: none; } }   /* .pt-konfig-summen p (display:flex) war stärker — die Spalte lief am Handy in den Gesamtpreis (08.11.2026); der Betrag steht in der Zusammenfassung */
        .pt-konfig-haken { position: absolute; top: 14px; right: 14px; width: 18px; height: 18px; accent-color: var(--pt-accent); }
        .pt-konfig-abschnitt { font-size: 1.1rem; margin: 26px 0 0; }
        .pt-konfig-weiter { display: flex; justify-content: space-between; gap: 12px; margin-top: 28px; }
        .pt-konfig-weiter [data-konfig-weiter] { margin-left: auto; }
        .pt-konfig-wahl { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .pt-konfig-chip { padding: 8px 16px; border-radius: 999px; border: 1px solid var(--pt-line); background: var(--pt-surface); color: var(--pt-text); font: inherit; cursor: pointer; }
        .pt-konfig-abend { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 16px; }
        .pt-konfig-auswahl { margin: 0 0 8px; padding-left: 18px; color: var(--pt-text); }
        .pt-konfig-preis { font-family: var(--pt-heading-font); font-size: clamp(2rem, 6vw, 3rem); margin: 14px 0 4px; }
        .pt-konfig-preis small, .pt-konfig-paket, .pt-konfig-gesamt { color: var(--pt-muted); font-family: var(--pt-body-font); font-size: 1rem; }
        .pt-konfig-form { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr)); max-width: var(--pt-measure); }
        .pt-konfig-form label { display: flex; flex-direction: column; gap: 4px; font-size: .9rem; color: var(--pt-muted); }
        .pt-konfig-form input, .pt-konfig-form textarea, .pt-konfig-abend select { font: inherit; padding: 8px 10px; border: 1px solid var(--pt-line); border-radius: 6px; background: var(--pt-bg); color: var(--pt-text); }
        .pt-konfig-breit { grid-column: 1 / -1; }
        .pt-konfig-form label.pt-konfig-check { flex-direction: row; align-items: flex-start; }
        .pt-konfig-honig { position: absolute; left: -10000px; width: 1px; height: 1px; overflow: hidden; }
        .pt-konfig-ok { padding: 16px; border-radius: 10px; border: 1px solid var(--pt-accent); }
        .pt-konfig-fehler { color: var(--pt-accent); font-weight: 600; }
        .pt-konfig-seite [hidden] { display: none; }
        /* Druckfassung (Spec 94, Drucken / PDF): am Bildschirm aus; beim Drucken ersetzt sie mit Skript den Assistenten (nur die Auswahl).
           Ohne Skript druckt der Assistent selbst, ohne Bedienelemente; Verborgenes bleibt verborgen. */
        .pt-konfig-druck { display: none; color: var(--pt-text); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .pt-konfig-druck [hidden] { display: none; }
        .pt-druck-kopf { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 20px; align-items: end; padding-bottom: 14px; border-bottom: 2px solid var(--pt-accent); }
        .pt-druck-kopf h1 { font-family: var(--pt-heading-font); font-size: 2rem; line-height: 1.05; margin: 6px 0 4px; }
        .pt-druck-logo { max-height: 48px; max-width: 180px; object-fit: contain; display: block; margin-bottom: 14px; }
        .pt-druck-betrieb { font-weight: 600; margin: 0 0 12px; }
        .pt-druck-claim { color: var(--pt-muted); margin: 0; }
        .pt-druck-titelbild { width: 200px; height: 120px; object-fit: cover; border-radius: 8px; }
        .pt-druck-stand { color: var(--pt-muted); font-size: .8rem; text-align: right; margin: 0; }
        .pt-druck-abschnitt { padding-top: 18px; }
        .pt-druck-abschnitt > h2 { font-family: var(--pt-body-font); font-size: .72rem; font-weight: 600; letter-spacing: .2em; text-transform: uppercase; color: var(--pt-accent); margin: 0 0 10px; padding-bottom: 5px; border-bottom: 1px solid var(--pt-line); }
        .pt-druck-fakten { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px 20px; margin: 0; padding: 12px 16px; background: var(--pt-surface); border: 1px solid var(--pt-line); border-left: 3px solid var(--pt-accent); border-radius: 8px; }
        .pt-druck-fakten dt { color: var(--pt-muted); font-size: .68rem; text-transform: uppercase; letter-spacing: .12em; }
        .pt-druck-fakten dd { margin: 2px 0 0; font-weight: 600; }
        .pt-druck-konzept + .pt-druck-konzept { margin-top: 16px; }
        .pt-druck-konzept h3 { font-family: var(--pt-heading-font); font-size: 1.3rem; margin: 0 0 2px; }
        .pt-druck-zeit { color: var(--pt-muted); font-family: var(--pt-body-font); font-size: .9rem; font-weight: 400; }
        .pt-konfig-druck .pt-block { margin-top: 0; }
        .pt-konfig-druck .pt-block-header { font-size: 1rem; margin: 8px 0 2px; }
        .pt-konfig-druck .pt-subheader { font-size: .78rem; letter-spacing: .12em; text-transform: uppercase; color: var(--pt-muted); margin: 14px 0 0; padding-top: 0; border-top: 0; }
        .pt-konfig-druck .pt-line { padding: 5px 0; }
        .pt-druck-preis-kasten { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 16px 28px; align-items: start; padding: 14px 16px; border: 1px solid var(--pt-line); border-top: 3px solid var(--pt-accent); border-radius: 8px; }
        .pt-druck-preis-kasten .pt-konfig-aufteilung { max-width: none; margin: 0; }
        .pt-druck-summe { text-align: right; }
        .pt-druck-pp { font-family: var(--pt-heading-font); font-size: 1.9rem; line-height: 1.1; margin: 0; }
        .pt-druck-pp small, .pt-druck-gesamt { color: var(--pt-muted); font-family: var(--pt-body-font); font-size: .85rem; }
        .pt-druck-gesamt { margin: 4px 0 0; }
        .pt-druck-gesamt strong { color: var(--pt-text); font-size: 1.05rem; }
        .pt-druck-preis-kasten .pt-konfig-zzgl { grid-column: 1 / -1; max-width: none; margin: 0; padding-top: 10px; border-top: 1px dashed var(--pt-line); }
        .pt-druck-fuss { color: var(--pt-muted); font-size: .78rem; border-top: 1px solid var(--pt-line); margin-top: 22px; padding-top: 10px; }
        .pt-druck-fuss p { margin: 2px 0; }
        @page konfig { size: A4; margin: 0; }
        @media print {
            .pt-konfig-form, [data-konfig-teilen], .pt-konfig-kopfleiste, .pt-konfig-preisleiste, .pt-konfig-weiter, .pt-konfig-gaeste, .pt-konfig-wahl, .pt-konfig-details { display: none; }
            .pt-konfig-js .pt-konfig-seite, .pt-konfig-js .pt-footer, .pt-konfig-js .pt-konfig-detail { display: none; }
            .pt-konfig-js .pt-konfig-druck { display: block; page: konfig; font-size: 10pt; padding: 14mm 15mm 16mm; }
            .pt-konfig-js body, .pt-konfig-js .pt-wrap { padding: 0; margin: 0; }
            .pt-druck-preis-kasten, .pt-konfig-druck .pt-item, .pt-konfig-druck .pt-konfig-legende, .pt-druck-kopf, .pt-druck-fakten, .pt-druck-fuss { break-inside: avoid; }   /* Fuß nicht zerteilen: „Ihr Kontakt“ stand allein auf Seite 2 (08.11.2026) */
            .pt-konfig-druck h2, .pt-konfig-druck h3, .pt-konfig-druck .pt-subheader { break-after: avoid; }
        }
        h1,h2,h3,h4 { font-family: var(--pt-heading-font); color: var(--pt-text); margin: 0; line-height: 1.08; font-weight: 600; letter-spacing: -0.01em; }
        /* Überlange Einzelwörter (z.B. „BROICHCATERING.EMPFANG") in Titeln umbrechen statt abschneiden.
           Greift nur, wenn ein Wort die Zeile sonst sprengen würde → Desktop mit breitem Container unberührt. */
        h1,h2,h3,h4, .pt-hero-title, .pt-section-title, .pt-block-header, .pt-subheader, .pt-heading,
        .pt-line-label, .pt-item .pt-line-label { overflow-wrap: break-word; word-break: break-word; }
        /* Zusätzlich echte Silbentrennung in großen Überschriften (lang=de) — bricht lange deutsche
           Wörter an sinnvollen Stellen; break-word oben bleibt harter Fallback für Kunstwörter. */
        h1,h2,h3,h4, .pt-hero-title, .pt-section-title { -webkit-hyphens: auto; hyphens: auto; }
        .pt-kicker { font-family: var(--pt-body-font); text-transform: uppercase; letter-spacing: .22em; font-size: .68rem; font-weight: 600; color: var(--pt-accent); }
        {{-- Überschriften-Schnitt/Laufweite nur, wenn im Design gewählt — sonst bleibt jeder bestehende Look unverändert. --}}
        @if($hGewicht !== null || $hLaufweite !== null)
        h1,h2,h3,h4, .pt-hero-title, .pt-section-title, .pt-heading { @if($hGewicht !== null)font-weight: {{ $hGewicht }};@endif @if($hLaufweite !== null)letter-spacing: {{ $hLaufweite }};@endif }
        @endif
        {{-- Fix 2026-11-19: die Titelseite setzt später font-weight 900 und hat den Schnitt überstimmt → höhere Spezifität. --}}
        @if($heroGewicht !== null)
        .pt-hero .pt-hero-title { font-weight: {{ $heroGewicht }}; }
        @endif
        /* Gerichtsliste ohne Trennlinien (Design-Schalter „Trennlinien“) */
        .pt-ohne-linien .pt-line, .pt-ohne-linien .pt-subheader { border-bottom: 0; border-top: 0; }

        /* Cover / Hero */
        .pt-hero { position: relative; min-height: min(88vh, 820px); display: grid; place-items: center; text-align: center; overflow: hidden; }
        .pt-hero-media { position: absolute; inset: 0; }
        .pt-hero-media img { width: 100%; height: 100%; object-fit: cover; }
        /* Einpassen: ganzes Bild zeigen (kein Beschnitt), Rest bekommt eine dunkle Bühne. */
        .pt-hero--fit-contain { background: #14100c; }
        .pt-hero--fit-contain .pt-hero-media img { object-fit: contain; }
        .pt-hero--fit-contain .pt-hero-media::after { background: linear-gradient(180deg, rgba(0,0,0,.15), rgba(0,0,0,.35)); }
        .pt-hero-media::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,.28), rgba(0,0,0,.55)); }
        /* Abdunkelung frei einstellbar (cover.style.overlay 0–60 %): gleichmäßige Fläche + leichter Verlauf nach unten. */
        .pt-hero[style*="--pt-hero-dunkel"] .pt-hero-media::after { background: linear-gradient(180deg, rgba(0,0,0,calc(var(--pt-hero-dunkel) * .8)), rgba(0,0,0,calc(var(--pt-hero-dunkel) * 1.15))); }
        .pt-hero-inner { position: relative; z-index: 1; padding: clamp(28px, 8vw, 80px); max-width: 900px; }
        .pt-hero.has-media, .pt-hero.has-media .pt-hero-title, .pt-hero.has-media .pt-hero-sub, .pt-hero.has-media .pt-kicker { color: #fff; }
        .pt-hero.has-media .pt-kicker { color: color-mix(in srgb, var(--pt-accent) 60%, #fff); }
        .pt-hero.has-media .pt-hero-meta { color: rgba(255,255,255,.82); }   /* Kundenzeile auf dunklem Titelbild lesbar */
        .pt-hero-logo { max-height: 74px; max-width: 240px; object-fit: contain; margin: 0 auto clamp(18px,3vw,26px); }
        .pt-hero.has-media .pt-hero-logo { filter: drop-shadow(0 2px 8px rgba(0,0,0,.4)); }
        /* Cover ohne Titel (Einstellung „Angebotsnamen zeigen“ aus): Logo trägt das Cover. */
        .pt-hero--ohne-titel .pt-hero-logo { max-height: clamp(140px, 26vh, 260px); max-width: min(520px, 80vw); margin-bottom: clamp(22px, 4vw, 36px); }
        .pt-hero-title { font-family: var(--pt-heading-font); font-weight: 900; font-size: calc(clamp(2.6rem, 8vw, 5.2rem) * var(--pt-h-faktor)); line-height: 1.02; margin: 18px 0 0; }
        .pt-hero-sub { font-size: clamp(1rem, 2.4vw, 1.28rem); color: var(--pt-muted); margin: 20px auto 0; max-width: 640px; }
        .pt-hero-meta { margin-top: 22px; font-size: .82rem; letter-spacing: .04em; color: var(--pt-muted); }
        .pt-hero.no-media { border-bottom: 1px solid var(--pt-line); min-height: min(70vh, 640px); }
        /* Cover-Höhe (Design-Einstellung) — steht bewusst NACH .pt-hero.no-media und trägt
           dieselbe Spezifität (0,2,0): sonst überschreibt die no-media-Zeile die Einstellung
           und klein/mittel/groß bleibt ohne Coverbild wirkungslos (Bug-Runde 2026-09-17 #2). */
        .pt-hero.pt-hero--h-klein { min-height: min(46vh, 420px); }
        .pt-hero.pt-hero--h-mittel { min-height: min(64vh, 600px); }
        .pt-hero.pt-hero--h-gross { min-height: min(88vh, 820px); }
        .pt-hero.no-media .pt-hero-sub { color: var(--pt-muted); }

        /* Sections — breites Raster statt einer zentrierten Spalte */
        /* Fix 2026-11-19: Abstand zwischen Kapiteln folgt jetzt der Einstellung „Abstände“ (vorher fest 84 px). Großzügig = bisher. */
        .pt-section { padding: clamp(min(40px, var(--pt-kapitel-abstand)), 8vw, var(--pt-kapitel-abstand)) 0 0; }
        .pt-section-grid { display: block; }
        .pt-section-head { margin-bottom: var(--pt-gap); }
        .pt-section-title { font-size: calc(clamp(1.7rem, 4.4vw, 2.7rem) * var(--pt-h-faktor)); margin-top: 10px; }
        .pt-depth-1 .pt-section-title { font-size: calc(clamp(1.4rem, 3.4vw, 2rem) * var(--pt-h-faktor)); }
        .pt-depth-2 .pt-section-title { font-size: calc(clamp(1.2rem, 2.8vw, 1.5rem) * var(--pt-h-faktor)); }
        /* Lange Beschreibungen (text_einleitung): erster Satz als Einleitung, Rest in Spalten, am Handy zum Aufklappen */
        .pt-einleitung { margin-top: 18px; }
        .pt-einleitung p { margin: 0; }
        .pt-einleitung-satz { max-width: 40em; color: var(--pt-text); font-size: 1.22rem; line-height: 1.5; text-wrap: pretty; }
        .pt-einleitung .pt-einleitung-rest { margin-top: 16px; columns: 2 300px; column-gap: 48px; color: var(--pt-muted); font-size: 1rem; line-height: 1.65; }
        .pt-einleitung-mehr { display: none; }
        @media (max-width: 720px) {
            .pt-einleitung-satz { font-size: 1.12rem; }
            .pt-js .pt-einleitung:not(.pt-offen) .pt-einleitung-rest { display: none; }
            .pt-einleitung-mehr { display: inline-flex; align-items: center; min-height: 44px; padding: 0; border: 0; background: none; color: var(--pt-primary); font: inherit; font-weight: 600; cursor: pointer; }
        }
        @media print { .pt-js .pt-einleitung .pt-einleitung-rest { display: block; } .pt-einleitung-mehr { display: none; } }
        .pt-section-text { color: var(--pt-muted); font-size: 1.06rem; margin: 14px 0 0; max-width: calc(var(--pt-lese) - 8ch); }
        .pt-section-img { width: 100%; border-radius: 6px; margin: var(--pt-gap) 0 0; aspect-ratio: 16/7; object-fit: cover; }
        .pt-section-gallery { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: var(--pt-gap); margin: var(--pt-gap) 0 0; }
        .pt-section-img--multi { margin: 0; aspect-ratio: 4/3; }
        /* Bilder am Konzept (Design-Schalter): ein Bild als Band, mehrere nebeneinander */
        .pt-concept-images { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 12px; margin: 10px 0 14px; }
        .pt-concept-img { display: block; width: 100%; aspect-ratio: 4/3; object-fit: cover; border-radius: 6px; }
        .pt-concept-images[data-count="1"] .pt-concept-img { aspect-ratio: 16/9; }
        /* Rondell / Karussell (Band-Anzeige-Variante) */
        /* Das Karussell läuft bis zum Fensterrand (Bilder dürfen rechts angeschnitten „hereinschauen“),
           das erste Bild steht trotzdem auf der Raster-Kante. --pt-seite = sichtbare Breite (ohne Seitenleiste). */
        .pt-rondell { position: relative; margin: var(--pt-gap) calc((var(--pt-seite) - 100%) / -2) 0; }
        .pt-rondell-track { display: flex; gap: 14px; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; -webkit-overflow-scrolling: touch; scrollbar-width: none;
            --pt-rondell-rand: calc((var(--pt-seite) - min(var(--pt-seite), var(--pt-wide))) / 2 + var(--pt-rand));
            padding-inline: var(--pt-rondell-rand); scroll-padding-inline: var(--pt-rondell-rand); }
        @media (hover: none) { .pt-rondell-btn { display: none; } }   /* Handy/Tablet: wischen statt Pfeile */
        .pt-rondell-track::-webkit-scrollbar { display: none; }
        .pt-rondell-img { flex: 0 0 84%; max-width: 84%; scroll-snap-align: start; aspect-ratio: 16/10; object-fit: cover; border-radius: 6px; }
        @media (min-width: 900px) { .pt-rondell-img { flex-basis: 58%; max-width: 58%; } }
        .pt-rondell-btn { position: absolute; top: 50%; transform: translateY(-50%); width: 42px; height: 42px; border-radius: 999px; border: 0; background: rgba(0,0,0,.5); color: #fff; cursor: pointer; font-size: 22px; line-height: 1; z-index: 2; transition: background .15s ease; }
        .pt-rondell-btn:hover { background: rgba(0,0,0,.72); }
        .pt-rondell-prev { left: 8px; } .pt-rondell-next { right: 8px; }
        @media (max-width: 640px) { .pt-rondell-img { flex-basis: 90%; max-width: 90%; } }
        .pt-section-aside { margin: 0; }
        .pt-section-aside .pt-section-img { margin: 0; aspect-ratio: 4/3; height: 100%; }
        /* Asymmetrischer Split: Kopf links, Bild rechts (nur breite Viewports) */
        @media (min-width: 880px) {
            .pt-section-grid--split { display: grid; grid-template-columns: 1.05fr 0.95fr; gap: clamp(28px, 5vw, 60px); align-items: center; }
            .pt-section-grid--split .pt-section-head { margin-bottom: 0; }
            .pt-section:nth-of-type(even) .pt-section-grid--split { grid-template-columns: 0.95fr 1.05fr; }
            .pt-section:nth-of-type(even) .pt-section-grid--split .pt-section-head { order: 2; }
            .pt-section:nth-of-type(even) .pt-section-grid--split .pt-section-aside { order: 1; }
        }
        /* Gericht-Zeilen mehrspaltig (Masonry via CSS-columns) */
        /* Standard: eine ruhige Lesespalte (nicht über die ganze Breite gezogen). */
        .pt-blocks { max-width: var(--pt-zeilen); }
        .pt-text-block-body, .pt-block-sub { max-width: var(--pt-lese); }
        /* Opt-in-Variante: sauberes 2-Spalten-Raster (echtes Grid, keine Masonry). */
        .pt-blocks.pt-cols-2 { max-width: none; display: grid; grid-template-columns: 1fr 1fr; column-gap: clamp(28px, 5vw, 52px); align-items: start; }
        @media (max-width: 720px) { .pt-blocks.pt-cols-2 { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .pt-section-gallery { grid-template-columns: 1fr; } }

        /* Menü-Zeilen mit Punkt-Leadern (Magazin/Menü-Look) */
        .pt-block { margin-top: var(--pt-gap); }
        .pt-block-header { font-family: var(--pt-heading-font); font-size: 1.18rem; margin: calc(var(--pt-gap) * .8) 0 6px; }
        .pt-block-sub { color: var(--pt-muted); font-size: .96rem; margin: 2px 0 10px; }
        /* Konzept-interne Gang-Überschrift (type=header) — fett abgesetzt (wie im PDF). */
        .pt-subheader { font-family: var(--pt-heading-font); font-weight: 700; font-size: 1.02rem; letter-spacing: .01em; margin: clamp(12px, calc(var(--pt-gap) * .4), 24px) 0 2px; padding-top: 9px; border-top: 1px solid var(--pt-line); }
        .pt-block > .pt-subheader:first-child { border-top: 0; padding-top: 0; margin-top: 6px; }
        .pt-line { display: flex; align-items: baseline; gap: 2px; padding: 9px 0; border-bottom: 1px solid var(--pt-line); }
        .pt-line:last-child { border-bottom: 0; }
        .pt-line-label { font-weight: 500; }
        .pt-line-dots { flex: 1; margin: 0 8px; border-bottom: 1px dotted color-mix(in srgb, var(--pt-text) 32%, transparent); transform: translateY(-3px); min-width: 20px; }
        .pt-line-price { font-family: var(--pt-heading-font); color: var(--pt-primary); font-weight: 600; white-space: nowrap; }
        .pt-item .pt-line-label { color: var(--pt-text); font-weight: 400; }
        .pt-item--foto { align-items: center; }
        .pt-item-foto { width: 52px; height: 52px; object-fit: cover; border-radius: 6px; margin-right: 12px; flex: 0 0 auto; }
        /* Speiseplan-Wochenraster mit Gericht-Fotos: feste Bildgröße, Mindestbreite je Tag (sonst wachsen die Spalten mit der Textlänge). */
        .pt-grid-zelle--foto { min-width: 192px; }
        .pt-grid-foto { display: block; width: 176px; max-width: none; height: 132px; object-fit: cover; border-radius: 6px; margin-bottom: 6px; }
        .pt-item.pt-indent-1 { padding-left: 18px; }
        .pt-item.pt-indent-2 { padding-left: 36px; }
        /* Semantische Zeilen (Angebot/Konzept): Paket = Stationszeile, Gericht = Unterzeile, Text-Block. */
        .pt-line--paket .pt-line-label { font-family: var(--pt-heading-font); font-weight: 600; }
        .pt-line--paket[id] { scroll-margin-top: 28px; }   /* Sprung aus dem Menü landet nicht an der Kante */
        /* Fix 2026-11-19: Abstands-Hierarchie im Konzept. Vorher bekam die Gang-Überschrift viel Luft (70 % des Grundabstands)
           und die Paketzeile fast keine — „Deutschland“ klebte am Dessert davor. Jetzt: Paket = großer Absatz, Gang = kleiner,
           und die erste Gang-Überschrift hängt direkt am Paketnamen. */
        .pt-block > .pt-line--paket:not(:first-child) { margin-top: calc(var(--pt-gap) * .75); }
        .pt-block > .pt-line--concept + .pt-line--paket { margin-top: calc(var(--pt-gap) * .2); }
        .pt-line--paket + .pt-subheader, .pt-line--paket + .pt-text-block { margin-top: 4px; }
        /* Hinweistext im Konzept („serviert im Schraubglas“) gehört zur Überschrift darüber: eng daran, kleiner Abstand zum Gericht. */
        .pt-text-block.pt-text-block--konzept { margin: calc(var(--pt-gap) * .25) 0 calc(var(--pt-gap) * .1); }
        .pt-subheader + .pt-text-block.pt-text-block--konzept { margin-top: 0; }
        .pt-item-sub { color: var(--pt-muted); font-weight: 400; }
        .pt-text-block { margin: calc(var(--pt-gap) * .6) 0 calc(var(--pt-gap) * .4); }
        .pt-text-block.pt-indent-1 { padding-left: 18px; }
        .pt-text-block.pt-indent-2 { padding-left: 36px; }
        .pt-text-block-title { font-size: 1.08rem; margin: 0 0 4px; }
        .pt-text-block-body { margin: 0; color: var(--pt-text); line-height: 1.6; white-space: pre-line; }
        @if($konzeptText !== null)
        .pt-text-block--konzept .pt-text-block-body { font-style: italic;@if($konzeptText === 'kursiv_leise') color: var(--pt-muted); font-size: .94em;@endif }
        @endif
        .pt-codes { color: var(--pt-muted); font-size: .62em; font-weight: 600; letter-spacing: .06em; vertical-align: super; margin-left: 4px; }
        /* CQ price_incomplete: „vorläufig“ hinter einem Preis aus der Summe der bekannten Preise; dezent, in der Präsentationsschrift, kein Badge */
        .pt-vorlaeufig { margin-left: .45em; font-family: var(--pt-body-font); font-size: .72em; font-weight: 400; font-style: italic; letter-spacing: .02em; text-transform: none; color: color-mix(in srgb, var(--pt-text) 65%, var(--pt-bg)); white-space: nowrap; }   /* 65 %: gedämpft, aber ≥ 4,5:1 auch in den hellen Designs (--pt-muted dort nur ~3,7:1) */

        /* Preis-Summe */
        .pt-price-summary { text-align: center; margin-top: calc(var(--pt-gap) * 1.4); padding: clamp(26px,5vw,42px); background: var(--pt-surface); border-radius: 6px; }
        .pt-price-big { display: block; font-family: var(--pt-heading-font); font-weight: 900; font-size: clamp(2.4rem,7vw,3.4rem); color: var(--pt-primary); line-height: 1; }
        .pt-price-label { display: block; margin-top: 8px; text-transform: uppercase; letter-spacing: .16em; font-size: .74rem; color: var(--pt-muted); }
        /* EK-Schalter der internen Vorschau (2026-11-19) — dezent hinter dem VK, nie im Kundenlink */
        .pt-ek { display: inline-block; margin-left: .6em; padding: 0 .45em; border-radius: 4px; background: color-mix(in srgb, var(--pt-intern) 12%, transparent); color: var(--pt-intern); font-family: var(--pt-body-font); font-size: .74rem; font-weight: 600; letter-spacing: 0; text-transform: none; white-space: nowrap; vertical-align: middle; }
        .pt-intern-leiste { position: sticky; top: 0; z-index: 60; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: .4rem 1rem; padding: 7px 16px; background: var(--pt-intern); color: white; font-family: system-ui, sans-serif; font-size: .8rem; font-weight: 600; letter-spacing: .02em; }
        .pt-intern-leiste a { color: white; text-decoration: underline; }
        .pt-ek-schalter { position: fixed; left: 16px; bottom: 16px; z-index: 60; padding: 8px 14px; border-radius: 999px; background: var(--pt-text); color: var(--pt-bg); font-family: system-ui, sans-serif; font-size: .8rem; font-weight: 600; text-decoration: none; box-shadow: 0 2px 10px rgba(0,0,0,.18); }
        @media print { .pt-ek-schalter { display: none; } }
        /* Konzeptpreis hervorgehoben (2026-11-19): unter dem Namen oder nach der Gerichtsliste */
        .pt-concept-price { margin: 6px 0 0; font-variant-numeric: tabular-nums; }
        .pt-concept-price--ende { margin: 14px 0 4px; padding-top: 10px; border-top: 1px solid var(--pt-line); }
        .pt-ohne-linien .pt-concept-price--ende { border-top: 0; padding-top: 0; }
        .pt-concept-price-wert { font-family: var(--pt-heading-font); font-weight: 700; font-size: calc(1.45rem * var(--pt-h-faktor, 1)); color: var(--pt-primary); }
        .pt-concept-price-label { margin-left: .35em; text-transform: uppercase; letter-spacing: .14em; font-size: .7rem; color: var(--pt-muted); }
        .pt-text-zentriert .pt-concept-price { text-align: center; }
        /* Preis je Kapitel im Kapitelkopf (2026-11-19) */
        .pt-section-price { margin: 12px 0 0; font-variant-numeric: tabular-nums; }
        .pt-section-price-wert { font-family: var(--pt-heading-font); font-weight: 600; font-size: 1.25rem; color: var(--pt-primary); }
        .pt-section-price-label { text-transform: uppercase; letter-spacing: .14em; font-size: .7rem; color: var(--pt-muted); }
        /* Preis-Aufschlüsselung (2026-11-19: Klassen statt Inline-Styles, damit Design und eigenes CSS greifen) */
        .pt-preis-tabelle { margin: calc(var(--pt-gap) * 1.2) 0; font-variant-numeric: tabular-nums; }
        .pt-preis-tabelle-titel { font-size: calc(1.15rem * var(--pt-h-faktor, 1)); margin: 0 0 .5rem; }
        .pt-preis-zeile { display: flex; gap: .75rem; align-items: baseline; padding: .4rem 0; border-top: 1px solid var(--pt-line); font-size: .92rem; color: var(--pt-text); }
        .pt-preis-kopf { border-top: 2px solid var(--pt-accent); padding: .35rem 0; font-family: var(--pt-body-font); font-size: .7rem; text-transform: uppercase; letter-spacing: .06em; color: var(--pt-muted); }
        .pt-preis-titel { flex: 1; min-width: 0; }
        .pt-preis-pax { width: 4.5rem; text-align: right; color: var(--pt-muted); }
        .pt-preis-pp { width: 7.5rem; text-align: right; color: var(--pt-muted); white-space: nowrap; }
        .pt-preis-summe { width: 7rem; text-align: right; font-weight: 600; white-space: nowrap; }
        .pt-preis-tabelle--ohne-summe .pt-preis-pp { width: auto; min-width: 7.5rem; color: var(--pt-text); }
        .pt-preis-gesamt { border-top: 2px solid var(--pt-accent); margin-top: .25rem; font-weight: 700; font-size: 1rem; }
        .pt-preis-gesamt .pt-preis-pp, .pt-preis-gesamt .pt-preis-summe { color: var(--pt-text); font-weight: 700; }
        .pt-preis-pax--schwach { font-weight: 400; }
        .pt-preis-mwst { border-top: 0; padding: .2rem 0; font-size: .85rem; color: var(--pt-muted); }
        .pt-preis-brutto { font-weight: 700; font-size: 1.02rem; }
        .pt-preis-brutto .pt-preis-pp, .pt-preis-brutto .pt-preis-summe { color: var(--pt-text); font-weight: 700; }
        @media (max-width: 560px) { .pt-preis-pax { display: none; } .pt-preis-pp { width: 6rem; } .pt-preis-summe { width: 6rem; } }

        /* Legende / Fußzeile */
        .pt-legend { margin-top: calc(var(--pt-gap) * 1.2); padding-top: 16px; border-top: 1px solid var(--pt-line); color: var(--pt-muted); font-size: .82rem; line-height: 1.9; }
        .pt-legend .pt-code { color: var(--pt-accent); font-weight: 700; }
        .pt-legend-note { margin-top: 8px; opacity: .8; }
        .pt-cta { text-align: center; margin: calc(var(--pt-gap) * 1.4) 0 0; }
        .pt-cta-btn { display: inline-block; border: 0; cursor: pointer; font: inherit; font-weight: 600; background: var(--pt-primary); color: var(--pt-on-primary); text-decoration: none; padding: 15px 40px; border-radius: 999px; font-weight: 600; letter-spacing: .01em; transition: transform .15s ease, box-shadow .15s ease; }
        .pt-cta-btn:disabled { opacity: .5; cursor: not-allowed; transform: none; box-shadow: none; }   /* erkennbar aus, Schrift bleibt kontraststark */
        .pt-cta-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px color-mix(in srgb, var(--pt-primary) 35%, transparent); }
        .pt-text { margin-top: var(--pt-gap); font-size: 1.06rem; }
        .pt-heading { font-size: calc(clamp(1.5rem,4vw,2.2rem) * var(--pt-h-faktor)); margin-top: calc(var(--pt-gap)*1.2); }
        .pt-image-band { margin: var(--pt-gap) 0 0; }
        .pt-image-band img { width: 100%; border-radius: 4px; aspect-ratio: 16/8; object-fit: cover; display: block; }
        /* Darstellung */
        .pt-image-band--fit-contain img { object-fit: contain; background: color-mix(in srgb, var(--pt-text) 6%, transparent); }
        .pt-image-band--fit-auto img { aspect-ratio: auto; height: auto; object-fit: fill; }
        /* Höhe (bei Ausschnitt/Einpassen wirksam) */
        .pt-image-band--h-klein img { aspect-ratio: 16/6; }
        .pt-image-band--h-mittel img { aspect-ratio: 16/8; }
        .pt-image-band--h-gross img { aspect-ratio: 4/3; }
        .pt-image-band--fit-auto.pt-image-band--h-klein img,
        .pt-image-band--fit-auto.pt-image-band--h-mittel img,
        .pt-image-band--fit-auto.pt-image-band--h-gross img { aspect-ratio: auto; }
        .pt-spacer { height: var(--pt-gap); }
        .pt-footer { margin-top: calc(var(--pt-gap) * 1.6); padding: 40px 0 60px; text-align: center; color: var(--pt-muted); font-size: .8rem; letter-spacing: .04em; }

        /* Grid (Speiseplan) */
        .pt-grid { width: 100%; border-collapse: collapse; margin-top: var(--pt-gap); font-size: .95rem; }
        .pt-grid th { text-align: left; padding: 10px; color: var(--pt-primary); border-bottom: 2px solid color-mix(in srgb, var(--pt-accent) 40%, transparent); white-space: nowrap; font-family: var(--pt-heading-font); }
        .pt-grid td { padding: 10px; vertical-align: top; border-bottom: 1px solid var(--pt-line); }
        /* #1003: Tagesliste statt Wochentabelle am Handy (Computer und Druck: Tabelle). */
        .pt-grid-tage { display: none; }
        @media screen and (max-width: 640px) {
            .pt-grid-rahmen { display: none; }
            .pt-grid-tage { display: block; margin-top: var(--pt-gap); }
            .pt-grid-tag { padding: 14px 0; border-bottom: 1px solid var(--pt-line); }
            .pt-grid-tag-titel { margin: 0 0 8px; color: var(--pt-primary); font-family: var(--pt-heading-font); font-size: 1.05rem; }
            .pt-grid-tag-linie { display: grid; grid-template-columns: minmax(0, 1fr); gap: 2px; padding: 6px 0; }
            .pt-grid-tag-name { font-size: .8rem; letter-spacing: .04em; text-transform: uppercase; opacity: .75; }
            .pt-grid-punkt { display: inline-block; width: 8px; height: 8px; border-radius: 99px; margin-right: 6px; }
            .pt-grid-tag-gericht { overflow-wrap: anywhere; }
            .pt-grid-tag-preis { margin-left: .4em; white-space: nowrap; opacity: .85; font-variant-numeric: tabular-nums; }
            .pt-grid-tag-foto { display: block; width: 100%; height: auto; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 6px; margin: 4px 0 6px; }
        }

        /* Navigation — Sidebar (Chassis) */
        .pt-sidebar, .pt-burger, .pt-toc { display: none; }
        .pt-sidebar-brand { font-family: var(--pt-heading-font); font-weight: 600; font-size: 1.06rem; line-height: 1.2; margin-bottom: 22px; padding-right: 8px; }
        .pt-sidebar-brand img { max-height: 46px; max-width: 170px; object-fit: contain; margin-bottom: 12px; }
        .pt-sidebar-nav a { display: block; padding: 7px 10px; margin: 1px 0; border-radius: 6px; border-left: 2px solid transparent; color: var(--pt-muted); text-decoration: none; font-size: .9rem; line-height: 1.3; transition: color .15s ease, background .15s ease, border-color .15s ease; }
        .pt-sidebar-nav a:hover { color: var(--pt-text); background: color-mix(in srgb, var(--pt-text) 5%, transparent); }
        .pt-sidebar-nav a.pt-active { color: var(--pt-primary); border-left-color: var(--pt-primary); background: color-mix(in srgb, var(--pt-primary) 9%, transparent); }
        .pt-sidebar-nav a.pt-d1 { padding-left: 22px; font-size: .84rem; }
        .pt-sidebar-nav a.pt-d2 { padding-left: 32px; font-size: .8rem; opacity: .9; }
        @media (min-width: 1024px) {
            .pt-nav-sidebar .pt-sidebar { display: flex; flex-direction: column; position: fixed; top: 0; left: 0; width: 268px; height: 100vh; padding: 34px 20px; background: var(--pt-surface); border-right: 1px solid var(--pt-line); overflow-y: auto; z-index: 40; }
            .pt-nav-sidebar .pt-wrap { padding-left: 268px; }
            .pt-nav-sidebar { --pt-seite: calc(100vw - 268px); }
        }
        /* Sidebar mobil = Off-Canvas-Drawer + Burger */
        @media (max-width: 1023px) {
            .pt-nav-sidebar .pt-burger { display: flex; }
            .pt-nav-sidebar .pt-sidebar { display: flex; flex-direction: column; position: fixed; top: 0; left: 0; width: min(84vw, 320px); height: 100vh; padding: calc(28px + var(--pt-oben, env(safe-area-inset-top, 0px))) 20px calc(92px + env(safe-area-inset-bottom)); visibility: hidden; background: var(--pt-bg); border-right: 1px solid var(--pt-line); overflow-y: auto; z-index: 60; transform: translateX(-100%); transition: transform .28s ease, visibility .28s; box-shadow: 0 0 40px rgba(0,0,0,.18); }
            body.pt-drawer-open .pt-sidebar { transform: none; visibility: visible; }
            /* Der schwebende Menüknopf verdeckt sonst die letzte Zeile */
            .pt-nav-sidebar .pt-wrap { padding-bottom: calc(76px + env(safe-area-inset-bottom)); }
            /* Ohne JavaScript lässt sich die Leiste nicht öffnen: dann steht sie oben auf der Seite */
            html:not(.pt-js) .pt-nav-sidebar .pt-sidebar { position: static; width: auto; height: auto; transform: none; visibility: visible; box-shadow: none; padding-bottom: 28px; }
            html:not(.pt-js) .pt-nav-sidebar .pt-burger { display: none; }
            body.pt-drawer-open .pt-scrim { display: block; }
        }
        .pt-burger { position: fixed; right: 16px; bottom: calc(18px + env(safe-area-inset-bottom)); z-index: 70; width: 50px; height: 50px; border-radius: 999px; border: 1px solid var(--pt-line); background: var(--pt-bg); color: var(--pt-text); cursor: pointer; align-items: center; justify-content: center; font-size: 18px; box-shadow: 0 4px 14px rgba(0,0,0,.1); }
        /* Offen zeigt der Knopf ein Kreuz */
        .pt-drawer-open .pt-burger { font-size: 0; }
        .pt-drawer-open .pt-burger::after { content: "\2715"; font-size: 18px; }
        .pt-scrim { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 55; border: 0; }

        /* Navigation — Anker-Sprungmenü (light, in allen Vorlagen) */
        .pt-nav-anchor .pt-toc { display: block; position: fixed; bottom: 20px; right: 20px; z-index: 50; }
        .pt-toc-btn { display: inline-flex; align-items: center; gap: 8px; background: var(--pt-primary); color: var(--pt-on-primary); border: 0; cursor: pointer; padding: 12px 20px; border-radius: 999px; font: 600 .86rem/1 var(--pt-body-font); box-shadow: 0 8px 24px color-mix(in srgb, var(--pt-primary) 34%, transparent); }
        .pt-toc-panel { display: none; position: absolute; bottom: calc(100% + 10px); right: 0; min-width: 220px; max-width: 78vw; max-height: 60vh; overflow-y: auto; padding: 8px; background: var(--pt-bg); border: 1px solid var(--pt-line); border-radius: 12px; box-shadow: 0 12px 40px rgba(0,0,0,.18); }
        .pt-toc.pt-open .pt-toc-panel { display: block; }
        .pt-toc-panel a { display: block; padding: 8px 12px; border-radius: 8px; color: var(--pt-text); text-decoration: none; font-size: .9rem; }
        .pt-toc-panel a:hover, .pt-toc-panel a.pt-active { background: color-mix(in srgb, var(--pt-primary) 10%, transparent); color: var(--pt-primary); }
        .pt-toc-panel a.pt-d1 { padding-left: 24px; font-size: .84rem; color: var(--pt-muted); }
        .pt-toc-panel a.pt-d2 { padding-left: 34px; font-size: .8rem; color: var(--pt-muted); }

        html:not(.pt-js) .pt-nav-anchor .pt-toc { position: static; }
        html:not(.pt-js) .pt-toc-panel { display: block; position: static; max-width: none; max-height: none; }
        html:not(.pt-js) .pt-toc-btn { display: none; }

        /* Kapitelbaum (Token nav_aufklappen): Farben und Schrift nur aus den Design-Tokens */
        .pt-nav-gruppe { border-top: 1px solid var(--pt-line); }
        .pt-nav-gruppe:last-child { border-bottom: 1px solid var(--pt-line); }
        .pt-nav-gruppe .pt-nav-kopf { display: flex; align-items: center; gap: 10px; width: 100%; margin: 0; padding: 11px 8px 11px 9px; border: 0; border-left: 3px solid transparent; border-radius: 0; background: none; color: var(--pt-text); font: 600 .92rem/1.3 var(--pt-body-font); text-align: left; cursor: pointer; opacity: 1; }
        .pt-nav-gruppe .pt-nav-kopf:hover { color: var(--pt-primary); background: none; }
        .pt-nav-gruppe.pt-aktiv .pt-nav-kopf { color: var(--pt-primary); border-left-color: var(--pt-primary); background: none; }
        .pt-nav-kopf > span { min-width: 0; overflow-wrap: break-word; }
        .pt-nav-pfeil { flex: none; width: 14px; height: 14px; margin-left: auto; opacity: .65; transition: transform .28s ease; }
        html:not(.pt-js) .pt-nav-pfeil { display: none; }
        .pt-nav-gruppe.pt-offen > .pt-nav-kopf .pt-nav-pfeil, .pt-nav-zweig.pt-offen > .pt-nav-ast .pt-nav-pfeil { transform: rotate(180deg); }
        .pt-nav-falt > div { min-height: 0; overflow: hidden; }
        .pt-nav-falt > div::after { content: ""; display: block; height: 10px; }
        .pt-js .pt-nav-falt { display: grid; grid-template-rows: 0fr; visibility: hidden; transition: grid-template-rows .28s ease, visibility .28s; }
        .pt-js .pt-nav-gruppe.pt-offen .pt-nav-falt { grid-template-rows: 1fr; visibility: visible; }
        .pt-nav-gruppe .pt-nav-falt a { border-left: 0; border-radius: 6px; padding: 7px 10px 7px 24px; font-size: .86rem; color: var(--pt-muted); opacity: 1; }
        .pt-nav-gruppe .pt-nav-falt a.pt-d2 { padding-left: 38px; font-size: .82rem; }
        .pt-nav-gruppe .pt-nav-falt .pt-nav-ast { display: flex; align-items: center; gap: 10px; width: 100%; margin: 0; padding: 7px 8px 7px 24px; border: 0; border-radius: 6px; background: none; color: var(--pt-muted); font: inherit; font-size: .86rem; text-align: left; cursor: pointer; }
        .pt-nav-ast > span { min-width: 0; overflow-wrap: break-word; }
        .pt-nav-falt .pt-nav-ast.pt-d2 { padding-left: 38px; font-size: .82rem; }
        .pt-nav-falt .pt-nav-ast:hover { color: var(--pt-text); }
        .pt-nav-gruppe .pt-nav-falt .pt-nav-ast.pt-active, .pt-nav-zweig.pt-offen > .pt-nav-ast { color: var(--pt-primary); font-weight: 600; }
        .pt-nav-gruppe .pt-nav-falt .pt-nav-ast.pt-active { background: color-mix(in srgb, var(--pt-primary) 9%, var(--pt-surface)); }
        .pt-nav-blatt > div { min-height: 0; overflow: hidden; }
        .pt-nav-gruppe .pt-nav-falt .pt-nav-blatt a { padding-left: 38px; font-size: .82rem; }
        .pt-nav-gruppe .pt-nav-falt .pt-nav-blatt a.pt-d3 { padding-left: 52px; }
        .pt-js .pt-nav-blatt { display: grid; grid-template-rows: 0fr; visibility: hidden; transition: grid-template-rows .28s ease, visibility .28s; }
        .pt-js .pt-nav-gruppe.pt-offen .pt-nav-zweig.pt-offen .pt-nav-blatt { grid-template-rows: 1fr; visibility: visible; }
        .pt-nav-gruppe .pt-nav-falt a:hover { color: var(--pt-text); }
        .pt-nav-gruppe .pt-nav-falt a.pt-active { color: var(--pt-primary); font-weight: 600; background: color-mix(in srgb, var(--pt-primary) 9%, var(--pt-surface)); }
        .pt-nav-gruppe :focus-visible, .pt-burger:focus-visible { outline: 2px solid var(--pt-primary); outline-offset: -2px; }
        .pt-toc-panel .pt-nav-gruppe { min-width: min(280px, 70vw); }
        @media (max-width: 1023px) {
            .pt-nav-gruppe .pt-nav-kopf, .pt-nav-gruppe .pt-nav-falt a, .pt-nav-gruppe .pt-nav-falt .pt-nav-ast { display: flex; align-items: center; min-height: 44px; }
        }
        @media (prefers-reduced-motion: reduce) { .pt-nav-gruppe .pt-nav-pfeil, .pt-js .pt-nav-gruppe .pt-nav-falt, .pt-js .pt-nav-blatt, body.pt-nav-sidebar .pt-sidebar { transition: none; } }

        /* Lightbox */
        .pt-zoomable { cursor: zoom-in; transition: transform .45s ease; }
        @media (hover: hover) { .pt-zoomable:hover { transform: scale(1.014); } }
        .pt-lightbox { display: none; position: fixed; inset: 0; z-index: 90; background: rgba(0,0,0,.9); place-items: center; padding: 4vw; cursor: zoom-out; }
        .pt-lightbox.pt-open { display: grid; }
        .pt-lightbox img { max-width: 96vw; max-height: 92vh; width: auto; border-radius: 4px; box-shadow: 0 20px 80px rgba(0,0,0,.6); }

        /* Scroll-Reveal */
        /* Nur mit JavaScript ausblenden (html.pt-js), sonst bliebe die Seite ohne Skript leer. */
        .pt-js .pt-reveal { opacity: 0; transform: translateY(18px); transition: opacity .7s ease, transform .7s ease; }
        .pt-js .pt-reveal.pt-in { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) { .pt-reveal { opacity: 1 !important; transform: none !important; transition: none; } }

        @media print {
            .pt-cta, .pt-sidebar, .pt-burger, .pt-toc, .pt-scrim, .pt-lightbox, .pt-rondell-btn { display: none !important; }
            .pt-rondell { margin-inline: 0; }
            .pt-rondell-track { overflow: visible; flex-wrap: wrap; padding-inline: 0; }
            .pt-rondell-img { flex-basis: 46%; max-width: 46%; }
            .pt-nav-sidebar .pt-wrap { padding-left: 0; }
            .pt-hero { min-height: auto !important; }
            body { background: #fff; }
            .pt-reveal { opacity: 1 !important; transform: none !important; }
            .pt-blocks.pt-cols-2 { grid-template-columns: 1fr 1fr; }
        }

        /* Mobil-Feinschliff (additiv — greift nur auf schmalen Viewports; Desktop/Laptop unberührt) */
        @media (max-width: 600px) {
            /* Größere Fingerziele in Navigation + CTA */
            .pt-toc-panel a, .pt-sidebar-nav a { padding-top: 11px; padding-bottom: 11px; }
            .pt-cta-btn { display: block; }
            /* Schwebender „Kapitel“-Knopf verdeckt sonst die letzte Zeile */
            .pt-nav-anchor .pt-wrap { padding-bottom: calc(76px + env(safe-area-inset-bottom)); }
            /* iOS-Notch/Home-Leiste: schwebende Bedienelemente aus der Safe-Area halten */
            .pt-toc { bottom: calc(20px + env(safe-area-inset-bottom)); right: calc(20px + env(safe-area-inset-right)); }
            .pt-burger { right: calc(16px + env(safe-area-inset-right)); }
        }
        @media (max-width: 380px) {
            .pt-hero-title { font-size: calc(clamp(2rem, 11vw, 2.6rem) * var(--pt-h-faktor)); }
        }
        /* Als Homescreen-App (standalone) die Geräte-Safe-Area respektieren */
        @media (display-mode: standalone) {
            body:not(.pt-hat-leiste) .pt-hero { padding-top: env(safe-area-inset-top); }   /* mit Leiste hält sie den Abstand */
            .pt-wrap { padding-bottom: env(safe-area-inset-bottom); }
        }
        /* Kapitelbild „Ganz zeigen“ + Kapitel-Logo (#810; aus chapter_loop hierher, UiRegeln: kein style-Block in Blöcken) */
        .pt-section-img--ganz { aspect-ratio: auto; object-fit: contain; object-position: left center; width: auto; max-width: 100%; height: auto; max-height: min(280px, 42vh); border-radius: 0; }
        .pt-section-aside .pt-section-img--ganz { aspect-ratio: auto; height: auto; }
        .pt-section-img--multi.pt-section-img--ganz { aspect-ratio: 4/3; width: 100%; max-height: none; object-position: center; }
        .pt-rondell-img--ganz { object-fit: contain; }
        .pt-section-logo { display: block; width: auto; height: auto; max-width: min(180px, 50%); max-height: 56px; object-fit: contain; }
        .pt-section-logo--oben { margin: 0 0 calc(var(--pt-gap) * .6); }
        .pt-section-logo--unten { margin: calc(var(--pt-gap) * 1.2) 0 0; }
        .pt-text-zentriert .pt-section-logo { margin-inline: auto; }
        @media (max-width: 600px) { .pt-section-img--ganz { max-height: 200px; } .pt-section-logo { max-height: 44px; } }

        /* ── Film-Loop, Bilder rechts, Finder (2026-12-24) ── */
        .pt-hero-film { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .pt-hero--fit-contain .pt-hero-film { object-fit: contain; }

        .pt-bildspalte { display: flex; gap: 10px; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; margin: var(--pt-gap) 0; }
        .pt-bildspalte-img { flex: none; width: min(78%, 320px); aspect-ratio: 4/3; object-fit: cover; border-radius: 6px; scroll-snap-align: start; }
        .pt-bildspalte[data-count="1"] .pt-bildspalte-img { width: 100%; }
        @media (min-width: 1100px) {
            .pt-wrap:has(.pt-bildspalte) { overflow-x: clip; }   /* hidden macht den Rahmen zum Scroll-Container, dann bleibt die Spalte nicht stehen */
            .pt-mit-spalte { display: grid; grid-template-columns: minmax(0, 1fr) clamp(240px, 27%, 380px); column-gap: clamp(32px, 4vw, 64px); align-items: start; }
            .pt-mit-spalte > * { grid-column: 1; }
            .pt-blocks:has(> .pt-mit-spalte) { max-width: none; grid-template-columns: minmax(0, 1fr); }   /* Konzeptbilder bis an den rechten Rand */
            .pt-blocks:has(> .pt-mit-spalte) > :not(.pt-mit-spalte) { max-width: var(--pt-zeilen); }
            .pt-mit-spalte > .pt-bildspalte { grid-column: 2; grid-row: 1 / span 400; position: sticky; top: 32px; display: grid; grid-template-columns: 1fr 1fr; overflow: visible; margin: 0; }
            .pt-bildspalte .pt-bildspalte-img { width: 100%; }
            .pt-bildspalte-img:first-child, .pt-bildspalte-img:last-child:nth-child(even) { grid-column: 1 / -1; }
        }

        .pt-finder { background: var(--pt-surface); padding: clamp(28px, 5vw, 56px) 0; }
        .pt-finder-titel { font-size: calc(clamp(1.5rem, 3vw, 2.2rem) * var(--pt-h-faktor)); margin: 0 0 18px; }
        .pt-finder-felder { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr)); gap: 14px; }
        .pt-finder-felder label, .pt-finder-budget { display: grid; gap: 4px; font-weight: 600; font-size: .92rem; }
        .pt-finder-felder input, .pt-finder-felder select { width: 100%; min-height: 48px; padding: 0 12px; border: 1px solid var(--pt-muted); border-radius: 10px; background: var(--pt-bg); color: var(--pt-text); font: inherit; font-weight: 400; font-size: 16px; }
        .pt-finder-budget { grid-template-columns: 1fr 1fr; column-gap: 8px; }
        .pt-finder-budget > span { grid-column: 1 / -1; }
        .pt-finder-tags { display: grid; grid-template-columns: 116px minmax(0, 1fr); gap: 12px; align-items: center; margin-top: 12px; }
        .pt-finder-tags > span { font-weight: 600; font-size: .92rem; }
        .pt-finder-tags > div { display: flex; flex-wrap: wrap; gap: 8px; }
        .pt-finder-tag { flex: none; min-height: 40px; padding: 0 16px; border: 1px solid var(--pt-muted); border-radius: 999px; background: var(--pt-bg); color: var(--pt-text); font: inherit; font-size: .92rem; white-space: nowrap; cursor: pointer; }
        .pt-finder-tag[aria-pressed="true"] { background: var(--pt-primary); border-color: var(--pt-primary); color: var(--pt-on-primary); }
        .pt-finder-tag:disabled { opacity: .4; cursor: default; }
        @media (max-width: 720px) {
            .pt-finder-tags { grid-template-columns: minmax(0, 1fr); gap: 6px; }
            .pt-finder-tags > div { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; margin-inline: calc(var(--pt-rand) * -1); padding: 3px var(--pt-rand); }
            .pt-finder-tag { min-height: 44px; }
        }
        .pt-finder-stand { margin: 22px 0 10px; font-weight: 600; }
        .pt-finder-liste { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 330px), 1fr)); column-gap: 36px; }
        .pt-finder-treffer { display: grid; grid-template-columns: minmax(0, 1fr) auto; column-gap: 16px; align-content: center; min-height: 64px; padding: 12px 0; border-top: 1px solid var(--pt-line); color: inherit; text-decoration: none; }
        .pt-finder-treffer b { font-weight: 600; line-height: 1.3; overflow-wrap: break-word; }
        .pt-finder-treffer strong { color: var(--pt-primary); white-space: nowrap; text-align: right; font-variant-numeric: tabular-nums; }
        .pt-finder-treffer small { color: var(--pt-muted); font-size: .84rem; }
        .pt-finder-treffer small:last-child { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        @media (hover: hover) { .pt-finder-treffer:hover b { color: var(--pt-primary); } }
        .pt-finder-mehr { min-height: 48px; margin: 16px 8px 0 0; padding: 0 22px; border: 1px solid var(--pt-primary); border-radius: 999px; background: none; color: var(--pt-primary); font: inherit; font-weight: 600; cursor: pointer; }
        .pt-finder-mehr[hidden] { display: none; }
        .pt-block[id^="pt-fund-"] { scroll-margin-top: 24px; }
        .pt-block.pt-gefunden { outline: 2px solid var(--pt-primary); outline-offset: 12px; border-radius: 4px; }

        /* ── Leiste oben: Reiter Foodbook/Finder, Allergene einblenden; Kalkulation im Finder (2026-12-24) ── */
        /* Vom Startbildschirm geöffnet reicht die Seite am iPhone bis unter Uhrzeit und Akku; dort kommt kein Tippen an. */
        body { --pt-oben: env(safe-area-inset-top, 0px); }
        .pt-leiste { position: sticky; top: 0; z-index: 35; display: flex; align-items: center; gap: 4px; min-height: 56px; box-sizing: content-box; padding: var(--pt-oben) clamp(12px, 4vw, 40px) 0; background: var(--pt-bg); border-bottom: 1px solid var(--pt-line); }
        .pt-wrap:has(> .pt-leiste) { overflow-x: clip; }
        .pt-leiste a, .pt-leiste button { display: inline-flex; align-items: center; min-height: 44px; padding: 0 14px; border: 0; background: none; color: var(--pt-text); font: inherit; font-size: .95rem; font-weight: 600; text-decoration: none; cursor: pointer; white-space: nowrap; }
        .pt-leiste a[aria-current="page"] { color: var(--pt-primary); box-shadow: inset 0 -3px 0 var(--pt-primary); min-height: 56px; }
        .pt-leiste-rest { margin-left: auto; display: flex; align-items: center; }
        .pt-leiste button { font-size: .88rem; }
        .pt-leiste button[data-pt-allergene] { border: 1px solid var(--pt-muted); border-radius: 999px; min-height: 40px; }
        .pt-leiste button[aria-pressed="true"] { background: var(--pt-primary); border-color: var(--pt-primary); color: var(--pt-on-primary); }
        .pt-leiste-legende { position: absolute; right: clamp(12px, 4vw, 40px); top: 100%; width: min(460px, calc(100% - 24px)); max-height: 60vh; overflow-y: auto; padding: 16px 18px; background: var(--pt-bg); border: 1px solid var(--pt-line); border-radius: 0 0 12px 12px; box-shadow: 0 12px 30px rgba(0,0,0,.16); }
        .pt-leiste-legende[hidden], .pt-leiste button[hidden] { display: none; }
        .pt-leiste-legende .pt-legend { margin: 0; padding: 0; border: 0; }
        .pt-hat-leiste .pt-section, .pt-hat-leiste .pt-block[id^="pt-fund-"], .pt-hat-leiste .pt-item[id] { scroll-margin-top: calc(72px + var(--pt-oben)); }
        .pt-hat-leiste .pt-mit-spalte > .pt-bildspalte { top: calc(76px + var(--pt-oben)); }
        .pt-mit-reiter .pt-wrap > [data-pt-reiter]:not(.pt-sicht-an) { display: none; }
        .pt-ansicht-extra .pt-ek-schalter { display: none; }   /* gehört zum Foodbook und läge auf der Summe des Konfigurators */
        .pt-ansicht-extra .pt-wrap > :not(.pt-leiste):not(.pt-sicht-an):not(.pt-footer) { display: none; }
        .pt-ansicht-extra .pt-sicht-an { min-height: calc(100vh - 56px); }
        .pt-js .pt-allergenknopf:not(.pt-allergene-an) .pt-codes, .pt-js .pt-allergenknopf:not(.pt-allergene-an) .pt-wrap > .pt-measure:has(> .pt-legend) { display: none; }

        .pt-finder-treffer[aria-pressed] { width: 100%; border-inline: 0; border-bottom: 0; background: none; font: inherit; text-align: left; cursor: pointer; }
        .pt-finder-treffer[aria-pressed="true"] { box-shadow: inset 4px 0 0 var(--pt-primary); padding-left: 16px; }
        .pt-finder-kalk { grid-column: 1 / -1; margin: 4px 0 18px; padding: clamp(16px, 3vw, 28px); background: var(--pt-bg); border: 1px solid var(--pt-line); border-radius: 14px; }
        .pt-finder-kalk h3 { margin: 0; font-size: 1.3rem; }
        .pt-finder-kalk h4 { margin: 24px 0 4px; font-size: 1rem; }
        .pt-finder-kalk p { margin: 6px 0 0; }
        .pt-finder-kalk table { width: 100%; margin-top: 10px; border-collapse: collapse; font-size: .95rem; font-variant-numeric: tabular-nums; }
        .pt-finder-kalk th { font-weight: 600; font-size: .84rem; color: var(--pt-muted); text-align: left; }
        .pt-finder-kalk th, .pt-finder-kalk td { padding: 7px 0; vertical-align: top; }
        .pt-finder-kalk th + th, .pt-finder-kalk td + td { padding-left: 14px; text-align: right; white-space: nowrap; }
        .pt-finder-kalk td { border-top: 1px solid var(--pt-line); }
        .pt-finder-kalk td:first-child { overflow-wrap: anywhere; hyphens: auto; }   /* lange Kostenarten sprengen sonst das Handy */
        .pt-finder-ergebnis { scroll-margin-top: calc(72px + var(--pt-oben)); }
        .pt-finder-treffer[data-ziel] { scroll-margin-top: 60px; }
        .pt-finder-kalk .pt-kalk-summe td { font-weight: 700; border-top: 2px solid var(--pt-text); }
        .pt-finder-kalk .pt-kalk-intern { display: inline-block; margin-top: 24px; padding: 4px 10px; border-radius: 6px; background: var(--pt-intern); color: white; font-size: .84rem; font-weight: 600; }
        .pt-finder-kalk details { margin-top: 14px; }
        .pt-finder-kalk summary { min-height: 44px; display: flex; align-items: center; cursor: pointer; font-weight: 600; }
        .pt-finder-kalk ul { margin: 0; padding-left: 18px; font-size: .9rem; }
        .pt-finder-kalk a { display: inline-flex; align-items: center; min-height: 44px; color: var(--pt-primary); font-weight: 600; }
        @media (min-width: 1100px) {
            .pt-finder-ergebnis.pt-hat-auswahl { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr); column-gap: 40px; align-items: start; }
            .pt-hat-auswahl .pt-finder-liste { grid-template-columns: minmax(0, 1fr); }
            .pt-hat-auswahl > .pt-finder-kalk { grid-column: 2; grid-row: 1 / span 4; margin: 0; position: sticky; top: calc(72px + var(--pt-oben)); }
            .pt-hat-auswahl > .pt-finder-mehr { justify-self: start; }
        }
        /* Baukasten „Angebot zusammenstellen“ */
        .pt-bk .pt-finder-felder { grid-template-columns: minmax(96px, 160px) minmax(0, 1fr); }
        .pt-bk-filter { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 16px; }
        .pt-bk-filter-gruppe { position: relative; }
        .pt-bk-filter-knopf { display: inline-flex; align-items: center; gap: 10px; min-height: 44px; max-width: 280px; padding: 0 16px; border: 1px solid transparent; border-radius: 12px; background: var(--pt-bg); color: var(--pt-text); font: inherit; font-size: .95rem; font-weight: 600; white-space: nowrap; cursor: pointer; }
        .pt-bk-filter-knopf::after { content: ""; width: 7px; height: 7px; margin-top: -4px; border: solid currentColor; border-width: 0 2px 2px 0; transform: rotate(45deg); }
        .pt-bk-filter-knopf[aria-expanded="true"] { border-color: var(--pt-text); }
        .pt-bk-filter-knopf[aria-expanded="true"]::after { margin-top: 4px; transform: rotate(225deg); }
        .pt-bk-filter-knopf.pt-bk-an { background: var(--pt-primary); color: var(--pt-on-primary); }
        .pt-bk-filter-weg { min-height: 44px; padding: 0 8px; border: 0; background: none; color: var(--pt-text); font: inherit; font-size: .92rem; text-decoration: underline; cursor: pointer; white-space: nowrap; }
        .pt-bk-filter-weg[hidden], .pt-bk-feld[hidden], .pt-bk-grund[hidden] { display: none; }
        .pt-bk-feld { position: absolute; z-index: 30; top: calc(100% + 8px); left: 0; width: 300px; max-height: min(420px, 60vh); overflow-y: auto; padding: 8px; border-radius: 16px; background: var(--pt-bg); box-shadow: 0 1px 2px rgba(0,0,0,.08), 0 16px 40px rgba(0,0,0,.18); }
        .pt-bk-feld.pt-bk-links { left: auto; right: 0; }
        .pt-bk-filter-kopf, .pt-bk-fertig { display: none; }
        .pt-bk-budget { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 8px; }
        .pt-bk-budget label { display: grid; gap: 6px; font-weight: 600; font-size: .92rem; min-width: 0; }
        .pt-bk-budget input { width: 100%; min-height: 48px; padding: 0 12px; border: 1px solid var(--pt-muted); border-radius: 10px; background: var(--pt-bg); color: var(--pt-text); font: inherit; font-weight: 400; font-size: 16px; }
        .pt-bk-budget p { grid-column: 1 / -1; margin: 0; color: var(--pt-muted); font-size: .88rem; line-height: 1.45; }
        .pt-bk .pt-bk-budgetstand { margin: 6px 0 0; font-weight: 600; }
        .pt-bk .pt-bk-drueber { color: var(--pt-primary); }
        .pt-bk-option { position: relative; display: flex; align-items: center; gap: 12px; width: 100%; min-height: 44px; padding: 8px 12px; border: 0; border-radius: 10px; background: none; color: var(--pt-text); font: inherit; text-align: left; cursor: pointer; }
        .pt-bk-option::before { content: ""; box-sizing: border-box; flex: none; width: 20px; height: 20px; border: 2px solid var(--pt-muted); border-radius: 6px; }
        .pt-bk-option[aria-pressed="true"]::before { border-color: var(--pt-primary); background: var(--pt-primary); }
        .pt-bk-option[aria-pressed="true"]::after { content: ""; position: absolute; left: 19px; top: 50%; width: 6px; height: 11px; margin-top: -8px; border: solid var(--pt-on-primary); border-width: 0 2px 2px 0; transform: rotate(45deg); }
        .pt-bk-option b { flex: 1; min-width: 0; font-weight: 500; }
        .pt-bk-option[aria-pressed="true"] b { font-weight: 700; }
        .pt-bk-option span { color: var(--pt-muted); font-size: .88rem; font-variant-numeric: tabular-nums; }
        .pt-bk-option:disabled { opacity: .4; cursor: default; }
        @media (hover: hover) { .pt-bk-option:not(:disabled):hover { background: var(--pt-surface); } }
        @media (max-width: 720px) {
            .pt-bk-filter { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; margin-inline: calc(var(--pt-rand) * -1); padding: 2px var(--pt-rand); }
            .pt-bk-filter-gruppe { position: static; flex: none; }
            .pt-bk-grund { position: fixed; inset: 0; z-index: 80; background: rgba(0,0,0,.45); }
            .pt-bk-feld, .pt-bk-feld.pt-bk-links { position: fixed; z-index: 81; top: auto; right: 0; bottom: 0; left: 0; width: auto; max-height: 80vh; padding: 0 var(--pt-rand) calc(18px + env(safe-area-inset-bottom)); border-radius: 20px 20px 0 0; }
            .pt-bk-filter-kopf { position: sticky; top: 0; display: block; padding: 20px 0 10px; background: var(--pt-bg); font-size: 1.2rem; }
            .pt-bk-option { min-height: 50px; padding-inline: 0; font-size: 1.02rem; }
            .pt-bk-option[aria-pressed="true"]::after { left: 7px; }
            .pt-bk .pt-finder-felder { grid-template-columns: 84px minmax(0, 1fr); }
            .pt-bk-fertig { position: sticky; bottom: 0; display: block; width: 100%; min-height: 50px; margin-top: 12px; border: 0; border-radius: 999px; background: var(--pt-primary); color: var(--pt-on-primary); font: inherit; font-weight: 700; cursor: pointer; }
        }
        .pt-bk-raster { display: grid; gap: 28px; margin-top: 8px; }
        .pt-bk-raster > * { min-width: 0; }
        .pt-bk-kapitel { margin: 24px 0 6px; font-size: 1.05rem; }
        .pt-bk-zeile { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; gap: 4px 16px; align-items: center; padding: 12px 0; border-top: 1px solid var(--pt-line); }
        .pt-bk-zeile b { display: block; font-weight: 600; line-height: 1.35; overflow-wrap: break-word; }
        .pt-bk-zeile small { color: var(--pt-muted); font-size: .84rem; }
        .pt-bk-zeile strong { color: var(--pt-primary); white-space: nowrap; font-variant-numeric: tabular-nums; }
        .pt-bk-drin { padding-inline: 14px; margin-inline: -14px; border-radius: 10px; background: color-mix(in srgb, var(--pt-primary) 7%, transparent); }
        .pt-bk-knopf { min-height: 44px; padding: 0 18px; border: 1px solid var(--pt-primary); border-radius: 999px; background: none; color: var(--pt-primary); font: inherit; font-weight: 600; cursor: pointer; }
        .pt-bk-knopf:disabled { opacity: .4; cursor: default; }
        .pt-bk-menge { display: flex; align-items: center; gap: 8px; white-space: nowrap; }
        .pt-bk-menge button { width: 44px; height: 44px; border: 1px solid var(--pt-muted); border-radius: 50%; background: var(--pt-bg); color: var(--pt-text); font: inherit; font-size: 1.2rem; cursor: pointer; }
        .pt-bk-gruppen { grid-column: 1 / -1; display: grid; gap: 10px; margin-top: 8px; }
        .pt-bk-offen { margin: 0; font-weight: 600; }
        .pt-bk-wahl-knopf { display: flex; align-items: center; gap: 14px; width: 100%; min-height: 56px; padding: 10px 16px; border: 1px solid transparent; border-radius: 14px; background: var(--pt-bg); color: var(--pt-text); font: inherit; text-align: left; cursor: pointer; }
        .pt-bk-wahl-knopf > span { flex: 1; min-width: 0; display: grid; gap: 4px; }
        .pt-bk-wahl-knopf small { color: var(--pt-muted); font-size: .88rem; }
        .pt-bk-wahl-knopf small:first-child { display: flex; justify-content: space-between; gap: 12px; }
        .pt-bk-wahl-knopf .pt-bk-speise + b { margin-top: 10px; padding-top: 12px; border-top: 1px solid var(--pt-line); }
        .pt-bk-wahl-knopf .pt-bk-speise { margin-top: 0; }
        .pt-bk-wahl-knopf b { display: flex; justify-content: space-between; gap: 12px; font-weight: 600; line-height: 1.35; }
        .pt-bk-wahl-knopf i { font-style: normal; font-weight: 500; color: var(--pt-muted); white-space: nowrap; font-variant-numeric: tabular-nums; }
        .pt-bk-wahl-knopf em { flex: none; font-style: normal; font-weight: 600; font-size: .9rem; color: var(--pt-primary); }
        @media (hover: hover) { .pt-bk-wahl-knopf:hover { border-color: var(--pt-primary); } }
        .pt-bk-blatt { box-sizing: border-box; width: min(560px, calc(100vw - 32px)); max-width: none; max-height: min(720px, 86vh); padding: 0; border: 0; border-radius: 20px; background: var(--pt-bg); color: var(--pt-text); box-shadow: 0 24px 60px rgba(0,0,0,.3); overflow: hidden; }
        .pt-bk-blatt[open] { display: flex; flex-direction: column; }
        .pt-bk-blatt::backdrop { background: rgba(0,0,0,.45); }
        .pt-bk-blatt-kopf { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; padding: 18px 12px 12px 24px; border-bottom: 1px solid var(--pt-line); }
        .pt-bk-blatt-kopf h3 { margin: 0; font-size: 1.2rem; line-height: 1.3; }
        .pt-bk-blatt-kopf p { margin: 0; color: var(--pt-muted); font-size: .92rem; }
        .pt-bk-blatt-zu { width: 44px; height: 44px; border: 0; background: none; color: var(--pt-text); font-size: 1.6rem; line-height: 1; cursor: pointer; }
        .pt-bk-blatt-liste { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 8px 12px 16px; }
        .pt-bk-blatt-liste h4 { margin: 18px 12px 4px; font-size: .92rem; font-weight: 600; color: var(--pt-muted); }
        .pt-bk-blatt-liste .pt-bk-option { align-items: flex-start; padding: 11px 12px; font-size: 1rem; }
        .pt-bk-blatt-liste .pt-bk-option b { font-weight: 600; }
        .pt-bk .pt-bk-speise { display: block; margin-top: 3px; padding-left: 10px; text-indent: -10px; color: var(--pt-muted); font-size: .88rem; font-weight: 400; line-height: 1.4; }
        .pt-bk .pt-bk-speise::before { content: "–"; display: inline-block; width: 10px; text-indent: 0; }
        .pt-bk-inhalt { grid-column: 1 / -1; }
        .pt-bk-inhalt summary { display: inline-flex; align-items: center; min-height: 44px; color: var(--pt-primary); font-size: .9rem; font-weight: 600; cursor: pointer; list-style: none; }
        .pt-bk-inhalt summary::-webkit-details-marker { display: none; }
        .pt-bk-inhalt summary::after { content: ""; width: 6px; height: 6px; margin: -3px 0 0 9px; border: solid currentColor; border-width: 0 2px 2px 0; transform: rotate(45deg); }
        .pt-bk-inhalt[open] summary::after { margin-top: 3px; transform: rotate(225deg); }
        .pt-bk-inhalt div { margin-bottom: 12px; }
        .pt-bk-inhalt .pt-bk-speise { font-size: .92rem; }
        .pt-bk-blatt-liste .pt-bk-option span { font-size: .95rem; white-space: nowrap; }
        .pt-bk-blatt-liste .pt-bk-option::before { margin-top: 2px; }
        .pt-bk-blatt-liste .pt-bk-option[aria-pressed="true"] { background: color-mix(in srgb, var(--pt-primary) 9%, var(--pt-bg)); }
        .pt-bk-blatt-liste .pt-bk-option[aria-pressed="true"]::after { left: 19px; top: 16px; margin-top: 0; }
        .pt-bk-option.pt-bk-rund::before { border-radius: 50%; }
        .pt-bk-blatt-fertig { flex: none; min-height: 52px; margin: 12px 24px calc(18px + env(safe-area-inset-bottom)); border: 0; border-radius: 999px; background: var(--pt-primary); color: var(--pt-on-primary); font: inherit; font-weight: 700; cursor: pointer; }
        .pt-bk-blatt-fertig.pt-bk-blatt-offen { background: var(--pt-surface); color: var(--pt-text); }
        @media (max-width: 720px) { .pt-bk-blatt { width: 100vw; max-height: 88vh; margin: auto 0 0; border-radius: 20px 20px 0 0; } }
        .pt-bk-summe { grid-column: auto; margin: 0; scroll-margin-top: calc(72px + var(--pt-oben)); }
        .pt-bk-leeren { min-height: 44px; margin-top: 12px; padding: 0; border: 0; background: none; color: var(--pt-text); font: inherit; text-decoration: underline; cursor: pointer; }
        .pt-bk-fuss { display: none; }
        @media (min-width: 1100px) {
            .pt-bk-raster { grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: 48px; align-items: start; }
            .pt-bk-summe { position: sticky; top: calc(72px + var(--pt-oben)); margin-top: 22px; }
        }
        @media (max-width: 1099px) {
            .pt-bk { padding-bottom: 110px; }
            .pt-bk-fuss:not([hidden]) { position: fixed; z-index: 34; left: 12px; right: 80px; bottom: calc(18px + env(safe-area-inset-bottom)); display: flex; align-items: center; justify-content: space-between; gap: 10px; min-height: 50px; padding: 0 18px; border: 0; border-radius: 999px; background: var(--pt-text); color: var(--pt-bg); font: inherit; font-size: .88rem; white-space: nowrap; cursor: pointer; box-shadow: 0 6px 22px rgba(0,0,0,.3); }
            .pt-bk-fuss span:last-child { text-decoration: underline; }
        }
        @media (max-width: 560px) { .pt-bk-zeile { grid-template-columns: minmax(0, 1fr) auto; } .pt-bk-zeile > .pt-bk-knopf, .pt-bk-zeile > .pt-bk-menge { grid-column: 1 / -1; } }
        @media (max-width: 480px) { .pt-leiste { padding-inline: 6px; } .pt-leiste a, .pt-leiste button { padding: 0 10px; } }
        @media print {
            .pt-leiste { display: none; }
            .pt-hero-film, .pt-finder { display: none; }
            .pt-bildspalte { flex-wrap: wrap; overflow: visible; }
            .pt-bildspalte .pt-bildspalte-img { width: 31%; }
            .pt-block.pt-gefunden { outline: 0; }
        }
    </style>
    @php $customCss = $snapshot['resolved_design']['custom_css'] ?? null; @endphp
    @if(!empty($customCss))
        {{-- Stufe 2: KI/User-Design-CSS (sanitisiert: kein <, @import, expression). Überschreibt die Basis. `>` bleibt (Kind-Selektor). --}}
        <style>{!! str_replace('<', '', $customCss) !!}</style>
    @endif
</head>
<body data-foodalchemist-presentation="{{ $snapshot['type'] ?? '' }}" class="pt-nav-{{ $nav }} pt-text-{{ $textRaster }}{{ ! empty($tokens['allergene_knopf']) ? ' pt-allergenknopf' : '' }}"@if($auto) data-kiosk-auto="1"@endif>
    {{-- EK-Schalter (2026-11-19): interne Vorschau von Foodbook und Angebot; im Link nur mit Design-Haken ek_im_link (2026-11-20). --}}
    @php
        $ekAn = ! empty($snapshot['ansicht']['ek']);
        $ekSchalter = (($preview ?? false) || ! empty($snapshot['ek_schalter'])) && in_array($snapshot['type'] ?? '', ['foodbook', 'angebot'], true);
    @endphp
    @if($ekAn)
        <div class="pt-intern-leiste" data-pt-intern>INTERN · mit EK und Wareneinsatz · nicht an Gäste weitergeben @if($ekSchalter)<a href="{{ request()->fullUrlWithQuery(['ek' => null]) }}">EK ausblenden</a>@endif</div>
    @elseif($ekSchalter)
        <a class="pt-ek-schalter" href="{{ request()->fullUrlWithQuery(['ek' => 1]) }}" data-pt-ek-schalter>EK einblenden</a>
    @endif
    @if($nav === 'sidebar')
        <button type="button" class="pt-burger" data-pt-drawer aria-label="Navigation" aria-expanded="false" aria-controls="pt-leiste">☰</button>
        <button type="button" class="pt-scrim" data-pt-drawer aria-label="Schließen" tabindex="-1"></button>
        <aside class="pt-sidebar" id="pt-leiste">
            <div class="pt-sidebar-brand">
                @if(!empty($snapshot['branding']['logo']['url']))<img src="{{ $snapshot['branding']['logo']['url'] }}" alt="">@endif
                {{ $snapshot['title'] ?? '' }}
            </div>
            <nav class="pt-sidebar-nav">
                @include('foodalchemist::presentation._menue')
            </nav>
        </aside>
    @endif

    <div class="pt-wrap">
        @yield('content')
        <footer class="pt-footer">
            @if(!empty($snapshot['branding']['footer'])){{ $snapshot['branding']['footer'] }}@endif
        </footer>
    </div>

    @if($nav === 'anchor')
        <div class="pt-toc" data-pt-toc>
            <button type="button" class="pt-toc-btn" data-pt-toc-btn>☰ {{ $navLabel }}</button>
            <div class="pt-toc-panel">
                @include('foodalchemist::presentation._menue')
            </div>
        </div>
    @endif

    @if($lightbox)<div class="pt-lightbox" data-pt-lightbox><img src="" alt=""></div>@endif

    <script>
        (function () {
            // Scroll-Reveal
            // threshold 0: bei sehr langen Kapiteln sind nie 6 % gleichzeitig sichtbar, sie blieben am Handy leer.
            var els = document.querySelectorAll('.pt-reveal');
            if ('IntersectionObserver' in window && els.length) {
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('pt-in'); io.unobserve(en.target); } });
                }, { rootMargin: '0px 0px -8% 0px', threshold: 0 });
                els.forEach(function (e) { io.observe(e); });
            } else { els.forEach(function (e) { e.classList.add('pt-in'); }); }

            var toc = document.querySelector('[data-pt-toc]');
            // Off-Canvas-Drawer (Sidebar mobil)
            var burger = document.querySelector('.pt-burger');
            var leiste = function (auf) {
                document.body.classList.toggle('pt-drawer-open', auf);
                if (burger) { burger.setAttribute('aria-expanded', auf ? 'true' : 'false'); }
            };
            document.querySelectorAll('[data-pt-drawer]').forEach(function (b) {
                b.addEventListener('click', function () { leiste(!document.body.classList.contains('pt-drawer-open')); });
            });
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape') { return; }
                if (document.body.classList.contains('pt-drawer-open')) { leiste(false); if (burger) { burger.focus(); } }
                if (toc && toc.classList.contains('pt-open')) { toc.classList.remove('pt-open'); toc.querySelector('[data-pt-toc-btn]').focus(); }
            });

            // Anker-TOC auf/zu
            if (toc) {
                toc.querySelector('[data-pt-toc-btn]').addEventListener('click', function (e) { e.stopPropagation(); toc.classList.toggle('pt-open'); });
                document.addEventListener('click', function () { toc.classList.remove('pt-open'); });
            }

            // Lange Beschreibungen: am Handy steht zuerst die Einleitung
            document.querySelectorAll('[data-pt-einleitung]').forEach(function (e) {
                var k = document.createElement('button');
                k.type = 'button';
                k.className = 'pt-einleitung-mehr';
                var zeig = function (auf) { e.classList.toggle('pt-offen', auf); k.setAttribute('aria-expanded', auf ? 'true' : 'false'); k.textContent = auf ? 'Weniger anzeigen' : 'Weiterlesen'; };
                k.addEventListener('click', function () { zeig(!e.classList.contains('pt-offen')); });
                zeig(false);
                e.appendChild(k);
            });

            // Kapitelbaum (nav_aufklappen): höchstens ein Hauptkapitel offen, während eines Sprungs klappt nichts von selbst.
            var ruhig = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
            var baum = (function () {
                var gruppen = Array.prototype.slice.call(document.querySelectorAll('[data-pt-gruppe]'));
                if (!gruppen.length) { return null; }
                var zweige = Array.prototype.slice.call(document.querySelectorAll('[data-pt-zweig]'));   // Unterkapitel mit Konzepten
                Array.prototype.slice.call(document.querySelectorAll('[data-pt-gruppe] [data-pt-falt]')).forEach(function (a) {
                    var k = document.createElement('button');
                    k.type = 'button';
                    k.className = a.className;
                    k.setAttribute('data-pt-navlink', a.getAttribute('data-pt-navlink'));
                    k.setAttribute('aria-expanded', 'false');
                    k.setAttribute('aria-controls', a.getAttribute('data-pt-falt'));
                    while (a.firstChild) { k.appendChild(a.firstChild); }
                    a.parentNode.replaceChild(k, a);
                });
                var kasten = document.querySelector('.pt-sidebar') || document.querySelector('.pt-toc-panel');
                var springt = false, uhr = null;
                // Aktiven Eintrag in den sichtbaren Teil des Menüs holen, ohne die Seite zu bewegen.
                var zeige = function () {
                    var e = kasten.querySelector('.pt-offen .pt-nav-falt .pt-active') || kasten.querySelector('.pt-aktiv .pt-nav-kopf');
                    if (!e) { return; }
                    var r = e.getBoundingClientRect(), b = kasten.getBoundingClientRect(), rand = 56;
                    if (r.top < b.top + rand) { kasten.scrollTop += r.top - b.top - rand; }
                    else if (r.bottom > b.bottom - rand) { kasten.scrollTop += r.bottom - b.bottom + rand; }
                };
                var oeffneZweig = function (z) {
                    zweige.forEach(function (x) {
                        x.classList.toggle('pt-offen', x === z);
                        x.querySelector('.pt-nav-ast').setAttribute('aria-expanded', x === z ? 'true' : 'false');
                    });
                };
                var oeffne = function (g) {
                    gruppen.forEach(function (x) {
                        var k = x.querySelector('button.pt-nav-kopf'), auf = x === g && !!k;
                        x.classList.toggle('pt-offen', auf);
                        if (k) { k.setAttribute('aria-expanded', auf ? 'true' : 'false'); }
                    });
                    if (!g) { oeffneZweig(null); }
                    setTimeout(zeige, ruhig ? 0 : 320);   // nach dem Aufklappen, vorher stimmen die Höhen nicht
                };
                var markiere = function (link) {
                    kasten.querySelectorAll('[data-pt-navlink]').forEach(function (l) {
                        l.classList.toggle('pt-active', l === link);
                        if (l === link) { l.setAttribute('aria-current', 'true'); } else { l.removeAttribute('aria-current'); }
                    });
                    var g = link.closest('[data-pt-gruppe]');
                    gruppen.forEach(function (x) { x.classList.toggle('pt-aktiv', x === g); });
                    zeige();
                };
                // Sprung läuft, bis die Seite 150 ms still steht (lange Sprünge dauern unterschiedlich lang).
                var warte = function () { clearTimeout(uhr); uhr = setTimeout(function () { springt = false; }, 150); };
                window.addEventListener('scroll', function () { if (springt) { warte(); } }, { passive: true });
                ['wheel', 'touchmove'].forEach(function (n) {
                    window.addEventListener(n, function (e) { if (!kasten.contains(e.target)) { springt = false; } }, { passive: true });
                });
                markiere(gruppen[0].querySelector('.pt-nav-kopf'));

                return {
                    gelesen: function (link) {
                        if (springt || window.scrollY < 4) { return; }
                        var g = link.closest('[data-pt-gruppe]');
                        markiere(link);
                        oeffneZweig(link.closest('[data-pt-zweig]'));
                        if (!g.classList.contains('pt-offen')) { oeffne(g); }
                    },
                    // true = nur zugeklappt, nicht springen
                    klick: function (link) {
                        var g = link.closest('[data-pt-gruppe]'), z = link.closest('[data-pt-zweig]'), ast = link.classList.contains('pt-nav-ast'), kopf = link.tagName === 'BUTTON' && !ast;
                        if (ast && z.classList.contains('pt-offen')) { oeffneZweig(null); return true; }
                        if (kopf && g.classList.contains('pt-offen')) { oeffne(null); return true; }
                        springt = true;
                        clearTimeout(uhr);
                        uhr = setTimeout(function () { springt = false; }, 600);   // falls gar nicht gescrollt wird
                        markiere(link);
                        oeffneZweig(z);
                        if (kopf || !g.classList.contains('pt-offen')) { oeffne(g); }
                        return false;
                    }
                };
            })();

            // Smooth-Scroll + Drawer/TOC schließen bei Klick
            document.querySelectorAll('[data-pt-navlink]').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    var bleibtOffen = baum && a.tagName === 'BUTTON';   // Hauptkapitel mit Unterkapiteln: Menü bleibt offen
                    if (bleibtOffen) { e.stopPropagation(); }
                    if (baum && baum.klick(a)) { return; }
                    var t = document.getElementById(a.getAttribute('data-pt-navlink'));
                    if (t) { e.preventDefault(); t.scrollIntoView({ behavior: ruhig ? 'auto' : 'smooth', block: 'start' }); }
                    if (bleibtOffen) { return; }
                    leiste(false);
                    if (toc) { toc.classList.remove('pt-open'); }
                });
            });

            // Scroll-Spy: aktives Kapitel markieren
            var secs = Array.prototype.slice.call(document.querySelectorAll('[data-pt-section]'));
            if (baum) { secs = secs.concat(Array.prototype.slice.call(document.querySelectorAll('.pt-block[id^="pt-fund-"]'))); }   // Konzepte im Kapitelbaum
            var links = {};
            document.querySelectorAll('[data-pt-navlink]').forEach(function (a) { links[a.getAttribute('data-pt-navlink')] = a; });
            if (secs.length && Object.keys(links).length && 'IntersectionObserver' in window) {
                var spy = new IntersectionObserver(function (entries) {
                    entries.forEach(function (en) {
                        if (!en.isIntersecting) { return; }
                        var id = en.target.id, link = links[id];
                        if (!link) { return; }
                        if (baum) { baum.gelesen(link); return; }
                        Object.keys(links).forEach(function (k) { links[k].classList.remove('pt-active'); });
                        link.classList.add('pt-active');
                    });
                }, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });
                secs.forEach(function (s) { spy.observe(s); });
            }

            // Rondell / Karussell: Prev/Next scrollt um ~eine Bildbreite
            document.querySelectorAll('[data-pt-rondell]').forEach(function (r) {
                var track = r.querySelector('.pt-rondell-track');
                if (!track) { return; }
                var step = function () { var img = track.querySelector('.pt-rondell-img'); return img ? img.getBoundingClientRect().width + 14 : track.clientWidth * 0.8; };
                var prev = r.querySelector('[data-pt-rondell-prev]');
                var next = r.querySelector('[data-pt-rondell-next]');
                if (prev) { prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); }); }
                if (next) { next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); }); }
            });

            // Film-Loop im Titel: läuft nur, wenn der Gast Bewegung nicht abgeschaltet hat und nicht Daten spart, sonst steht das
            // Titelbild. Bewusst ohne Abspielknopf (Dominique 24.12.2026).
            document.querySelectorAll('[data-pt-film]').forEach(function (film) {
                var weg = function () { film.remove(); };   // Titelbild darunter bleibt
                if (film.error || (ruhig && film.poster) || (navigator.connection && navigator.connection.saveData && film.poster)) { weg(); return; }
                film.addEventListener('error', weg);
                film.muted = true;   // manche Browser prüfen die Eigenschaft, nicht das Attribut
                if (ruhig) { return; }
                var p = film.play();
                if (p) { p.catch(function () {}); }
            });

            @include('foodalchemist::presentation._leiste_script')

            @include('foodalchemist::presentation._baukasten_script')

            // Finder: filtert die Konzepte dieser Seite nach Bereich, Budget und Tags und rechnet den Preis für die Gästezahl.
            document.querySelectorAll('[data-pt-finder]').forEach(function (f) {
                var alle = JSON.parse(f.getAttribute('data-pt-finder')).filter(function (e) { return document.getElementById(e.ziel); });
                if (!alle.length) { return; }
                var feld = function (n) { return f.querySelector('[data-pt-finder-' + n + ']'); };
                var gaeste = feld('gaeste'), bereich = feld('bereich'), von = feld('von'), bis = feld('bis'), stand = feld('stand'), liste = feld('liste');
                var tags = [];   // { g: Gruppe, wert, k: Knopf, an }
                var kasten = feld('tags');
                JSON.parse(kasten.getAttribute('data-pt-finder-tags')).forEach(function (gr) {
                    var zeile = document.createElement('div'), titel = document.createElement('span'), reihe = document.createElement('div');
                    zeile.className = 'pt-finder-tags';
                    zeile.setAttribute('role', 'group');
                    zeile.setAttribute('aria-label', gr.titel);
                    titel.textContent = gr.titel;
                    gr.tags.forEach(function (wert) {
                        var t = { g: gr.key, wert: wert, an: false, k: document.createElement('button') };
                        t.k.type = 'button';
                        t.k.className = 'pt-finder-tag';
                        t.k.textContent = wert;
                        t.k.addEventListener('click', function () { t.an = !t.an; offen = false; zeige(); });
                        reihe.appendChild(t.k);
                        tags.push(t);
                    });
                    zeile.append(titel, reihe);
                    kasten.appendChild(zeile);
                });
                var knopf = function (text) { var k = document.createElement('button'); k.type = 'button'; k.className = 'pt-finder-mehr'; k.textContent = text; return k; };
                var mehr = knopf(''), leeren = knopf('Auswahl zurücksetzen');
                liste.after(mehr, leeren);
                var offen = false;
                var kalk = f.hasAttribute('data-pt-finder-kalk') ? kalkulation(f, liste, JSON.parse(f.getAttribute('data-pt-finder-kalk')), function (a) { a.addEventListener('click', springe); }) : null;
                var euro = function (n) { return n.toLocaleString('de-DE', { style: 'currency', currency: 'EUR' }); };
                var teil = function (ziel, art, text) { var e = document.createElement(art); e.textContent = text; ziel.appendChild(e); };
                var springe = function (e) {
                    var t = document.getElementById(this.getAttribute('href').slice(1));
                    zeigeAnsicht('foodbook');
                    document.querySelectorAll('.pt-gefunden').forEach(function (x) { x.classList.remove('pt-gefunden'); });
                    t.classList.add('pt-gefunden');
                    var kapitel = t.closest('.pt-reveal');
                    if (kapitel) { kapitel.classList.add('pt-in'); }
                    if (location.protocol === 'about:') { e.preventDefault(); t.scrollIntoView(); }   // Vorschau im Editor (srcdoc)
                };
                // Innerhalb einer Tag-Gruppe reicht ein Treffer, über die Gruppen hinweg müssen alle passen.
                var passt = function (e, ohne) {
                    var wahl = {};
                    tags.forEach(function (t) { if (t.an && t.g !== ohne) { (wahl[t.g] = wahl[t.g] || []).push(t.wert); } });
                    return (!von.value || e.pp >= +von.value) && (!bis.value || e.pp <= +bis.value) && (!bereich || !bereich.value || e.bereich === bereich.value)
                        && Object.keys(wahl).every(function (g) { return wahl[g].some(function (w) { return (e.tags[g] || []).indexOf(w) >= 0; }); });
                };
                var zeige = function () {
                    var g = Math.max(1, Math.min(9999, parseInt(gaeste.value, 10) || 1));
                    var treffer = alle.filter(function (e) { return passt(e); });
                    if (bis.value) { treffer.sort(function (x, y) { return y.pp - x.pp; }); }   // mit Obergrenze: was das Budget am besten nutzt, zuerst
                    else if (von.value) { treffer.sort(function (x, y) { return x.pp - y.pp; }); }
                    tags.forEach(function (t) {   // Tags ohne Treffer in der jetzigen Auswahl sperren
                        t.k.setAttribute('aria-pressed', t.an ? 'true' : 'false');
                        t.k.disabled = !t.an && !alle.some(function (e) { return (e.tags[t.g] || []).indexOf(t.wert) >= 0 && passt(e, t.g); });
                    });
                    leeren.hidden = !von.value && !bis.value && !(bereich && bereich.value) && !tags.some(function (t) { return t.an; });
                    stand.textContent = !treffer.length ? 'Nichts gefunden. Nehmen Sie einen Filter weg oder erweitern Sie das Budget.'
                        : treffer.length + (treffer.length === 1 ? ' Angebot' : ' Angebote') + ' für ' + g + (g === 1 ? ' Gast' : ' Gäste');
                    liste.textContent = '';
                    (offen ? treffer : treffer.slice(0, 9)).forEach(function (e) {
                        var a = document.createElement(kalk ? 'button' : 'a');
                        a.className = 'pt-finder-treffer';
                        if (kalk) { a.type = 'button'; a.setAttribute('data-ziel', e.ziel); } else { a.href = '#' + e.ziel; }
                        teil(a, 'b', e.name);
                        teil(a, 'strong', euro(e.pp));
                        teil(a, 'small', e.bereich);
                        teil(a, 'small', euro(Math.round(e.pp * 100) * g / 100) + (e.vorlaeufig ? ' gesamt, vorläufig' : ' gesamt'));
                        a.addEventListener('click', kalk ? function () { kalk.waehle(e); } : springe);
                        liste.appendChild(a);
                    });
                    if (kalk) { kalk.gaeste(g); }
                    mehr.hidden = offen || treffer.length <= 9;
                    mehr.textContent = 'Alle ' + treffer.length + ' anzeigen';
                };
                [gaeste, bereich, von, bis].forEach(function (x) {
                    if (!x) { return; }
                    x.addEventListener('input', function () {
                        if (von.value && bis.value && +von.value >= +bis.value) { (x === von ? bis : von).value = ''; }
                        offen = false;
                        zeige();
                    });
                });
                leeren.addEventListener('click', function () {
                    [bereich, von, bis].forEach(function (x) { if (x) { x.value = ''; } });
                    tags.forEach(function (t) { t.an = false; });
                    offen = false;
                    zeige();
                    gaeste.focus();
                });
                mehr.addEventListener('click', function () { offen = true; zeige(); });
                f.hidden = false;
                zeige();
            });

            // Lightbox
            var lb = document.querySelector('[data-pt-lightbox]');
            if (lb) {
                var lbImg = lb.querySelector('img');
                document.querySelectorAll('.pt-zoomable').forEach(function (img) {
                    img.addEventListener('click', function () { lbImg.src = img.currentSrc || img.src; lb.classList.add('pt-open'); });
                });
                lb.addEventListener('click', function () { lb.classList.remove('pt-open'); lbImg.src = ''; });
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { lb.classList.remove('pt-open'); } });
            }
        })();
    </script>
</body>
</html>
