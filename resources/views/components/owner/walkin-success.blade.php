{{-- After Catat booking: a card at the corner that names the booking and opens it. It stays until closed. --}}
@if ($walkIn = session('walkin_booking'))
    <div data-walkin-booking-success x-data="{ open: true }" x-show="open" role="status"
        class="fixed inset-x-3 top-20 z-50 flex items-center gap-3 rounded-bq-panel bg-bq-surface p-4 shadow-bq sm:left-auto sm:w-105">
        <span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-success-bg text-bq-success"><x-owner.icon name="check" /></span>
        <div class="min-w-0 flex-1">
            <p class="font-bold text-bq-ink">Booking tercatat</p>
            <p class="bq-num text-bq-text-muted">{{ $walkIn['code'] }}</p>
        </div>
        <a href="{{ $walkIn['href'] }}" class="bq-btn bq-btn-secondary bq-btn-sm"
            @click.prevent="open = false; $dispatch('open-booking-panel', { url: @js($walkIn['panelUrl']) })">Buka booking</a>
        <button type="button" x-on:click="open = false" aria-label="Tutup" class="grid size-9 shrink-0 place-items-center rounded-bq-control text-bq-text-muted hover:bg-bq-background"><x-owner.icon name="x" class="size-4.5" /></button>
    </div>
@endif
