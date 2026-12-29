{{--
    Owner top bar (BQ-128, owner-portal.md §4.2): search, Catat booking, the public booking page link,
    the notification bell and the account menu. Data comes from GetOwnerShell; behaviour from
    resources/js/owner/ui.js (ownerSearch, ownerBell). "Catat booking" is the solid button only where the page says so
    with `$topbarPrimary`; elsewhere the page has its own main action and this one is tinted.
--}}
<header class="bq-topbar sticky top-0 z-40 flex h-bq-topbar items-center gap-2 px-3 md:bg-bq-background md:gap-3 md:px-5">
    <a href="{{ route('owner.dashboard') }}" class="flex items-center gap-2 md:hidden" aria-label="Beranda {{ $shell['business'] }}">
        <span class="grid size-11 place-items-center rounded-bq-control bg-white"><img src="{{ asset('images/logo-icon.png') }}" alt="" class="h-8 w-8.5 object-contain" width="34" height="32"></span>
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
                class="bq-panel fixed inset-x-3 top-bq-topbar z-50 max-h-[min(70dvh,calc(100dvh-var(--spacing-bq-topbar)-0.75rem))] overflow-y-auto shadow-bq md:absolute md:inset-x-0 md:top-full md:mt-2 md:max-h-[min(32.5rem,calc(100dvh-var(--spacing-bq-topbar)-0.75rem))] md:min-w-104"
            >
                <div x-show="loading" class="p-4" role="status"><span class="sr-only">Mencari…</span><x-ui.skeleton :lines="3" /></div>
                <div x-show="!loading && failed" class="flex items-center gap-3 bg-bq-danger-bg p-4 text-bq-danger" role="alert"><x-owner.icon name="alert" class="size-5 shrink-0" /><p class="flex-1">Pencarian gagal. Periksa internet Anda.</p><button type="button" x-on:click="search()" class="bq-btn bq-btn-secondary bq-btn-sm">Coba lagi</button></div>
                <div x-show="!loading && !failed && results.bookings.length === 0 && results.customers.length === 0" class="flex items-center gap-3.5 p-4">
                    <span aria-hidden="true" class="grid size-12 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light text-bq-primary"><x-owner.icon name="search" /></span>
                    <div class="min-w-0"><p class="font-bold break-words text-bq-ink">Tidak ada “<span x-text="query.trim()"></span>”</p><p class="text-bq-text-muted">Coba nama, nomor HP, atau kode booking.</p></div>
                </div>

                <template x-if="results.bookings.length">
                    <div role="group" aria-label="Booking" class="p-2 not-first:border-t not-first:border-bq-border">
                        <p class="flex items-center gap-2 px-2 pt-1 pb-1.5 text-bq-small font-semibold text-bq-text-muted"><x-owner.icon name="bookings" class="size-4" />Booking</p>
                        <template x-for="(booking, index) in results.bookings" x-bind:key="booking.code">
                            <button type="button" role="option" tabindex="-1" :id="'owner-search-option-' + index"
                                :aria-selected="activeIndex === index" :class="{ 'bg-bq-primary-light': activeIndex === index }"
                                x-on:click="choose(booking, 'booking')" class="flex w-full items-center gap-3 rounded-bq-control px-2 py-2 text-left hover:bg-bq-background">
                                <img x-bind:src="booking.picture" alt="" class="size-10 shrink-0 rounded-bq-small bg-bq-primary-light object-cover">
                                <span class="min-w-0 flex-1">
                                    <span class="line-clamp-2 font-bold wrap-anywhere text-bq-ink" x-bind:title="booking.customer"><template x-for="(part, at) in marked(booking.customer)" x-bind:key="at"><span x-text="part" x-bind:class="at === 1 && 'rounded-[4px] bg-bq-primary-border'"></span></template></span>
                                    <span class="block truncate text-bq-small text-bq-text-muted" :title="booking.service + ', ' + booking.code" x-text="booking.service"></span>
                                </span>
                                <span class="grid shrink-0 justify-items-end text-bq-small">
                                    <span class="bq-num font-semibold text-bq-ink" x-text="booking.date + ', ' + booking.time"></span>
                                    <span class="flex items-center gap-1.5 text-bq-text-muted"><i aria-hidden="true" class="size-2 rounded-full" x-bind:class="{ success: 'bg-bq-data', warning: 'bg-bq-warning-dot', danger: 'bg-bq-danger', info: 'bg-bq-data' }[booking.status.tone] || 'bg-bq-disabled'"></i><span x-text="booking.status.label"></span></span>
                                </span>
                            </button>
                        </template>
                    </div>
                </template>

                <template x-if="results.customers.length">
                    <div role="group" aria-label="Pelanggan" class="p-2 not-first:border-t not-first:border-bq-border">
                        <p class="flex items-center gap-2 px-2 pt-1 pb-1.5 text-bq-small font-semibold text-bq-text-muted"><x-owner.icon name="customers" class="size-4" />Pelanggan</p>
                        <template x-for="(customer, index) in results.customers" x-bind:key="customer.name + customer.phone">
                            <button type="button" role="option" tabindex="-1" :id="'owner-search-option-' + (results.bookings.length + index)"
                                :aria-selected="activeIndex === results.bookings.length + index" :class="{ 'bg-bq-primary-light': activeIndex === results.bookings.length + index }"
                                x-on:click="choose(customer, 'customer')" class="flex w-full items-center gap-3 rounded-bq-control px-2 py-2 text-left hover:bg-bq-background">
                                <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-small bg-bq-primary-light text-bq-small font-bold text-bq-primary" x-text="initialsOf(customer.name)"></span>
                                <span class="min-w-0"><span class="line-clamp-2 font-bold wrap-anywhere text-bq-ink" x-bind:title="customer.name"><template x-for="(part, at) in marked(customer.name)" x-bind:key="at"><span x-text="part" x-bind:class="at === 1 && 'rounded-[4px] bg-bq-primary-border'"></span></template></span>
                                <span class="block text-bq-small text-bq-text-muted" x-text="customer.phone"></span></span>
                            </button>
                        </template>
                    </div>
                </template>

                <div x-show="! loading && results.more.length" class="grid border-t border-bq-border p-2">
                    <template x-for="link in results.more" x-bind:key="link.url">
                        <a x-bind:href="link.url" class="bq-link flex min-h-11 items-center px-2 font-semibold" x-text="link.label"></a>
                    </template>
                </div>
                <p x-show="! loading && entries.length" aria-hidden="true" class="sticky bottom-0 flex gap-4 border-t border-bq-border bg-bq-background px-4 py-2 text-bq-small text-bq-text-muted max-md:hidden"><span><b class="text-bq-ink">↑ ↓</b> pilih</span><span><b class="text-bq-ink">Enter</b> buka</span><span><b class="text-bq-ink">Esc</b> tutup</span></p>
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
            x-on:keydown.escape.window="if (open) { open = false; $refs.bell.focus() }"
            x-on:click.outside="open = false"
            x-on:focusout="if ($event.relatedTarget && ! $root.contains($event.relatedTarget)) open = false"
        >
            <button type="button" x-ref="bell" x-on:click="toggle()" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="owner-notification-list" class="relative grid size-11 place-items-center rounded-bq-control text-bq-ink hover:bg-bq-surface">
                <x-owner.icon name="bell" />
                <span class="sr-only">Notifikasi</span>
                <span x-show="unread > 0" x-cloak class="bq-num absolute top-1 right-0.5 min-w-4.5 rounded-full bg-bq-accent px-1 text-center text-xs leading-4.5 font-bold text-bq-ink ring-2 ring-bq-background max-md:ring-bq-primary-light" aria-hidden="true" x-text="unread > 9 ? '9+' : unread"></span>
                <span class="sr-only" x-text="unread + ' belum dibaca'"></span>
            </button>

            <div id="owner-notification-list" x-show="open" x-cloak class="bq-panel z-50 flex max-h-[calc(100dvh-var(--spacing-bq-topbar)-0.75rem)] flex-col overflow-clip shadow-bq max-md:fixed max-md:inset-x-3 max-md:top-bq-topbar md:absolute md:right-0 md:top-full md:mt-2 md:w-104">
                <div class="flex min-h-16 shrink-0 items-center gap-3 bg-bq-primary-light px-4 py-2.5">
                    <span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-primary"><x-owner.icon name="bell" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-bq-section text-bq-ink">Notifikasi</p>
                        <p class="text-bq-small text-bq-text-muted" x-text="unread > 0 ? unread + ' belum dibaca' : 'Semua sudah dibaca'"></p>
                    </div>
                    <button type="button" x-show="unread > 0" x-on:click="markAllRead()" class="bq-btn bq-btn-secondary bq-btn-sm"><x-owner.icon name="check" class="size-4" />Tandai dibaca</button>
                </div>
                <div x-show="loading" class="px-4 py-5" role="status"><span class="sr-only">Memuat notifikasi…</span><x-ui.skeleton :lines="4" /></div>
                <div x-show="!loading && items.length === 0" class="grid justify-items-center px-5 py-6 text-center">
                    <x-ui.rings icon="bell" x-show="loaded" />
                    <p class="mt-3 text-bq-section text-bq-ink" x-text="loaded ? 'Belum ada kabar' : 'Notifikasi belum bisa dimuat'"></p>
                    <p class="max-w-72 text-pretty text-bq-text-muted" x-text="loaded ? 'Kabar booking dan hal penting muncul di sini.' : 'Periksa internet Anda, lalu coba lagi.'"></p>
                    <button type="button" x-show="!loaded" x-on:click="refresh(false)" class="bq-btn bq-btn-secondary bq-btn-sm mt-3">Coba lagi</button>
                </div>
                <ul x-show="!loading && items.length" class="max-h-104 min-h-0 flex-1 overflow-y-auto p-2">
                    <template x-for="(item, index) in items" x-bind:key="item.id">
                        <li>
                            <p x-show="index === 0 || items[index - 1].day !== item.day" class="px-2.5 pt-2 pb-1 text-bq-small font-semibold text-bq-text-muted" x-text="item.day"></p>
                            <button type="button" x-on:click="openItem(item)" class="flex w-full cursor-pointer items-start gap-3 rounded-bq-control px-2.5 py-2.5 text-left hover:bg-bq-surface-2" x-bind:class="! item.is_read && 'bg-bq-background'">
                                <span class="relative grid size-10 shrink-0 place-items-center rounded-bq-control" aria-hidden="true"
                                    x-bind:class="item.needs_you && ! item.is_read ? 'bg-bq-warning-bg text-bq-warning' : (['refund', 'pencairan'].includes(item.category) ? 'bg-bq-success-bg text-bq-data' : 'bg-bq-primary-light text-bq-primary')">
                                    @foreach (['booking' => 'calendar', 'refund' => 'card', 'pencairan' => 'wallet', 'paket' => 'tag', 'lain' => 'bell'] as $category => $icon)<x-owner.icon :name="$icon" class="size-5" x-show="item.category === '{{ $category }}'" />@endforeach
                                    <span x-show="! item.is_read" class="absolute -top-1 -right-1 size-3 rounded-full border-2 border-bq-surface bg-bq-primary"></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-3"><span class="text-bq-ink" x-bind:class="item.is_read ? 'font-medium' : 'font-bold'" x-text="item.title"></span><span class="shrink-0 text-bq-small text-bq-text-muted" x-text="item.created_at" x-bind:title="item.created_at_dt"></span></span>
                                    <span class="line-clamp-2 text-bq-text-muted" x-text="item.message" x-bind:title="item.message"></span>
                                    <span x-show="item.needs_you && ! item.is_read" class="mt-1.5 inline-flex rounded-bq-tiny bg-bq-accent px-2 text-xs leading-5 font-bold text-bq-ink">Perlu Anda</span>
                                    <span x-show="! item.is_read" class="sr-only">Belum dibaca</span>
                                </span>
                            </button>
                        </li>
                    </template>
                </ul>
                <div class="flex shrink-0 gap-2 border-t border-bq-border bg-bq-background p-2.5">
                    <a href="{{ route('owner.notifications') }}" class="bq-btn bq-btn-secondary flex-1">Lihat semua</a>
                    @if ($shell['canManageAccount'])<a href="{{ route('owner.settings', ['tab' => 'notifications']) }}" class="bq-btn bq-btn-secondary bq-btn-icon" aria-label="Atur notifikasi" title="Atur notifikasi"><x-owner.icon name="settings" class="size-5" /></a>@endif
                </div>
            </div>
        </div>

        <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="if (open) { open = false; $refs.account.focus() }" x-on:click.outside="open = false"
            x-on:focusout="if ($event.relatedTarget && ! $root.contains($event.relatedTarget)) open = false">
            <button type="button" x-ref="account" x-on:click="open = !open" x-bind:aria-expanded="open ? 'true' : 'false'" aria-controls="owner-account-menu" class="grid size-11 place-items-center rounded-bq-control">
                <span class="grid size-10 place-items-center rounded-bq-control bg-bq-primary-light max-md:bg-bq-surface text-bq-body font-bold text-bq-primary hover:bg-bq-primary-border" aria-hidden="true">{{ $shell['user']['initial'] }}</span>
                <span class="sr-only">Menu akun</span>
            </button>
            @php $row = 'flex min-h-12 items-center gap-3 rounded-bq-control px-2.5 text-left text-bq-ink hover:bg-bq-background'; $rowIcon = 'grid size-9 shrink-0 place-items-center rounded-bq-small bg-bq-surface-2 text-bq-ink'; @endphp
            <div id="owner-account-menu" x-show="open" x-cloak class="bq-panel absolute right-0 top-full z-50 mt-2 max-h-[calc(100dvh-var(--spacing-bq-topbar)-0.75rem)] w-76 overflow-x-clip overflow-y-auto shadow-bq max-md:max-h-[calc(100dvh-var(--spacing-bq-topbar)-var(--spacing-bq-bottom-nav)-1.5rem)]">
                <div class="relative isolate overflow-clip bg-bq-primary-light px-4 pt-4 pb-3.5">
                    <span aria-hidden="true" class="absolute -top-14 -right-10 -z-10 size-36 rounded-full bg-bq-primary-border"></span>
                    <div class="flex items-center gap-3">
                        <span aria-hidden="true" class="grid size-13 shrink-0 place-items-center rounded-bq-panel bg-bq-primary font-bq-display text-xl font-bold text-bq-on-primary ring-3 ring-bq-surface">{{ $shell['user']['initial'] }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-bq-form font-bold text-bq-ink" title="{{ $shell['user']['name'] }}">{{ $shell['user']['name'] }}</p>
                            <p class="text-bq-small text-bq-text-muted">{{ $shell['user']['role'] }}, {{ $shell['business'] }}</p>
                        </div>
                    </div>
                    @if ($shell['plan'])
                        <a href="{{ route('owner.subscription') }}" class="mt-3.5 flex min-h-11 items-center gap-2.5 rounded-bq-control bg-bq-surface px-3 hover:ring-1 hover:ring-bq-primary">
                            <x-owner.icon name="card" class="size-5 text-bq-primary" />
                            <span class="font-bold text-bq-ink">{{ $shell['plan']['label'] }}</span>
                            <span @class(['ml-auto text-bq-small', 'rounded-bq-tiny bg-bq-accent px-1.5 font-bold text-bq-ink' => $shell['plan']['urgent'], 'text-bq-text-muted' => ! $shell['plan']['urgent']])>{{ $shell['plan']['line'] }}</span>
                            <x-owner.icon name="chevron-right" class="size-4 text-bq-text-muted" />
                            <span class="sr-only">Buka Paket & Tagihan</span>
                        </a>
                    @endif
                </div>
                <div class="grid p-2">
                    @if ($shell['canManageAccount'])
                        <a href="{{ route('owner.settings', ['tab' => 'account']) }}" class="{{ $row }}"><span class="{{ $rowIcon }}"><x-owner.icon name="user" class="size-5" /></span>Pengaturan akun</a>
                    @endif
                    @if ($shell['storefrontUrl'])
                        <a href="{{ $shell['storefrontUrl'] }}" target="_blank" rel="noopener" class="{{ $row }}"><span class="{{ $rowIcon }}"><x-owner.icon name="external" class="size-5" /></span>Buka halaman booking<span class="sr-only"> (tab baru)</span></a>
                    @endif
                    <button type="button" x-on:click="open = false; $dispatch('open-dialog', { id: 'owner-shortcuts', trigger: $el })" class="{{ $row }} cursor-pointer max-md:hidden"><span class="{{ $rowIcon }}"><x-owner.icon name="keyboard" class="size-5" /></span>Pintasan keyboard<kbd aria-hidden="true" class="ml-auto grid size-7 place-items-center rounded-bq-tiny border border-bq-border-strong bg-bq-background font-sans text-bq-small font-bold">?</kbd></button>
                    <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-bq-border pt-1">
                        @csrf
                        <button type="submit" class="flex min-h-12 w-full cursor-pointer items-center gap-3 rounded-bq-control px-2.5 text-left font-semibold text-bq-danger hover:bg-bq-danger-bg"><span class="grid size-9 shrink-0 place-items-center rounded-bq-small bg-bq-danger-bg"><x-owner.icon name="logout" class="size-5" /></span>Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
