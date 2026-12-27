@extends('customer.layouts.booking-shell')

@section('title', 'Ubah jadwal')
@section('immersive', true)
@section('bottom_bar', true)

@php
    $currentDate = $timeRange->start->toDateString();
    $currentLabel = $timeRange->start->locale('id')->translatedFormat('l, j M Y');
    $config = [
        'dates' => $dates,
        'slotUrl' => route('booking.manage.reschedule.slots', ['booking_code' => $booking->booking_code]),
        'previousDate' => old('tanggal'),
        'previousSlot' => (int) old('schedule_id'),
        'currentDate' => $currentDate,
    ];
@endphp

@section('content')
    <div x-data="customerReschedule(@js($config))">
        <x-customer.step-header title="Ubah jadwal" :pattern="$branding['pattern']" :back-url="$manageUrl" back-label="Kembali ke reservasi" :business="$tenant->namabisnis ?? null"
            :logo="$businessLogo ?? null" :initials="$businessInitials ?? null" :home-url="$storefrontUrl ?? null" />

        {{-- Old and new schedule side by side on every screen, above the choices (spec §7.7). --}}
        <div class="sf-lift mx-auto mb-4 max-w-[1240px] px-4 md:mb-4 md:px-8 lg:px-14">
            <div class="sf-swap">
                <div class="sf-card-small min-w-0 px-3.5 py-3 md:px-5 md:py-4">
                    <p class="text-[13px] font-semibold text-sf-muted">Jadwal sekarang</p>
                    <p class="mt-1 text-[15px] font-bold leading-5 md:text-lg md:leading-6">{{ $currentLabel }}</p>
                    <p class="sf-num text-[13px] tracking-tight md:text-base md:tracking-normal">Pukul {{ $timeRange->displayLabel() }} WIB</p>
                </div>
                <span class="sf-swap-arrow" aria-hidden="true"><x-customer.icon name="arrow-right" :size="18" :stroke="2.4" /></span>
                <div class="sf-swap-new min-w-0 px-3.5 py-3 md:px-5 md:py-4" x-bind:data-filled="selectedSlot ? '' : null" role="status">
                    <p class="text-[13px] font-semibold text-sf-muted">Jadwal baru</p>
                    <p class="mt-1 text-[15px] font-bold leading-5 md:text-lg md:leading-6" x-text="selectedDayLabel || 'Pilih tanggal'">Pilih tanggal</p>
                    <p class="sf-num text-[13px] tracking-tight md:text-base md:tracking-normal" x-text="selectedSlot ? 'Pukul ' + selectedSlot.display_time + ' WIB' : 'Pilih jam di bawah'">Pilih jam di bawah</p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('booking.manage.reschedule.store', ['booking_code' => $booking->booking_code]) }}"
            @submit="submit($event)"
            class="mx-auto grid max-w-[1240px] gap-4 px-4 md:grid-cols-[340px_minmax(0,1fr)] md:items-start md:gap-4 md:px-8 lg:grid-cols-[340px_minmax(0,1fr)_300px] lg:gap-5 lg:px-14">
            @csrf
            <input type="hidden" name="tanggal" :value="selectedDate">
            <input type="hidden" name="schedule_id" :value="selectedSlot?.id">

            <div class="sf-card min-w-0 px-4 pb-2 pt-2 md:hidden">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold" x-text="stripMonthLabel">Pilih tanggal</h2>
                    <button type="button" class="-mr-1.5 inline-flex min-h-11 items-center gap-2 px-1.5 text-sm font-bold text-sf-primary-text" x-on:click="$dispatch('open-dialog', { id: 'kalender-ubah', trigger: $el })">
                        <x-customer.icon name="calendar" :size="18" :stroke="2" />Kalender
                    </button>
                </div>
                <x-customer.date-strip :dates="$dates" :current-date="$currentDate" class="-mx-4 px-4" />
            </div>

            <x-customer.month-calendar class="sf-card hidden p-4 md:block" heading-id="kalender-ubah-panel" />

            <section aria-labelledby="judul-jam-baru" class="sf-card-raised min-w-0 p-[18px] md:p-6" x-bind:aria-busy="loadingSlots.toString()">
                <p class="text-[13px] font-semibold text-sf-muted">Pilih waktu (WIB)</p>
                <h2 id="judul-jam-baru" class="mt-0.5 text-xl font-bold tracking-[-0.3px] md:text-2xl" x-text="selectedDayLabel || 'Pilih waktu'">Pilih waktu</h2>
                <p class="mt-1 text-[13px] text-sf-muted lg:hidden">{{ $pricePolicy }}</p>

                @if ($errors->any())
                    <x-customer.status-note tone="danger" role="alert" title="Jadwal belum berubah" class="mt-4">{{ $errors->first() }} Reservasi Anda tetap di jadwal lama.</x-customer.status-note>
                @endif

                @if ($sessionCount > 1)
                    <x-customer.status-note tone="info" class="mt-4">Semua {{ $sessionCount }} sesi pindah bersama. Pilih jam mulai yang baru.</x-customer.status-note>
                @endif

                <p class="mt-4 text-sm text-sf-muted" x-show="!selectedDate" x-cloak>Pilih tanggal untuk melihat jam yang tersedia.</p>
                <div x-show="loadingSlots" x-cloak class="mt-4">
                    <div class="grid grid-cols-3 gap-2" aria-hidden="true">
                        @foreach (range(1, 6) as $placeholder)
                            <span class="sf-skeleton h-[68px]"></span>
                        @endforeach
                    </div>
                    <p class="mt-2.5 text-[13px] text-sf-muted">Memuat jadwal…</p>
                </div>
                <div x-show="selectedDate && !loadingSlots && timeSlots.length" x-cloak class="mt-4">
                    <x-customer.time-grid label="Pilih jam baru" />
                </div>
                <div x-show="selectedDate && !loadingSlots && !timeSlots.length" x-cloak class="mt-4 space-y-3 rounded-sf-card-small bg-sf-page p-[22px] text-center">
                    <p role="status" class="text-[15px] font-bold" x-text="slotMessage || 'Tidak ada sesi yang bisa dipilih di tanggal ini. Pilih tanggal lain.'"></p>
                    @if ($merchantWaUrl)
                        <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn-secondary" x-show="slotMessage">Hubungi bisnis via WhatsApp</a>
                    @endif
                    <button type="button" class="sf-btn-secondary" x-show="loadError" @click="selectDate(selectedDate)">Coba lagi</button>
                </div>
            </section>

            {{-- Desktop: service, action and price rule; the comparison itself is above. --}}
            <x-customer.summary-panel class="hidden lg:block" eyebrow="Perubahan jadwal" :title="$booking->layanan?->namalayanan ?? 'Reservasi'" :image="$booking->layanan?->picture_url"
                :rows="$booking->staff ? ['Staf' => $booking->staff->name] : []">
                <x-slot:action>
                    <button type="submit" class="sf-btn sf-btn-lg w-full" disabled
                        :disabled="!selectedSlot || loadingSlots || submitting" :aria-busy="submitting.toString()">Simpan jadwal baru</button>
                </x-slot:action>
                <x-slot:note>{{ $pricePolicy }}</x-slot:note>
            </x-customer.summary-panel>

            <x-customer.bottom-bar aria-label="Simpan perubahan jadwal">
                <a href="{{ $manageUrl }}" class="sf-btn-secondary sf-btn-lg hidden md:inline-flex">Batal</a>
                <button type="submit" class="sf-btn sf-btn-lg w-full whitespace-nowrap md:ml-auto md:w-auto md:shrink-0" disabled
                    :disabled="!selectedSlot || loadingSlots || submitting" :aria-busy="submitting.toString()">
                    <span class="md:hidden">Simpan</span><span class="hidden md:inline">Simpan jadwal baru</span>
                </button>
            </x-customer.bottom-bar>
        </form>

        <x-customer.sheet id="kalender-ubah" title="Pilih tanggal baru">
            <x-customer.month-calendar heading-id="kalender-ubah-lembar" select="pickFromCalendar" />
        </x-customer.sheet>
    </div>
@endsection

@section('scripts')
    @vite(['resources/js/shared/ui.js', 'resources/js/customer/reschedule.js'])
@endsection
