@extends('owner.layouts.app')

@section('title', 'Ulasan')

{{--
    Ulasan (owner-portal.md §8.11), Variation 4: what still needs an answer first, the average as a band above,
    each review as a quote with the reply written under it. Data comes from App\Actions\Review\GetReviewsPage.
--}}
@php
    $average = number_format($summary['average'], 1, ',', '.');
    $purpose = match (true) {
        $summary['total'] === 0 => 'Dari pelanggan yang sudah selesai sesinya.',
        $activeTab === 'semua' => ($tabCounts['semua'] - $tabCounts['belum']).' dari '.$tabCounts['semua'].' sudah Anda balas.',
        $activeTab === 'disembunyikan' => 'Tidak tampil di halaman depan, tetapi tetap dihitung di rata-rata Anda.',
        default => $tabCounts['belum'] > 0 ? $tabCounts['belum'].' belum dibalas.' : 'Semua sudah Anda balas.',
    };
    $filtered = $search !== '' || $stars > 0 || $serviceId > 0;
@endphp

@section('content')
<div class="bq-page" x-data>
    <x-owner.page-header lift title="Ulasan" :purpose="$purpose" />
    <x-owner.tabs :tabs="\App\Actions\Review\GetReviewsPage::TABS" :counts="$tabCounts" :attention-tabs="['belum']" :active="$activeTab" :base-url="route('owner.reviews')" label="Daftar ulasan" />

    @if ($summary['total'] === 0)
        <x-owner.first-time title="Ulasan datang setelah sesi selesai" scene="ulasan"
            description="Pelanggan memberi ulasan lewat link akses booking mereka. Karena itu, jangan lupa menandai sesi yang sudah lewat sebagai selesai."
            :hints="[['star', 'Nilai rata-rata', 'Keseluruhan dan per layanan'], ['edit', 'Balasan Anda', 'Tampil di halaman pesanan pelanggan'], ['services', 'Layanan yang perlu dibenahi', 'Yang nilainya paling rendah']]">
            <x-slot:action><x-ui.button variant="primary" :href="route('owner.bookings', ['tab' => 'action'])">Lihat sesi yang belum ditutup</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        @include('owner.reviews.partials.summary')

        <form method="GET" action="{{ route('owner.reviews') }}" role="search" @class(['bq-filter-plain grid gap-2 [&_.bq-search]:w-full [&_.bq-search]:max-w-none sm:grid-cols-[minmax(0,1fr)_auto_auto]', 'hidden' => ! $filtered && ($tabCounts[$activeTab] === 0 || ($activeTab === 'belum' && $tabCounts['belum'] < 6))])>
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <x-ui.search wide id="review-search" name="search" :value="$search" label="Cari nama atau isi ulasan" />
            <div class="grid grid-cols-2 gap-2 sm:contents">
                <x-ui.select name="bintang" aria-label="Bintang" x-on:change="$el.form.requestSubmit()" class="sm:w-44">
                    <option value="">Semua bintang</option>
                    @foreach ([5, 4, 3, 2, 1] as $count)<option value="{{ $count }}" @selected($stars === $count)>{{ $count }} bintang</option>@endforeach
                </x-ui.select>
                <x-ui.select name="layanan" aria-label="Layanan" x-on:change="$el.form.requestSubmit()" class="sm:w-48">
                    <option value="">Semua layanan</option>
                    @foreach ($serviceOptions as $id => $name)<option value="{{ $id }}" @selected($serviceId === $id)>{{ $name }}</option>@endforeach
                </x-ui.select>
            </div>
            <button type="submit" class="sr-only" tabindex="-1">Cari</button>
        </form>

        @if ($reviews->total() === 0)
            <section class="bq-rows">
                @if ($filtered)
                    <x-ui.empty icon="search" title="Tidak ada ulasan yang cocok" description="Ubah kata kunci atau saringannya."><x-slot:action><x-ui.button :href="route('owner.reviews', ['tab' => $activeTab])">Hapus saringan</x-ui.button></x-slot:action></x-ui.empty>
                @elseif ($activeTab === 'belum')
                    <x-ui.empty icon="check" title="Semua ulasan sudah dibalas" description="Ulasan baru yang belum dibalas muncul di sini." />
                @else
                    <x-ui.empty icon="star" title="Tidak ada ulasan yang disembunyikan" description="Ulasan yang Anda sembunyikan tidak tampil di halaman depan dan muncul di sini." />
                @endif
            </section>
        @else
            <ul class="grid grid-cols-[minmax(0,1fr)] gap-4 has-data-writing:items-start @3xl/page:grid-cols-2" aria-label="Ulasan">
                @foreach ($reviews as $review)
                    @include('owner.reviews.partials.review')
                @endforeach
            </ul>
            @if ($reviews->hasPages())<x-ui.pager :paginator="$reviews" noun="ulasan" class="border-0 px-0" />@endif
        @endif
    @endif
</div>
@endsection
