@props([
    'name' => null,
    'icon' => null,
    'invalid' => false,
])

@php
    /*
     | Select / {default,error,disabled,focus,hover} — component `Select`.
     | Same control metrics as Input; trailing chevron-down 16.
     */
    $border = $invalid
        ? 'border-rev-fg focus-within:ring-rev-fg'
        : 'border-border-strong focus-within:border-primary focus-within:ring-primary';

    $wrapper = 'relative flex h-11 items-center gap-2 rounded-btn border bg-surface px-3 transition-colors '
        .'focus-within:ring-2 hover:border-primary '
        .'has-[:disabled]:bg-surface-2 '.$border;
@endphp

<div class="{{ $wrapper }}">
    @if ($icon)
        <x-icon :name="$icon" :size="16" class="shrink-0 text-muted" />
    @endif

    <select
        @if ($name) name="{{ $name }}" @endif
        @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->class('h-full w-full min-w-0 cursor-pointer appearance-none border-0 bg-transparent p-0 pr-5 text-14 font-medium text-ink focus:outline-none disabled:cursor-not-allowed disabled:text-subtle') }}
    >
        {{ $slot }}
    </select>

    <x-icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 shrink-0 text-muted" />
</div>
