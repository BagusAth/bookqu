{{--
    The customer's side of the demo, drawn after the real booking pages: service, schedule, details, payment, ticket, and
    the reviews. State in demo.js; `data-part` names what the story presses or lights.
--}}
<div x-ref="phone" class="lp-demo-phone" x-bind:data-look="look" x-bind:style="{ '--shop': color }">
    <div x-ref="screen" class="lp-demo-screen">
        <div class="lp-hp-top">
            <svg class="lp-hp-lines" viewBox="0 0 190 130" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20 20l140-30 40 110-140 40zM90 4l40 112M62 68a26 22 0 1 0 52-14 26 22 0 1 0-52 14z"/></svg>
            <div class="lp-hp-head">
                <button type="button" x-show="['time', 'data', 'pay', 'review'].includes(step)" x-on:click="back()" x-bind:disabled="paying" aria-label="Kembali" class="lp-hp-back"><x-owner.icon name="chevron-left" class="size-5" stroke-width="2.25" /></button>
                <span x-show="step !== 'done'" class="lp-hp-logo" aria-hidden="true" x-text="initials"></span>
                <span x-show="step === 'done'" class="lp-hp-logo rounded-full!" aria-hidden="true">
                    <x-owner.icon name="check" class="size-5" stroke-width="3" x-show="shownOwn.status !== 'cancelled' && shownOwn.refund !== 'requested'" />
                    <x-owner.icon name="undo" class="size-5" stroke-width="2.5" x-show="shownOwn.status === 'cancelled' || shownOwn.refund === 'requested'" />
                </span>
                <p class="min-w-0">
                    <span class="block truncate text-[12.5px] leading-4" x-text="screenStep ? `Langkah ${screenStep} dari 3` : $store.business.name" x-bind:title="$store.business.name"></span>
                    <b x-ref="confirmed" tabindex="-1" class="block truncate text-[16.5px] leading-snug tracking-tight outline-none" x-text="screenTitle"></b>
                </p>
            </div>
            <div x-show="screenStep" class="lp-hp-bars" aria-hidden="true"><i x-bind:data-on="screenStep > 0"></i><i x-bind:data-on="screenStep > 1"></i><i x-bind:data-on="screenStep > 2"></i></div>
        </div>

        {{-- 1. Layanan --}}
        <div x-show="step === 'service'" class="lp-demo-step">
            <div x-show="promo" class="lp-hp-card flex items-center gap-3 bg-bq-accent! py-2.5!"><x-owner.icon name="tag" class="size-5" stroke-width="2" /><p class="text-bq-small"><b class="block text-bq-body">Potongan 10%</b>Pakai kode <span x-text="promoCode"></span></p></div>
            <template x-for="(item, index) in kind.services" x-bind:key="item.name">
                <button type="button" x-show="! hidden.includes(index)" x-on:click="chooseService(index)" x-bind:data-part="`service-${index}`" class="lp-hp-card lp-hp-service">
                    <img x-bind:src="pictureOf(index)" alt="">
                    <span class="flex items-center justify-between gap-2 px-3 pt-2 pb-2.5">
                        <span class="min-w-0"><b class="block truncate" x-text="item.name"></b><span class="text-bq-small text-bq-text-muted" x-text="`${item.minutes} menit`"></span></span>
                        <b class="bq-num shrink-0 font-bq-display text-lg text-(--shop)" x-text="rupiah(item.price)"></b>
                    </span>
                </button>
            </template>
            <p x-show="hidden.length === kind.services.length" class="lp-hp-card text-center text-bq-text-muted">Belum ada layanan yang bisa dipesan.</p>
            <button type="button" x-show="own" x-on:click="step = 'done'" class="lp-hp-second">Lihat reservasi saya</button>
        </div>

        {{-- 2. Jadwal, also to move a booking --}}
        <div x-show="step === 'time'" class="lp-demo-step">
            <div class="lp-hp-card lp-hp-item">
                <img x-bind:src="pictureOf(rowIsService ? rowIndex : serviceIndex)" alt="">
                <p class="min-w-0 grow"><b class="block truncate" x-text="service?.name"></b><span class="text-bq-small text-bq-text-muted" x-text="moving ? `Semula pukul ${hours[shownOwn.hour]}` : `${service?.minutes} menit per sesi`"></span></p>
                <button type="button" x-show="! moving" x-on:click="step = 'service'" class="lp-hp-link">Ganti</button>
            </div>
            <div x-show="! rowIsService" role="group" x-bind:aria-label="kind.row" class="lp-hp-card grid grid-cols-3 gap-1.5 p-2!">
                <template x-for="(row, index) in kind.rows" x-bind:key="row"><button type="button" x-on:click="chooseRow(index)" x-bind:aria-pressed="(rowIndex === index).toString()" x-text="row" class="lp-hp-choice"></button></template>
            </div>
            <div class="lp-hp-card lp-hp-dates p-1.5!">
                <div role="group" aria-label="Tanggal" class="lp-hp-days">
                    <template x-for="date in nextDays" x-bind:key="date.full">
                        <button type="button" x-on:click="otherDay = ! date.today" x-bind:aria-pressed="date.today.toString()" x-bind:aria-label="date.full"><span x-text="date.name"></span><b class="bq-num" x-text="date.number"></b><i aria-hidden="true"><i x-bind:style="{ width: `${date.filled}%` }"></i></i></button>
                    </template>
                </div>
                <p x-show="otherDay" class="px-2 pt-1 pb-1.5 text-center text-bq-small">Contoh ini memainkan hari ini saja.</p>
            </div>
            <div class="lp-hp-card">
                <p class="mb-2.5 flex items-center justify-between gap-2"><b class="truncate text-bq-form" x-text="today.short"></b><span class="lp-demo-badge" x-bind:data-tone="freeHours ? 'sure' : 'past'" x-text="freeHours ? `${freeHours} sesi tersedia` : 'Penuh'"></span></p>
                <div role="group" aria-label="Jam" class="lp-hp-hours">
                    <template x-for="(hour, index) in hours" x-bind:key="hour">
                        <button type="button" x-on:click="hourIndex = index" x-bind:disabled="! canPick(rowIndex, index)" x-bind:aria-pressed="(hourIndex === index).toString()" x-bind:data-part="`hour-${index}`" class="lp-hp-hour"><b class="bq-num" x-text="hour"></b><span x-text="hourNote(index)"></span></button>
                    </template>
                </div>
            </div>
        </div>
        <div x-show="step === 'time'" class="lp-hp-bottom">
            <p class="min-w-0"><span class="block truncate text-bq-small text-bq-text-muted" x-text="hourIndex === -1 ? (freeHours ? 'Belum ada jam' : 'Penuh hari ini') : moving ? `Semula ${hours[shownOwn.hour]}` : `1 sesi, ${today.short}`"></span><b class="lp-hp-total" x-text="hourIndex === -1 ? (freeHours ? 'Pilih jam' : 'Coba layanan lain') : moving ? `Ke ${hours[hourIndex]}` : rupiah(service?.price ?? 0)"></b></p>
            <button type="button" x-on:click="confirmTime()" x-bind:disabled="hourIndex === -1" data-part="next" class="lp-hp-main" x-text="moving ? 'Simpan' : 'Lanjutkan'"></button>
        </div>

        {{-- 3. Data --}}
        <div x-show="step === 'data'" class="lp-demo-step">
            <div class="lp-hp-card lp-hp-item">
                <img x-bind:src="pictureOf(rowIsService ? rowIndex : serviceIndex)" alt="">
                <p class="min-w-0 grow"><b class="block truncate" x-text="rowIsService ? service?.name : `${service?.name}, ${kind.rows[rowIndex]}`"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="hourIndex === -1 ? '' : `${today.name}, ${hours[hourIndex]} sampai ${endOf(hourIndex, service?.minutes ?? 60)}`"></span></p>
            </div>
            <div class="lp-hp-card">
                <b class="text-bq-form">Data pemesan</b>
                <label class="lp-hp-field">Nama lengkap<input type="text" maxlength="18" autocomplete="off" x-model="customer" placeholder="Contoh: Maya"></label>
            </div>
            <label x-show="extraOn" class="lp-hp-card lp-hp-check"><span class="grow"><b class="block" x-text="kind.extra.name"></b><span class="text-bq-small text-bq-text-muted" x-text="`${rupiah(kind.extra.price)}, opsional`"></span></span><input type="checkbox" x-model="withExtra"></label>
            <label x-show="promo" data-part="code" class="lp-hp-card lp-hp-check"><x-owner.icon name="tag" class="size-5 text-(--shop)" stroke-width="2" /><span class="grow"><b class="block" x-text="withPromo ? `${promoCode} dipakai` : `Pakai kode ${promoCode}`"></b><span class="text-bq-small text-bq-text-muted" x-text="withPromo ? `Hemat ${rupiah(discount)}` : 'Potongan 10%'"></span></span><input type="checkbox" x-model="withPromo"></label>
        </div>
        <div x-show="step === 'data'" class="lp-hp-bottom">
            <p><span class="block text-bq-small text-bq-text-muted"><span x-show="! discount">Total</span><s x-show="discount" x-text="rupiah(total + discount)"></s></span><b class="lp-hp-total" data-part="total" x-text="rupiah(total)"></b></p>
            <button type="button" x-on:click="step = 'pay'" data-part="to-pay" class="lp-hp-main">Ke pembayaran</button>
        </div>

        {{-- Bayar --}}
        <div x-show="step === 'pay'" class="lp-demo-step">
            <div class="lp-hp-card text-center">
                <span class="lp-hp-clock"><b class="bq-num font-bq-display text-xl">14.32</b></span>
                <p class="mt-1.5 text-bq-small text-bq-text-muted">Bayar sebelum waktunya habis</p>
                <p class="bq-num font-bq-display text-[32px] leading-tight font-bold" x-text="rupiah(total)"></p>
            </div>
            <div class="lp-hp-card lp-hp-item">
                <img x-bind:src="pictureOf(rowIsService ? rowIndex : serviceIndex)" alt="">
                <p class="min-w-0"><b class="block truncate" x-text="service?.name"></b><span class="block truncate text-bq-small text-bq-text-muted" x-text="`${today.short}, ${hours[hourIndex] ?? ''}`"></span></p>
            </div>
            <div class="lp-hp-card">
                <b>Bayar dengan</b>
                <div role="group" aria-label="Cara bayar" class="mt-2 grid grid-cols-3 gap-1.5">
                    @foreach (['QRIS', 'Virtual account', 'E-wallet'] as $method)
                        <button type="button" x-on:click="method = '{{ $method }}'" x-bind:aria-pressed="(method === '{{ $method }}').toString()" class="lp-hp-choice">{{ $method }}</button>
                    @endforeach
                </div>
            </div>
        </div>
        <div x-show="step === 'pay'" class="lp-hp-bottom lp-hp-pay">
            <button type="button" x-ref="pay" data-part="pay" x-on:click="pay()" x-bind:disabled="paying" class="lp-hp-main w-full disabled:cursor-wait disabled:opacity-100!" x-text="paying ? 'Membayar...' : 'Bayar sekarang'"></button>
            <p class="text-bq-small text-bq-text-muted">Simulasi, tidak ada uang yang terpakai</p>
        </div>

        {{-- Tiket --}}
        <template x-if="step === 'done' && own">
            <div class="lp-demo-step">
                <div class="lp-hp-card p-0!">
                    <div class="relative">
                        <img x-bind:src="pictureOf(rowIsService ? shownOwn.row : shownOwn.service)" alt="" class="lp-hp-cover">
                        <span class="lp-demo-badge absolute bottom-2 left-2.5" x-bind:data-tone="statusTone(shownOwn)" x-text="shownOwn.refund === 'requested' ? 'Menunggu jawaban' : statusText(shownOwn)"></span>
                    </div>
                    <div class="px-3.5 pt-2.5 pb-3">
                        <b class="block truncate text-base" x-text="serviceAndRow(shownOwn)"></b>
                        <div class="mt-1 grid grid-cols-2 gap-2 text-bq-small text-bq-text-muted">
                            <p>Tanggal<b class="lp-hp-fact" x-text="today.short"></b></p>
                            <p><span data-part="own-time" class="block w-fit rounded-bq-tiny pr-1.5">Jam<b class="lp-hp-fact" x-bind:class="shownOwn.status === 'cancelled' && 'line-through'" x-text="hours[shownOwn.hour]"></b></span><span x-text="`sampai ${until(shownOwn)}`"></span></p>
                        </div>
                    </div>
                    <div class="lp-hp-stub"><p class="text-bq-small text-bq-text-muted">Kode reservasi<b class="block text-bq-body text-bq-ink" x-text="shownOwn.code"></b></p>
                        <p data-part="own-amount" class="rounded-bq-tiny text-right text-bq-small text-bq-text-muted"><span x-text="shownOwn.status === 'cancelled' ? 'Dikembalikan' : 'Dibayar'"></span><b class="bq-num block font-bq-display text-base text-bq-ink" x-text="rupiah(shownOwn.status === 'cancelled' ? shownOwn.amount - (shownOwn.kept ?? 0) : shownOwn.amount)"></b></p>
                    </div>
                </div>
                <p x-show="shownOwn.refund === 'requested'" class="lp-hp-card text-bq-small"><b class="block text-bq-body">Jadwal Anda tetap berlaku</b>sampai pengajuan ini dijawab.</p>
                <p x-show="shownOwn.refund === 'refused'" class="lp-hp-card text-bq-small"><b class="block text-bq-body">Pengajuan ditolak</b>Booking Anda tetap berlaku.</p>
                <button type="button" x-show="side === 'customer'" x-on:click="show('owner')" class="lp-hp-second lg:hidden!">Lihat di layar Anda</button>
                <button type="button" x-show="shownOwn.status === 'paid' && shownOwn.refund !== 'requested'" x-on:click="startMove()" data-part="move" class="lp-hp-main flex items-center justify-center gap-2"><x-owner.icon name="calendar" class="size-4.5" stroke-width="2" />Ubah jadwal</button>
                <button type="button" x-show="shownOwn.status === 'paid' && shownOwn.refund === null" x-on:click="askRefund()" data-part="refund" class="lp-hp-second">Ajukan pengembalian dana</button>
                <button type="button" x-on:click="newOrder()" class="lp-hp-second">Pesan lagi</button>
            </div>
        </template>

        {{-- Ulasan --}}
        <div x-show="step === 'review'" class="lp-demo-step">
            <div class="lp-hp-card p-0!">
                <img x-bind:src="pictureOf(shownReview.row)" alt="" class="lp-hp-cover">
                <div class="px-3.5 pt-3 pb-3.5">
                    <b class="block text-lg leading-snug tracking-tight">Bagaimana kunjungan Anda?</b>
                    <p class="text-bq-small text-bq-text-muted" x-text="`${shownReview.place}, ${shownReview.when}`"></p>
                    <div class="mt-2"><span class="lp-stars" role="img" x-bind:aria-label="`${shownReview.stars} dari 5 bintang`" x-bind:style="{ '--stars': shownReview.stars, '--star': '38px' }"></span></div>
                </div>
            </div>
            <p class="lp-hp-card"><span class="block text-bq-small text-bq-text-muted" x-text="`Ulasan ${shownReview.name}`"></span><b class="font-semibold" x-text="shownReview.text"></b></p>
            <p x-show="shownReview.reply" data-part="reply" class="lp-hp-card bg-(--shop-soft)!"><b class="block text-bq-small text-(--shop)" x-text="`Balasan ${$store.business.name}`"></b><span class="break-words" x-text="shownReview.reply"></span></p>
        </div>
    </div>
</div>
