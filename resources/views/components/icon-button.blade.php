@props([
    'icon' => null,
    'label' => null,
    'variant' => 'default',
    'size' => 44,
    'type' => 'button',
])

@php
    /*
     | Icon Button / {default,active,danger,focus,hover} — component
     | `Icon Button` on the Design System page.
     |
     | Spec: 44x44 control (the auth frames give the password visibility
     | button width 44 height 44), radius 10 (r-btn), 18px icon.
     |   default  surface fill, border stroke, muted icon
     |   active   primary fill, white icon
     |   danger   surface fill, danger-border stroke, danger icon
     |
     | `label` is required in practice: an icon-only control must have an
     | accessible name. When omitted the icon name is used as a fallback so
     | the control is never announced as an unlabelled button.
     */
    $variants = [
        'default' => 'bg-surface border border-border text-muted hover:bg-surface-2 hover:text-ink',
        'active' => 'bg-primary border border-primary text-white hover:bg-primary-ink',
        'danger' => 'bg-surface border border-danger-border text-danger hover:bg-rev-bg',
    ];

    $classes = 'inline-flex shrink-0 items-center justify-center rounded-btn transition-colors cursor-pointer '
        .'disabled:cursor-not-allowed disabled:border disabled:border-border disabled:bg-surface-2 disabled:text-subtle '
        .($variants[$variant] ?? $variants['default']);

    $accessibleName = $label ?? $icon ?? 'Aksi';
@endphp

<button
    type="{{ $type }}"
    aria-label="{{ $accessibleName }}"
    title="{{ $accessibleName }}"
    {{ $attributes->class($classes) }}
    style="width: {{ $size }}px; height: {{ $size }}px;"
>
    @if ($icon)
        <x-icon :name="$icon" :size="18" />
    @endif

    {{ $slot }}
</button>
