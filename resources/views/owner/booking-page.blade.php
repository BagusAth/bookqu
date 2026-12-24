@extends('owner.layouts.app')

@section('title', 'Halaman Booking')

@push('head')
    @vite('resources/css/owner/booking-page-preview.css')
@endpush

{{--
    Halaman Booking (owner-portal.md §8.9), Variation 4: Bagikan, Tampilan and Galeri for every plan (D-009, D-010); Halaman depan
    and Domain sendiri for Premium. Data comes from App\Actions\Tenant\GetBookingPageData.
--}}
@push('head')
    @if ($activeSection === 'tampilan')
        {{-- Every typeface on offer, so the examples and the preview show the real letters. --}}
        <link href="https://fonts.googleapis.com/css2?{{ implode('&', array_map(fn (string $font): string => 'family='.str_replace(' ', '+', $font).':wght@400;600;700', $branding['fonts'])) }}&display=swap" rel="stylesheet">
    @elseif ($activeSection === 'landing' && $isPro)
        @vite('resources/js/owner/booking-page.js')
    @endif
@endpush

@php
    $purpose = match ($activeSection) {
        'tampilan' => 'Yang Anda ubah langsung terlihat di pratinjau.',
        'galeri' => 'Semua gambar bisnis Anda. Hapus yang sudah tidak dipakai kapan saja.',
        'landing' => 'Pembuka sebelum pelanggan memilih layanan. '.($isPro ? ($landing['published'] ? 'Sudah diterbitkan.' : 'Belum diterbitkan.') : ''),
        'domain' => 'Pelanggan membuka alamat Anda, bukan alamat BookQu.',
        default => 'Bagikan link ini, pelanggan memesan sendiri.',
    };
@endphp

@section('content')
<div class="bq-page" x-data="{ uploading: false }">
    <x-owner.page-header lift title="Halaman Booking" :purpose="trim($purpose)">
        <x-slot:action>
            @if ($activeSection === 'galeri')
                @if ($gallery !== [])<x-ui.button variant="primary" icon="plus" class="md:hidden" x-show="!uploading" x-on:click="$dispatch('open-dialog', { id: 'unggah', trigger: $el })">Unggah gambar</x-ui.button>@endif
            @else
                <x-ui.button :href="$link" target="_blank" rel="noopener" icon="external">Buka halaman</x-ui.button>
            @endif
        </x-slot:action>
    </x-owner.page-header>

    <x-owner.tabs :tabs="\App\Actions\Tenant\GetBookingPageData::SECTIONS" :counts="['galeri' => count($gallery)]" param="section" :active="$activeSection" label="Bagian Halaman Booking" class="min-w-0" />

    @include(match ($activeSection) {
        'tampilan' => 'owner.booking-page.appearance',
        'galeri' => 'owner.booking-page.gallery',
        'landing' => 'owner.booking-page.landing',
        'domain' => 'owner.booking-page.domain',
        default => 'owner.booking-page.share',
    })
</div>
@endsection
