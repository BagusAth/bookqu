{{--
    One day of a business. The hours of the opening dial straighten into one row; the page scrolls, the clock runs over
    that row, and a phone shows what the customer or the owner sees at each moment (resources/js/public/landing/day.js).
    Everything told here is a released feature (product.md); names and amounts are examples. Without JavaScript the five
    moments stand below each other.
--}}
@php
    $moments = [
        ['07.10', 'Booking masuk sebelum Anda buka HP', 'Nadia membuka link Anda, memilih jam 19.00, dan langsung membayar. Anda tidak perlu membalas apa pun.', 'HP Nadia, pelanggan'],
        ['10.00', 'Pelanggan yang datang langsung ikut tercatat', 'Oki datang dan membayar tunai untuk jam 14.00. Catat sekali, dan jam itu ikut tertutup di halaman booking.', 'HP Anda'],
        ['13.00', 'Pelanggan pindah jam sendiri', 'Bayu memindahkan bookingnya ke jam 17.00 lewat link di emailnya, sesuai batas waktu yang Anda tentukan. Jam 15.00 langsung kosong lagi.', 'HP Bayu, pelanggan'],
        ['19.00', 'Jam terisi tidak bisa dipesan lagi', 'Jam 19.00 sudah dipesan Nadia, jadi Eka hanya bisa memilih jam 20.00. Jadwal Anda tidak bentrok.', 'HP Eka, pelanggan'],
        ['21.00', 'Saat tutup, catatan sudah lengkap', 'Sepuluh booking dan pembayarannya sudah tercatat. Uang dari pembayaran online bisa Anda cairkan ke rekening.', 'HP Anda'],
    ];
    $hours = range(7, 20);
    // Name, hour, moment in which the booking arrives.
    $bookings = [['Sari', 7, 0], ['Raka', 9, 0], ['Dimas', 10, 0], ['Tono', 12, 0], ['Oki', 14, 1], ['Bayu', 15, 0], ['Rini', 16, 0], ['Tari', 18, 0], ['Nadia', 19, 0], ['Eka', 20, 3]];
    $choice = fn (array $full, int $chosen): array => array_map(fn (int $hour): array => [$hour, in_array($hour, $full, true) ? 'full' : ($hour === $chosen ? 'chosen' : 'free')], range(15, 20));
@endphp

<section id="sehari" aria-labelledby="day-title" x-data="shopDay" x-bind:data-moment="moment" x-bind:data-dark="moment > 2" x-on:scroll.window.passive="follow()" x-on:resize.window="follow()" data-moment="0" class="lp-day">
    <div class="mx-auto max-w-[1296px] px-4 pt-20 pb-12 text-center md:px-8 md:pt-28 md:pb-16 xl:px-12">
        <h2 id="day-title" class="mx-auto max-w-[14ch] text-[38px] leading-[1.02] font-bold tracking-[-.04em] text-balance md:text-[68px]">Anda melayani, BookQu yang mencatat</h2>
        <p class="mx-auto mt-5 max-w-[520px] text-base text-bq-text-muted md:text-lg">Ikuti satu hari di usaha Anda, dari pagi sampai tutup.</p>
    </div>

    <div x-ref="track" class="lp-day-track">
        <div class="lp-day-stage">
            <div class="lp-day-inner">
                <div class="lp-day-text">
                    <p aria-hidden="true" class="lp-day-clock bq-num" x-text="clock">07.10</p>
                    <ol class="lp-day-moments">
                        @foreach ($moments as [$time, $title, $text])
                            <li x-bind:data-on="moment === {{ $loop->index }}" @if ($loop->first) data-on="true" @endif>
                                <h3 class="text-[24px] leading-tight font-bold tracking-[-.025em] text-balance md:text-[36px]"><span class="lp-day-time">{{ $time }}, </span>{{ $title }}</h3>
                                <p class="mt-3 text-base text-pretty md:text-lg md:leading-relaxed">{{ $text }}</p>
                            </li>
                        @endforeach
                    </ol>
                    <div class="lp-day-rail" role="group" aria-label="Pilih waktu">
                        @foreach ($moments as [$time])
                            <button type="button" x-on:click="go({{ $loop->index }})" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" x-bind:aria-pressed="(moment === {{ $loop->index }}).toString()" class="bq-num">{{ $time }}</button>
                        @endforeach
                        <a href="#demo">Lanjut ke demo</a>
                    </div>
                </div>

                <div aria-hidden="true" class="lp-day-side">
                    <p class="lp-day-whose">@foreach ($moments as [, , , $whose])<span x-bind:data-on="moment === {{ $loop->index }}" @if ($loop->first) data-on="true" @endif>{{ $whose }}</span>@endforeach</p>
                    <x-public.landing.phone>
                        <div class="lp-screen" x-bind:data-on="moment === 0" data-on="true">
                            <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" class="lp-screen-cover">
                            <p class="text-lg font-bold">Arena Juara</p>
                            <p class="text-bq-small text-bq-text-muted">Sewa lapangan 1 jam</p>
                            <div class="lp-choice bq-num">@foreach ($choice([15, 16, 18], 19) as [$hour, $state])<span data-state="{{ $state }}">{{ $hour }}.00</span>@endforeach</div>
                            <p class="lp-screen-button max-lg:hidden">Bayar Rp120.000</p>
                            <p class="lp-screen-done"><x-owner.icon name="check" class="size-5" stroke-width="3" />Booking 19.00 lunas</p>
                        </div>
                        <div class="lp-screen" x-bind:data-on="moment === 1">
                            <p class="text-lg font-bold">Catat booking</p>
                            @foreach (['Nama' => 'Oki', 'Jam' => '14.00', 'Cara bayar' => 'Tunai'] as $label => $value)
                                <p class="lp-screen-field"><small>{{ $label }}</small>{{ $value }}</p>
                            @endforeach
                            <p class="lp-screen-button">Simpan booking</p>
                            <div class="lp-screen-list"><b>Hari ini</b>@foreach (['10.00' => 'Dimas', '12.00' => 'Tono', '15.00' => 'Bayu', '16.00' => 'Rini'] as $hour => $name)<p><span class="bq-num">{{ $hour }}</span>{{ $name }}</p>@endforeach</div>
                        </div>
                        <div class="lp-screen" x-bind:data-on="moment === 2">
                            <p class="text-lg font-bold">Pindah jam</p>
                            <p class="text-bq-small text-bq-text-muted">Booking Anda di Arena Juara</p>
                            <p class="bq-num mt-5 font-bq-display text-[34px] leading-none font-bold text-bq-text-muted line-through">15.00</p>
                            <p class="bq-num mt-2 font-bq-display text-[76px] leading-none font-bold text-bq-primary">17.00</p>
                            <p class="lp-screen-done mt-5!"><x-owner.icon name="check" class="size-5" stroke-width="3" />Jam sudah dipindah</p>
                            <div class="lp-screen-list"><p><span>Tempat</span>Lapangan 1</p><p><span>Lama</span>60 menit</p><p><span>Pembayaran</span>Lunas</p></div>
                        </div>
                        <div class="lp-screen" x-bind:data-on="moment === 3">
                            <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" class="lp-screen-cover">
                            <p class="text-lg font-bold">Arena Juara</p>
                            <p class="text-bq-small text-bq-text-muted">Pilih jam untuk hari ini</p>
                            <div class="lp-choice bq-num">@foreach ($choice([15, 16, 17, 18, 19], 20) as [$hour, $state])<span data-state="{{ $state }}">{{ $hour }}.00</span>@endforeach</div>
                            <p class="lp-screen-button">Pesan jam 20.00</p>
                        </div>
                        <div class="lp-screen" x-bind:data-on="moment === 4">
                            <p class="text-bq-body text-bq-text-muted">Tercatat hari ini</p>
                            <p class="bq-num mt-1 font-bq-display text-[50px] leading-none font-bold tracking-tight text-bq-data-text max-lg:text-[42px]" x-text="$store.business.rupiah(shownIncome)">Rp1.200.000</p>
                            @foreach (['Booking' => '10', 'Lewat link' => '9', 'Tunai' => '1'] as $label => $value)
                                <p class="mt-3 flex justify-between border-t border-bq-border pt-3 text-bq-form"><span>{{ $label }}</span><b class="bq-num">{{ $value }}</b></p>
                            @endforeach
                            <div class="lp-screen-list"><b>Terakhir masuk</b>@foreach (['20.00' => 'Eka', '14.00' => 'Oki', '19.00' => 'Nadia', '18.00' => 'Tari', '17.00' => 'Bayu'] as $hour => $name)<p><span class="bq-num">{{ $hour }}</span>{{ $name }}</p>@endforeach</div>
                        </div>
                    </x-public.landing.phone>
                </div>
            </div>

            <div aria-hidden="true" class="lp-row-frame">
                <div class="lp-row">
                    @foreach ($hours as $hour)
                        <span class="lp-row-hour bq-num" style="--at: {{ $hour }}; --from: {{ $loop->index - 6.5 }}"><i>{{ sprintf('%02d.00', $hour) }}</i></span>
                    @endforeach
                    @foreach ($bookings as [$name, $hour, $from])
                        <b class="lp-row-booking" x-bind:data-on="moment >= {{ $from }}" @if ($from === 0) data-on="true" @endif
                            @if ($name === 'Bayu') x-bind:style="{ '--at': moment >= 2 ? 17 : 15 }" x-bind:data-state="stateOf(moment >= 2 ? 17 : 15)" @else x-bind:data-state="stateOf({{ $hour }})" @endif
                            style="--at: {{ $hour }}; --from: {{ $hour - 13.5 }}" @if ($name === 'Nadia') data-fresh @endif>{{ $name }}</b>
                    @endforeach
                    <span class="lp-row-now"></span>
                </div>
            </div>
        </div>
    </div>
</section>
