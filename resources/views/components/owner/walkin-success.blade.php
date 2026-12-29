{{-- After Catat booking: a card below the bar (phone) or at the bottom (desktop) that names the booking and opens it. It stays until closed. --}}
@if ($walkIn = session('walkin_booking'))
    <div data-walkin-booking-success x-data="{ open: true }" x-show="open" role="status"
        class="fixed inset-x-3 top-20 z-50 mx-auto flex max-w-md items-stretch overflow-clip rounded-bq-panel bg-bq-surface shadow-bq md:top-auto md:bottom-6">
        <span aria-hidden="true" class="grid w-16 shrink-0 place-items-center bg-bq-success-bg text-bq-success"><span class="grid size-10 place-items-center rounded-full bg-bq-surface"><x-owner.icon name="check" /></span></span>
        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-2 py-3.5 pl-4">
        <div class="flex-1">
            <p class="font-bold text-bq-ink">{{ ($walkIn['meetings'] ?? 1) > 1 ? $walkIn['meetings'].' pertemuan tercatat' : 'Booking tercatat' }}</p>
            <p class="bq-num whitespace-nowrap text-bq-text-muted">{{ $walkIn['code'] }}</p>
        </div>
        <a href="{{ $walkIn['href'] }}" class="bq-btn bq-btn-secondary bq-btn-sm"
            @click.prevent="open = false; $dispatch('open-booking-panel', { url: @js($walkIn['panelUrl']) })">{{ ($walkIn['meetings'] ?? 1) > 1 ? 'Buka yang pertama' : 'Buka booking' }}</a>
        </div>
        <button type="button" x-on:click="open = false" aria-label="Tutup" class="m-1.5 grid size-10 shrink-0 cursor-pointer place-items-center rounded-bq-control text-bq-text-muted hover:bg-bq-background"><x-owner.icon name="x" class="size-4.5" /></button>
    </div>
@endif
