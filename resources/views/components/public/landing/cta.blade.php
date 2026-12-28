{{-- Closing: the visitor writes the name of their business and sees the link they would share. A real link is made from the same name (RegisterOwner). --}}
<section aria-labelledby="cta-title" class="bg-bq-primary text-white">
    <div class="mx-auto max-w-[1296px] px-4 py-20 md:px-8 md:py-24 xl:px-12" x-data>
        <h2 id="cta-title" class="text-[38px] leading-[1.02] font-bold tracking-[-.04em] text-balance md:text-[68px]">Tulis nama usaha Anda</h2>
        <label class="lp-address" x-bind:style="{ '--letters': 15 + $store.business.slug.length }">
            <span class="sr-only">Nama usaha Anda</span>
            <input type="text" maxlength="40" autocomplete="off" placeholder="Contoh: Lapangan Juara" x-bind:value="$store.business.typed" x-on:input="$store.business.rename($event.target.value)" class="h-12 w-full border-b-2 border-bq-border-strong text-lg font-semibold outline-none placeholder:text-bq-text-muted focus:border-bq-primary">
            <span class="lp-address-line mt-3"><span>bookqu.my.id/</span><output x-text="$store.business.slug">lapangan-juara</output></span>
        </label>
        <div class="mt-8 flex flex-wrap items-center gap-3">
            <x-public.landing.account-action class="min-h-14 bg-bq-surface px-8 text-base text-bq-primary hover:bg-bq-primary-light" />
            <x-public.landing.whatsapp-link class="bq-btn min-h-14 border-2 border-white px-6 text-base text-white hover:bg-white/15" />
        </div>
    </div>
</section>
