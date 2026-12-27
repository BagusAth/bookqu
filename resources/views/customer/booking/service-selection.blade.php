@extends('customer.layouts.booking-shell')

@section('title', 'Reservasi online')
@section('immersive', true)
@section('cover', true)
@if ($pendingCheckout)
    @section('bottom_bar', 'always')
@endif

@php
    // Display data only: counts per category for the chips, favourites from `is_popular`.
    $categoryChips = collect([['key' => 'all', 'label' => 'Semua layanan', 'short' => 'Semua', 'count' => $services->count()]])
        ->concat($categories->map(fn ($category) => [
            'key' => $category->id,
            'label' => $category->name,
            'count' => $services->where('idcategory', $category->id)->count(),
        ]))->all();
    $favorites = $services->filter(fn ($service) => (bool) $service->is_popular)->take(3);
    $durationLabel = fn ($service) => ($service->durasi ?? 60).' '.($service->satuan_durasi ?: 'menit')
        .(($people = \App\Domain\Booking\BookingMode::participantLimit($service->booking_mode, $service->kapasitas)) > 1 ? ', sampai '.$people.' orang' : ($service->max_people ? ', maksimal '.$service->max_people.' orang' : ''));
    $canChoose = $acceptsOnlineBookings && $services->isNotEmpty();
@endphp

@section('head')
    <x-customer.share-meta :title="'Reservasi di '.$tenant->namabisnis" :business="$tenant->namabisnis" :url="$storefrontUrl" :image="$shareImage"
        :description="\Illuminate\Support\Str::limit(trim((string) $tenant->deskripsi) ?: 'Pilih layanan dan jadwal langsung dari HP.', 155)" />
@endsection

@section('content')
    <x-customer.hero :pattern="$branding['pattern']" :name="$tenant->namabisnis" :description="$tenant->deskripsi" :logo="$businessLogo ?? null" :initials="$businessInitials ?? null"
        :banner="$businessBanner ?? null" :address="$tenant->alamat" :maps-url="$tenant->map_url"
        :wa-url="$merchantWaUrl ?? null" :home-url="$storefrontUrl ?? null" :overlap="$canChoose" />

    <div id="booking-services-root" data-tenant-slug="{{ $tenant->slug }}" x-data="bookingServices()" @booking-reset-submitting.window="isSubmitting = false"
        class="mx-auto max-w-[1240px] md:px-8 lg:px-14">
        @if ($errors->any())
            <x-customer.status-note tone="danger" role="alert" class="mx-4 mt-4 md:mx-0">{{ $errors->first() }}</x-customer.status-note>
        @endif

        @if (! $acceptsOnlineBookings)
            <x-customer.empty-state class="mx-4 mt-6 md:mx-0" tone="warning" icon="closed" title="Booking online bulan ini sudah penuh"
                :description="$tenant->namabisnis.' masih bisa menerima pesanan Anda lewat WhatsApp.'">
                @if ($merchantWaUrl ?? null)
                    <x-slot:actions>
                        <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn sf-btn-lg">Chat via WhatsApp</a>
                    </x-slot:actions>
                @endif
            </x-customer.empty-state>
        @elseif ($services->isEmpty())
            <x-customer.empty-state class="mx-4 mt-6 md:mx-0" icon="calendar" title="Belum ada layanan"
                description="Hubungi bisnis untuk menanyakan layanan yang bisa dipesan.">
                @if ($merchantWaUrl ?? null)
                    <x-slot:actions>
                        <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn-secondary">Tanya via WhatsApp</a>
                    </x-slot:actions>
                @endif
            </x-customer.empty-state>
        @else
            <form id="booking-program-form" x-ref="confirmForm" method="POST"
                action="{{ \App\Support\CustomerBookingRoutes::url('customer.booking.select-program', $tenant->slug) }}"
                @submit="guardSubmit($event)">
                @csrf
                <input type="hidden" name="service_id" :value="selectedServiceId">

                <div @class(['relative px-4 md:px-0', '-mt-7' => ! $errors->any(), 'mt-4' => $errors->any()])>
                    <label class="sf-card sf-search flex min-h-14 cursor-text items-center gap-3 px-4 text-sf-muted focus-within:outline-2 focus-within:outline-offset-0 focus-within:outline-sf-primary-text">
                        <x-customer.icon name="search" :size="22" />
                        <span class="sr-only">Cari layanan</span>
                        <input id="service-search" type="search" x-model="searchQuery" @keydown.enter="keepSearchEnterLocal($event)" placeholder="Cari layanan"
                            class="min-h-14 min-w-0 grow border-0 bg-transparent p-0 text-base text-sf-text outline-none">
                        <span class="sf-num whitespace-nowrap text-[13px]" aria-live="polite" x-show="isFiltering()" x-cloak x-text="visibleCount() + ' layanan'"></span>
                    </label>
                </div>

                @if ($categories->isNotEmpty())
                    <div class="sticky top-0 z-20 mt-1.5 bg-sf-page lg:hidden">
                        <x-customer.category-chips model="activeCategory" active="all" label="Kategori" :categories="$categoryChips" />
                    </div>
                @endif

                <div @class(['lg:grid lg:items-start lg:gap-7 lg:pt-7', 'lg:grid-cols-[230px_minmax(0,1fr)]' => $categories->isNotEmpty()])>
                    @if ($categories->isNotEmpty())
                        <x-customer.category-chips class="hidden lg:sticky lg:top-6 lg:block" variant="nav" model="activeCategory" active="all" label="Kategori" :categories="$categoryChips" />
                    @endif

                    <div class="min-w-0">
                        {{-- Phone: favourites as large cards, everything else as rows with the same picture. --}}
                        <div x-show="visibleCount() > 0" class="md:hidden">
                            @if ($favorites->isNotEmpty())
                                <section x-show="!isFiltering()" aria-labelledby="judul-favorit">
                                    <h2 id="judul-favorit" class="px-4 pb-3 pt-3 text-lg font-bold">Favorit</h2>
                                    <div class="sf-scroll-row gap-3 px-4 pb-1.5">
                                        @foreach ($favorites as $service)
                                            <x-customer.service-card @class(['shrink-0', $favorites->count() > 1 ? 'w-[296px]' : 'w-full']) :value="$service->id" :name="$service->namalayanan"
                                                :price="$servicePrices[$service->id]" :duration="$durationLabel($service)" :image="$serviceImages[$service->id]" :favorite="false"
                                                show-open-day :open-day="$nextOpenDays[$service->id] ?? null" x-on:click.prevent="selectServiceById({{ Js::from($service->id) }})" />
                                        @endforeach
                                    </div>
                                </section>
                            @endif
                            <section aria-labelledby="judul-semua" @if ($favorites->count() === $services->count()) x-show="isFiltering()" x-cloak @endif>
                                <h2 id="judul-semua" class="px-4 pb-3 pt-5 text-lg font-bold" x-text="isFiltering() ? 'Hasil' : '{{ $favorites->isEmpty() ? 'Semua layanan' : 'Layanan lain' }}'">{{ $favorites->isEmpty() ? 'Semua layanan' : 'Layanan lain' }}</h2>
                                <div class="grid grid-cols-[minmax(0,1fr)] gap-3 px-4">
                                    @foreach ($services as $service)
                                        <x-customer.service-row x-show="{{ $favorites->contains($service) ? 'isFiltering() && ' : '' }}isCardVisible({{ Js::from($service->category?->id ?? '') }}, {{ Js::from($service->namalayanan) }})"
                                            :value="$service->id" :name="$service->namalayanan" :price="$servicePrices[$service->id]"
                                            :duration="$durationLabel($service)" :image="$serviceImages[$service->id]"
                                            show-open-day :open-day="$nextOpenDays[$service->id] ?? null"
                                            x-on:click.prevent="selectServiceById({{ Js::from($service->id) }})" />
                                    @endforeach
                                </div>
                            </section>
                        </div>

                        {{-- Tablet and desktop: one grid, favourites first. --}}
                        <section x-show="visibleCount() > 0" aria-label="Daftar layanan" class="hidden gap-[18px] pt-3 md:grid md:grid-cols-2 lg:grid-cols-3 lg:pt-0">
                            @foreach ($services as $service)
                                <x-customer.service-card x-show="isCardVisible({{ Js::from($service->category?->id ?? '') }}, {{ Js::from($service->namalayanan) }})"
                                    :value="$service->id" :name="$service->namalayanan" :price="$servicePrices[$service->id]" :duration="$durationLabel($service)"
                                    :description="$service->deskripsi" :image="$serviceImages[$service->id]" :favorite="$favorites->contains($service)"
                                    show-open-day :open-day="$nextOpenDays[$service->id] ?? null" x-on:click.prevent="selectServiceById({{ Js::from($service->id) }})" />
                            @endforeach
                        </section>

                    <div x-show="visibleCount() === 0" x-cloak class="px-4 pt-6 md:px-0">
                        <section role="status" class="sf-card px-6 py-8 text-center">
                            <span class="mx-auto grid size-14 place-items-center rounded-sf-card-small bg-sf-tint text-sf-primary-text">
                                <x-customer.icon name="search-off" :size="26" />
                            </span>
                            <h2 class="mt-3.5 text-lg font-bold">
                                <span x-show="searchQuery.trim() !== ''">Tidak ada layanan “<span x-text="searchQuery.trim()"></span>”</span>
                                <span x-show="searchQuery.trim() === ''">Tidak ada layanan di kategori ini</span>
                            </h2>
                            <p class="mx-auto mt-1.5 max-w-[320px] text-sm leading-[21px] text-sf-muted">Coba kata lain atau lihat semua layanan. Bisnis juga bisa ditanya langsung.</p>
                            <div class="mt-4 flex flex-wrap justify-center gap-2">
                                <button type="button" class="sf-btn" x-on:click="clearFilters()">Lihat semua layanan</button>
                                @if ($merchantWaUrl ?? null)
                                    <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn-secondary">Tanya via WhatsApp</a>
                                @endif
                            </div>
                        </section>
                    </div>
                    </div>
                </div>
            </form>
        @endif
    </div>

    @if ($pendingCheckout)
        <div role="status" class="no-print sf-card-raised fixed inset-x-3 bottom-4 z-40 mx-auto flex max-w-[720px] items-center gap-3 py-3 pl-4 pr-3 md:inset-x-8">
            <span class="size-2.5 shrink-0 rounded-full bg-sf-warning-dot shadow-[0_0_0_5px_var(--sf-warning-bg)]" aria-hidden="true"></span>
            <span class="min-w-0 grow">
                <span class="block text-sm font-bold">Pembayaran belum selesai</span>
                <span class="block truncate text-[13px] text-sf-muted">{{ $pendingCheckout['service'] }} · bayar sebelum <span class="sf-num">{{ $pendingCheckout['deadline'] }}</span></span>
            </span>
            <a href="{{ $pendingCheckout['url'] }}" class="sf-btn shrink-0 text-sm">Lanjutkan</a>
        </div>
    @endif

    <script type="application/json" id="booking-services-data">@json($servicesPayload)</script>
@endsection

@section('scripts')
    @if ($tracking ?? null)
        @include('customer.booking.partials.tracking')
    @endif
    @vite('resources/js/customer/service.js')
@endsection
