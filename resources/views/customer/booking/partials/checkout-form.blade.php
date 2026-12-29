{{-- Checkout form cards (BQ-216). Inputs keep old() values after a validation error (BQ-164 PL-02). --}}
<section aria-labelledby="judul-data" class="sf-card-raised p-[18px] md:p-7">
    <h2 id="judul-data" class="text-lg font-bold tracking-[-0.3px] md:text-xl">Data pemesan</h2>
    <div class="mt-3.5 grid gap-3">
        <x-customer.field name="namapelanggan" label="Nama lengkap" x-model.trim="name" :value="old('namapelanggan')" :error="$errors->first('namapelanggan')"
            live="fieldErrors.name" autocomplete="name" minlength="2" maxlength="150" required x-on:input="fieldErrors.name = ''" />
        <x-customer.field name="email" type="email" label="Email untuk bukti dan link kelola" x-model.trim="email" :value="old('email')" :error="$errors->first('email')"
            live="fieldErrors.email" autocomplete="email" maxlength="100" required x-on:input="fieldErrors.email = ''" />
        <x-customer.field name="nomorhp" type="tel" label="Nomor WhatsApp" x-model.trim="phone" :value="old('nomorhp')" :error="$errors->first('nomorhp')"
            live="fieldErrors.phone" autocomplete="tel" minlength="10" maxlength="20" required x-on:input="fieldErrors.phone = ''" />
        <div x-show="noteOpen" @if (! old('catatan') && ! $errors->has('catatan')) x-cloak @endif>
            <x-customer.field name="catatan" label="Catatan untuk bisnis (opsional)" multiline x-model="note" :value="old('catatan')" :error="$errors->first('catatan')" maxlength="500" />
        </div>
    </div>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-x-4">
        <label class="flex min-h-11 min-w-0 items-center gap-3 text-sm leading-5" for="remember-customer-data">
            <input id="remember-customer-data" type="checkbox" x-model="remember" x-on:change="if (!remember) forgetContact()" class="size-[22px] shrink-0 accent-(--sf-primary)">
            <span>Ingat data saya di <span class="md:hidden">HP</span><span class="hidden md:inline">perangkat</span> ini</span>
        </label>
        <button type="button" class="min-h-11 px-1 text-sm font-bold text-sf-primary-text" x-show="!noteOpen" @if (old('catatan') || $errors->has('catatan')) x-cloak @endif
            x-on:click="noteOpen = true; $nextTick(() => document.getElementById('catatan').focus())">+ Catatan</button>
    </div>
</section>

@if ($participantLimit > 1)
    <section aria-labelledby="judul-peserta" class="sf-card px-[18px] py-3.5 md:px-7">
        <div class="flex items-center gap-3">
            <div class="min-w-0 grow">
                <h2 id="judul-peserta" class="text-base font-bold"><label for="checkout-participants">Jumlah peserta</label></h2>
                @if ($seatsLeft < $participantLimit)
                    <p class="mt-1.5 inline-block rounded-sf-chip bg-sf-warning-bg px-2.5 py-1 text-[13px] font-bold leading-[18px] text-sf-warning">Tinggal {{ $seatsLeft }} tempat</p>
                @else
                    <p class="mt-0.5 text-[13px] text-sf-muted">Paling banyak {{ $participantLimit }} orang per sesi</p>
                @endif
            </div>
            <x-customer.stepper id="checkout-participants" model="participants" label="jumlah peserta"
                name="peserta" :min="1" :max="$seatsLeft" :value="min($seatsLeft, max(1, (int) old('peserta', 1)))" />
        </div>
        @error('peserta')<p class="sf-field-error" role="alert">{{ $message }}</p>@enderror
        @if ($seatsLeft < $participantLimit)
            <p class="mt-1 text-[13px] text-sf-muted" x-show="participants >= maxParticipants">Perlu lebih banyak tempat? <a href="{{ $scheduleUrl }}" class="inline-flex min-h-11 items-center font-bold text-sf-primary-text">Lihat jam lain</a></p>
        @endif
    </section>
@endif

@if ($addOnOptions !== [])
    <fieldset class="sf-card min-w-0 px-[18px] pb-1.5 pt-4 md:px-7 md:pt-5">
        <legend class="float-left text-lg font-bold tracking-[-0.3px]">Tambahan</legend>
        <span class="float-right text-[13px] leading-7 text-sf-muted">Opsional</span>
        <div class="clear-both divide-y divide-sf-divider">
            @foreach ($addOnOptions as $item)
                <div class="flex min-h-16 items-center gap-3 py-2.5">
                    <div class="min-w-0 grow">
                        <label for="checkout-addon-{{ $item['id'] }}" class="block text-[15px] font-bold leading-5 [overflow-wrap:anywhere]">{{ $item['name'] }}</label>
                        <p class="sf-num mt-0.5 text-[13px] leading-[18px] text-sf-muted">{{ $item['price_label'] }} per item</p>
                    </div>
                    <x-customer.stepper :id="'checkout-addon-'.$item['id']" :model="'quantities['.$item['id'].']'"
                        :label="$item['name']" quiet :value="$oldAddOnQuantities[$item['id']] ?? 0" />
                </div>
            @endforeach
        </div>
        <div hidden>
            <template x-for="(item, index) in selectedAddOns" :key="item.id">
                <div>
                    <input type="hidden" :name="'selected_addons[' + index + '][id]'" :value="item.id">
                    <input type="hidden" :name="'selected_addons[' + index + '][quantity]'" :value="item.quantity">
                </div>
            </template>
        </div>
    </fieldset>
@endif

@if ($showPromo)
    <section aria-labelledby="judul-promo" class="sf-card px-[18px] py-4 md:px-7 md:py-5">
        <h2 id="judul-promo" class="text-lg font-bold tracking-[-0.3px]">Kode promo</h2>
        <input type="hidden" name="voucher_code" x-bind:value="voucherCode" value="{{ $oldPromoCode }}">
        <div x-show="promoApplied" x-cloak role="status" class="mt-3 flex items-center gap-3 rounded-sf-card-small bg-sf-success-bg py-1.5 pl-3.5 pr-2 text-sf-success">
            <x-customer.icon name="ticket" />
            <p class="min-w-0 grow text-sm leading-5"><strong class="block [overflow-wrap:anywhere]"><span class="uppercase" x-text="voucherCode"></span> dipakai</strong><span class="sf-num" x-text="'Hemat ' + (display?.promo || '').replace('-', '')"></span></p>
            <button type="button" class="min-h-11 px-2 text-sm font-bold" x-on:click="removePromo()">Hapus</button>
        </div>
        <div x-show="!promoApplied" class="mt-3 flex gap-2">
            <label class="sf-input min-w-0 grow" for="checkout-promo">
                <span>Punya kode?</span>
                <input id="checkout-promo" type="text" maxlength="50" x-model.trim="promoInput" value="{{ $oldPromoCode }}" autocomplete="off" autocapitalize="characters" spellcheck="false" class="uppercase"
                    x-on:keydown.enter.prevent="applyPromo()" x-on:change="applyPromo()" aria-describedby="promo-live-error"
                    x-bind:aria-invalid="promoError ? 'true' : null" @error('voucher_code') aria-invalid="true" @enderror>
            </label>
            <button type="button" class="sf-btn-secondary shrink-0" x-show="promoInput && !promoError" x-cloak x-on:click="applyPromo()">Pakai</button>
            <button type="button" class="sf-btn-secondary shrink-0" x-show="promoError" x-cloak x-on:click="removePromo()">Hapus</button>
        </div>
        <p id="promo-live-error" role="alert" class="sf-field-error" x-show="promoError" x-text="promoError" @unless ($errors->has('voucher_code')) x-cloak @endunless>{{ $errors->first('voucher_code') }}</p>
    </section>
@endif

<div x-show="feedback" x-cloak class="space-y-2">
    <p role="status" class="text-sm text-sf-muted" x-text="feedback"></p>
    <button type="button" class="sf-btn-secondary" x-show="quoteError" @click="queueQuote()">Coba lagi</button>
</div>

<p class="px-1 text-[13px] leading-[19px] text-sf-muted md:hidden">{{ $policy }}</p>
