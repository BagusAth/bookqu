@extends('customer.layouts.booking-shell')

@section('title', 'Kelola reservasi')
@section('immersive', true)

@php
    // Display state of the schedule card (design A §7.6); the data and permissions come from the server.
    $state = match (true) {
        $booking->status === 'cancelled' || $booking->status === 'no_show' => 'cancelled',
        $booking->status === 'completed' => 'completed',
        $booking->status === 'pending' || ($isGroupPage && $paymentLabel && $paymentLabel !== 'Lunas') => 'pending',
        default => 'confirmed',
    };
    $deadlinePassed = $state === 'confirmed' && $rescheduleDeadline && ! $rescheduleUrl;
    [$weekday, $dateRest] = array_pad(explode(', ', $sessionDate, 2), 2, '');
    [$day, $month] = array_pad(explode(' ', $dateRest), 2, '');
    $firstTime = (string) ($sessions[0]['time'] ?? '');
    $lastTime = (string) (end($sessions)['time'] ?? '');
    $timeLabel = \Illuminate\Support\Str::before($firstTime, ' – ').' – '.\Illuminate\Support\Str::afterLast($lastTime, ' – ');
    $pillTone = match ($statusTone) {
        'success' => 'success',
        'danger' => 'danger',
        default => 'warning',
    };
@endphp

@section('content')
    @include('customer.booking.partials.payment.brand-header', ['title' => 'Kelola reservasi', 'backUrl' => $storefront, 'backLabel' => 'Kembali ke layanan'])

    <div class="sf-lift mx-auto max-w-[1120px] px-4 pb-6 md:px-8 lg:px-14">
        @if ($errors->any())
            <x-customer.status-note tone="danger" role="alert" class="mb-4">{{ $errors->first() }}</x-customer.status-note>
        @endif

        <div class="sf-manage-grid">
            <div class="sf-manage-col">
            {{-- Schedule card --}}
            <section aria-labelledby="judul-jadwal" class="sf-card-raised overflow-hidden [grid-area:jadwal]">
                <div class="relative">
                    <x-customer.service-picture :src="$sessions[0]['picture'] ?? null" :name="$sessions[0]['service'] ?? null" @class(['h-[140px] w-full md:h-52', 'opacity-60 grayscale' => $state === 'cancelled']) />
                    <span class="sf-pill absolute right-3 top-3" data-tone="{{ $pillTone }}">{{ $statusLabel }}</span>
                </div>
                <div class="p-[18px] md:p-6">
                <div class="flex items-center gap-4">
                    <x-customer.date-block :month="$month" :day="$day" :weekday="$weekday" :struck="$state === 'cancelled'" />
                    <div class="min-w-0">
                        <h2 id="judul-jadwal" @class(['text-[17px] font-bold leading-[23px]', 'line-through decoration-sf-muted' => $state === 'cancelled'])>{{ $sessions[0]['service'] ?? 'Reservasi' }}</h2>
                        <p @class(['sf-num mt-1 text-[15px] font-bold text-sf-primary-text', 'line-through' => $state === 'cancelled'])>{{ $timeLabel }} WIB</p>
                        <p class="mt-0.5 text-[13px] text-sf-muted">{{ $sessionDate }} · {{ count($sessions) > 1 ? count($sessions).' sesi' : ($sessions[0]['minutes'] ?? null ? $sessions[0]['minutes'].' menit' : '1 sesi') }}</p>
                        @if ($sessions[0]['staff'] ?? null)
                            <p class="mt-0.5 text-[13px] text-sf-muted">Staf: {{ $sessions[0]['staff'] }}</p>
                        @endif
                    </div>
                </div>

                @if (count($sessions) > 1)
                    <ul class="mt-4 divide-y divide-sf-divider rounded-sf-card-small bg-sf-page px-4">
                        @foreach ($sessions as $session)
                            <li class="flex flex-wrap justify-between gap-2 py-2.5 text-sm">
                                <span class="font-semibold">{{ $session['service'] }}</span>
                                <span class="sf-num">{{ $session['time'] }} WIB @if ($session['minutes'] !== null) · {{ $session['minutes'] }} menit @endif</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- One main action by state, then the small ones. --}}
                <div class="mt-5 flex flex-wrap gap-2 *:grow">
                    @if ($continuePaymentUrl ?? null)
                        <a href="{{ $continuePaymentUrl }}" class="sf-btn sf-btn-lg">Lanjutkan pembayaran</a>
                    @endif
                    @if ($rescheduleUrl)
                        <a href="{{ $rescheduleUrl }}" class="sf-btn sf-btn-lg">Ubah jadwal</a>
                    @elseif (($deadlinePassed || $isMultiSlot) && $merchantWaUrl && ! in_array($state, ['completed', 'cancelled'], true))
                        <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn sf-btn-lg">Hubungi bisnis</a>
                    @endif
                    @if (in_array($state, ['completed', 'cancelled'], true))
                        <a href="{{ $storefront }}" class="sf-btn sf-btn-lg">Pesan lagi</a>
                    @endif
                </div>
                @php
                    $quickActions = array_filter([
                        ! in_array($state, ['cancelled', 'completed'], true) && $calendarUrl ? ['label' => 'Kalender', 'name' => 'Simpan ke Google Calendar', 'icon' => 'calendar-add', 'href' => $calendarUrl, 'new' => true] : null,
                        $state !== 'cancelled' && $shareUrl ? ['label' => 'Bagikan', 'name' => 'Bagikan lewat WhatsApp', 'icon' => 'share', 'href' => $shareUrl, 'new' => true] : null,
                        $invoiceUrl ? ['label' => 'Invoice', 'name' => 'Lihat invoice', 'icon' => 'receipt', 'href' => $invoiceUrl, 'new' => false] : null,
                    ]);
                @endphp
                @if ($quickActions !== [])
                    <div class="mt-2 flex gap-2">
                        @foreach ($quickActions as $action)
                            <a href="{{ $action['href'] }}" aria-label="{{ $action['name'] }}" title="{{ $action['name'] }}" @if ($action['new']) target="_blank" rel="noopener noreferrer" @endif
                                class="flex min-h-[68px] flex-1 flex-col items-center justify-center gap-1.5 rounded-sf-card-small bg-sf-page text-[13px] font-semibold">
                                <x-customer.icon :name="$action['icon']" class="text-sf-primary-text" />{{ $action['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
                @if ($reference)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-x-3 border-t border-sf-divider pt-3 text-sm" x-data="{ copied: false }">
                        <span class="min-w-0"><span class="block text-[13px] text-sf-muted">{{ $referenceLabel }}</span><strong class="sf-num break-all">{{ $reference }}</strong></span>
                        <button type="button" class="min-h-11 px-1 text-sm font-bold text-sf-primary-text" x-on:click="
                            const mark = () => { copied = true; setTimeout(() => copied = false, 2000) };
                            const fallback = () => { $refs.code.select(); if (document.execCommand('copy')) mark(); };
                            navigator.clipboard ? navigator.clipboard.writeText(@js($reference)).then(mark, fallback) : fallback();
                        "><span x-text="copied ? 'Tersalin' : 'Salin kode'">Salin kode</span></button>
                        <input x-ref="code" type="text" tabindex="-1" aria-hidden="true" readonly value="{{ $reference }}" class="sr-only">
                        <span class="sr-only" aria-live="polite" x-text="copied ? 'Kode disalin' : ''"></span>
                    </div>
                @endif

                {{-- Note by state --}}
                @if ($isMultiSlot && $rescheduleUrl)
                    <x-customer.status-note class="mt-4" tone="brand">Semua sesi pindah bersama saat Anda mengubah jadwal. Batasnya <span class="sf-num">{{ $rescheduleDeadline }} WIB</span>. Perubahan atau pembatalan per sesi tidak tersedia.</x-customer.status-note>
                @elseif ($isMultiSlot && ! in_array($state, ['completed', 'cancelled'], true))
                    <x-customer.status-note class="mt-4" tone="info">Reservasi ini terdiri dari beberapa sesi yang berurutan. Perubahan atau pembatalan per sesi tidak tersedia. Hubungi bisnis bila perlu bantuan.</x-customer.status-note>
                @elseif ($state === 'pending')
                    <x-customer.status-note class="mt-4" tone="warning" title="Pembayaran belum selesai">
                        @if ($continuePaymentUrl ?? null)
                            Selesaikan pembayaran sebelum batas waktunya agar jadwal tidak dilepas.
                        @elseif ($payAtBusiness ?? false)
                            Bayar langsung ke bisnis. Hubungi bisnis bila ada pertanyaan.
                        @else
                            Selesaikan pembayaran lewat halaman pembayaran sebelum batas waktunya, atau hubungi bisnis.
                        @endif
                    </x-customer.status-note>
                @elseif ($state === 'cancelled')
                    <x-customer.status-note class="mt-4" tone="danger" title="Reservasi ini dibatalkan">Jadwal sudah dilepas.</x-customer.status-note>
                    <div class="mt-5">
                        @include('customer.booking.partials.next-steps', ['steps' => [
                            ['Masih ingin datang?', 'Pilih Pesan lagi untuk memilih jadwal baru.'],
                            ['Sudah membayar?', $refundTotal ? 'Lihat jumlah yang dikembalikan di bagian Pembayaran.' : 'Buka bagian Bantuan untuk pengembalian dana.'],
                        ]])
                    </div>
                @elseif ($deadlinePassed)
                    <x-customer.status-note class="mt-4" tone="warning" title="Batas ubah jadwal sudah lewat">Batasnya <span class="sf-num">{{ $rescheduleDeadline }} WIB</span>. Hubungi bisnis untuk bantuan.</x-customer.status-note>
                @endif
                </div>
            </section>

            @if ($reviewBooking)
                <div class="[grid-area:ulasan]">
                    @include('customer.manage.partials.review-section', ['booking' => $reviewBooking])
                </div>
            @endif

            <div class="[grid-area:riwayat]">
                @include('customer.manage.partials.timeline')
            </div>
            </div>

            <div class="sf-manage-col">
            @if ($totalLabel)
                <section aria-labelledby="judul-bayar" class="sf-card p-[18px] [grid-area:bayar]">
                    <h2 id="judul-bayar" class="text-lg font-bold">Pembayaran</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        @if ($paymentLabel)
                            <div class="flex justify-between gap-3"><dt class="text-sf-muted">Status</dt><dd class="font-semibold">{{ $paymentLabel }}</dd></div>
                        @endif
                        @if ($methodLabel)
                            <div class="flex justify-between gap-3"><dt class="text-sf-muted">Metode</dt><dd class="text-right font-semibold">{{ $methodLabel }}</dd></div>
                        @endif
                        <div class="flex justify-between gap-3 border-t border-sf-divider pt-2"><dt class="text-sf-muted">Total</dt><dd class="sf-num font-bold">{{ $totalLabel }}</dd></div>
                        @if ($refundTotal)
                            <div class="flex justify-between gap-3"><dt class="text-sf-muted">Pengembalian dana</dt><dd class="sf-num font-semibold text-sf-success">{{ $refundTotal }}</dd></div>
                        @endif
                    </dl>
                </section>
            @endif

            <section aria-labelledby="judul-pemesan" class="sf-card p-[18px] [grid-area:pemesan]">
                <h2 id="judul-pemesan" class="text-lg font-bold">Data pemesan</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    @foreach (array_filter(['Nama' => $booking->namapelanggan, 'Email' => $booking->email, 'Nomor WhatsApp' => $booking->nomorhp]) as $label => $value)
                        <div class="flex justify-between gap-3"><dt class="shrink-0 text-sf-muted">{{ $label }}</dt><dd class="min-w-0 break-words text-right font-semibold">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </section>

            @if ($tenant->alamat || $merchantWaUrl)
                <section aria-labelledby="judul-lokasi" class="sf-card p-[18px] [grid-area:lokasi]">
                    <h2 id="judul-lokasi" class="text-lg font-bold">Lokasi dan kontak</h2>
                    @if ($tenant->alamat)
                        <p class="mt-2 text-sm">{{ $tenant->alamat }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($mapsUrl)
                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn-secondary sf-btn-sm">Petunjuk arah</a>
                        @endif
                        @if ($merchantWaUrl)
                            <a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn-secondary sf-btn-sm sf-num">WhatsApp {{ $tenant->nomorhp }}</a>
                        @endif
                    </div>
                </section>
            @endif

            <section aria-labelledby="refund-help-title" class="sf-card p-[18px] [grid-area:bantuan]">
                <h2 id="refund-help-title" class="text-lg font-bold">Bantuan</h2>
                <div class="mt-2">
                    @include('customer.manage.partials.refund-form')
                </div>
                <p class="mt-3 text-[13px] text-sf-muted">Buka reservasi ini lagi lewat link di email Anda.</p>
            </section>

            </div>
        </div>
    </div>
@endsection
