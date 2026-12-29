{{-- Money that is owed but has no account yet (D-047). --}}
<section aria-labelledby="judul-rekening" class="sf-card p-5 md:p-6">
    <h2 id="judul-rekening" class="text-lg font-bold tracking-[-0.3px]">Ke mana uangnya dikirim?</h2>
    <form method="POST" action="{{ route('booking.manage.refund-account', ['booking_code' => $booking->booking_code]) }}" class="mt-3.5 grid gap-3"
        x-data="{ sending: false }" x-on:submit="sending ? $event.preventDefault() : sending = true" x-on:booking-reset-submitting.window="sending = false">
        @csrf
        @include('customer.manage.partials.account-fields')
        <button type="submit" class="sf-btn sf-btn-lg w-full" x-bind:disabled="sending">Simpan rekening</button>
        <p class="text-[13px] text-sf-muted">Hanya dipakai BookQu untuk transfer ini.</p>
    </form>
</section>
