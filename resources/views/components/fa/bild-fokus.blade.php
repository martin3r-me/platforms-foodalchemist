{{-- x-fa::bild-fokus — Bild unbeschnitten zeigen und per Klick den Punkt wählen, der beim Zuschneiden sichtbar bleibt.
     Erwartet in der Livewire-Komponente bildFokusSetzen(ziel, id, x, y) (Trait SetztBildFokus). --}}
@props(['url', 'ziel', 'bildId', 'fokus' => ['x' => 50, 'y' => 50]])
<button type="button" {{ $attributes->merge(['class' => 'relative inline-block shrink-0 cursor-crosshair overflow-hidden rounded-[var(--fa-radius-control)] border border-[var(--fa-line)]']) }}
    x-data="{ x: {{ (int) $fokus['x'] }}, y: {{ (int) $fokus['y'] }} }"
    x-on:click="if ($event.detail > 0) { const r = $el.getBoundingClientRect(); x = Math.max(0, Math.min(100, Math.round(($event.clientX - r.left) / r.width * 100))); y = Math.max(0, Math.min(100, Math.round(($event.clientY - r.top) / r.height * 100))); $wire.bildFokusSetzen('{{ $ziel }}', {{ (int) $bildId }}, x, y) }"
    title="Bildausschnitt: auf die Stelle klicken, die immer sichtbar bleiben soll" aria-label="Bildausschnitt wählen" data-bild-fokus="{{ $ziel }}">
    <img src="{{ $url }}" alt="" class="block h-24 w-auto max-w-[12rem]">
    <span class="pointer-events-none absolute h-4 w-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-[var(--fa-accent)] shadow" :style="`left: ${x}%; top: ${y}%`"></span>
</button>
