@props([
    'icon' => 'circle-alert',
])

@php
    /*
     | Inline error block used by the auth frames.
     |
     | Source frames: `iEUkl` "Forgot Error Retry" and `aroA8` "Password
     | Mismatch Example". Both are a plain frame — not the `Alert` component —
     | with fill #FFF5F5, radius 12 (r-md), padding 11/12, gap 8/9, an 18px
     | danger icon and 12px weight-700 danger text.
     |
     | #FFF5F5 is a literal in the .pen source and is not one of the 60 named
     | variables, so it is reproduced literally here rather than invented as a
     | token.
     */
@endphp

<div {{ $attributes->class(['flex items-start gap-2.5 rounded-md bg-[#FFF5F5] p-3']) }} role="alert">
    <x-icon :name="$icon" :size="18" class="mt-px shrink-0 text-danger" />
    <p class="text-12 font-bold text-danger">{{ $slot }}</p>
</div>
