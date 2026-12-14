@props([
    'label' => null,
    'for' => null,
    'helper' => null,
    'required' => false,
    'invalid' => false,
])

@php
    /*
     | Form Field / {required} / {default,error} — component `Form Field`.
     | Stack gap 6; label 12px weight 700 ink; required marker danger;
     | helper 12px weight 700 muted, or danger when invalid.
     */
@endphp

<div {{ $attributes->class(['flex w-full flex-col gap-1.5']) }}>
    @if ($label)
        <div class="flex items-center gap-1">
            <label @if ($for) for="{{ $for }}" @endif class="text-12 font-bold text-ink">{{ $label }}</label>
            @if ($required)
                <span class="text-12 font-bold text-danger" aria-hidden="true">*</span>
            @endif
        </div>
    @endif

    {{ $slot }}

    @if ($helper)
        <p @class(['text-12 font-bold', 'text-danger' => $invalid, 'text-muted' => ! $invalid])>{{ $helper }}</p>
    @endif
</div>
