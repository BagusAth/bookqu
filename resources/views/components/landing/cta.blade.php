<section aria-labelledby="cta-title" class="mx-auto max-w-[1296px] px-4 pb-20 pt-14 md:px-8 md:pb-28 md:pt-20 xl:px-12">
    <div class="relative grid items-center gap-8 overflow-hidden rounded-[28px] bg-bq-primary p-7 text-white md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] md:p-14">
        <x-landing.orbit class="-bottom-56 -right-40 size-[520px]" />
        <div class="relative">
            <h2 id="cta-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] md:text-[40px]">Siap menerima booking pertama?</h2>
            <p class="mt-3 max-w-[520px] text-base text-white/90">Isi layanan dan jam buka, lalu bagikan satu link ke pelanggan Anda. Paket Basic gratis tanpa batas waktu.</p>
            <x-landing.account-action guest-label="Daftar gratis" class="mt-7 min-h-14 bg-bq-accent px-7 text-base text-bq-ink hover:bg-[#F5A93A]" />
        </div>
        <div class="relative hidden justify-end gap-4 md:flex" aria-hidden="true">
            <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" loading="lazy" class="size-36 -rotate-6 rounded-[24px] object-cover">
            <img src="{{ asset('images/layanan/klinik.svg') }}" alt="" loading="lazy" class="mt-12 size-36 rotate-6 rounded-[24px] object-cover">
        </div>
    </div>
</section>
