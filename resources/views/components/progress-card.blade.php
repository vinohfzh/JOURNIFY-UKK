@props([
    'title' => 'Jurnal tuntas',
    'value' => '0%',
    'percent' => 0,
    'caption' => null,
    'breakdown' => [],
])

{{--
 | Progress Card — the "Jurnal tuntas" panel on Guru Dashboard (frame
 | `xKoMc`) and the equivalent summary panels. Title 16/700, value 32/800,
 | track draf-bg with a primary fill, caption 12/500 muted, then a
 | breakdown list of label/value pairs at 13/500 muted and 13/700 ink.
--}}
<div {{ $attributes->class(['flex w-full flex-col gap-3 rounded-lg border border-border bg-surface p-5']) }}>
    <p class="text-16 font-bold text-ink">{{ $title }}</p>
    <p class="text-32 font-extrabold text-ink">{{ $value }}</p>

    <div class="h-2 w-full overflow-hidden rounded-pill bg-draf-bg" role="progressbar"
         aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $title }}">
        <div class="h-full rounded-pill bg-primary" style="width: {{ max(0, min(100, $percent)) }}%"></div>
    </div>

    @if ($caption)
        <p class="text-12 font-medium text-muted">{{ $caption }}</p>
    @endif

    @if (! empty($breakdown))
        <div class="flex w-full flex-col gap-2">
            @foreach ($breakdown as $row)
                <div class="flex w-full items-center gap-3">
                    <span class="min-w-0 flex-1 text-13 font-medium text-muted">{{ $row['label'] }}</span>
                    <span class="shrink-0 text-13 font-bold text-ink">{{ $row['value'] }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
