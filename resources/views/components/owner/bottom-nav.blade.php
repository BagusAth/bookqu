{{--
    Phone navigation (BQ-128, owner-portal.md §4.3): below 768 px the sidebar is replaced by
    Beranda, Kalender, Catat, Booking and Lainnya. "Lainnya" opens a sheet with the remaining
    menus the role may open, in sidebar order.
--}}
@php
    $primary = collect($shell['phonePrimary'])->keyBy('id');
    $navItem = 'flex min-h-bq-bottom-nav flex-1 flex-col items-center justify-center gap-0.5 py-1.5 text-bq-phone-nav font-medium';
@endphp

<nav id="owner-bottom-nav" aria-label="Navigasi utama" class="fixed inset-x-0 bottom-0 z-40 flex bg-bq-surface shadow-[0_-2px_12px_rgb(29_22_56/0.07)] pb-[env(safe-area-inset-bottom)] md:hidden">
    @foreach (['dashboard', 'calendar'] as $id)
        @if ($item = $primary->get($id))
            <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif class="{{ $navItem }} {{ $item['active'] ? 'text-bq-primary' : 'text-bq-text-muted' }}">
                <x-owner.icon :name="$item['icon']" />
                {{ $item['label'] }}
            </a>
        @endif
    @endforeach

    @if ($shell['canWalkIn'])
        <a href="{{ route('owner.bookings.create') }}" aria-label="Catat booking" @if (request()->routeIs('owner.bookings.create')) aria-current="page" @endif class="{{ $navItem }} text-bq-primary">
            <span class="-mt-5.5 flex h-12 w-12 items-center justify-center rounded-bq-control {{ ($topbarPrimary ?? false) ? 'bg-bq-primary text-white' : 'bg-bq-primary-light text-bq-primary' }} ring-4 ring-bq-surface"><x-owner.icon name="plus" class="h-5 w-5" /></span>
            Catat
        </a>
    @endif

    @if ($item = $primary->get('bookings'))
        <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif class="{{ $navItem }} {{ $item['active'] ? 'text-bq-primary' : 'text-bq-text-muted' }}">
            <span class="relative">
                <x-owner.icon :name="$item['icon']" />
                @if ($item['badge'])
                    <span class="absolute -top-1.5 left-full -ml-1.5 min-w-4 rounded-bq-tiny bg-bq-accent px-1 text-center text-xs font-bold leading-4 text-bq-ink" title="{{ $item['badge']['label'] ?? 'Booking perlu tindakan' }}">{{ $item['badge']['text'] }}</span>
                @endif
            </span>
            {{ $item['label'] }}
        </a>
    @endif

    @if (count($shell['phoneMore']) > 0)
        <button type="button" x-data x-on:click="$dispatch('open-dialog', { id: 'owner-more-sheet', trigger: $el })" class="{{ $navItem }} text-bq-text-muted">
            <x-owner.icon name="more" />
            Lainnya
        </button>
    @endif
</nav>

@if (count($shell['phoneMore']) > 0)
    <x-ui.sheet id="owner-more-sheet" :title="$shell['business']" :description="$shell['user']['role']" class="md:hidden">
        <div class="grid grid-cols-[minmax(0,1fr)] gap-5">
            @if ($shell['storefrontUrl'])
                <div class="flex items-center gap-3 rounded-bq-panel bg-bq-success-bg p-3">
                    <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-data"><x-owner.icon name="link" class="size-5" /></span>
                    <a href="{{ $shell['storefrontUrl'] }}" target="_blank" rel="noopener" class="min-w-0 flex-1"><b class="block text-bq-ink">Link booking</b><span class="block truncate text-bq-small text-bq-text-muted" title="{{ $shell['storefrontUrl'] }}">{{ preg_replace('#^https?://#', '', $shell['storefrontUrl']) }}</span></a>
                    <x-ui.button icon="whatsapp" :href="'https://wa.me/?text='.rawurlencode('Booking '.$shell['business'].' secara online: '.$shell['storefrontUrl'])" target="_blank" rel="noopener">Bagikan</x-ui.button>
                </div>
            @endif
            @foreach (collect($shell['phoneMore'])->groupBy(fn (array $item): string => $item['group'] ?? 'Harian') as $group => $items)
                <section aria-label="{{ $group }}">
                    <h3 class="mb-2 text-bq-small font-bold text-bq-text-muted">{{ $group }}</h3>
                    <ul class="grid grid-cols-4 gap-2 max-[374px]:grid-cols-3">
                        @foreach ($items as $item)
                            @php $tile = 'relative flex h-full min-h-22 w-full flex-col items-center justify-start gap-1.5 rounded-bq-control px-1 py-2.5 text-center text-bq-phone-nav leading-4 font-semibold'; @endphp
                            <li>
                                @if ($item['locked'])
                                    <button type="button" x-on:click="hide(); $dispatch('open-upgrade', { feature: @js($item['label']) }); $dispatch('open-dialog', { id: 'owner-upgrade-dialog' })" class="{{ $tile }} bg-bq-background text-bq-text-muted">
                                        <span class="grid size-10 place-items-center rounded-bq-control bg-bq-surface-2"><x-owner.icon :name="$item['icon']" /></span>{{ $item['label'] }}
                                        <x-owner.icon name="lock" class="absolute top-2 right-2 size-3.5" /><span class="sr-only">, paket lebih tinggi</span>
                                    </button>
                                @else
                                    <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif class="{{ $tile }} {{ $item['active'] ? 'bq-selected' : 'bg-bq-background text-bq-ink' }}">
                                        <span class="grid size-10 place-items-center rounded-bq-control {{ $item['active'] ? 'bg-bq-surface' : 'bg-bq-primary-light text-bq-primary' }}"><x-owner.icon :name="$item['icon']" /></span>{{ $item['label'] }}
                                        @if ($item['badge'])<span class="bq-count absolute top-1 right-1">{{ $item['badge']['text'] }}</span>@endif
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </x-ui.sheet>
@endif
