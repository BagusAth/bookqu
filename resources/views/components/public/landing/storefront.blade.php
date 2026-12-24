{{--
    Example of a booking page as customers open it: the services on a wide screen, the time on a phone. The three
    colours show that the page takes the colour of the business; the choice changes this example only.
--}}
@php
    $colors = [['name' => 'Hijau daun', 'hex' => '#1C6B4F'], ['name' => 'Merah bata', 'hex' => '#A5402D'], ['name' => 'Biru laut', 'hex' => '#1D5C93']];
    $sampleServices = [['kelas', 'Kelas yoga pagi', '60 menit, sampai 8 orang', 'Rp75.000', 'Besok 07.00'], ['musik', 'Latihan musik', '120 menit', 'Rp180.000', 'Hari ini 16.00'], ['ruang', 'Sewa ruang serbaguna', '60 menit', 'Rp120.000', 'Hari ini 19.00']];
    $sampleDates = [['Rab', 14, 80], ['Kam', 15, 40], ['Jum', 16, 60], ['Sab', 17, 100]];
    $sampleTimes = [['14.00', 'full'], ['16.00', 'chosen'], ['18.00', 'free'], ['19.00', 'free'], ['20.00', 'full'], ['21.00', 'free']];
@endphp

<section id="contoh" aria-labelledby="storefront-title" x-data="{ color: @js($colors[0]['hex']) }" x-bind:style="{ '--shop': color }"
    class="relative mt-20 scroll-mt-16 overflow-hidden bg-[color-mix(in_srgb,var(--shop)_9%,white)] [--shop:#1C6B4F] motion-safe:transition-colors md:mt-28">
    <div class="mx-auto max-w-[1296px] px-4 pt-14 md:px-8 md:pt-20 xl:px-12">
        <div class="grid items-end gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:gap-12">
            <div>
                <h2 id="storefront-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] text-balance md:text-[40px]">Halaman booking dengan nama dan warna bisnis Anda</h2>
                <p class="mt-3 max-w-[600px] text-base text-bq-text-muted">Pelanggan membuka satu link di HP atau laptop, melihat harga dan jam kosong, lalu memesan. Logo, warna, dan foto bisa diatur di semua paket.</p>
            </div>
            <fieldset class="lg:justify-self-end">
                <legend class="text-bq-body font-semibold">Coba ganti warna contoh ini</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($colors as $color)
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-bq-border-strong bg-bq-surface py-1 pr-4 pl-2 text-bq-body font-semibold has-checked:border-bq-ink has-checked:shadow-[inset_0_0_0_1px_var(--color-bq-ink)] has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-bq-primary">
                            <input type="radio" name="contoh-warna" value="{{ $color['hex'] }}" x-model="color" @checked($loop->first) class="sr-only">
                            <span class="size-7 rounded-full" style="background: {{ $color['hex'] }}"></span>{{ $color['name'] }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>

        <div role="img" aria-label="Contoh tampilan halaman booking Sanggar Selaras: tiga layanan dengan harga di layar lebar, dan pilihan hari Kamis pukul 16.00 di HP"
            class="relative mt-8 md:mt-10 md:pb-14 md:pr-[210px] lg:pr-[250px] xl:pr-[290px]">
            <div class="hidden overflow-hidden rounded-[22px] bg-bq-surface shadow-[0_20px_50px_rgb(27_23_64/0.14)] md:block">
                <div class="flex items-center gap-3 border-b border-bq-border px-5 py-3">
                    <span class="flex gap-1.5"><span class="size-2.5 rounded-full bg-bq-border-strong"></span><span class="size-2.5 rounded-full bg-bq-border-strong"></span><span class="size-2.5 rounded-full bg-bq-border-strong"></span></span>
                    <span class="min-w-0 truncate rounded-full bg-bq-surface-2 px-4 py-1 text-bq-small text-bq-text-muted">bookqu.my.id/sanggar-selaras</span>
                    <span class="ml-auto shrink-0 rounded-full border border-bq-border-strong px-3 py-1 text-bq-small font-semibold text-bq-text-muted">Contoh tampilan</span>
                </div>
                <div class="relative overflow-hidden bg-(--shop) px-7 pt-6 pb-14 text-white motion-safe:transition-colors">
                    <span class="absolute -top-28 -right-16 size-72 rounded-full border border-white/25"></span><span class="absolute -top-14 -right-2 size-44 rounded-full bg-white/12"></span>
                    <p class="relative flex items-center gap-3 text-bq-body font-bold"><span class="grid size-10 place-items-center rounded-[14px] bg-white text-(--shop)">SS</span>Sanggar Selaras</p>
                    <p class="relative mt-4 text-2xl font-bold tracking-[-.02em] lg:text-[32px] lg:leading-tight">Reservasi di Sanggar Selaras</p>
                    <p class="relative mt-1 text-bq-body">Yoga, musik, dan ruang latihan</p>
                </div>
                <div class="relative -mt-8 grid grid-cols-2 gap-4 px-6 pb-7 lg:grid-cols-3">
                    @foreach ($sampleServices as [$picture, $name, $length, $price, $open])
                        <div @class(['min-w-0 overflow-hidden rounded-[18px] bg-bq-surface shadow-bq-card', 'hidden lg:block' => $loop->last])>
                            <img src="{{ asset('images/layanan/'.$picture.'.svg') }}" alt="" loading="lazy" class="h-28 w-full object-cover lg:h-36">
                            <div class="p-4">
                                <p class="truncate text-bq-form font-bold">{{ $name }}</p>
                                <p class="truncate text-bq-small text-bq-text-muted">{{ $length }}</p>
                                <p class="mt-1.5 flex items-center gap-1.5 text-bq-small font-semibold text-bq-success"><x-owner.icon name="clock" class="size-3.5" />{{ $open }}</p>
                                <p class="mt-3 flex flex-wrap items-center justify-between gap-2"><span class="bq-num text-bq-form font-bold">{{ $price }}</span><span class="rounded-full bg-[color-mix(in_srgb,var(--shop)_14%,white)] px-3.5 py-1.5 text-bq-small font-bold text-(--shop)">Pilih</span></p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <p class="mb-3 text-center md:hidden"><span class="rounded-full border border-bq-border-strong bg-bq-surface px-3 py-1 text-bq-small font-semibold text-bq-text-muted">Contoh tampilan</span></p>
            <div class="mx-auto w-full max-w-[300px] rounded-t-[38px] bg-bq-surface p-2.5 pb-0 shadow-[0_20px_50px_rgb(27_23_64/0.2)] md:absolute md:right-0 md:bottom-0 md:w-[270px] lg:w-[300px]">
                <div class="overflow-hidden rounded-t-[29px] border border-b-0 border-bq-border bg-bq-background">
                    <div class="border-b border-[color-mix(in_srgb,var(--shop)_40%,white)] bg-[color-mix(in_srgb,var(--shop)_24%,white)] px-4 pt-4 pb-12 text-bq-ink motion-safe:transition-colors">
                        <p class="text-bq-small">Langkah 2 dari 3</p>
                        <p class="text-lg font-bold">Pilih jadwal</p>
                        <p class="mt-2.5 grid grid-cols-3 gap-1.5"><span class="h-1 rounded-full bg-(--shop)"></span><span class="h-1 rounded-full bg-(--shop)"></span><span class="h-1 rounded-full bg-white"></span></p>
                    </div>
                    <div class="-mt-8 px-3">
                        <div class="flex items-center gap-3 rounded-[16px] bg-bq-surface p-2.5 shadow-bq-card">
                            <img src="{{ asset('images/layanan/musik.svg') }}" alt="" loading="lazy" class="size-12 shrink-0 rounded-[12px] object-cover">
                            <p class="min-w-0"><span class="block truncate text-bq-body font-bold">Latihan musik</span><span class="block text-bq-small text-bq-text-muted">120 menit</span></p>
                        </div>
                        <div class="mt-3 grid grid-cols-4 gap-1.5 text-center">
                            @foreach ($sampleDates as [$day, $date, $filled])
                                <p @class(['rounded-[16px] border px-1 pt-1.5 pb-2 text-bq-small', 'border-(--shop) bg-[color-mix(in_srgb,var(--shop)_12%,white)] shadow-[inset_0_0_0_1px_var(--shop)]' => $day === 'Kam', 'border-bq-border bg-bq-surface' => $day !== 'Kam'])>
                                    {{ $day }}<span class="bq-num block text-lg leading-6 font-bold">{{ $date }}</span>
                                    <span class="mx-auto mt-0.5 block h-1 w-7 overflow-hidden rounded-full bg-bq-border"><span class="block h-full bg-(--shop)" style="width: {{ $filled }}%"></span></span>
                                </p>
                            @endforeach
                        </div>
                        <div class="bq-num mt-3 grid grid-cols-3 gap-1.5 rounded-[16px] bg-bq-surface p-3 text-center text-bq-body font-bold shadow-bq-card">
                            @foreach ($sampleTimes as [$time, $state])
                                <span @class(['rounded-full py-2', 'bg-bq-surface-2 font-medium text-bq-text-muted line-through' => $state === 'full', 'border border-bq-border-strong' => $state === 'free', 'bg-[color-mix(in_srgb,var(--shop)_12%,white)] text-(--shop) shadow-[inset_0_0_0_2px_var(--shop)]' => $state === 'chosen'])>{{ $time }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-bq-border bg-bq-surface px-4 py-3">
                        <p class="text-bq-small text-bq-text-muted">Kam, 16.00<span class="bq-num block text-bq-form font-bold text-bq-ink">Rp180.000</span></p>
                        <span class="rounded-full bg-(--shop) px-4 py-2.5 text-bq-body font-bold text-white motion-safe:transition-colors">Lanjutkan</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
