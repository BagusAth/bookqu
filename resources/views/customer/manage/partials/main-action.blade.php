{{-- The one thing to do next with this reservation: pay, move it, or ask. --}}
@if ($continuePaymentUrl ?? null)
    <a href="{{ $continuePaymentUrl }}" class="sf-btn sf-btn-lg w-full">Lanjutkan pembayaran</a>
@elseif ($rescheduleUrl)
    <a href="{{ $rescheduleUrl }}" class="sf-btn sf-btn-lg w-full"><x-customer.icon name="calendar" />Ubah jadwal</a>
    @if ($rescheduleDeadline)<p class="sf-num mt-2 text-center text-[13px] text-sf-muted">Bisa diubah sampai {{ $rescheduleDeadline }} WIB</p>@endif
@elseif ($deadlinePassed)
    @if ($merchantWaUrl)<a href="{{ $merchantWaUrl }}" target="_blank" rel="noopener noreferrer" class="sf-btn sf-btn-lg w-full"><x-customer.icon name="whatsapp" />Hubungi bisnis</a>@endif
    <p class="sf-num mt-2 text-center text-[13px] text-sf-muted">Batas ubah jadwal sudah lewat, {{ $rescheduleDeadline }} WIB</p>
@endif
