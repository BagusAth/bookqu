{{--
    Public home. It opens with the hours of one day as a dial; below it that day runs by, and the visitor works with a small
    BookQu of their own. The sections after it answer the questions in order: is it for me, is it hard, what can it do,
    what do I receive, what does it cost, what else.
--}}
<x-public.landing.layout title="BookQu, aplikasi booking online untuk usaha jasa"
    description="Untuk lapangan, studio, barbershop, kelas, dan klinik. Pelanggan memilih jam dan membayar lewat satu link, jadwal tidak bentrok. Mulai gratis."
    :canonical="url('/')" visit="visit_home" :og-image="asset('images/bagikan/bookqu.png')">
    <x-public.landing.navbar dark />

    <main id="konten">
        <x-public.landing.hero />
        <x-public.landing.day />
        <x-public.landing.demo />
        <x-public.landing.businesses />
        <x-public.landing.how />
        <x-public.landing.features />
        <x-public.landing.payout />
        <x-public.landing.early-access />
        <x-public.landing.pricing />
        <x-public.landing.faq />
        <x-public.landing.cta />
    </main>

    <x-public.landing.footer />
</x-public.landing.layout>
