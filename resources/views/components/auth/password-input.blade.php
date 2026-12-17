@props([
    'name',
    'id' => null,
    'icon' => 'lock',
    'placeholder' => null,
    'autocomplete' => 'current-password',
    'invalid' => false,
    'describedBy' => null,
])

@php
    /*
     | PHASE 2 — password control with the design's reveal affordance.
     |
     | Every password field in the ten auth frames is a `Control Row` with
     | gap 8 holding an `Input` plus an `Icon Button` (44x44, icon `eye`):
     | e.g. `B5era` "Login Password Control Row" -> `ABufI` Input + `Ii8mx`
     | Icon Button.
     |
     | Input spec (`bM74R`): height 44, radius 10 (r-btn), padding 0/12,
     | gap 8, border-strong stroke, 14px/500 value, 16px leading icon.
     | Error state (`Input / error`) swaps the stroke to danger-border.
     |
     | The toggle degrades to a non-functional-free experience: with JS
     | disabled the button is still present but marked aria-hidden and taken
     | out of the tab order by `auth.js` never binding it — the field remains
     | a normal password input, which is the safe default.
     */
    $id = $id ?? $name;
    $border = $invalid
        ? 'border-danger-border focus-within:border-danger focus-within:ring-danger'
        : 'border-border-strong focus-within:border-primary focus-within:ring-primary';

    $wrapper = 'flex h-11 min-w-0 flex-1 items-center gap-2 rounded-btn border bg-surface px-3 transition-colors '
        .'focus-within:ring-2 hover:border-primary '
        .'has-[:disabled]:bg-surface-2 '.$border;
@endphp

<div class="flex w-full items-center gap-2">
    <div class="{{ $wrapper }}">
        @if ($icon)
            <x-icon :name="$icon" :size="16" class="shrink-0 text-muted" />
        @endif

        <input
            type="password"
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($invalid) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class('h-full w-full min-w-0 border-0 bg-transparent p-0 text-14 font-medium text-ink placeholder:text-subtle focus:outline-none disabled:text-subtle') }}
        />
    </div>

    <x-icon-button
        icon="eye"
        type="button"
        :label="'Tampilkan '.$name"
        data-password-toggle
        :data-icon-size="18"
        aria-controls="{{ $id }}"
        aria-pressed="false"
        data-label-show="Tampilkan {{ $name }}"
        data-label-hide="Sembunyikan {{ $name }}"
    />
</div>
