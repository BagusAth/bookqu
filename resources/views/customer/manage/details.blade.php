@extends('customer.layouts.booking-shell')

@section('title', 'Kelola reservasi')
@section('immersive', true)

@php
    // Which of the four pages this is (BQ-216); the data and the permissions come from GetCustomerManagementPage.
    $state = match (true) {
        $booking->status === 'cancelled' || $booking->status === 'no_show' => 'ended',
        $booking->status === 'completed' => 'completed',
        $booking->status === 'pending' || ($isGroupPage && $paymentLabel && $paymentLabel !== 'Lunas') => 'pending',
        default => 'confirmed',
    };
    $refundState = $refund['state'] ?? null;
    // The refund is the whole story once the reservation itself is over; a refused request is news on a live one.
    $isRefundPage = $refund !== null && ($state === 'ended' || $refundState === 'rejected');
    $isLate = $state === 'ended' && ($refund['cause'] ?? null) === 'late_success';
    $deadlinePassed = $state === 'confirmed' && $rescheduleDeadline && ! $rescheduleUrl && $refundState !== 'open';
    $title = match (true) {
        $isLate => 'Pembayaran terlambat',
        $isRefundPage => 'Pengembalian dana',
        default => 'Kelola reservasi',
    };
    $serviceLines = [$ticket['date'].' '.$ticket['year'].' · '.$ticket['time']];
    $contact = $merchantWaUrl ? ['title' => 'Tanya bisnis', 'detail' => 'WhatsApp '.$tenant->nomorhp] : null;
    $paymentTitle = ! $totalLabel ? null : ($isFree ? 'Rp0 · Gratis' : $totalLabel.($paymentLabel ? ' · '.$paymentLabel : ''));
@endphp

@section('content')
    @include('customer.booking.partials.payment.brand-header', ['title' => $title, 'backUrl' => $storefront, 'backLabel' => 'Kembali ke layanan'])

    <div class="sf-lift mx-auto max-w-[1120px] space-y-3.5 px-4 pb-6 md:px-8 lg:px-14">
        @if ($errors->any() && ! $errors->hasAny(['bank_nama', 'nomor_rekening', 'nama_pemilik_rekening', 'rating', 'komentar']))
            <x-customer.status-note tone="danger" role="alert">{{ $errors->first() }}</x-customer.status-note>
        @endif

        @if ($isRefundPage)
            <div class="grid gap-3.5 md:grid-cols-2 md:items-start md:gap-5">
                <div class="grid min-w-0 gap-3.5">
                    @include('customer.manage.partials.refund-card')
                    @if ($refund['needsAccount'])
                        @include('customer.manage.partials.account-form')
                    @elseif ($refundState === 'approved')
                        <x-customer.status-note tone="info">Transfer dikirim BookQu. Kami kabari lewat email setelah selesai.</x-customer.status-note>
                    @endif
                </div>
                <div class="grid min-w-0 gap-3.5">
                    <x-customer.order-line class="sf-card p-[18px]" :muted="$state === 'ended'" :service="$ticket['service']" :image="$ticket['picture']"
                        :lines="[$state === 'ended' ? 'Dibatalkan, jadwal sudah dilepas' : null, ...$serviceLines]" />
                    @if ($cancellationReason)
                        <div class="sf-card p-[18px]"><p class="text-[13px] font-semibold text-sf-muted">Alasan dari {{ $tenant->namabisnis }}</p><p class="mt-1 text-[15px] leading-[22px] [overflow-wrap:anywhere]">“{{ $cancellationReason }}”</p></div>
                    @endif
                    @if ($state === 'ended')
                        <x-customer.book-again :tenant="$tenant" :service-id="$ticket['serviceId']" class="{{ $refund['needsAccount'] ? 'sf-btn-secondary' : 'sf-btn' }} sf-btn-lg" />
                    @else
                        <div class="grid gap-2.5 sm:grid-cols-2 md:grid-cols-1 lg:grid-cols-2">
                            @if ($rescheduleUrl)<a href="{{ $rescheduleUrl }}" class="sf-btn sf-btn-lg"><x-customer.icon name="calendar" />Ubah jadwal</a>@endif
                            @if ($merchantWaUrl)<a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn-secondary sf-btn-lg"><x-customer.icon name="whatsapp" />Tanya bisnis</a>@endif
                        </div>
                        <div class="sf-card px-3 py-5"><x-customer.way :steps="$way" /></div>
                    @endif
                    <div class="sf-card sf-rows overflow-hidden">
                        @include('customer.manage.partials.rows', ['showRefund' => false])
                    </div>
                </div>
            </div>
        @else
            @if ($reviewBooking && ! $reviewBooking->review)
                @include('customer.manage.partials.review-section', ['booking' => $reviewBooking])
            @endif

            @if ($refund !== null && $refundState !== 'open')
                {{-- Paid twice: the reservation stays, one of the two payments goes back. --}}
                @include('customer.manage.partials.refund-card')
                @if ($refund['needsAccount'])
                    @include('customer.manage.partials.account-form')
                @endif
            @endif

            @if ($state !== 'completed')
                @php($hasAction = $rescheduleUrl || ($continuePaymentUrl ?? null) || $deadlinePassed)
                <x-customer.ticket :ticket="$ticket" :status="$refundState === 'open' ? 'Pengembalian dana ditinjau' : $statusLabel" :tone="$refundState === 'open' ? 'warning' : ($statusTone === 'danger' ? 'danger' : $statusTone)"
                    :code="$reference" :code-label="$referenceLabel" :location="$tenant->alamat" :maps-url="$mapsUrl" :struck="$state === 'ended'" stub="side">
                    @if ($hasAction)
                        <x-slot:action>@include('customer.manage.partials.main-action')</x-slot:action>
                    @endif
                </x-customer.ticket>
                @if ($hasAction)
                    <div class="md:hidden">@include('customer.manage.partials.main-action')</div>
                @endif
            @endif

            @if ($refundState === 'open')
                <x-customer.status-note tone="warning" title="Permintaan pengembalian dana dikirim">Reservasi tetap berlaku sampai bisnis menjawab. Jawabannya kami kirim lewat email.</x-customer.status-note>
            @elseif ($isMultiSlot && $rescheduleUrl)
                <x-customer.status-note tone="brand">Semua sesi pindah bersama saat Anda mengubah jadwal. Perubahan atau pembatalan per sesi tidak tersedia.</x-customer.status-note>
            @elseif ($isMultiSlot && $state === 'confirmed')
                <x-customer.status-note tone="info">Reservasi ini terdiri dari beberapa sesi yang berurutan. Perubahan atau pembatalan per sesi tidak tersedia. Hubungi bisnis bila perlu bantuan.</x-customer.status-note>
            @elseif ($state === 'pending')
                <x-customer.status-note tone="warning" title="Pembayaran belum selesai">
                    @if ($continuePaymentUrl ?? null)
                        Selesaikan pembayaran sebelum batas waktunya agar jadwal tidak dilepas.
                    @elseif ($payAtBusiness ?? false)
                        Bayar langsung ke bisnis. Hubungi bisnis bila ada pertanyaan.
                    @else
                        Selesaikan pembayaran lewat halaman pembayaran sebelum batas waktunya, atau hubungi bisnis.
                    @endif
                </x-customer.status-note>
            @elseif ($booking->status === 'cancelled')
                <x-customer.status-note tone="danger" title="Reservasi ini dibatalkan">@if ($cancellationReason)Alasan dari {{ $tenant->namabisnis }}: “{{ $cancellationReason }}”@else Jadwal sudah dilepas.@endif</x-customer.status-note>
            @endif

            @if ($state === 'completed' || $state === 'ended')
                <x-customer.book-again :tenant="$tenant" :service-id="$ticket['serviceId']" class="{{ $state === 'completed' ? 'sf-btn-secondary' : 'sf-btn' }} sf-btn-lg" />
            @endif

            @if ($state === 'completed')
                <x-customer.order-line class="sf-card p-[18px]" :service="$ticket['service']" :image="$ticket['picture']" :lines="[...$serviceLines, implode(' · ', $ticket['details'])]" />
                @if ($reviewBooking?->review)
                    @include('customer.manage.partials.review-section', ['booking' => $reviewBooking])
                @endif
            @endif

            @if (count($way) > 1)
                <div class="sf-card px-3 py-5"><x-customer.way :steps="$way" /></div>
            @endif

            @if (in_array($state, ['confirmed', 'pending'], true) || $invoiceUrl)
                <div class="flex justify-center gap-2 py-1 md:gap-6">
                    @if (in_array($state, ['confirmed', 'pending'], true))
                        <x-customer.quick icon="calendar-add" label="Kalender" name="Simpan ke Google Calendar" :href="$calendarUrl" />
                        <x-customer.quick icon="share" label="Bagikan" name="Bagikan lewat WhatsApp" :href="$shareUrl" />
                    @endif
                    @if ($invoiceUrl)
                        <x-customer.quick icon="receipt" label="Invoice" name="Lihat invoice" :href="$invoiceUrl" :external="false" />
                    @endif
                </div>
            @endif

            <div class="sf-card sf-rows overflow-hidden">
                @include('customer.manage.partials.rows', ['showRefund' => true])
            </div>
        @endif
        <p class="px-1 text-center text-[13px] text-sf-muted">Buka reservasi ini lagi lewat link di email Anda.</p>
    </div>
@endsection

@section('scripts')
    @vite('resources/js/shared/ui.js')
@endsection
