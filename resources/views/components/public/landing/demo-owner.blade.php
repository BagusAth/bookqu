{{--
    The owner's side of the demo: ten menus drawn after the real portal, over the same bookings as the phone. State in
    demo.js; `data-part` names what the story presses or lights. On a phone the menus become the app's bottom bar.
--}}
@php
    $menus = [
        '' => ['home' => ['Beranda', 'dashboard'], 'calendar' => ['Kalender', 'calendar'], 'list' => ['Booking', 'bookings'], 'customers' => ['Pelanggan', 'customers']],
        'Bisnis saya' => ['services' => ['Layanan', 'services']],
        'Pemasaran' => ['page' => ['Halaman Booking', 'globe'], 'promo' => ['Promo', 'tag'], 'reviews' => ['Ulasan', 'star']],
        'Keuangan' => ['money' => ['Pembayaran', 'wallet'], 'report' => ['Laporan', 'chart']],
    ];
    $counts = ['list' => 'waiting.length', 'reviews' => 'unanswered'];
    $more = array_diff_key(array_merge(...array_values($menus)), array_flip(['home', 'calendar', 'list']));
    $colors = ['#5746D9' => 'Ungu', '#0369A1' => 'Biru', '#B45309' => 'Oranye', '#BE123C' => 'Merah', '#0F766E' => 'Hijau laut', '#4D7C0F' => 'Hijau daun', '#111827' => 'Hitam'];
    $fee = str_replace('.', ',', (string) config('payment.provider_fee_percent'));
@endphp

<div class="lp-demo-window">
    <div class="lp-own-brand"><img src="{{ asset('images/logo-icon.png') }}" alt="" width="32" height="32"><p class="min-w-0 max-lg:hidden"><b class="block leading-tight">BookQu</b><span class="block truncate text-bq-small text-bq-text-muted" x-text="$store.business.name"></span></p></div>
    <div class="lp-own-bar">
        <p x-ref="notice" role="status" x-bind:aria-live="acting ? 'off' : 'polite'" class="lp-demo-notice"><x-owner.icon name="bell" class="size-4.5 text-bq-primary" stroke-width="2" /><span x-text="notice"></span></p>
        <button type="button" x-on:click="recordNew()" class="lp-demo-small max-lg:hidden!" data-strong><x-owner.icon name="plus" class="size-4" stroke-width="2.5" />Catat booking</button>
    </div>
    <h3 class="lp-own-title"><span x-text="heading"></span><span x-show="view === 'home'" class="max-lg:hidden" x-text="`, ${runningCount || 'tidak ada'} sedang berlangsung`"></span></h3>

    <div role="group" aria-label="Menu pemilik" class="lp-demo-menu">
        @foreach ($menus as $group => $items)
            @if ($group)
                <p class="lp-own-group">{{ $group }}</p>
            @endif
            @foreach ($items as $key => [$label, $icon])
                <button type="button" x-on:click="open('{{ $key }}')" x-bind:aria-pressed="(view === '{{ $key }}').toString()" data-part="menu-{{ $key }}" class="lp-demo-item">
                    <x-owner.icon :name="$icon" class="size-4.5" /><span>{{ $label }}</span>
                    @isset($counts[$key])<span x-show="{{ $counts[$key] }}" x-text="{{ $counts[$key] }}" class="lp-own-count ml-auto"></span>@endisset
                </button>
            @endforeach
        @endforeach
    </div>

    <div class="lp-demo-body">
        <div x-ref="view" class="lp-demo-view" tabindex="0" role="region" aria-label="Isi menu">
            {{-- Beranda --}}
            <div x-show="view === 'home'" class="lp-own-stack">
                <div class="lp-own-two">
                    <div class="lp-own-card lp-own-now">
                        <div class="min-w-0 py-3.5 pl-4">
                            <p class="text-bq-small" x-text="running ? 'Berlangsung sekarang' : 'Sekarang'"></p>
                            <b class="bq-num block font-bq-display text-[27px] leading-tight" x-text="running ? `Sampai ${until(shownRunning)}` : 'Tidak ada sesi'"></b>
                            <p class="truncate" x-show="running"><b x-text="shownRunning.name"></b>, <span x-text="kind.rows[shownRunning.row]"></span></p>
                            <span class="lp-own-line mt-2" style="--track: #FFF; --fill: var(--color-bq-accent)"><i style="width: 17%"></i></span>
                        </div>
                        <img x-bind:src="pictureOf(shownRunning.row)" alt="">
                    </div>
                    <div class="lp-own-card px-4 pt-3 pb-1.5">
                        <h4>Perlu Anda <span class="lp-own-count" x-show="waiting.length + unanswered" x-text="waiting.length + unanswered"></span></h4>
                        <template x-for="booking in waiting.slice(0, 2)" x-bind:key="booking.id">
                            <div class="lp-own-row"><p class="min-w-0 grow"><b class="block truncate" x-text="`${booking.name}, ${hours[booking.hour]}`"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="booking.refund === 'requested' ? `Minta ${rupiah(booking.amount)} kembali` : 'Sudah selesai?'"></span></p>
                                <button type="button" x-on:click="panel = { type: 'booking', id: booking.id }" x-bind:data-part="booking.refund === 'requested' ? 'decide' : null" class="lp-demo-small" x-text="booking.refund === 'requested' ? 'Putuskan' : 'Tandai'"></button></div>
                        </template>
                        <div x-show="unanswered && waiting.length < 2" class="lp-own-row"><p class="min-w-0 grow"><b class="block truncate" x-text="`Ulasan dari ${shownReview.name}`"></b><span class="text-bq-small text-bq-text-muted">Belum dibalas</span></p><button type="button" x-on:click="open('reviews')" class="lp-demo-small">Balas</button></div>
                        <p x-show="waiting.length + unanswered === 0" class="py-4 text-bq-text-muted">Semua sudah beres.</p>
                    </div>
                </div>
                <div class="lp-own-card p-3.5">
                    <div class="mb-1.5 flex items-center justify-between"><h4>Papan hari ini</h4><button type="button" x-on:click="open('calendar')" class="cursor-pointer text-bq-small font-bold text-bq-primary underline-offset-4 hover:underline focus-visible:outline-3">Buka kalender</button></div>
                    <x-public.landing.demo-board :from="1" />
                </div>
                <div class="lp-own-card flex items-center justify-between gap-4 bg-bq-info-bg! px-4 py-2.5"><p>Uang hari ini<b class="bq-num block font-bq-display text-[26px] leading-tight" x-text="rupiah(shownIncome)"></b></p>
                    <p class="text-right"><b class="block" x-text="`${active.filter((booking) => booking.online).length} lewat link`"></b><span class="text-bq-text-muted" x-text="`${cash.length} dicatat sendiri`"></span></p></div>
            </div>

            {{-- Kalender --}}
            <div x-show="view === 'calendar'" class="lp-own-stack">
                <div role="group" aria-label="Minggu ini" class="lp-own-week">
                    <template x-for="date in week" x-bind:key="date.full">
                        <button type="button" x-on:click="date.today || notToday()" x-bind:aria-pressed="date.today.toString()" x-bind:aria-label="`${date.full}, terisi ${date.filled}%`"><span x-text="date.name"></span><b class="bq-num" x-text="date.number"></b><span class="lp-own-line" x-bind:style="{ '--fill': date.filled > 80 ? 'var(--color-bq-accent)' : null }"><i x-bind:style="{ width: `${date.filled}%` }"></i></span><span class="text-[12px] text-bq-text-muted max-lg:hidden" x-text="`${date.filled}%`"></span></button>
                    </template>
                </div>
                <div class="lp-own-card lp-own-tall p-3.5 max-lg:bg-transparent! max-lg:p-0! max-lg:shadow-none!">
                    <x-public.landing.demo-board />
                    <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-bq-small text-bq-text-muted" aria-hidden="true">
                        @foreach (['now' => 'berlangsung', 'taken' => 'berikutnya', 'wait' => 'belum ditutup', 'own' => 'booking dari HP'] as $state => $label)
                            <span class="inline-flex items-center gap-1.5"><i class="lp-own-key" data-state="{{ $state }}"></i>{{ $label }}</span>
                        @endforeach
                    </p>
                </div>
            </div>

            {{-- Booking --}}
            <div x-show="view === 'list'" class="lp-own-stack">
                <div role="group" aria-label="Saring booking" class="lp-own-tabs">
                    @foreach (['all' => 'Semua', 'action' => 'Perlu tindakan', 'coming' => 'Mendatang', 'done' => 'Selesai'] as $key => $label)
                        <button type="button" x-on:click="filter = '{{ $key }}'" x-bind:aria-pressed="(filter === '{{ $key }}').toString()">{{ $label }}@if ($key === 'action')<span class="lp-own-count" x-show="waiting.length" x-text="waiting.length"></span>@endif</button>
                    @endforeach
                </div>
                <template x-for="booking in ['all', 'action'].includes(filter) ? waiting : []" x-bind:key="booking.id">
                    <div class="lp-own-card flex flex-wrap items-center gap-x-3 gap-y-2 bg-bq-accent-bg! px-4 py-2.5">
                        <img x-bind:src="pictureOf(booking.row)" alt="" class="lp-own-pic">
                        <p class="min-w-0 grow"><b class="block" x-text="`${booking.name}, pukul ${hours[booking.hour]}`"></b><span class="text-bq-small" x-text="booking.refund === 'requested' ? `Minta ${rupiah(booking.amount)} kembali` : 'Jamnya sudah lewat. Apakah datang?'"></span></p>
                        <span class="flex gap-2"><button type="button" x-show="booking.refund === 'requested'" x-on:click="panel = { type: 'booking', id: booking.id }" class="lp-demo-small" data-strong>Putuskan</button>
                            <button type="button" x-show="booking.refund !== 'requested'" x-on:click="mark(booking, 'completed')" class="lp-demo-small" data-strong>Selesai</button>
                            <button type="button" x-show="booking.refund !== 'requested'" x-on:click="mark(booking, 'no_show')" class="lp-demo-small">Tidak datang</button></span>
                    </div>
                </template>
                <div class="lp-own-card overflow-hidden">
                    <template x-for="booking in listed" x-bind:key="booking.id">
                        <button type="button" x-on:click="panel = { type: 'booking', id: booking.id }" class="lp-demo-row">
                            <b class="bq-num w-11 shrink-0 font-bq-display text-base" x-text="hours[booking.hour]"></b><img x-bind:src="pictureOf(booking.row)" alt="" class="lp-own-pic">
                            <span class="min-w-0 grow"><b class="block truncate" x-text="booking.name"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="serviceAndRow(booking)"></span></span>
                            <span class="w-28 shrink-0 text-bq-text-muted max-xl:hidden" x-text="booking.method"></span><b class="bq-num w-20 shrink-0 font-bq-display text-base max-sm:hidden" x-text="rupiah(booking.amount)"></b>
                            <span class="shrink-0 text-right sm:w-28"><span class="lp-demo-badge" x-bind:data-tone="statusTone(booking)" x-text="statusText(booking)"></span></span>
                        </button>
                    </template>
                    <p x-show="listed.length === 0" class="px-4 py-7 text-center text-bq-text-muted" x-text="filter === 'action' ? (waiting.length ? 'Itu saja yang menunggu Anda.' : 'Semua sudah beres.') : 'Tidak ada booking di sini.'"></p>
                </div>
            </div>

            {{-- Pelanggan --}}
            <div x-show="view === 'customers'" class="lp-own-stack">
                <p class="lp-own-sub">Tetap berarti 3 booking atau lebih</p>
                <div class="lp-own-three">
                    <div class="lp-own-card lp-own-fact bg-bq-primary-light!"><p>Paling sering memesan<b x-text="customers[0]?.name"></b><span x-text="`${customers[0]?.visits} booking`"></span></p></div>
                    <div class="lp-own-card lp-own-fact bg-bq-info-bg!"><p>Datang berikutnya<b x-text="coming.find((booking) => booking.hour > 1)?.name ?? 'Belum ada'"></b><span x-text="`Hari ini, ${hours[coming.find((booking) => booking.hour > 1)?.hour] ?? 'selesai'}`"></span></p></div>
                    <div class="lp-own-card lp-own-fact bg-bq-accent-bg!"><p>Lama tidak datang<b>Putri</b><span>2 bulan lalu</span></p><button type="button" x-on:click="greet()" class="lp-demo-small">Sapa</button></div>
                </div>
                <div class="lp-own-card overflow-hidden">
                    <p class="flex gap-3 px-4 pt-3 pb-1.5 text-bq-small text-bq-text-muted" aria-hidden="true"><span class="grow">Pelanggan</span><span class="w-44 max-xl:hidden" x-text="`Datang, ${months[0]} sampai ${months[5]}`"></span><span class="w-14">Booking</span><span class="w-24 text-right max-sm:hidden">Total dibayar</span></p>
                    <template x-for="person in customers" x-bind:key="person.name">
                        <button type="button" x-on:click="panel = { type: 'booking', id: person.id }" class="lp-demo-row">
                            <span class="lp-own-face" aria-hidden="true" x-text="person.name.slice(0, 2).toUpperCase()"></span>
                            <span class="min-w-0 grow"><b class="block truncate" x-text="person.name"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="`Biasanya ${person.usual}`"></span></span>
                            <span class="flex w-44 shrink-0 gap-1 max-xl:hidden" aria-hidden="true"><template x-for="(count, index) in person.months" x-bind:key="index"><i class="lp-own-month bq-num" x-bind:data-heat="count" x-text="count || ''"></i></template></span>
                            <b class="bq-num w-14 shrink-0 font-bq-display text-lg" x-text="person.visits"></b><b class="bq-num w-24 shrink-0 text-right font-bq-display text-base max-sm:hidden" x-text="rupiah(person.spent)"></b>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Layanan --}}
            <div x-show="view === 'services'" class="lp-own-stack">
                <p class="lp-own-sub">Yang dimatikan langsung hilang dari halaman pelanggan</p>
                <div class="lp-own-three">
                    <template x-for="(item, index) in kind.services" x-bind:key="item.name">
                        <div class="lp-own-card lp-own-service" x-bind:data-off="hidden.includes(index) ? '' : null">
                            <img x-bind:src="pictureOf(index)" alt="">
                            <div class="min-w-0 p-3.5">
                                <p class="flex items-center justify-between gap-1"><b class="truncate text-bq-form tracking-tight" x-text="item.name" x-bind:title="item.name"></b><button type="button" role="switch" x-on:click="toggleService(index)" x-bind:aria-checked="(! hidden.includes(index)).toString()" x-bind:aria-label="`Tampilkan ${item.name}`" class="lp-demo-switch"></button></p>
                                <p class="text-bq-small text-bq-text-muted" x-text="hidden.includes(index) ? 'Tidak tampil' : isShared ? `${item.minutes} menit, ${kind.places} tempat` : `${item.minutes} menit`"></p>
                                <b class="bq-num mt-0.5 block font-bq-display text-xl" x-text="rupiah(item.price)"></b>
                                <p class="mt-1.5 flex justify-between gap-2 text-bq-small"><span class="truncate text-bq-text-muted">Minggu ini</span><b x-text="`${filledOf(index)}%`"></b></p>
                                <span class="lp-own-line mt-1" x-bind:data-series="index"><i x-bind:style="{ width: `${filledOf(index)}%` }"></i></span>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="lp-own-card flex items-center gap-3 px-4 py-3"><span class="lp-own-icon bg-bq-accent-bg"><x-owner.icon name="plus" class="size-5" stroke-width="2.25" /></span><p class="min-w-0 grow"><b class="block" x-text="`Tambahan: ${kind.extra.name}`"></b><span class="text-bq-small text-bq-text-muted">Ditawarkan saat pelanggan mengisi data</span></p><b class="bq-num font-bq-display text-lg max-sm:hidden" x-text="rupiah(kind.extra.price)"></b><button type="button" role="switch" x-on:click="toggleExtra()" x-bind:aria-checked="extraOn.toString()" x-bind:aria-label="`Tawarkan ${kind.extra.name}`" class="lp-demo-switch"></button></div>
            </div>

            {{-- Halaman Booking --}}
            <div x-show="view === 'page'" class="lp-own-stack">
                <p class="lp-own-sub">Yang Anda ubah langsung terlihat di HP pelanggan</p>
                <div class="lp-own-card p-4 lp-own-paint"><h4>Warna merek</h4>
                    <div role="group" aria-label="Warna halaman" class="lp-demo-colors">
                        @foreach ($colors as $color => $name)
                            <button type="button" x-on:click="paint('{{ $color }}')" x-bind:aria-pressed="(color === '{{ $color }}').toString()" data-part="color-{{ $color }}" aria-label="{{ $name }}" title="{{ $name }}" class="lp-demo-color" style="--swatch: {{ $color }}"><x-owner.icon name="check" class="size-5" stroke-width="3" /></button>
                        @endforeach
                    </div>
                </div>
                <div class="lp-own-card p-4 lp-own-looks"><h4>Gaya</h4>
                    <div role="group" aria-label="Gaya halaman" class="mt-2.5 grid grid-cols-3 gap-2.5">
                        @foreach (['modern' => 'Modern', 'rapi' => 'Rapi', 'tegas' => 'Tegas'] as $key => $label)
                            <button type="button" x-on:click="dress('{{ $key }}')" x-bind:aria-pressed="(look === '{{ $key }}').toString()" data-look="{{ $key }}" class="lp-own-look" x-bind:style="{ '--shop': color }">
                                <span><img x-bind:src="pictureOf({{ $loop->index }})" alt=""><i>Pesan</i></span>{{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="lp-own-card lp-demo-link flex items-center gap-4 bg-bq-primary-light! p-4"><span class="lp-own-qr"><x-owner.icon name="qr" class="size-14!" stroke-width="1.5" /></span><p class="min-w-0"><span class="text-bq-small">Link booking Anda</span><b class="block text-lg leading-snug tracking-tight break-words">bookqu.my.id/<wbr><span x-text="$store.business.slug"></span></b><span class="text-bq-small text-bq-text-muted">Tempel kode QR di kasir, atau bagikan ke pelanggan</span></p></div>
            </div>

            {{-- Promo --}}
            <div x-show="view === 'promo'" class="lp-own-stack">
                <p class="lp-own-sub">Potongan harga untuk pelanggan</p>
                <div class="lp-own-card lp-own-coupon" x-bind:data-on="promo ? '' : null">
                    <p aria-hidden="true">Diskon<b class="bq-num">10%</b></p>
                    <div class="flex min-w-0 items-center gap-3 px-4 py-4 sm:px-5"><p class="min-w-0 grow"><b class="block font-bq-display text-[28px] leading-tight" x-text="promoCode"></b>Semua layanan, setiap hari<span class="block text-bq-text-muted" x-text="promo ? 'Aktif, tampil di halaman pelanggan' : 'Belum aktif'"></span></p>
                        <button type="button" role="switch" x-on:click="togglePromo()" x-bind:aria-checked="promo.toString()" data-part="switch" aria-label="Aktifkan promo HEMAT10" class="lp-demo-switch"></button></div>
                </div>
                <div class="lp-own-card flex flex-wrap items-center gap-x-4 gap-y-2 bg-bq-info-bg! p-4"><span class="lp-own-icon bg-bq-surface bq-num font-bq-display font-bold">15.00</span><p class="min-w-0 grow basis-52"><b class="block">Jam paling sepi bulan ini</b><span class="text-bq-text-muted" x-text="quietPromo ? 'Potongan 20% untuk jam ini mulai besok' : 'Beri potongan khusus supaya ikut terisi'"></span></p><button type="button" x-on:click="toggleQuiet()" class="lp-demo-small" x-text="quietPromo ? 'Matikan' : 'Buat promo jam sepi'"></button></div>
                <div class="lp-own-card flex items-center gap-4 p-4"><p class="grow"><b class="block">Terpakai bulan ini</b><span class="text-bq-text-muted">Pelanggan yang memakai kodenya</span></p><b class="bq-num shrink-0 font-bq-display text-2xl" x-text="`${promoUsed} kali`"></b></div>
            </div>

            {{-- Ulasan --}}
            <div x-show="view === 'reviews'" class="lp-own-stack lp-own-side">
                <div class="lp-own-stack">
                    <template x-for="review in reviews" x-bind:key="review.id">
                        <div class="lp-own-card p-4">
                            <div class="flex items-center gap-3"><span class="lp-own-face" aria-hidden="true" x-text="review.name.slice(0, 2).toUpperCase()"></span><p class="min-w-0 grow"><b class="block" x-text="review.name"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="`${review.place}, ${review.when}`"></span></p><span class="lp-stars" role="img" x-bind:aria-label="`${review.stars} dari 5 bintang`" x-bind:style="{ '--stars': review.stars }"></span></div>
                            <p class="mt-2.5 text-bq-form" x-text="review.text"></p>
                            <p x-show="review.reply" class="mt-2.5 rounded-bq-control bg-bq-primary-light px-3.5 py-2.5"><b class="block text-bq-small text-bq-primary">Balasan Anda</b><span class="break-words" x-text="review.reply"></span></p>
                            <div x-show="! review.reply" class="mt-3 grid gap-2.5">
                                <div role="group" aria-label="Contoh balasan" class="flex flex-wrap gap-2">
                                    @foreach (['thanks' => 'Ucapkan terima kasih', 'sorry' => 'Minta maaf'] as $key => $label)
                                        <button type="button" x-on:click="suggest('{{ $key }}')" x-bind:aria-pressed="(replyKind === '{{ $key }}').toString()" class="lp-own-chip">{{ $label }}</button>
                                    @endforeach
                                </div>
                                <textarea x-model="reply" rows="2" maxlength="120" aria-label="Balasan Anda" class="w-full resize-none rounded-bq-control border border-bq-border-strong px-3 py-2 text-base font-medium focus-visible:outline-3 focus-visible:outline-bq-primary"></textarea>
                                <button type="button" x-on:click="sendReply(review)" x-bind:disabled="! reply.trim()" data-part="send-reply" class="lp-demo-small justify-self-start" data-strong>Kirim balasan</button>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="lp-own-card self-start bg-bq-primary-light! p-4">
                    <b class="bq-num block font-bq-display text-5xl leading-none">4,8</b>
                    <span class="lp-stars mt-1.5" style="--stars: 4.8; --star: 20px" aria-hidden="true"></span>
                    <p class="text-bq-small text-bq-text-muted">dari 26 ulasan</p>
                    <div class="mt-2.5 grid gap-1.5" aria-hidden="true">
                        @foreach ([5 => 21, 4 => 4, 3 => 1, 2 => 0, 1 => 0] as $stars => $total)
                            <p class="bq-num flex items-center gap-2 text-bq-small"><span>{{ $stars }}</span><span class="lp-own-line" style="--track: #FFF; --fill: var(--color-bq-accent)"><i style="width: {{ $total / 21 * 100 }}%"></i></span><span class="w-4 text-right">{{ $total }}</span></p>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Pembayaran --}}
            <div x-show="view === 'money'" class="lp-own-stack lp-own-side">
                <div class="lp-own-stack">
                    <div x-show="paidOut > 0" class="lp-own-card lp-own-balance">
                        <p>Sedang dicairkan ke rekening Anda</p><b class="bq-num" x-text="rupiah(paidOut)"></b>
                        <ol class="mt-3 grid grid-cols-3 gap-2 text-bq-small font-semibold">
                            @foreach (['Diajukan', 'Diperiksa tim BookQu', 'Ditransfer'] as $stage)
                                <li @class(['border-t-4 pt-1.5', 'border-bq-accent' => $loop->first, 'border-bq-surface text-bq-text-muted' => ! $loop->first])>{{ $stage }}</li>
                            @endforeach
                        </ol>
                    </div>
                    {{-- Nothing left after a payout is no news; the balance returns with the next online booking. --}}
                    <div x-show="paidOut === 0 || balance !== 0" class="lp-own-card lp-own-balance">
                        <p>Saldo Anda</p><b class="bq-num" x-text="rupiah(balance)"></b>
                        <p class="text-bq-small text-bq-text-muted" x-text="balance < 0 ? 'Minus karena uang yang dikembalikan sudah dicairkan. Booking online berikutnya menutupnya.' : 'Sudah dipotong biaya pembayaran'"></p>
                        <button type="button" x-on:click="payOut()" x-show="balance > 0" data-part="payout" class="lp-demo-small mt-3 h-12 px-6!" data-strong>Cairkan ke rekening</button>
                    </div>
                    <div class="lp-own-card overflow-hidden"><h4 class="px-4 pt-3 pb-2">Keluar masuk saldo</h4>
                        <template x-for="booking in movements" x-bind:key="booking.id">
                            <div class="lp-demo-row cursor-default! hover:bg-transparent!"><img x-bind:src="pictureOf(booking.row)" alt="" class="lp-own-pic"><span class="min-w-0 grow"><b class="block truncate" x-text="booking.name"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="`${booking.method}, ${hours[booking.hour]}`"></span></span><b class="bq-num shrink-0 font-bq-display text-base" x-bind:class="net(booking) > 0 && 'text-bq-data-text'" x-text="(net(booking) > 0 ? '+' : '') + rupiah(net(booking))"></b></div>
                        </template>
                    </div>
                </div>
                <div class="lp-own-stack">
                    <div class="lp-own-card p-4"><b>Dari Rp100.000 yang dibayar</b>
                        <span class="lp-own-split" aria-hidden="true"><i></i><i></i></span>
                        <p class="flex justify-between gap-2 text-bq-small"><span>Masuk saldo</span><b class="bq-num" x-text="rupiah(100000 - Math.ceil(1000 * providerPercent))"></b></p>
                        <p class="mt-1 flex justify-between gap-2 text-bq-small"><span>Biaya {{ $fee }}%</span><b class="bq-num" x-text="rupiah(Math.ceil(1000 * providerPercent))"></b></p>
                    </div>
                    <div class="lp-own-card bg-bq-accent-bg! p-4"><b>Tunai, langsung Anda terima</b><b class="bq-num block font-bq-display text-2xl" x-text="rupiah(cash.reduce((sum, booking) => sum + booking.amount, 0))"></b><p class="text-bq-small text-bq-text-muted" x-text="`${cash.length} booking, tidak masuk saldo`"></p></div>
                </div>
            </div>

            {{-- Laporan --}}
            <div x-show="view === 'report'" class="lp-own-stack">
                <div class="lp-own-two">
                    <div class="lp-own-card p-4"><p class="text-bq-small">Pendapatan bersih bulan ini</p><b class="bq-num block font-bq-display text-[28px] leading-tight" x-text="rupiah(monthIncome)"></b>
                        <div class="mt-2 flex h-28 items-end gap-1 tracking-tight sm:gap-1.5" role="img" x-bind:aria-label="weeks.map((amount, index) => `Minggu ${index + 1} ${millions(amount)}`).join(', ')">
                            <template x-for="(amount, index) in weeks" x-bind:key="index"><span class="flex h-full grow basis-0 flex-col justify-end text-center text-[12px]"><b class="bq-num font-bq-display text-sm" x-text="millions(amount)"></b><i class="my-1 rounded-t-bq-small rounded-b-[3px]" x-bind:class="index === 3 ? 'bg-bq-primary' : 'bg-bq-primary-border'" x-bind:style="{ height: `${amount / weeks[3] * 62}%` }"></i><span x-text="index === 3 ? 'Minggu ini' : `Minggu ${index + 1}`"></span></span></template>
                        </div>
                    </div>
                    <div class="lp-own-card p-4"><h4>Layanan paling menghasilkan</h4>
                        <template x-for="(item, index) in byService" x-bind:key="item.name">
                            <div class="mt-2.5 flex items-center gap-2.5"><img x-bind:src="pictureOf(index)" alt="" class="lp-own-pic"><div class="min-w-0 grow"><p class="flex justify-between gap-2 text-bq-small"><b class="truncate" x-text="item.name"></b><b class="bq-num" x-text="`${item.share}%`"></b></p><span class="lp-own-line my-1" x-bind:data-series="index"><i x-bind:style="{ width: `${item.share / byService[0].share * 100}%` }"></i></span><p class="bq-num text-bq-small text-bq-text-muted" x-text="rupiah(item.amount)"></p></div></div>
                        </template>
                    </div>
                </div>
                <div class="lp-own-card p-4" data-part="busiest"><p class="flex flex-wrap items-center justify-between gap-2"><b class="text-bq-form">Kapan ramai, kapan sepi</b><span class="lp-demo-badge" data-tone="now">Paling ramai Sabtu 19.00</span></p>
                    <div class="lp-own-heat" role="img" aria-label="Paling ramai Sabtu pukul 19.00. Pukul 15.00 di awal minggu paling sepi.">
                        <span></span>@foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)<b>{{ $day }}</b>@endforeach
                        <template x-for="cell in heatCells" x-bind:key="cell.key"><i x-bind:data-heat="cell.level" x-bind:data-hour="cell.hour" x-text="cell.text"></i></template>
                    </div>
                </div>
            </div>

            {{-- Lainnya, on a phone --}}
            <div x-show="view === 'more'" class="grid grid-cols-2 gap-2.5">
                @foreach ($more as $key => [$label, $icon])
                    <button type="button" x-on:click="open('{{ $key }}')" data-part="menu-{{ $key }}" class="lp-own-card lp-own-tile"><span @class(['lp-own-icon text-bq-primary', ['bg-bq-primary-light', 'bg-bq-info-bg', 'bg-bq-accent-bg'][$loop->index % 3]])><x-owner.icon :name="$icon" class="size-5" stroke-width="2" /></span><span>{{ $label }} @isset($counts[$key])<span x-show="{{ $counts[$key] }}" x-text="{{ $counts[$key] }}" class="lp-own-count"></span>@endisset</span></button>
                @endforeach
            </div>
        </div>

        {{-- One booking or one hour --}}
        <div x-show="panel" x-transition:enter="lp-demo-enter" x-transition:enter-start="lp-demo-enter-start" x-on:keydown.escape.window="panel = null" x-bind:data-type="opened ? 'booking' : 'hour'" role="group" aria-label="Rincian" x-ref="panel" class="lp-demo-panel">
            <div class="flex items-center justify-between gap-3"><p class="text-bq-section font-bold" x-text="openedPlace"></p>
                <button type="button" x-ref="closePanel" x-on:click="panel = null" aria-label="Tutup rincian" class="-mr-2 grid size-11 cursor-pointer place-items-center rounded-full hover:bg-bq-surface-2 focus-visible:outline-3 focus-visible:outline-bq-primary"><x-owner.icon name="x" class="size-5" /></button>
            </div>
            <template x-if="opened">
                <div class="grid gap-3">
                    <div class="flex items-center gap-3"><img x-bind:src="pictureOf(shownBooking.row)" alt="" class="lp-own-pic size-13!"><div class="min-w-0"><p class="truncate text-xl font-bold" x-text="shownBooking.name"></p><p class="truncate text-bq-text-muted" x-text="isShared ? `${serviceName(shownBooking)}, ${shownBooking.people} orang` : serviceName(shownBooking)"></p></div></div>
                    <p class="flex items-center justify-between gap-2"><span class="lp-demo-badge" x-bind:data-tone="statusTone(shownBooking)" x-text="statusText(shownBooking)"></span><span><span class="text-bq-text-muted" x-text="shownBooking.method"></span> <b class="bq-num" x-text="rupiah(shownBooking.amount)"></b></span></p>
                    <div x-show="shownBooking.refund === 'requested'" class="grid gap-2">
                        <button type="button" x-on:click="decideRefund(shownBooking, 100)" data-part="give-back" class="lp-demo-second" data-strong>Kembalikan 100%</button>
                        <button type="button" x-on:click="decideRefund(shownBooking, 50)" class="lp-demo-second">Kembalikan 50%</button>
                        <button type="button" x-on:click="decideRefund(shownBooking, 0)" class="lp-demo-second">Tolak</button>
                    </div>
                    <div x-show="shownBooking.status === 'paid' && shownBooking.refund !== 'requested' && shownBooking.hour < 1" class="grid gap-2">
                        <button type="button" x-on:click="mark(shownBooking, 'completed')" class="lp-demo-second" data-strong>Selesai</button>
                        <button type="button" x-on:click="mark(shownBooking, 'no_show')" class="lp-demo-second">Tidak datang</button>
                    </div>
                    <div x-show="shownBooking.status === 'paid' && shownBooking.refund !== 'requested' && shownBooking.hour > 1">
                        <p class="text-bq-small font-semibold" x-text="hours.some((_, index) => canMove(shownBooking, shownBooking.row, index)) ? 'Pindahkan ke' : 'Tidak ada jam lain yang cukup'"></p>
                        <div class="bq-num mt-2 flex flex-wrap gap-2">
                            <template x-for="(hour, index) in hours" x-bind:key="hour"><button type="button" x-show="canMove(shownBooking, shownBooking.row, index)" x-on:click="moveTo(index)" class="lp-demo-small" x-text="hour"></button></template>
                        </div>
                        <p class="mt-3 rounded-[14px] rounded-br-[4px] bg-bq-data-bg p-3 text-bq-small" x-text="`Halo ${shownBooking.name}, pengingat booking Anda di ${$store.business.name} hari ini pukul ${hours[shownBooking.hour]}. Sampai jumpa!`"></p>
                        <p class="mt-1.5 text-bq-small text-bq-text-muted">Pesan pengingat siap dikirim lewat WhatsApp Anda.</p>
                        <button type="button" x-on:click="decideRefund(shownBooking, 100)" class="lp-demo-second mt-3">Batalkan dan kembalikan uang</button>
                    </div>
                </div>
            </template>
            <div x-show="joined.length">
                <p class="text-bq-text-muted" x-text="panel && `${taken(panel.row, panel.hour)} dari ${kind.places} tempat terisi`"></p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <template x-for="booking in joined" x-bind:key="booking.id"><button type="button" x-on:click="panel = { type: 'booking', id: booking.id }" class="lp-demo-small" x-text="`${booking.name}, ${booking.people} orang`"></button></template>
                </div>
            </div>
            <div x-show="panel?.type === 'free' && isFree(panel.row, panel.hour)" class="lp-own-record">
                <label class="grid gap-1 text-bq-small font-semibold">Nama pelanggan
                    <input type="text" maxlength="18" autocomplete="off" x-model="cashName" x-on:keydown.enter.prevent="recordCash()" placeholder="Contoh: Joko" class="h-11.5 min-w-0 rounded-bq-control border border-bq-border-strong px-3 text-base font-medium focus-visible:outline-3 focus-visible:outline-bq-primary">
                </label>
                <button type="button" x-on:click="recordCash()" data-part="record" class="lp-demo-second" data-strong>Catat, bayar tunai</button>
                <button type="button" x-on:click="toggleClosed()" x-show="panel && at(panel.row, panel.hour).length === 0" class="lp-demo-second">Tutup jam ini</button>
            </div>
            <div x-show="panel?.type === 'closed'" class="grid gap-3">
                <p>Jam ini tidak bisa dipilih pelanggan.</p>
                <button type="button" x-on:click="toggleClosed()" class="lp-demo-second" data-strong>Buka lagi</button>
            </div>
        </div>
    </div>

    <div role="group" aria-label="Menu utama" class="lp-own-nav">
        @foreach (['home' => ['Beranda', 'dashboard'], 'calendar' => ['Kalender', 'calendar'], 'new' => ['Catat', 'plus'], 'list' => ['Booking', 'bookings'], 'more' => ['Lainnya', 'more']] as $key => [$label, $icon])
            <button type="button" x-on:click="{{ $key === 'new' ? 'recordNew()' : "open('$key')" }}" @if ($key !== 'new') x-bind:aria-pressed="({{ $key === 'more' ? "! ['home', 'calendar', 'list'].includes(view)" : "view === '$key'" }}).toString()" @endif data-part="{{ $key === 'new' ? 'new' : "menu-$key" }}"><span @class(['lp-own-plus' => $key === 'new'])><x-owner.icon :name="$icon" class="size-5" :stroke-width="$key === 'more' ? 4 : 2" /></span>{{ $label }}
                @if ($key === 'list')<span class="lp-own-count" x-show="waiting.length" x-text="waiting.length"></span>@elseif ($key === 'more')<span class="lp-own-count" x-show="unanswered" x-text="unanswered"></span>@endif</button>
        @endforeach
    </div>
</div>
