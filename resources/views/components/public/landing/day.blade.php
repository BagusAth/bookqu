{{--
    One day of a business. The hours of the opening dial straighten into one row; the page scrolls from moment to moment,
    the clock runs to the hour of that moment, and a phone shows how it happens: choose, press, result. The booking falls
    into the row together with the result (resources/js/public/landing/day.js). Everything told here is a released feature
    (product.md); names and amounts are examples. Without JavaScript the five moments stand below each other.
--}}
@php
    $price = 120000;
    // Name and hour. Oki pays cash, Bayu moves from 15.00 to 17.00.
    $bookings = [['Sari', 7], ['Raka', 9], ['Dimas', 10], ['Tono', 12], ['Oki', 14], ['Bayu', 15], ['Rini', 16], ['Tari', 18], ['Nadia', 19], ['Eka', 20]];
    // The moment in which these bookings arrive or move.
    $arrivals = ['Nadia' => 0, 'Oki' => 1, 'Bayu' => 2, 'Eka' => 3];
    $moments = [
        ['07.10', 'Booking masuk sebelum Anda buka HP', 'Nadia memilih jam 19.00 dan langsung membayar.', 'HP Nadia, pelanggan'],
        ['10.00', 'Yang datang langsung ikut tercatat', 'Oki membayar tunai, dan jam 14.00 ikut tertutup.', 'HP Anda'],
        ['13.00', 'Pelanggan pindah jam sendiri', 'Bayu pindah ke 17.00, jadi jam 15.00 kosong lagi.', 'HP Bayu, pelanggan'],
        ['19.00', 'Tidak ada booking ganda', 'Jam 19.00 sudah milik Nadia, jadi Eka memilih 20.00.', 'HP Eka, pelanggan'],
        ['21.00', 'Saat tutup, catatan sudah lengkap', count($bookings).' booking tercatat. Uang booking online bisa Anda cairkan ke rekening.', 'HP Anda'],
    ];
    $hours = range(7, 20);
    $filled = array_map(fn (array $booking): int => $booking[0] === 'Bayu' ? 17 : $booking[1], $bookings);
@endphp

<section id="sehari" aria-labelledby="day-title" x-data="shopDay({{ count($bookings) * $price }})" x-bind:data-moment="moment" x-bind:data-dark="moment > 3" x-on:scroll.window.passive="follow()" data-moment="0" class="lp-day">
    <div class="mx-auto max-w-[1296px] px-4 pt-20 pb-12 text-center md:px-8 md:pt-28 md:pb-16 xl:px-12">
        <h2 id="day-title" class="mx-auto max-w-[14ch] text-[38px] leading-[1.02] font-bold tracking-[-.04em] text-balance md:text-[68px]">Anda melayani, BookQu yang mencatat</h2>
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
                    {{-- data-tap: the step at which the finger goes to this place (day.js). --}}
                    <x-public.landing.phone>
                        <div class="lp-screen" x-bind:data-on="moment === 0" data-on="true">
                            <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" class="lp-screen-cover">
                            <p class="text-lg font-bold">Lapangan Juara</p>
                            <p class="text-bq-small text-bq-text-muted">Sewa lapangan 1 jam</p>
                            <div class="lp-choice bq-num">
                                @foreach ([15 => 'full', 16 => 'full', 17 => 'free', 18 => 'full', 19 => 'free', 20 => 'free'] as $hour => $state)
                                    <span data-state="{{ $state }}" @if ($hour === 19) data-tap="1" x-bind:data-state="at(0) >= 1.5 ? 'chosen' : 'free'" @endif>{{ $hour }}.00</span>
                                @endforeach
                            </div>
                            <p class="lp-screen-button" data-tap="2" x-bind:data-down="at(0) === 2.5" x-bind:data-ok="at(0) === 3"><span>Bayar {{ \App\Support\Rupiah::format($price) }}</span><span><x-owner.icon name="check" class="size-5" stroke-width="3" />19.00 lunas</span></p>
                            <div class="lp-screen-list"><p><span>Tempat</span>Lapangan 1</p><p><span>Lama</span>60 menit</p></div>
                        </div>
                        <div class="lp-screen" x-bind:data-on="moment === 1">
                            <p class="text-lg font-bold">Catat booking</p>
                            <p class="lp-screen-field"><small>Nama</small>Oki</p>
                            <p class="lp-screen-field"><small>Jam</small><span class="bq-num">14.00</span></p>
                            <p class="lp-screen-field" data-tap="1" x-bind:data-chosen="at(1) >= 1.5"><small>Cara bayar</small><span x-text="at(1) >= 1.5 ? 'Tunai' : 'Pilih'">Pilih</span></p>
                            <p class="lp-screen-button" data-tap="2" x-bind:data-down="at(1) === 2.5" x-bind:data-ok="at(1) === 3"><span>Simpan booking</span><span><x-owner.icon name="check" class="size-5" stroke-width="3" />Tersimpan</span></p>
                            <div class="lp-screen-list"><b>Hari ini</b><p><span class="bq-num">10.00</span>Dimas</p><p><span class="bq-num">12.00</span>Tono</p><p x-show="at(1) === 3"><span class="bq-num">14.00</span>Oki</p></div>
                        </div>
                        <div class="lp-screen" x-bind:data-on="moment === 2">
                            <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" class="lp-screen-cover">
                            <p class="text-lg font-bold">Pindah jam</p>
                            <p class="text-bq-small text-bq-text-muted">Booking Anda di Lapangan Juara</p>
                            <svg viewBox="0 0 300 30" class="lp-move" x-bind:data-on="at(2) >= 1.5"><path d="M50 28C80 0 220 0 250 25M238 23L250 25L251 13" /></svg>
                            <div class="lp-choice bq-num">
                                <span data-state="own" x-bind:data-state="at(2) >= 1.5 ? 'left' : 'own'">15.00</span>
                                <span data-state="full">16.00</span>
                                <span data-state="free" data-tap="1" x-bind:data-state="at(2) >= 1.5 ? 'chosen' : 'free'">17.00</span>
                                <span data-state="full">18.00</span>
                                <span data-state="full">19.00</span>
                                <span data-state="free">20.00</span>
                            </div>
                            <p class="lp-screen-button" data-tap="2" x-bind:data-down="at(2) === 2.5" x-bind:data-ok="at(2) === 3"><span>Pindahkan booking</span><span><x-owner.icon name="check" class="size-5" stroke-width="3" />Jam sudah dipindah</span></p>
                        </div>
                        <div class="lp-screen" x-bind:data-on="moment === 3">
                            <img src="{{ asset('images/layanan/lapangan.svg') }}" alt="" class="lp-screen-cover">
                            <p class="text-lg font-bold">Lapangan Juara</p>
                            <p class="text-bq-small text-bq-text-muted">Pilih jam untuk hari ini</p>
                            <div class="lp-choice bq-num">
                                @foreach (range(15, 18) as $hour)
                                    <span data-state="full">{{ $hour }}.00</span>
                                @endforeach
                                <span data-state="full" data-tap="1" x-bind:data-refused="at(3) >= 1.5">19.00</span>
                                <span data-state="free" data-tap="2" x-bind:data-state="at(3) >= 2.5 ? 'chosen' : 'free'">20.00</span>
                            </div>
                            <p class="lp-screen-button" data-tap="2.5" x-bind:data-ok="at(3) === 3"><span>Pesan jam 20.00</span><span><x-owner.icon name="check" class="size-5" stroke-width="3" />20.00 dipesan</span></p>
                            <div class="lp-screen-list"><p><span>Tempat</span>Lapangan 1</p><p><span>Lama</span>60 menit</p></div>
                        </div>
                        <div class="lp-screen" x-bind:data-on="moment === 4">
                            <p class="text-lg font-bold">Tercatat hari ini</p>
                            <div class="lp-tally">
                                @foreach ($hours as $hour)
                                    <i @if (in_array($hour, $filled, true)) data-full @endif style="--order: {{ $loop->index }}"></i>
                                @endforeach
                            </div>
                            <p class="flex justify-between text-bq-small text-bq-text-muted bq-num"><span>07.00</span><span>21.00</span></p>
                            <p class="bq-num mt-3 font-bq-display text-[46px] leading-none font-bold tracking-tight text-bq-data-text lg:mt-5 lg:text-[56px]" x-text="$store.business.rupiah(shownIncome)">{{ \App\Support\Rupiah::format(count($bookings) * $price) }}</p>
                            @foreach (['Booking online' => count($bookings) - 1, 'Tunai' => 1] as $label => $value)
                                <p class="mt-2.5 flex justify-between border-t border-bq-border pt-2.5 text-bq-form"><span>{{ $label }}</span><b class="bq-num">{{ $value }}</b></p>
                            @endforeach
                            <div class="lp-screen-list"><b>Terakhir masuk</b><p><span class="bq-num">20.00</span>Eka</p><p><span class="bq-num">14.00</span>Oki</p><p><span class="bq-num">19.00</span>Nadia</p></div>
                        </div>
                        <i class="lp-finger" x-ref="finger" x-bind:data-on="stage > 0 && ! resting" x-bind:data-down="stage % 1 > 0 && ! lifted"></i>
                    </x-public.landing.phone>
                </div>
            </div>

            <div aria-hidden="true" class="lp-row-frame">
                <div class="lp-row">
                    @foreach ($hours as $hour)
                        <span class="lp-row-hour bq-num" style="--at: {{ $hour }}; --from: {{ $loop->index - 6.5 }}"><i>{{ sprintf('%02d.00', $hour) }}</i></span>
                    @endforeach
                    @foreach ($bookings as [$name, $hour])
                        @php($arrival = $arrivals[$name] ?? null)
                        <b class="lp-row-booking"
                            @if ($name === 'Bayu') data-on="true" x-bind:style="{ '--at': at(2) === 3 ? 17 : 15 }" x-bind:data-state="stateOf(at(2) === 3 ? 17 : 15, 2)"
                            @elseif ($arrival === null) data-on="true" x-bind:data-state="stateOf({{ $hour }})"
                            @else x-bind:data-on="at({{ $arrival }}) === 3" x-bind:data-state="stateOf({{ $hour }}, {{ $arrival }})" @endif
                            style="--at: {{ $hour }}; --from: {{ $hour - 13.5 }}">{{ $name }}</b>
                    @endforeach
                    <span class="lp-row-now" x-ref="hand"></span>
                </div>
            </div>
        </div>
    </div>
</section>
