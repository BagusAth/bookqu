{{-- The owner's side of the demo: eight of the owner's menus over the same bookings as the phone. State in demo.js. --}}
@php
    $menus = [
        'home' => ['Beranda', 'dashboard', null], 'calendar' => ['Kalender', 'calendar', null], 'list' => ['Booking', 'bookings', null], 'customers' => ['Pelanggan', 'customers', 'Basic+'],
        'page' => ['Halaman Booking', 'globe', null], 'promo' => ['Promo', 'tag', 'Basic+'], 'money' => ['Pembayaran', 'wallet', null], 'report' => ['Laporan', 'chart', 'Basic+'],
    ];
    $colors = ['#5846DB' => 'Ungu', '#0B6B5D' => 'Hijau', '#B0305C' => 'Merah muda', '#1B1740' => 'Biru tua'];
@endphp

<div class="lp-demo-window">
    <p x-ref="notice" role="status" class="lp-demo-notice"><x-owner.icon name="bell" class="size-5 shrink-0" /><span x-text="notice"></span></p>

    <div role="group" aria-label="Menu pemilik" class="lp-demo-menu">
        @foreach ($menus as $key => [$label, $icon, $plan])
            <button type="button" x-on:click="open('{{ $key }}')" x-bind:aria-pressed="(view === '{{ $key }}').toString()" class="lp-demo-item">
                <x-owner.icon :name="$icon" class="size-5 shrink-0" /><span>{{ $label }}</span>
                @if ($key === 'list')
                    <span x-show="waiting.length" x-text="waiting.length" class="bq-num ml-auto grid size-5 place-items-center rounded-full bg-bq-accent text-bq-small font-bold text-bq-ink"></span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="lp-demo-body">
        <div class="lp-demo-view" tabindex="0" role="region" aria-label="Isi menu">
            @foreach ($menus as $key => [$label, $icon, $plan])
                @if ($plan)
                    <p x-show="view === '{{ $key }}'" class="float-right rounded-full bg-bq-primary-light px-3 py-1 text-bq-small font-bold text-bq-primary">Mulai paket {{ $plan }}</p>
                @endif
            @endforeach

            {{-- Beranda --}}
            <div x-show="view === 'home'">
                <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-bq-body text-bq-text-muted">Pendapatan hari ini <span class="rounded-full bg-bq-primary-light px-3 py-1 text-bq-small font-bold text-bq-primary">Mulai paket Basic+</span></p>
                <p class="bq-num font-bq-display text-[44px] leading-tight font-bold text-bq-data-text" x-text="rupiah(shownIncome)"></p>
                <p class="text-bq-body"><b x-text="active.length"></b> booking, <b x-text="active.filter((booking) => booking.online).length"></b> di antaranya lewat link</p>
                <div x-show="waiting.length" class="mt-5 rounded-[18px] bg-bq-accent/25 p-4">
                    <h3 class="font-bold">Perlu tindakan</h3>
                    <template x-for="booking in waiting" x-bind:key="booking.id">
                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                            <p class="grow text-bq-body"><b x-text="booking.name"></b><span x-text="booking.refund === 'requested' ? ` minta ${rupiah(booking.amount)} kembali` : `, pukul ${hours[booking.hour]}, sudah selesai?`"></span></p>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" x-show="booking.refund === 'requested'" x-on:click="decideRefund(booking, 100)" class="lp-demo-small" data-strong>Kembalikan 100%</button>
                                <button type="button" x-show="booking.refund === 'requested'" x-on:click="decideRefund(booking, 50)" class="lp-demo-small">50%</button>
                                <button type="button" x-show="booking.refund === 'requested'" x-on:click="decideRefund(booking, 0)" class="lp-demo-small">Tolak</button>
                                <button type="button" x-show="booking.refund !== 'requested'" x-on:click="mark(booking, 'completed')" class="lp-demo-small" data-strong>Selesai</button>
                                <button type="button" x-show="booking.refund !== 'requested'" x-on:click="mark(booking, 'no_show')" class="lp-demo-small">Tidak datang</button>
                            </div>
                        </div>
                    </template>
                </div>
                <h3 class="mt-6 font-bold">Berikutnya</h3>
                <template x-for="booking in coming.slice(0, 5)" x-bind:key="booking.id">
                    <button type="button" x-on:click="panel = { type: 'booking', id: booking.id }" class="lp-demo-row">
                        <b class="bq-num w-12 shrink-0" x-text="hours[booking.hour]"></b><span class="w-20 shrink-0 truncate font-semibold" x-text="booking.name"></span>
                        <span class="grow truncate text-bq-text-muted max-sm:invisible" x-text="kind.places ? serviceName(booking) : `${serviceName(booking)}, ${kind.rows[booking.row]}`"></span>
                        <span class="lp-demo-badge" x-bind:class="statusClass(booking)" x-text="statusText(booking)"></span>
                    </button>
                </template>
            </div>

            {{-- Kalender --}}
            <div x-show="view === 'calendar'">
                <div class="lp-demo-grid text-bq-small font-bold"><span></span><template x-for="row in kind.rows" x-bind:key="row"><span class="truncate pb-1 text-center" x-text="row"></span></template></div>
                <template x-for="(hour, column) in hours" x-bind:key="hour">
                    <div class="lp-demo-grid mt-1.5">
                        <span class="bq-num self-center text-bq-small font-semibold text-bq-text-muted" x-bind:class="column === 1 && 'text-bq-ink! font-bold'" x-text="hour"></span>
                        <template x-for="(row, index) in kind.rows" x-bind:key="row">
                            <button type="button" x-on:click="openCell(index, column)" x-bind:data-cell="`${index}-${column}`" x-bind:data-state="cellState(index, column)" x-bind:disabled="column < 2 && at(index, column).length === 0"
                                x-bind:data-hint="(hint === 'walkin' && isFree(index, column)) || (hint === 'move' && column > 1 && at(index, column).length > 0)"
                                x-bind:aria-label="`${hour}, ${row}, ${cellText(index, column) || 'sudah lewat'}`" class="lp-demo-cell">
                                <span class="block truncate font-bold max-sm:hidden" x-text="cellText(index, column)"></span>
                                <span class="block truncate font-bold sm:hidden" x-text="cellShort(index, column)"></span>
                                <span class="block truncate text-bq-small font-medium opacity-80 max-sm:hidden" x-text="cellNote(index, column)"></span>
                            </button>
                        </template>
                    </div>
                </template>
                <p class="mt-3 text-bq-small text-bq-text-muted">Tekan jam kosong untuk mencatat atau menutupnya. Tekan booking untuk mengubahnya.</p>
            </div>

            {{-- Booking --}}
            <div x-show="view === 'list'">
                <div role="group" aria-label="Saring booking" class="flex flex-wrap gap-2">
                    @foreach (['all' => 'Semua', 'action' => 'Perlu tindakan', 'coming' => 'Mendatang', 'done' => 'Selesai'] as $key => $label)
                        <button type="button" x-on:click="filter = '{{ $key }}'" x-bind:aria-pressed="(filter === '{{ $key }}').toString()" class="lp-demo-small">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="mt-3">
                    <template x-for="booking in listed" x-bind:key="booking.id">
                        <button type="button" x-on:click="panel = { type: 'booking', id: booking.id }" class="lp-demo-row">
                            <b class="bq-num w-12 shrink-0" x-text="hours[booking.hour]"></b><span class="w-20 shrink-0 truncate font-semibold" x-text="booking.name"></span>
                            <span class="grow truncate text-bq-text-muted max-sm:hidden" x-text="booking.method"></span><span class="bq-num ml-auto shrink-0 max-sm:hidden" x-text="rupiah(booking.amount)"></span>
                            <span class="lp-demo-badge max-sm:ml-auto" x-bind:class="statusClass(booking)" x-text="statusText(booking)"></span>
                        </button>
                    </template>
                    <p x-show="listed.length === 0" class="py-8 text-center text-bq-text-muted">Tidak ada booking di sini.</p>
                </div>
            </div>

            {{-- Pelanggan --}}
            <div x-show="view === 'customers'">
                <h3 class="text-xl font-bold">Siapa yang sering datang</h3>
                <div class="mt-4">
                    <template x-for="person in customers" x-bind:key="person.id">
                        <button type="button" x-on:click="panel = { type: 'booking', id: person.id }" class="lp-demo-row">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-bq-primary-light font-bold text-bq-primary" x-text="person.name[0].toUpperCase()"></span>
                            <span class="w-20 shrink-0 truncate font-semibold" x-text="person.name"></span>
                            <span class="grow max-sm:hidden"><span class="block h-2.5 rounded-full bg-bq-data" x-bind:style="{ width: `${person.visits / 12 * 100}%` }"></span></span>
                            <span class="bq-num ml-auto shrink-0 text-bq-text-muted" x-text="`${person.visits} kunjungan`"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Halaman Booking --}}
            <div x-show="view === 'page'">
                <h3 class="text-xl font-bold">Warna halaman booking</h3>
                <p class="mt-1 text-bq-body text-bq-text-muted">Pilih satu, lalu lihat HP pelanggan berubah.</p>
                <div role="group" aria-label="Warna halaman" class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($colors as $color => $name)
                        <button type="button" x-on:click="paint('{{ $color }}')" x-bind:aria-pressed="(color === '{{ $color }}').toString()" x-bind:data-hint="hint === 'color'" class="lp-demo-color" style="--swatch: {{ $color }}">{{ $name }}</button>
                    @endforeach
                </div>
                <div class="mt-6 flex items-center gap-5 rounded-[18px] bg-bq-surface-2 p-5">
                    <x-owner.icon name="qr" class="size-20! shrink-0" stroke-width="1.5" />
                    <div class="min-w-0">
                        <p class="text-lg leading-snug font-bold break-words">bookqu.my.id/<span x-text="$store.business.slug"></span></p>
                        <p class="text-bq-body text-bq-text-muted">Bagikan link-nya, atau cetak kode QR dan posternya.</p>
                    </div>
                </div>
            </div>

            {{-- Promo --}}
            <div x-show="view === 'promo'">
                <h3 class="text-xl font-bold">Promo untuk pelanggan</h3>
                <div class="mt-5 flex items-center gap-4 rounded-[18px] border-2 border-dashed p-5" x-bind:class="promo ? 'border-bq-accent bg-bq-accent/20' : 'border-bq-border-strong'">
                    <div class="min-w-0 grow">
                        <p class="font-bq-display text-[32px] leading-none font-bold" x-text="promoCode"></p>
                        <p class="mt-2 text-bq-body">Potongan 10% untuk semua layanan</p>
                    </div>
                    <button type="button" role="switch" x-on:click="togglePromo()" x-bind:aria-checked="promo.toString()" x-bind:data-hint="hint === 'promo'" aria-label="Aktifkan promo HEMAT10" class="lp-demo-switch"></button>
                </div>
                <p class="mt-4 text-bq-body text-bq-text-muted" x-text="promo ? 'Aktif. Pelanggan bisa memakai kodenya sebelum membayar.' : 'Belum aktif. Nyalakan, lalu lihat HP pelanggan.'"></p>
            </div>

            {{-- Pembayaran --}}
            <div x-show="view === 'money'">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-bq-body text-bq-text-muted">Saldo yang bisa dicairkan</p>
                        <p class="bq-num font-bq-display text-[44px] leading-tight font-bold text-bq-data-text" x-text="rupiah(balance)"></p>
                        <p x-show="balance < 0" class="max-w-[36ch] text-bq-small text-bq-text-muted">Minus karena uang yang dikembalikan sudah dicairkan. Booking online berikutnya menutupnya.</p>
                    </div>
                    <button type="button" x-on:click="payOut()" x-bind:disabled="balance <= 0" x-bind:data-hint="hint === 'payout'" class="lp-demo-main mt-0! w-auto! px-6 disabled:opacity-50">Cairkan ke rekening</button>
                </div>
                <ol x-show="paidOut > 0" class="mt-4 grid grid-cols-3 gap-2 text-bq-small font-semibold">
                    @foreach (['Diajukan', 'Diperiksa tim BookQu', 'Ditransfer'] as $stage)
                        <li @class(['border-t-4 pt-2', 'border-bq-data' => $loop->first, 'border-bq-border-strong text-bq-text-muted' => ! $loop->first])>{{ $stage }}</li>
                    @endforeach
                </ol>
                <h3 class="mt-6 font-bold">Transaksi hari ini</h3>
                <template x-for="booking in [...bookings].reverse().slice(0, 6)" x-bind:key="booking.id">
                    <div class="lp-demo-row cursor-default! hover:bg-transparent!"><span class="w-20 shrink-0 truncate font-semibold" x-text="booking.name"></span><span class="grow truncate text-bq-text-muted" x-text="booking.method"></span><span class="bq-num shrink-0 font-semibold" x-text="booking.online ? (net(booking) > 0 ? '+' : '') + rupiah(net(booking)) : rupiah(stays(booking))"></span></div>
                </template>
                <p class="mt-3 text-bq-small text-bq-text-muted">Pembayaran online sudah dikurangi biaya pembayaran {{ str_replace('.', ',', (string) config('payment.provider_fee_percent')) }}%. Uang tunai langsung Anda terima, jadi tidak masuk saldo.</p>
            </div>

            {{-- Laporan --}}
            <div x-show="view === 'report'">
                <h3 class="text-xl font-bold">Paling ramai pukul <span x-text="busiest.hour"></span></h3>
                <p class="mt-1 text-bq-body text-bq-text-muted"><span x-text="busiest.total"></span> booking bulan ini</p>
                <div class="mt-5 flex h-48 items-end gap-2 sm:gap-3" role="img" x-bind:aria-label="busy.map((item) => `${item.hour} ${item.total} booking`).join(', ')">
                    <template x-for="item in busy" x-bind:key="item.hour">
                        <span class="flex h-full grow basis-0 flex-col justify-end gap-1.5 text-center text-bq-small"><span class="rounded-t-[10px] transition-[height] duration-500" x-bind:class="item.hour === busiest.hour ? 'bg-bq-data' : 'bg-bq-heat-2'" x-bind:style="{ height: `${item.total / busiest.total * 85}%` }"></span><span class="bq-num" x-text="item.hour"></span></span>
                    </template>
                </div>
                <h3 class="mt-6 font-bold">Pendapatan per layanan, hari ini</h3>
                <template x-for="item in byService" x-bind:key="item.name">
                    <div class="lp-demo-row cursor-default! hover:bg-transparent!"><span class="grow truncate" x-text="item.name"></span><b class="bq-num" x-text="rupiah(item.amount)"></b></div>
                </template>
            </div>
        </div>

        {{-- One booking or one hour --}}
        <div x-show="panel" x-transition:enter="lp-demo-enter" x-transition:enter-start="translate-x-full" x-on:keydown.escape.window="panel = null" role="group" aria-label="Rincian" class="lp-demo-panel">
            <div class="flex items-center justify-between gap-3"><p class="bq-num text-lg font-bold" x-text="openedPlace"></p>
                <button type="button" x-ref="closePanel" x-on:click="panel = null" aria-label="Tutup rincian" class="grid size-11 cursor-pointer place-items-center rounded-full hover:bg-bq-surface-2 focus-visible:outline-3 focus-visible:outline-bq-primary"><x-owner.icon name="x" class="size-5" /></button>
            </div>
            <template x-if="opened">
                <div class="mt-2 grid gap-3">
                    <div><p class="text-2xl font-bold" x-text="opened.name"></p><p class="text-bq-body text-bq-text-muted" x-text="kind.places ? `${serviceName(opened)}, ${opened.people} orang` : serviceName(opened)"></p></div>
                    <p class="flex justify-between text-bq-body"><span x-text="opened.method"></span><b class="bq-num" x-text="rupiah(opened.amount)"></b></p>
                    <p><span class="lp-demo-badge" x-bind:class="statusClass(opened)" x-text="statusText(opened)"></span></p>
                    <div x-show="opened.refund === 'requested'" class="grid gap-2">
                        <button type="button" x-on:click="decideRefund(opened, 100)" class="lp-demo-second" data-strong>Kembalikan 100%</button>
                        <button type="button" x-on:click="decideRefund(opened, 50)" class="lp-demo-second">Kembalikan 50%</button>
                        <button type="button" x-on:click="decideRefund(opened, 0)" class="lp-demo-second">Tolak</button>
                    </div>
                    <div x-show="opened.status === 'paid' && opened.refund !== 'requested' && opened.hour < 1" class="grid gap-2">
                        <button type="button" x-on:click="mark(opened, 'completed')" class="lp-demo-second" data-strong>Selesai</button>
                        <button type="button" x-on:click="mark(opened, 'no_show')" class="lp-demo-second">Tidak datang</button>
                    </div>
                    <div x-show="opened.status === 'paid' && opened.refund !== 'requested' && opened.hour > 1">
                        <p class="text-bq-small font-semibold" x-text="hours.some((_, index) => canMove(opened, opened.row, index)) ? 'Pindahkan ke' : 'Tidak ada jam lain yang cukup'"></p>
                        <div class="bq-num mt-2 flex flex-wrap gap-2">
                            <template x-for="(hour, index) in hours" x-bind:key="hour"><button type="button" x-show="canMove(opened, opened.row, index)" x-on:click="moveTo(index)" class="lp-demo-small" x-text="hour"></button></template>
                        </div>
                        <p class="mt-4 rounded-[14px] rounded-br-[4px] bg-bq-data-bg p-3 text-bq-small" x-text="`Halo ${opened.name}, pengingat booking Anda di ${$store.business.name} hari ini pukul ${hours[opened.hour]}. Sampai jumpa!`"></p>
                        <p class="mt-1.5 text-bq-small text-bq-text-muted">Pesan pengingat siap dikirim lewat WhatsApp Anda.</p>
                        <button type="button" x-on:click="decideRefund(opened, 100)" class="lp-demo-second mt-3">Batalkan dan kembalikan uang</button>
                    </div>
                </div>
            </template>
            <div x-show="joined.length" class="mt-2">
                <p class="text-bq-body text-bq-text-muted" x-text="panel && `${taken(panel.row, panel.hour)} dari ${kind.places} tempat terisi`"></p>
                <template x-for="booking in joined" x-bind:key="booking.id">
                    <button type="button" x-on:click="panel = { type: 'booking', id: booking.id }" class="lp-demo-row"><b class="grow truncate" x-text="booking.name"></b><span class="shrink-0 text-bq-text-muted" x-text="`${booking.people} orang`"></span><x-owner.icon name="chevron-right" class="size-4 shrink-0" /></button>
                </template>
            </div>
            <div x-show="panel?.type === 'free' && isFree(panel.row, panel.hour)" class="mt-4 grid gap-3">
                <label class="grid gap-1 text-bq-small font-semibold">Nama pelanggan
                    <input type="text" maxlength="18" autocomplete="off" x-model="cashName" x-on:keydown.enter.prevent="recordCash()" placeholder="Contoh: Joko" class="h-12 rounded-bq-control border border-bq-border-strong px-3 text-base font-medium focus-visible:outline-3 focus-visible:outline-bq-primary">
                </label>
                <button type="button" x-on:click="recordCash()" class="lp-demo-second" data-strong>Catat, bayar tunai</button>
                <button type="button" x-on:click="toggleClosed()" x-show="panel && at(panel.row, panel.hour).length === 0" class="lp-demo-second">Tutup jam ini</button>
            </div>
            <div x-show="panel?.type === 'closed'" class="mt-3 grid gap-3">
                <p class="text-bq-body">Jam ini tidak bisa dipilih pelanggan.</p>
                <button type="button" x-on:click="toggleClosed()" class="lp-demo-second" data-strong>Buka lagi</button>
            </div>
        </div>
    </div>
</div>
