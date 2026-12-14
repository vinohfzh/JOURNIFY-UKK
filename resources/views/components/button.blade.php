@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'iconTrailing' => null,
    'href' => null,
    'type' => 'button',
    'loading' => false,
])

@php
    /*
     | Button / {primary,secondary,outline,danger} — component `Button` on the
     | Design System page. Height 44 (control-h), radius 10 (r-btn), padding
     | 0/20, gap 8, label 14px weight 700.
     */
    $variants = [
        'primary' => 'bg-primary text-white hover:bg-primary-ink',
        'secondary' => 'bg-surface text-ink border border-border hover:bg-surface-2',
        'outline' => 'bg-surface text-primary border border-primary hover:bg-info-bg',
        'danger' => 'bg-danger text-white hover:bg-rev-fg',
    ];

    $disabledClasses = 'disabled:bg-surface-2 disabled:text-subtle disabled:border disabled:border-border disabled:hover:bg-surface-2';

    $sizes = [
        'md' => 'h-11 px-5 text-14',
        'sm' => 'h-9 px-4 text-13',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 rounded-btn font-bold whitespace-nowrap '
        .'transition-colors cursor-pointer disabled:cursor-not-allowed '
        .($variants[$variant] ?? $variants['primary']).' '
        .($sizes[$size] ?? $sizes['md']).' '
        .$disabledClasses;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)
            <x-icon :name="$icon" :size="$size === 'sm' ? 16 : 18" />
        @endif
        {{ $slot }}
        @if ($iconTrailing)
            <x-icon :name="$iconTrailing" :size="$size === 'sm' ? 16 : 18" />
        @endif
    </a>
@else
    <button type="{{ $type }}" @disabled($loading) {{ $attributes->class($classes) }}>
        @if ($loading)
            <svg class="animate-spin" width="{{ $size === 'sm' ? 16 : 18 }}" height="{{ $size === 'sm' ? 16 : 18 }}"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                 aria-hidden="true">
                <path d="M21 12a9 9 0 1 1-6.219-8.56" />
            </svg>
        @elseif ($icon)
            <x-icon :name="$icon" :size="$size === 'sm' ? 16 : 18" />
        @endif
        {{ $slot }}
        @if ($iconTrailing && ! $loading)
            <x-icon :name="$iconTrailing" :size="$size === 'sm' ? 16 : 18" />
        @endif
    </button>
@endif
