@props([
    'name' => null,
    'type' => 'text',
    'icon' => null,
    'trailingIcon' => null,
    'value' => null,
    'placeholder' => null,
    'invalid' => false,
])

@php
    /*
     | Input / {default,error,disabled,focus,hover} — component `Input`.
     | Height 44, radius 10, padding 0/12, gap 8, border-strong stroke,
     | value 14px weight 500, icon 16.
     |
     | Attributes (id, autocomplete, wire:model, ...) land on the <input>
     | itself so labels and validation target the real control.
     */
    $border = $invalid
        ? 'border-rev-fg focus-within:ring-rev-fg'
        : 'border-border-strong focus-within:border-primary focus-within:ring-primary';

    $wrapper = 'flex h-11 items-center gap-2 rounded-btn border bg-surface px-3 transition-colors '
        .'focus-within:ring-2 hover:border-primary '
        .'has-[:disabled]:bg-surface-2 '.$border;
@endphp

<div class="{{ $wrapper }}">
    @if ($icon)
        <x-icon :name="$icon" :size="16" class="shrink-0 text-muted" />
    @endif

    <input
        @if ($name) name="{{ $name }}" @endif
        type="{{ $type }}"
        @if ($value !== null) value="{{ $value }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->class('h-full w-full min-w-0 border-0 bg-transparent p-0 text-14 font-medium text-ink placeholder:text-subtle focus:outline-none disabled:text-subtle') }}
    />

    @if ($trailingIcon)
        <x-icon :name="$trailingIcon" :size="16" class="shrink-0 text-muted" />
    @endif
</div>
