{{--
    Owner top bar (BQ-128, owner-portal.md §4.2): search, Catat booking, the public booking page link,
    the notification bell and the account menu. Data comes from GetOwnerShell; behaviour from
    resources/js/owner/ui.js (ownerSearch, ownerBell).
--}}
<header class="sticky top-0 z-40 flex h-bq-topbar items-center gap-2 border-b border-bq-border bg-bq-surface px-3 md:gap-3 md:px-5 owner-wide:px-bq-edge">
    <a href="{{ route('owner.dashboard') }}" class="flex items-center gap-2 md:hidden" aria-label="Beranda {{ $shell['business'] }}">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-bq-primary-light"><img src="{{ asset('images/logo-icon.png') }}" alt="" class="h-7 w-7" width="28" height="28"></span>
    </a>

    @if ($shell['canSearch'])
        <div
            class="relative min-w-0 flex-1 max-w-120"
            x-data="ownerSearch(@js(route('owner.search')))"
            x-on:keydown.escape="close()"
            x-on:click.outside="close()"
        >
            <label for="owner-search" class="sr-only">Cari booking atau pelanggan</label>
            <div class="flex items-center gap-2 rounded-bq-control border border-transparent bg-bq-background px-3 transition-colors hover:border-bq-border focus-within:border-bq-primary focus-within:bg-bq-surface focus-within:ring-2 focus-within:ring-bq-primary/20">
                <x-owner.icon name="search" class="h-4 w-4 text-bq-text-muted" />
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
                    x-model="query"
                    x-on:input="close()"
                    x-on:input.debounce.300ms="search()"
                    x-on:keydown.down.prevent="move(1)"
                    x-on:keydown.up.prevent="move(-1)"
                    x-on:keydown.enter.prevent="openSelection()"
                    x-on:keydown.tab="close()"
                    class="h-9 w-full min-w-0 border-0 bg-transparent p-0 text-sm text-bq-text placeholder:text-bq-text-subtle focus:outline-none focus:ring-0 max-md:text-base"
                >
            </div>

            <div
                id="owner-search-results"
                x-show="open"
                x-cloak
                role="listbox"
                aria-label="Hasil pencarian"
                class="absolute left-0 right-0 top-full z-50 mt-2 max-h-96 overflow-y-auto bq-panel p-2 shadow-bq"
            >
                <p x-show="loading" class="px-3 py-2 text-sm text-bq-text-muted" role="status">Mencari…</p>
                <p x-show="!loading && failed" class="px-3 py-2 text-sm text-bq-danger" role="alert">Pencarian gagal. Coba lagi.</p>
                <p x-show="!loading && !failed && results.bookings.length === 0 && results.customers.length === 0" class="px-3 py-2 text-sm text-bq-text-muted">Tidak ada yang cocok.</p>

                <template x-if="results.bookings.length">
                    <div role="group" aria-label="Booking">
                        <p class="px-3 pb-1 pt-2 text-bq-small font-medium text-bq-text-muted">Booking</p>
                        <template x-for="(booking, index) in results.bookings" x-bind:key="booking.code">
                            <button type="button" role="option" tabindex="-1" :id="'owner-search-option-' + index"
                                :aria-selected="activeIndex === index" :class="{ 'bg-bq-primary-light': activeIndex === index }"
                                x-on:click="choose(booking, 'booking')" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-bq-surface-2">
                                <span class="min-w-0">
                                    <span class="block font-medium text-bq-text" x-text="booking.customer"></span>
                                    <span class="block truncate text-bq-text-muted" :title="booking.code + ' · ' + booking.date"><span x-text="booking.code"></span> · <span x-text="booking.date"></span> <span x-text="booking.time"></span></span>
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
                                x-on:click="choose(customer, 'customer')" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-bq-surface-2">
                                <span class="block font-medium text-bq-text" x-text="customer.name"></span>
                                <span class="block text-bq-text-muted" x-text="customer.phone"></span>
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
            <button
                type="button"
                id="owner-new-booking"
                x-data
                x-on:click="$dispatch('open-dialog', { id: 'owner-walkin-dialog', trigger: $el })"
                class="bq-btn bq-btn-sm hidden md:inline-flex {{ request()->routeIs('owner.dashboard', 'owner.calendar', 'owner.bookings', 'owner.customers') ? 'bq-btn-primary' : 'bq-btn-secondary' }}"
                aria-label="Catat booking"
                title="Catat booking"
            >
                <x-owner.icon name="plus" class="h-4 w-4" />
                <span class="md:max-lg:hidden">Catat booking</span>
            </button>
        @endif

        @if ($shell['storefrontUrl'])
            <a href="{{ $shell['storefrontUrl'] }}" target="_blank" rel="noopener" class="hidden rounded-lg p-2 text-bq-text-muted hover:bg-bq-surface-2 hover:text-bq-text md:inline-flex" title="Buka halaman booking">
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
            <button type="button" x-on:click="toggle()" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="owner-notification-list" class="relative rounded-lg p-2 text-bq-text-muted hover:bg-bq-surface-2 hover:text-bq-text">
                <x-owner.icon name="bell" />
                <span class="sr-only">Notifikasi</span>
                <span x-show="unread > 0" x-cloak class="absolute right-1.5 top-1.5 size-3 rounded-full border-2 border-bq-surface bg-bq-accent" aria-hidden="true"></span>
                <span class="sr-only" x-text="unread + ' belum dibaca'"></span>
            </button>

            <div id="owner-notification-list" x-show="open" x-cloak class="absolute right-0 top-full z-50 mt-2 w-80 max-w-[calc(100vw-1.5rem)] bq-panel shadow-bq">
                <div class="flex items-center justify-between border-b border-bq-border px-4 py-3">
                    <p class="text-sm font-semibold text-bq-text">Notifikasi</p>
                    <button type="button" x-show="unread > 0" x-on:click="markAllRead()" class="text-bq-small font-medium bq-link">Tandai semua dibaca</button>
                </div>
                <p x-show="loading" class="px-4 py-6 text-center text-sm text-bq-text-muted" role="status">Memuat…</p>
                <p x-show="!loading && items.length === 0" class="px-4 py-6 text-center text-sm text-bq-text-muted">Belum ada notifikasi.</p>
                <ul class="max-h-80 overflow-y-auto">
                    <template x-for="item in items" x-bind:key="item.id">
                        <li>
                            <button type="button" x-on:click="openItem(item)" class="block w-full border-b border-bq-border px-4 py-3 text-left hover:bg-bq-surface-2" x-bind:class="item.is_read ? '' : 'bg-bq-primary-light'">
                                <span class="block text-sm font-medium text-bq-text" x-text="item.title"></span>
                                <span class="mt-0.5 block text-sm text-bq-text-muted" x-text="item.message"></span>
                                <span class="mt-0.5 block text-xs text-bq-text-subtle" x-text="item.created_at"></span>
                            </button>
                        </li>
                    </template>
                </ul>
                <a href="{{ route('owner.notifications') }}" class="block px-4 py-3 text-center text-sm font-medium bq-link">Lihat semua</a>
            </div>
        </div>

        <div class="relative" x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false">
            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="owner-account-menu" class="flex items-center gap-2 rounded-lg p-1 hover:bg-bq-surface-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-bq-primary-light text-sm font-semibold text-bq-primary" aria-hidden="true">{{ $shell['user']['initial'] }}</span>
                <span class="hidden text-left md:block">
                    <span class="block max-w-40 truncate text-bq-label text-bq-text" title="{{ $shell['user']['name'] }}">{{ $shell['user']['name'] }}</span>
                    <span class="block text-bq-small text-bq-text-muted">{{ $shell['user']['role'] }}</span>
                </span>
                <span class="sr-only">Menu akun</span>
            </button>
            <div id="owner-account-menu" x-show="open" x-cloak class="absolute right-0 top-full z-50 mt-2 w-60 bq-panel p-2 shadow-bq">
                <div class="border-b border-bq-border px-3 pb-2 pt-1">
                    <p class="truncate text-sm font-medium text-bq-text" title="{{ $shell['user']['name'] }}">{{ $shell['user']['name'] }}</p>
                    <p class="text-bq-small text-bq-text-muted">{{ $shell['user']['role'] }} · {{ $shell['business'] }}</p>
                </div>
                @if ($shell['canManageAccount'])
                    <a href="{{ route('owner.settings', ['tab' => 'account']) }}" class="mt-1 block rounded-lg px-3 py-2 text-sm text-bq-text hover:bg-bq-surface-2">Pengaturan akun</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-bq-danger hover:bg-bq-danger-bg">
                        <x-owner.icon name="logout" class="h-4 w-4" />
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
