@props([
    'minWidth' => '720px',
])

{{--
 | Table — component `Table Header` + `Table Row` container.
 | The design draws the table frame bare — no radius, no stroke, no fill —
 | and lets the surrounding card own all three (e.g. `Latest Card` r=12,
 | border, surface, clip). This wrapper therefore adds no radius, so the
 | table follows the card's corners instead of drawing its own.
 | Horizontal scroll is still contained so a wide table never overflows
 | the page on small screens.
--}}
<div {{ $attributes->class(['w-full overflow-x-auto']) }}>
    <div class="flex min-w-full flex-col" style="min-width: {{ $minWidth }}">
        {{ $slot }}
    </div>
</div>
