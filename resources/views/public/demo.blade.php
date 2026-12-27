{{-- The demo as a page of its own, to share as a link (FR-PUBLIC-005). It is the same component as on the public home. --}}
<x-public.landing.layout title="Demo BookQu: coba booking online sendiri"
    description="Pesan sebagai pelanggan, lalu lihat yang diterima pemilik usaha. Tanpa daftar dan tanpa pembayaran sungguhan."
    :canonical="route('demo')" :og-image="asset('images/bagikan/bookqu.png')" visit="visit_demo">
    <x-public.landing.navbar />

    <main id="konten">
        <x-public.landing.demo page />

        <section aria-labelledby="demo-next-title" class="mx-auto flex max-w-[1296px] flex-wrap items-center justify-between gap-x-10 gap-y-6 px-4 py-14 md:px-8 md:py-16 xl:px-12">
            <h2 id="demo-next-title" class="text-[28px] leading-[1.1] font-bold tracking-[-.03em] text-balance md:text-[36px]">Siap untuk usaha Anda sendiri?</h2>
            <div class="flex flex-wrap gap-3">
                <x-public.landing.account-action class="bq-btn-primary min-h-13! px-7 text-base" />
                <x-public.landing.whatsapp-link class="bq-btn bq-btn-secondary min-h-13! px-6 text-base" />
            </div>
        </section>
    </main>

    <x-public.landing.footer />
</x-public.landing.layout>
