{{-- Cancelling lets go of the held schedule and cannot be undone, so it is asked once. --}}
<x-customer.sheet id="batalkan-pesanan" title="Batalkan pesanan ini?">
    <div class="flex items-center gap-3.5">
        <span class="grid size-14 shrink-0 place-items-center rounded-sf-card-small bg-sf-danger-bg text-sf-danger"><x-customer.icon name="calendar" :size="26" /></span>
        <p class="min-w-0 text-[15px] leading-[22px]">Jadwal <strong class="sf-num">{{ $ticket['date'] }} {{ $ticket['start'] }}</strong> dilepas dan bisa diambil orang lain.</p>
    </div>
    <div class="mt-5 grid gap-2.5">
        <button type="button" class="sf-btn sf-btn-lg w-full" x-on:click="hide()">Lanjut membayar</button>
        <form id="customer-cancel-payment" method="POST" action="{{ \App\Support\CustomerBookingRoutes::url('customer.booking.cancel', [$tenant->slug, $payment]) }}"
            x-data="{ sending: false }" x-on:submit="sending ? $event.preventDefault() : sending = true">
            @csrf
            <button type="submit" class="sf-btn-secondary sf-btn-danger sf-btn-lg w-full" x-bind:disabled="sending">Ya, batalkan pesanan</button>
        </form>
    </div>
</x-customer.sheet>
