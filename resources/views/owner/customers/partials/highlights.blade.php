{{-- Who books most, who comes next and who stayed away (§8.5). A name opens the customer panel. On a phone only the one that asks for an action stays. --}}
@php
    $card = 'bq-panel flex min-w-0 items-center gap-4 p-4 text-left @4xl/page:p-5';
    $open = "\$dispatch('open-customer-panel', { url: \$el.dataset.customerPanelUrl, trigger: \$el })";
@endphp

<section aria-label="Sorotan pelanggan" @class(['grid grid-cols-[minmax(0,1fr)] gap-3 md:grid-cols-3', 'max-md:hidden' => $dormant === 0])>
    @if ($highlights['most'])
        <button type="button" class="{{ $card }} cursor-pointer bg-bq-data-soft hover:bg-bq-success-bg max-md:hidden" data-customer-panel-url="{{ $highlights['most']['panel_url'] }}" x-on:click="{{ $open }}">
            <span class="min-w-0 flex-1">
                <span class="block text-bq-ink">Paling sering memesan</span>
                <b class="block truncate text-bq-section text-bq-ink" title="{{ $highlights['most']['name'] }}">{{ $highlights['most']['name'] }}</b>
                <span class="bq-num block text-bq-small text-bq-text-muted">{{ $highlights['most']['bookings'] }} booking{{ $highlights['most']['spent'] !== null ? ', '.$highlights['most']['spent'] : '' }}</span>
            </span>
            <x-ui.avatar :name="$highlights['most']['name']" class="size-13! @max-4xl/page:hidden" />
        </button>
    @endif

    @if ($highlights['next'])
        <button type="button" class="{{ $card }} cursor-pointer hover:bg-bq-background max-md:hidden" data-customer-panel-url="{{ $highlights['next']['panel_url'] }}" x-on:click="{{ $open }}">
            <span class="min-w-0 flex-1">
                <span class="block text-bq-ink">Datang berikutnya</span>
                <b class="block truncate text-bq-section text-bq-ink" title="{{ $highlights['next']['name'] }}">{{ $highlights['next']['name'] }}</b>
                <span class="bq-num block truncate text-bq-small text-bq-text-muted" title="{{ $highlights['next']['service'] }}">{{ $highlights['next']['when'] }}<span class="sr-only">, {{ $highlights['next']['service'] }}</span></span>
            </span>
            <x-ui.service-image :src="$highlights['next']['picture']" class="size-13 rounded-bq-control @max-4xl/page:hidden" />
        </button>
    @else
        <div class="{{ $card }} max-md:hidden">
            <div class="min-w-0 flex-1">
                <p class="text-bq-ink">Datang berikutnya</p>
                <p class="text-bq-section text-bq-ink">Belum ada</p>
                <p class="text-bq-small text-bq-text-muted">Tidak ada booking mendatang</p>
            </div>
            <span aria-hidden="true" class="grid size-13 shrink-0 place-items-center rounded-bq-control bg-bq-surface-2 text-bq-text-muted @max-4xl/page:hidden"><x-owner.icon name="calendar" class="size-6" /></span>
        </div>
    @endif

    <div class="{{ $card }} flex-wrap">
        <div class="min-w-0 flex-1 basis-28">
            <p class="text-bq-ink">Lama tidak datang</p>
            <p class="bq-num text-bq-section text-bq-ink">{{ $dormant > 0 ? $dormant.' pelanggan' : 'Tidak ada' }}</p>
            <p class="text-bq-small text-bq-text-muted">Lebih dari 60 hari</p>
        </div>
        @if ($dormant > 0)
            <x-ui.button icon="whatsapp" :href="route('owner.customers', ['filter' => 'dormant'])">Sapa</x-ui.button>
        @else
            <span aria-hidden="true" class="grid size-13 shrink-0 place-items-center rounded-bq-control bg-bq-success-bg text-bq-success @max-4xl/page:hidden"><x-owner.icon name="check" class="size-6" /></span>
        @endif
    </div>
</section>
