{{--
    Owner top bar (BQ-128, owner-portal.md §4.2): search, Catat booking, the public booking page link,
    the notification bell and the account menu. Data comes from GetOwnerShell; behaviour from
    resources/js/owner/ui.js (ownerSearch, ownerBell). "Catat booking" is the solid button only where the page says so
    with `$topbarPrimary`; elsewhere the page has its own main action and this one is tinted.
--}}
<header class="bq-topbar sticky top-0 z-40 flex h-bq-topbar items-center gap-2 px-3 md:bg-bq-background md:gap-3 md:px-5 owner-wide:px-bq-edge">
    <a href="{{ route('owner.dashboard') }}" class="flex items-center gap-2 md:hidden" aria-label="Beranda {{ $shell['business'] }}">
        <span class="grid size-11 place-items-center rounded-bq-control bg-white"><img src="{{ asset('logo_icon.png') }}" alt="" class="h-8 w-8.5 object-contain" width="34" height="32"></span>
    </a>

    @if ($shell['canSearch'])
        <div
            class="relative min-w-0 flex-1 max-w-100"
            x-data="ownerSearch(@js(route('owner.search')))"
            x-on:keydown.escape="close()"
            x-on:click.outside="close()"
        >
            <label for="owner-search" class="sr-only">Cari booking atau pelanggan</label>
            <div class="flex items-center gap-2 rounded-bq-control border border-transparent bg-bq-surface px-3.5 transition-colors hover:border-bq-border focus-within:border-bq-primary focus-within:ring-2 focus-within:ring-bq-primary/20">
                <x-owner.icon name="search" class="size-5 text-bq-text-muted" />
                <input
                    id="owner-search"
                    type="search"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="owner-search-results"
                    x-bind:aria-expanded="open ? 'true' : 'false'"
                    x-bind:aria-activedescendant="activeId"
                    autocomplete="off"
                    maxlength="100"
                    placeholder="Cari booking atau pelanggan"
                    x-bind:placeholder="window.innerWidth < 768 ? 'Cari' : 'Cari booking atau pelanggan'"
                    x-model="query"
                    x-on:input="close()"
                    x-on:input.debounce.300ms="search()"
                    x-on:keydown.down.prevent="move(1)"
                    x-on:keydown.up.prevent="move(-1)"
                    x-on:keydown.enter.prevent="openSelection()"
                    x-on:keydown.tab="close()"
                    class="h-[42px] w-full min-w-0 border-0 bg-transparent p-0 text-sm text-bq-text placeholder:text-bq-text-subtle focus:outline-none focus:ring-0 max-md:text-base"
                >
            </div>

            <div
                id="owner-search-results"
                x-show="open"
                x-cloak
                role="listbox"
                aria-label="Hasil pencarian"
                class="bq-panel fixed inset-x-3 top-bq-topbar z-50 max-h-[70vh] overflow-y-auto p-2 shadow-bq md:absolute md:inset-x-0 md:top-full md:mt-2 md:max-h-120 md:min-w-90"
            >
                <p x-show="loading" class="px-3 py-2 text-sm text-bq-text-muted" role="status">Mencari…</p>
                <p x-show="!loading && failed" class="px-3 py-2 text-sm text-bq-danger" role="alert">Pencarian gagal. Coba lagi.</p>
                <p x-show="!loading && !failed && results.bookings.length === 0 && results.customers.length === 0" class="px-3 py-2 text-sm text-bq-text-muted">Tidak ada yang cocok. Coba nama, nomor telepon atau kode booking.</p>

                <template x-if="results.bookings.length">
                    <div role="group" aria-label="Booking">
                        <p class="px-3 pb-1 pt-2 text-bq-small font-medium text-bq-text-muted">Booking</p>
                        <template x-for="(booking, index) in results.bookings" x-bind:key="booking.code">
                            <button type="button" role="option" tabindex="-1" :id="'owner-search-option-' + index"
                                :aria-selected="activeIndex === index" :class="{ 'bg-bq-primary-light': activeIndex === index }"
                                x-on:click="choose(booking, 'booking')" class="flex w-full items-center gap-3 rounded-bq-control px-2 py-1.5 text-left hover:bg-bq-background">
                                <img x-bind:src="booking.picture" alt="" class="size-10 shrink-0 rounded-[10px] bg-bq-primary-light object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold text-bq-ink"><template x-for="(part, at) in marked(booking.customer)" x-bind:key="at"><span x-text="part" x-bind:class="at === 1 && 'rounded-[4px] bg-bq-primary-border'"></span></template></span>
                                    <span class="block truncate text-bq-small text-bq-text-muted" :title="booking.code"><span x-text="booking.date"></span> <span x-text="booking.time"></span></span>
                                </span>
                                <span class="shrink-0 text-bq-small text-bq-text-muted" x-text="booking.status.label"></span>
                            </button>
                        </template>
                    </div>
                </template>

                <template x-if="results.customers.length">
                    <div role="group" aria-label="Pelanggan">
                        <p class="px-3 pb-1 pt-2 text-bq-small font-medium text-bq-text-muted">Pelanggan</p>
                        <template x-for="(customer, index) in results.customers" x-bind:key="customer.name + customer.phone">
                            <button type="button" role="option" tabindex="-1" :id="'owner-search-option-' + (results.bookings.length + index)"
                                :aria-selected="activeIndex === results.bookings.length + index" :class="{ 'bg-bq-primary-light': activeIndex === results.bookings.length + index }"
                                x-on:click="choose(customer, 'customer')" class="flex w-full items-center gap-3 rounded-bq-control px-2 py-1.5 text-left hover:bg-bq-background">
                                <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-[10px] bg-bq-primary-light text-bq-small font-bold text-bq-primary" x-text="customer.name.split(' ').map((word) => word[0]).join('').slice(0, 2).toUpperCase()"></span>
                                <span class="min-w-0"><span class="block font-bold text-bq-ink"><template x-for="(part, at) in marked(customer.name)" x-bind:key="at"><span x-text="part" x-bind:class="at === 1 && 'rounded-[4px] bg-bq-primary-border'"></span></template></span>
                                <span class="block text-bq-small text-bq-text-muted" x-text="customer.phone"></span></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    @else
        <div class="flex-1"></div>
    @endif

    <div class="ml-auto flex shrink-0 items-center gap-1">
        @if ($shell['canWalkIn'])
            <a href="{{ route('owner.bookings.create') }}" id="owner-new-booking" data-shortcut="c" class="bq-btn {{ ($topbarPrimary ?? false) ? 'bq-btn-primary' : 'bq-btn-soft' }} hidden md:inline-flex" aria-label="Catat booking" title="Catat booking (C)">
                <x-owner.icon name="plus" class="size-4.5" />
                <span class="md:max-lg:hidden">Catat booking</span>
            </a>
        @endif

        @if ($shell['storefrontUrl'])
            <a href="{{ $shell['storefrontUrl'] }}" target="_blank" rel="noopener" class="hidden size-11 place-items-center rounded-bq-control text-bq-ink hover:bg-bq-surface md:grid" title="Buka halaman booking">
                <x-owner.icon name="external" />
                <span class="sr-only">Buka halaman booking (tab baru)</span>
            </a>
        @endif

        <div
            id="owner-notification-bell"
            class="relative"
            x-data="ownerBell({ listUrl: @js(route('owner.notifications')), readAllUrl: @js(route('owner.notifications.read-all')), readUrl: @js(route('owner.notifications.read', ['id' => '__ID__'])), unread: {{ (int) $shell['unreadCount'] }} })"
            x-on:keydown.escape="open = false"
            x-on:click.outside="open = false"
        >
            <button type="button" x-on:click="toggle()" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="owner-notification-list" class="relative grid size-11 place-items-center rounded-bq-control text-bq-ink hover:bg-bq-surface">
                <x-owner.icon name="bell" />
                <span class="sr-only">Notifikasi</span>
                <span x-show="unread > 0" x-cloak class="absolute right-2.5 top-2.5 size-2.5 rounded-full ring-2 ring-bq-background bg-bq-accent max-md:ring-bq-primary-light" aria-hidden="true"></span>
                <span class="sr-only" x-text="unread + ' belum dibaca'"></span>
            </button>

            <div id="owner-notification-list" x-show="open" x-cloak class="bq-panel z-50 overflow-clip shadow-bq max-md:fixed max-md:inset-x-3 max-md:top-bq-topbar md:absolute md:right-0 md:top-full md:mt-2 md:w-104">
                <div class="flex min-h-14 items-center justify-between gap-3 px-4">
                    <p class="text-bq-section text-bq-ink">Notifikasi</p>
                    <button type="button" x-show="unread > 0" x-on:click="markAllRead()" class="bq-link min-h-11 cursor-pointer">Tandai semua dibaca</button>
                </div>
                <p x-show="loading" class="border-t border-bq-border px-4 py-6 text-center text-bq-text-muted" role="status">Memuat…</p>
                <p x-show="!loading && items.length === 0" class="border-t border-bq-border px-4 py-6 text-center text-bq-text-muted">Belum ada notifikasi.</p>
                <ul class="max-h-96 overflow-y-auto">
                    <template x-for="item in items" x-bind:key="item.id">
                        <li>
                            <button type="button" x-on:click="openItem(item)" class="flex w-full cursor-pointer items-start gap-3 border-t border-bq-border px-4 py-3 text-left hover:bg-bq-background">
                                <span class="grid size-10 shrink-0 place-items-center rounded-bq-control" aria-hidden="true" x-bind:class="['refund', 'paket'].includes(item.category) ? 'bg-bq-warning-bg text-bq-warning' : 'bg-bq-primary-light text-bq-primary'">
                                    @foreach (['booking' => 'calendar', 'refund' => 'card', 'pencairan' => 'wallet', 'paket' => 'tag', 'lain' => 'bell'] as $category => $icon)<x-owner.icon :name="$icon" class="size-5" x-show="item.category === '{{ $category }}'" />@endforeach
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex justify-between gap-3"><span class="text-bq-ink" x-bind:class="item.is_read ? 'font-medium' : 'font-bold'" x-text="item.title"></span><span class="flex shrink-0 items-center gap-2 text-bq-small text-bq-text-muted"><span x-text="item.created_at"></span><span x-show="!item.is_read" class="size-2 rounded-full bg-bq-primary"><span class="sr-only">belum dibaca</span></span></span></span>
                                    <span class="line-clamp-2 text-bq-text-muted" x-text="item.message" x-bind:title="item.message"></span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>
                <a href="{{ route('owner.notifications') }}" class="bq-link flex min-h-12 items-center justify-center border-t border-bq-border">Lihat semua</a>
            </div>
        </div>

        <div class="relative" x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false">
            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="owner-account-menu" class="grid size-11 place-items-center rounded-bq-control">
                <span class="grid size-10 place-items-center rounded-bq-control bg-bq-primary-light max-md:bg-bq-surface text-bq-body font-bold text-bq-primary hover:bg-bq-primary-border" aria-hidden="true">{{ $shell['user']['initial'] }}</span>
                <span class="sr-only">Menu akun</span>
            </button>
            <div id="owner-account-menu" x-show="open" x-cloak class="bq-panel absolute right-0 top-full z-50 mt-2 w-66 overflow-clip shadow-bq">
                <div class="flex items-center gap-3 bg-bq-primary-light px-4 py-3.5">
                    <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-surface font-bold text-bq-primary">{{ $shell['user']['initial'] }}</span>
                    <div class="min-w-0">
                        <p class="truncate font-bold text-bq-ink" title="{{ $shell['user']['name'] }}">{{ $shell['user']['name'] }}</p>
                        <p class="text-bq-small text-bq-text-muted">{{ $shell['user']['role'] }}, {{ $shell['business'] }}</p>
                    </div>
                </div>
                <div class="grid p-2">
                    @if ($shell['canManageAccount'])
                        <a href="{{ route('owner.settings', ['tab' => 'account']) }}" class="flex min-h-11 items-center gap-3 rounded-bq-control px-3 text-bq-ink hover:bg-bq-background"><x-owner.icon name="settings" class="size-5" />Pengaturan akun</a>
                    @endif
                    @if ($shell['canManagePlan'])
                        <a href="{{ route('owner.subscription') }}" class="flex min-h-11 items-center gap-3 rounded-bq-control px-3 text-bq-ink hover:bg-bq-background"><x-owner.icon name="card" class="size-5" />Paket & Tagihan</a>
                    @endif
                    @if ($shell['storefrontUrl'])
                        <a href="{{ $shell['storefrontUrl'] }}" target="_blank" rel="noopener" class="flex min-h-11 items-center gap-3 rounded-bq-control px-3 text-bq-ink hover:bg-bq-background"><x-owner.icon name="external" class="size-5" />Buka halaman booking<span class="sr-only"> (tab baru)</span></a>
                    @endif
                    <button type="button" x-on:click="open = false; $dispatch('open-dialog', { id: 'owner-shortcuts', trigger: $el })" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-bq-control px-3 text-left text-bq-ink hover:bg-bq-background max-md:hidden"><x-owner.icon name="keyboard" class="size-5" />Pintasan keyboard</button>
                    <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-bq-border pt-1">
                        @csrf
                        <button type="submit" class="flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-bq-control px-3 text-left font-semibold text-bq-danger hover:bg-bq-danger-bg"><x-owner.icon name="logout" class="size-5" />Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
