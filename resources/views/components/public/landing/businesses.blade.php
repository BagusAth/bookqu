{{--
    Four kinds of business. One is open with its example page and the three features that matter to it; the others wait
    as narrow pictures and open on a press. The demo takes over the kind that is chosen here.
--}}
@php
    $kinds = [
        ['key' => 'court', 'picture' => 'lapangan', 'title' => 'Lapangan dan studio', 'name' => 'Arena Juara',
            'features' => [['Beberapa jam dalam satu booking'], ['Lapangan yang dipakai bersama tidak bentrok', 'Basic+'], ['Pelanggan membayar sebelum bermain']],
            'services' => [['Lapangan 1, 60 menit', 'Rp120.000'], ['Lapangan 2, 60 menit', 'Rp120.000']]],
        ['key' => 'barber', 'picture' => 'salon', 'title' => 'Salon dan barbershop', 'name' => 'Pangkas Rapi',
            'features' => [['Pelanggan memilih staf', 'Basic+'], ['Durasi berbeda untuk tiap layanan'], ['Riwayat dan catatan pelanggan', 'Basic+']],
            'services' => [['Potong rambut, 45 menit', 'Rp60.000'], ['Cukur jenggot, 30 menit', 'Rp35.000']]],
        ['key' => 'class', 'picture' => 'kelas', 'title' => 'Kelas dan kursus', 'name' => 'Sanggar Selaras',
            'features' => [['Kapasitas peserta untuk tiap kelas'], ['Jadwal terbuka otomatis mengikuti jam buka'], ['Promo dan voucher', 'Basic+']],
            'services' => [['Kelas yoga, 60 menit', 'Rp75.000'], ['Kelas musik, 90 menit', 'Rp110.000']]],
        ['key' => 'clinic', 'picture' => 'klinik', 'title' => 'Klinik dan konsultasi', 'name' => 'Klinik Sehati',
            'features' => [['Jam praktik berbeda tiap hari'], ['Pasien memindahkan jadwal sendiri'], ['Tombol pengingat lewat WhatsApp Anda']],
            'services' => [['Konsultasi, 30 menit', 'Rp100.000'], ['Kontrol, 20 menit', 'Rp75.000']]],
    ];
@endphp

<section id="contoh" aria-labelledby="businesses-title" x-data="{ open: 0, keys: ['court', 'barber', 'class', 'clinic'] }" x-effect="open = Math.max(0, keys.indexOf($store.business.type))" class="mx-auto max-w-[1296px] px-4 pt-20 md:px-8 md:pt-24 xl:px-12">
    <x-public.landing.heading id="businesses-title">Untuk usaha yang melayani sesuai jadwal</x-public.landing.heading>
    <div class="lp-kinds lp-from-side mt-10 md:mt-14">
        @foreach ($kinds as $kind)
            <article class="lp-kind relative overflow-hidden bg-bq-surface" @if ($loop->first) data-open @endif x-bind:data-open="open === {{ $loop->index }}">
                <button type="button" x-on:click="open = {{ $loop->index }}; $store.business.choose('{{ $kind['key'] }}')" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" x-bind:aria-expanded="(open === {{ $loop->index }}).toString()" aria-controls="usaha-{{ $kind['key'] }}"
                    class="lp-kind-cover flex w-full cursor-pointer items-center gap-4 p-3 text-left focus-visible:outline-3 focus-visible:-outline-offset-4 focus-visible:outline-bq-primary lg:absolute lg:inset-0 lg:block lg:p-0">
                    <img src="{{ asset('images/layanan/'.$kind['picture'].'.svg') }}" alt="" loading="lazy" class="size-16 shrink-0 rounded-[14px] object-cover lg:size-full lg:rounded-none">
                    <span class="text-base leading-snug font-bold lg:absolute lg:inset-x-2 lg:bottom-2 lg:rounded-[20px] lg:bg-bq-surface lg:px-3 lg:py-4 lg:text-bq-form">{{ $kind['title'] }}</span>
                </button>
                <div id="usaha-{{ $kind['key'] }}" class="lp-kind-body grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
                    <div>
                        <img src="{{ asset('images/layanan/'.$kind['picture'].'.svg') }}" alt="" loading="lazy" class="h-52 w-full object-cover lg:h-[268px]">
                        <div class="px-6 py-5">
                            <p class="truncate text-bq-small text-bq-text-muted">bookqu.my.id/<span x-text="$store.business.named ? $store.business.slug : '{{ Str::slug($kind['name']) }}'">{{ Str::slug($kind['name']) }}</span></p>
                            <p class="mt-1 truncate text-xl font-bold" x-text="$store.business.named ? $store.business.name : '{{ $kind['name'] }}'">{{ $kind['name'] }}</p>
                            @foreach ($kind['services'] as [$service, $price])
                                <p class="mt-3 flex justify-between gap-3 border-t border-bq-border pt-3 text-bq-body"><span>{{ $service }}</span><span class="bq-num font-bold">{{ $price }}</span></p>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex flex-col justify-between gap-6 bg-bq-data-soft p-6 md:p-9">
                        <div>
                            <h3 class="text-2xl font-bold tracking-[-.02em] md:text-[30px]">{{ $kind['title'] }}</h3>
                            <ul class="mt-5">
                                @foreach ($kind['features'] as $feature)
                                    <x-public.landing.feature-line :plan="$feature[1] ?? null">{{ $feature[0] }}</x-public.landing.feature-line>
                                @endforeach
                            </ul>
                        </div>
                        <a href="#demo" x-on:click="$store.business.choose('{{ $kind['key'] }}')" class="inline-flex min-h-11 items-center gap-1 self-start text-base font-bold text-bq-primary underline-offset-4 hover:underline">Coba di demo<x-owner.icon name="chevron-right" class="size-5" stroke-width="2.25" /></a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>
