{{-- The demo as a page of its own, to share as a link (FR-PUBLIC-005). It is the same component as on the public home. --}}
<x-public.landing.layout title="Demo BookQu: coba booking online sendiri"
    description="Pesan sebagai pelanggan, lalu lihat yang diterima pemilik usaha. Tanpa daftar dan tanpa pembayaran sungguhan."
    :canonical="route('demo')" :og-image="asset('images/bagikan/bookqu.png')" visit="visit_demo">
    <x-public.landing.navbar />

    <main id="konten">
        <x-public.landing.demo page />
    </main>

    <x-public.landing.footer />
</x-public.landing.layout>
