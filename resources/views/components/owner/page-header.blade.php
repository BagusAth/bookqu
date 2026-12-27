{{--
    Page header (BQ-129, owner-portal.md §9): title, one-line purpose, one primary action. On a phone it is the
    aubergine band under the top bar; `lift` lets the first card or the chips below overlap the band.
    `back` is the address of the page above this one, `backLabel` its name.
    `judul`, `subjudul` and the `aksi` slot are the former names, kept for pages not yet migrated.
--}}
@props([
    'title' => null,
    'purpose' => null,
    'judul' => '',
    'subjudul' => '',
    'aksi' => null,
    'icon' => null,
    'back' => null,
    'backLabel' => null,
    'lift' => false,
])

@php
    $heading = $title ?? $judul;
    $subheading = $purpose ?? $subjudul;
    $primaryAction = $action ?? $aksi;
@endphp

<div {{ $attributes->class(['bq-page-header', 'bq-page-header-lift' => $lift]) }}>
    @if ($back)
        <a href="{{ $back }}" class="bq-page-back"><x-owner.icon name="chevron-left" class="size-4.5 max-md:size-5" /><span class="max-md:sr-only">Kembali{{ $backLabel ? ' ke '.$backLabel : '' }}</span></a>
    @endif
    <div class="min-w-0 flex-1">
        <h1 class="text-bq-title-phone tracking-tight text-balance md:text-bq-title" {{ $heading instanceof \Illuminate\View\ComponentSlot ? $heading->attributes : '' }}>{{ $heading }}</h1>
        @if ($subheading)
            <p class="bq-page-purpose">{{ $subheading }}</p>
        @endif
    </div>
    @if ($primaryAction)
        <div class="flex shrink-0 flex-wrap items-center gap-2 max-sm:w-full">
            {{ $primaryAction }}
        </div>
    @endif
</div>
