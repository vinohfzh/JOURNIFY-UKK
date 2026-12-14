@props([
    'name' => null,
    'placeholder' => null,
    'rows' => 4,
    'invalid' => false,
])

@php
    /*
     | Textarea / {default,error,disabled,focus,hover} — component `Textarea`.
     | Radius 10, padding 12, min height 88, value 14px weight 500.
     */
    $border = $invalid
        ? 'border-rev-fg focus-within:ring-rev-fg'
        : 'border-border-strong focus-within:border-primary focus-within:ring-primary';

    $wrapper = 'flex rounded-btn border bg-surface p-3 transition-colors '
        .'focus-within:ring-2 hover:border-primary '
        .'has-[:disabled]:bg-surface-2 '.$border;
@endphp

<div class="{{ $wrapper }}">
    <textarea
        @if ($name) name="{{ $name }}" @endif
        rows="{{ $rows }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->class('w-full resize-y border-0 bg-transparent p-0 text-14 font-medium text-ink placeholder:text-subtle focus:outline-none disabled:text-subtle') }}
    >{{ $slot }}</textarea>
</div>
