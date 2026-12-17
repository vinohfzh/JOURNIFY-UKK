@props([
    'name' => null,
    'id' => null,
    'value' => '1',
    'checked' => false,
    'label' => null,
    'disabled' => false,
])

@php
    /*
     | Checkbox / {default,checked,disabled,focus} — component `Checkbox`
     | on the Design System page.
     |
     | Spec: row gap 10; box 20x20, radius 6 (r-sm+2 in the source is 6),
     | unchecked surface fill with border-strong stroke; checked primary fill
     | with a 14px white check. Label 13px weight 500 ink-2.
     |
     | Uses a real <input type="checkbox"> with `peer` so keyboard focus,
     | Space toggling, and form submission keep working natively; the visible
     | box is the sibling the peer drives.
     */
    $id = $id ?? $name ?? 'checkbox-'.uniqid();
@endphp

<div {{ $attributes->class(['flex items-center gap-2.5']) }}>
    <span class="relative flex h-5 w-5 shrink-0 items-center justify-center">
        <input
            type="checkbox"
            id="{{ $id }}"
            @if ($name) name="{{ $name }}" @endif
            value="{{ $value }}"
            @checked($checked)
            @disabled($disabled)
            {{-- The native control is visually replaced but stays focusable and
                 exposed, so no ARIA checkbox role is invented. --}}
            class="peer h-5 w-5 cursor-pointer appearance-none rounded-[6px] border border-border-strong bg-surface transition-colors
                   checked:border-primary checked:bg-primary
                   focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring
                   disabled:cursor-not-allowed disabled:border-border disabled:bg-surface-2"
        />
        <x-icon
            name="check"
            :size="14"
            class="pointer-events-none absolute text-white opacity-0 peer-checked:opacity-100"
        />
    </span>

    @if ($label)
        <label for="{{ $id }}" @class([
            'cursor-pointer text-13 font-medium text-ink-2 select-none',
            'cursor-not-allowed text-subtle' => $disabled,
        ])>
            {{ $label }}
        </label>
    @endif
</div>
