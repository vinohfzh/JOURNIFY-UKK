@props([
    'label',
    'for',
    'required' => false,
    'helper' => null,
    'error' => null,
])

@php
    /*
     | PHASE 2 — authentication form field wrapper.
     |
     | Deliberately distinct from the generic `Form Field` component. That
     | component (Design System frame `buDl8`) specifies a 12px/700 label,
     | whereas every auth frame builds its own label row at 13px/800 with the
     | required marker 4px away:
     |
     |   "Login Identifier Label"  fill=$ink  fontSize=13 fontWeight=800
     |   "Login Identifier Required" fill=$danger fontSize=13 fontWeight=800
     |   column gap 7, label row gap 4
     |
     | Helper copy appears only in the activation frames ("Activation Password
     | Help", 11px/500 muted) and turns danger when the field is invalid.
     */
@endphp

<div {{ $attributes->class(['flex w-full flex-col gap-[7px]']) }}>
    <div class="flex items-center gap-1">
        <label for="{{ $for }}" class="text-13 font-extrabold text-ink">{{ $label }}</label>
        @if ($required)
            <span class="text-13 font-extrabold text-danger" aria-hidden="true">*</span>
        @endif
    </div>

    {{ $slot }}

    @if ($error)
        {{-- Field-level error reuses the frame's inline error treatment: the
             string is announced because the control references it via
             aria-describedby in the consuming view. --}}
        <p id="{{ $for }}-error" class="text-12 font-bold text-danger">{{ $error }}</p>
    @elseif ($helper)
        <p class="text-11 font-medium text-muted">{{ $helper }}</p>
    @endif
</div>
