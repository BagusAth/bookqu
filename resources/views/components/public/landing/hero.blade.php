{{--
    Opening of the public home: the opening hours of a business as one giant dial, with the promise on its face. The hand
    runs over the hours, a booking lands and its ticket flies out; after that the hand points at a free hour now and then,
    until the visitor presses one. For the keyboard the hours are one stop, with the arrow keys between them.
    On phone the same hours are a wheel to turn with a finger. resources/js/public/landing/hero.js and
    resources/css/public/landing/dial.css. Example data only.
--}}
@php
    $day = [7 => 'Sari', 8 => null, 9 => 'Raka', 10 => 'Dimas', 11 => null, 12 => 'Tono', 13 => null, 14 => 'Oki', 15 => null, 16 => 'Rini', 17 => 'Bayu', 18 => 'Tari', 19 => 'Nadia', 20 => null];
    // One hour, drawn upright above the centre 0,0: $half is half its angle in degrees, $gap the space between two hours.
    $piece = function (int $outer, int $inner, float $half, float $gap): string {
        $point = fn (int $radius, int $side): string => round($radius * sin($side * (deg2rad($half) - $gap / 2 / $radius)), 1).' '.round(-$radius * cos(deg2rad($half) - $gap / 2 / $radius), 1);

        return "M{$point($outer, -1)}A{$outer} {$outer} 0 0 1 {$point($outer, 1)}L{$point($inner, 1)}A{$inner} {$inner} 0 0 0 {$point($inner, -1)}z";
    };
    $dials = [
        'dial' => ['box' => '-720 -900 1440 900', 'path' => $piece(705, 440, 90 / 14, 12), 'step' => 180 / 14, 'first' => -90 + 90 / 14, 'text' => -583, 'ground' => 770, 'face' => 424],
        'wheel' => ['box' => '-195 -416 390 360', 'path' => $piece(372, 190, 9.65, 9), 'step' => 19.3, 'first' => 0, 'text' => -306, 'ground' => 430, 'face' => 176],
    ];
@endphp

<section id="hero" aria-labelledby="hero-title" x-data="openingDial(@js((object) $day))" x-on:pointerdown="stopHint()" x-on:keydown="stopHint()" class="lp-opening bg-bq-primary text-white">
    <div class="lp-stage">
        <div class="lp-face-text">
            <p class="lp-face-lead">Booking online untuk lapangan, studio, barbershop, kelas, dan klinik</p>
            <h1 id="hero-title">Terima booking tanpa balas chat</h1>
            <p class="lp-face-copy">Pelanggan memilih jam kosong dan membayar sendiri lewat link Anda.</p>
            <div class="lp-face-actions">
                <a href="#demo" class="bq-btn lp-face-main">Coba demo</a>
                <x-public.landing.account-action class="lp-face-second" />
            </div>
        </div>

        <div class="lp-dial-hint">
            <p x-show="! mine"><b class="bq-num" x-text="free">5</b> jam masih kosong. <span class="lp-dial-try">Tekan satu.</span></p>
            <p><span role="status" x-text="mine ? `${clock(mine)} sudah terpesan.` : ''"></span> <a href="#demo" x-show="mine" style="display: none">Lihat di layar pemilik</a></p>
            <p class="lp-dial-example">Contoh tampilan</p>
        </div>

        @foreach ($dials as $kind => $dial)
            <svg viewBox="{{ $dial['box'] }}" role="toolbar" aria-label="Contoh jadwal hari ini, pilih jam dengan panah kiri dan kanan" x-on:keydown="walk($event)" class="lp-{{ $kind }}" @if ($kind === 'wheel') x-on:pointerdown="grab($event)" x-on:pointermove.window="drag($event)" x-on:pointerup.window="release()" x-on:pointercancel.window="release()" x-bind:data-held="held" x-bind:style="{ '--turn': `${-turn * {{ $dial['step'] }}}deg` }" style="--turn: {{ -9 * $dial['step'] }}deg" @endif>
                <circle r="{{ $dial['ground'] }}" class="lp-dial-ground" />
                <g class="lp-dial-ring">
                    @foreach ($day as $hour => $name)
                        <g class="lp-hour" style="--at: {{ round($dial['first'] + $loop->index * $dial['step'], 3) }}deg; --order: {{ $loop->index }}">
                            <g class="lp-hour-in">
                                <g role="button" x-bind:tabindex="stop === {{ $hour }} ? 0 : -1" aria-label="{{ $hour }}.00" x-bind:aria-label="`${clock({{ $hour }})}, ${day[{{ $hour }}] ? 'dipesan ' + day[{{ $hour }}] : 'kosong, tekan untuk memesan'}`" x-bind:aria-disabled="Boolean(day[{{ $hour }}]).toString()"
                                    x-on:click="choose({{ $hour }})" x-on:keydown.enter.prevent="choose({{ $hour }})" x-on:keydown.space.prevent="choose({{ $hour }})" x-on:pointerenter="hover({{ $hour }})" x-on:pointerleave="aim = null" x-on:focus="look({{ $hour }}, $event)" x-on:blur="aim = null"
                                    data-state="{{ $hour === 16 ? 'new' : ($name === null ? 'free' : 'taken') }}" x-bind:data-state="stateOf({{ $hour }})" x-bind:data-lit="! day[{{ $hour }}] && (aim ?? lit) === {{ $hour }}" data-hour="{{ $hour }}" class="lp-hour-piece">
                                    <path d="{{ $dial['path'] }}" />
                                    <g class="lp-hour-text" style="transform-origin: 0 {{ $dial['text'] }}px">
                                        <text y="{{ $dial['text'] }}" class="lp-hour-time">{{ sprintf('%02d.00', $hour) }}</text>
                                        <text y="{{ $dial['text'] + 22 }}" class="lp-hour-name" x-text="day[{{ $hour }}] ?? ((aim ?? lit) === {{ $hour }} ? 'Pesan' : 'Kosong')">{{ $name ?? 'Kosong' }}</text>
                                    </g>
                                </g>
                            </g>
                        </g>
                    @endforeach
                </g>
                <circle r="{{ $dial['face'] }}" class="lp-dial-face" />
                @if ($kind === 'dial')
                    <g class="lp-hand" x-bind:style="{ '--hand': `${handAngle}deg` }"><g class="lp-hand-in"><path d="M0-424V-735" class="lp-hand-edge" /><circle cy="-735" r="16" class="lp-hand-edge" /><path d="M0-424V-735" /><circle cy="-735" r="13" /></g></g>
                @else
                    <path d="M0-396l-15-26h30z" class="lp-wheel-mark" />
                @endif
            </svg>
        @endforeach

        <div class="lp-wheel-hub" aria-hidden="true">
            <b class="bq-num" x-text="clock(hours[Math.round(turn)])">16.00</b>
            <span x-text="day[hours[Math.round(turn)]] ? (day[hours[Math.round(turn)]] === 'Anda' ? 'Milik Anda, lunas' : 'Dipesan ' + day[hours[Math.round(turn)]]) : 'Masih kosong'">Dipesan Rini</span>
        </div>

        <div class="lp-ticket" x-ref="ticket" aria-hidden="true">
            <p class="truncate text-[17px] font-bold"><span class="bq-num" x-text="clock(ticketHour)">16.00</span>, <span x-text="$store.business.name">Lapangan Juara</span></p>
            <p class="lp-ticket-paid"><span class="bq-num font-bq-display text-bq-title font-bold" x-text="$store.business.rupiah($store.business.price)">Rp120.000</span><b class="rounded-full bg-bq-data-bg px-3.5 py-1 text-bq-body text-bq-data-text">Lunas</b></p>
        </div>
    </div>
</section>
