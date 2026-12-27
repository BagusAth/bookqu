{{-- The customer's side of the demo: service, hour, details and payment, then the booking to move or give back. State in demo.js; `data-part` names what the story presses or lights. --}}
<div x-ref="phone" class="lp-demo-phone" x-bind:style="{ '--shop': color }">
    <div class="lp-demo-screen">
        <div class="relative shrink-0">
            <img x-ref="picture" src="{{ asset('images/layanan/lapangan.svg') }}" x-bind:src="@js(asset('images/layanan')) + '/' + picture + '.svg'" alt="" x-bind:data-small="step === 'service' ? null : ''" class="lp-demo-picture w-full transition-[height] duration-300 bg-bq-primary-light object-cover object-[50%_70%]">
            <p x-show="promo" x-transition.opacity class="lp-demo-ribbon absolute inset-x-3 bottom-2 rounded-[10px] bg-bq-accent px-3 py-1.5 text-bq-small font-bold">Promo <span x-text="promoCode"></span>, potongan 10%</p>
        </div>
        <div class="flex items-center gap-2 px-4 pt-3.5">
            <button type="button" x-show="step === 'time' || step === 'data'" x-on:click="step = step === 'data' ? 'time' : (moving ? 'done' : 'service'); moving = false" x-bind:disabled="paying" aria-label="Kembali"
                class="-ml-2 grid size-11 shrink-0 cursor-pointer place-items-center rounded-full hover:bg-bq-surface-2 focus-visible:outline-3 focus-visible:outline-bq-primary"><x-owner.icon name="chevron-left" class="size-5" /></button>
            <p class="min-w-0 truncate text-lg font-bold" x-text="$store.business.name" x-bind:title="$store.business.name"></p>
        </div>

        <div x-show="step === 'service'" class="lp-demo-step">
            <p class="text-bq-body text-bq-text-muted">Pilih layanan</p>
            <template x-for="(item, index) in kind.services" x-bind:key="item.name">
                <button type="button" x-on:click="chooseService(index)" class="lp-demo-option">
                    <span class="min-w-0"><b class="block truncate" x-text="item.name"></b><span class="text-bq-small text-bq-text-muted" x-text="`${item.minutes} menit`"></span></span>
                    <b class="bq-num shrink-0 text-(--shop)" x-text="rupiah(item.price)"></b>
                </button>
            </template>
            <button type="button" x-show="own" x-on:click="step = 'done'" class="lp-demo-second mt-auto">Lihat booking saya</button>
        </div>

        <div x-show="step === 'time'" class="lp-demo-step">
            <p class="text-bq-body text-bq-text-muted" x-text="moving ? `Sekarang pukul ${hours[own.hour]}. Pilih jam baru.` : `${service.name}, hari ini`"></p>
            <div x-show="! rowIsService" role="group" x-bind:aria-label="kind.row" class="grid grid-cols-3 gap-1 rounded-[12px] bg-bq-surface-2 p-1 text-bq-small font-semibold">
                <template x-for="(row, index) in kind.rows" x-bind:key="row">
                    <button type="button" x-on:click="chooseRow(index)" x-bind:aria-pressed="(rowIndex === index).toString()" x-text="row"
                        class="min-h-11 cursor-pointer rounded-[9px] px-1 text-bq-text-muted transition-colors hover:text-bq-ink aria-pressed:bg-bq-surface aria-pressed:text-bq-ink aria-pressed:shadow-bq-card"></button>
                </template>
            </div>
            <div role="group" aria-label="Jam" class="lp-demo-hours bq-num grid gap-1.5 text-center text-bq-form font-semibold">
                <template x-for="(hour, index) in hours" x-bind:key="hour">
                    <button type="button" x-on:click="hourIndex = index" x-bind:disabled="! canPick(rowIndex, index)" x-bind:aria-pressed="(hourIndex === index).toString()" x-text="hour" x-bind:data-part="`hour-${index}`" class="lp-demo-hour"></button>
                </template>
            </div>
            <button type="button" x-on:click="confirmTime()" x-bind:disabled="hourIndex === -1" data-part="next" class="lp-demo-main" x-text="timeButton"></button>
        </div>

        <div x-show="step === 'data'" class="lp-demo-step">
            <p class="flex justify-between gap-3 text-bq-body"><span class="truncate" x-text="rowIsService ? service.name : `${service.name}, ${kind.rows[rowIndex]}`"></span><b class="bq-num" x-text="hours[hourIndex]"></b></p>
            <label class="grid gap-1 text-bq-small font-semibold">Nama Anda
                <input type="text" maxlength="18" autocomplete="off" x-model="customer" placeholder="Contoh: Maya" class="h-11 rounded-bq-control border border-bq-border-strong px-3 text-base font-medium focus-visible:outline-3 focus-visible:outline-bq-primary">
            </label>
            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-bq-body"><input type="checkbox" x-model="withExtra" class="size-5 accent-(--shop)"><span class="grow" x-text="kind.extra.name"></span><span class="bq-num" x-text="`+${rupiah(kind.extra.price)}`"></span></label>
            <label x-show="promo" data-part="code" class="flex min-h-11 cursor-pointer items-center gap-3 text-bq-body"><input type="checkbox" x-model="withPromo" class="size-5 accent-(--shop)"><span class="grow">Pakai kode <span x-text="promoCode"></span></span><span class="bq-num" x-show="withPromo" x-text="`-${rupiah(discount)}`"></span></label>
            <div role="group" aria-label="Cara bayar" class="grid grid-cols-3 gap-1.5 text-bq-small font-semibold">
                @foreach (['QRIS', 'Virtual account', 'E-wallet'] as $method)
                    <button type="button" x-on:click="method = '{{ $method }}'" x-bind:aria-pressed="(method === '{{ $method }}').toString()" class="lp-demo-hour px-1 leading-tight">{{ $method }}</button>
                @endforeach
            </div>
            <button type="button" x-ref="pay" data-part="pay" x-on:click="pay()" x-bind:disabled="paying" class="lp-demo-main lp-demo-pay disabled:cursor-wait" x-text="paying ? 'Membayar...' : `Bayar ${rupiah(total)} (simulasi)`"></button>
        </div>

        <template x-if="step === 'done' && own">
            <div class="lp-demo-step">
                <p x-ref="confirmed" tabindex="-1" class="text-xl leading-snug font-bold outline-none" x-text="shownOwn.status === 'cancelled' ? 'Booking dibatalkan' : shownOwn.status === 'completed' ? 'Terima kasih sudah datang' : shownOwn.refund === 'requested' ? 'Menunggu jawaban pemilik' : 'Booking terkonfirmasi'"></p>
                <p x-show="shownOwn.refund === 'refused'" class="-mt-2 text-bq-body">Pengembalian dana ditolak. Booking tetap berlaku.</p>
                <div data-part="own-time" class="rounded-bq-control bg-bq-data-bg px-4 py-3 shadow-[inset_4px_0_0_var(--shop)]">
                    <p class="bq-num font-bq-display text-[34px] leading-none font-bold" x-bind:class="shownOwn.status === 'cancelled' && 'line-through'" x-text="hours[shownOwn.hour]"></p>
                    <p class="mt-1.5 text-bq-small" x-text="serviceAndRow(shownOwn)"></p>
                </div>
                <p data-part="own-amount" class="flex justify-between rounded-bq-tiny text-bq-body"><span x-text="shownOwn.code"></span><b class="bq-num" x-text="shownOwn.status === 'cancelled' ? `${rupiah(shownOwn.amount - (shownOwn.kept ?? 0))} kembali` : `${rupiah(shownOwn.amount)} lunas`"></b></p>
                <div class="mt-auto grid gap-2">
                    <button type="button" x-show="side === 'customer'" x-on:click="show('owner')" class="lp-demo-main mt-0! lg:hidden!">Lihat di layar Anda</button>
                    <div x-show="shownOwn.status === 'paid' && shownOwn.refund !== 'requested'" class="grid grid-cols-2 gap-2">
                        <button type="button" x-on:click="startMove()" data-part="move" x-bind:class="shownOwn.refund !== null && 'col-span-2'" class="lp-demo-second">Pindah jam</button>
                        <button type="button" x-show="shownOwn.refund === null" x-on:click="askRefund()" data-part="refund" class="lp-demo-second">Minta refund</button>
                    </div>
                    <button type="button" x-on:click="newOrder()" class="lp-demo-second">Pesan lagi</button>
                </div>
            </div>
        </template>
    </div>
</div>
