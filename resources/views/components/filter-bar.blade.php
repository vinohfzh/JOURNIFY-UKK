@props([])

{{--
 | Filter Bar — the filter/search container used by Verifikasi Jurnal,
 | Arsip Jurnal and Riwayat Jurnal. Surface card with a wrapping row of
 | controls; screens pass inputs, selects and a trailing action.
--}}
<div {{ $attributes->class(['flex w-full flex-wrap items-end gap-3 rounded-lg border border-border bg-surface p-5']) }}>
    {{ $slot }}
</div>
