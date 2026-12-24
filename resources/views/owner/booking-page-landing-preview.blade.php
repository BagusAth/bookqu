@extends('customer.layouts.booking-shell')

@section('title', 'Pratinjau halaman depan')
@section('immersive', true)

{{--
    Owner preview of the halaman depan (BQ-154): the same hero and storefront partial as the public page
    (customer/booking/service-selection), under a notice that customers do not see it until it is published.
    The frame beside the form (resources/js/owner/booking-page.js) shows this page without the notice.
--}}

@section('content')
    <div data-preview-note class="bg-sf-text text-sm text-sf-surface" role="status">
        <div class="mx-auto flex max-w-[1240px] flex-wrap items-center justify-between gap-x-4 px-4 py-2 md:px-8 lg:px-14">
            <span><strong>Pratinjau.</strong> Pelanggan baru melihatnya setelah Anda menerbitkan.</span>
            <a href="{{ route('owner.booking-page', ['section' => 'landing']) }}" class="inline-flex min-h-11 items-center font-semibold underline">Kembali ke pengaturan</a>
        </div>
    </div>

    <x-customer.hero :pattern="$branding['pattern']" :name="$tenant->namabisnis" :description="$tenant->deskripsi" :logo="$businessLogo ?? null" :initials="$businessInitials ?? null"
        :banner="$businessBanner ?? null" :address="$tenant->alamat" :maps-url="$tenant->map_url"
        :wa-url="$merchantWaUrl ?? null" :home-url="$storefrontUrl ?? null" :overlap="(bool) $landing" />

    <div @class(['relative mx-auto max-w-[1240px] px-4 pb-2 md:px-8 lg:px-14', '-mt-7' => $landing, 'pt-6' => ! $landing])>
        @if ($landing)
            @include('customer.booking.partials.landing', ['landing' => $landing])
        @else
            <p class="text-sm text-sf-muted">Simpan halaman depan terlebih dahulu untuk melihat pratinjaunya.</p>
        @endif
    </div>
@endsection
