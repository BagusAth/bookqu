{{-- After Catat booking: a card at the corner that names the booking and opens it. It stays until closed. --}}
@if ($walkIn = session('walkin_booking'))
    <div data-walkin-booking-success x-data="{ open: true }" x-show="open" role="status"
        class="fixed inset-x-3 top-20 z-50 flex items-stretch overflow-clip rounded-bq-panel bg-bq-surface shadow-bq sm:left-auto sm:w-105">
        <span aria-hidden="true" class="grid w-16 shrink-0 place-items-center bg-bq-success-bg text-bq-success"><span class="grid size-10 place-items-center rounded-full bg-bq-surface"><x-owner.icon name="check" /></span></span>
        <div class="min-w-0 flex-1 self-center py-3.5 pl-4">
            <p class="font-bold text-bq-ink">Booking tercatat</p>
            <p class="bq-num text-bq-text-muted">{{ $walkIn['code'] }}</p>
        </div>
        <a href="{{ $walkIn['href'] }}" class="bq-btn bq-btn-secondary bq-btn-sm self-center"
            @click.prevent="open = false; $dispatch('open-booking-panel', { url: @js($walkIn['panelUrl']) })">Buka booking</a>
        <button type="button" x-on:click="open = false" aria-label="Tutup" class="m-1.5 grid size-10 shrink-0 cursor-pointer place-items-center rounded-bq-control text-bq-text-muted hover:bg-bq-background"><x-owner.icon name="x" class="size-4.5" /></button>
    </div>
@endif
