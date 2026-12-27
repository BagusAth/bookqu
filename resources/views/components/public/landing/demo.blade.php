{{--
    The demo: a small BookQu. The visitor picks a kind of business, and one booking plays by itself on the customer's phone
    (demo-phone) and the owner's window (demo-owner); after it both are free to use. It all happens in the browser
    (resources/js/public/landing/demo.js and demo-story.js) with example data; nothing is sent, paid or stored on the server.
    On a phone one side shows at a time. `page` is true where the demo is the page itself: its title is then the main heading.
--}}
@props(['page' => false])

@php
    $kinds = [
        'court' => ['Lapangan', 'lapangan'], 'studio' => ['Studio', 'podcast'], 'barber' => ['Barbershop', 'salon'],
        'class' => ['Kelas', 'kelas'], 'clinic' => ['Klinik', 'klinik'],
    ];
    $scenes = ['move' => ['Pelanggan pindah jam', 'calendar'], 'promo' => ['Pasang promo', 'tag'], 'refund' => ['Kembalikan uang', 'undo'], 'busy' => ['Lihat jam ramai', 'chart']];
    $sides = ['customer' => 'HP pelanggan', 'owner' => 'Layar Anda'];
@endphp

<section id="demo" aria-labelledby="demo-title" x-data="bookingDemo({{ (float) config('payment.provider_fee_percent') }})" class="relative -scroll-mt-1 overflow-clip bg-bq-primary-light text-bq-ink">
    <div class="lp-demo-section mx-auto max-w-[1296px] px-4 md:px-8 xl:px-12">
        @if ($page)
            <p class="mb-1 text-bq-form font-semibold text-bq-text-muted">Aplikasi booking online untuk usaha jasa</p>
        @endif
        <{{ $page ? 'h1' : 'h2' }} id="demo-title" class="lp-kinds-title">Usaha Anda yang mana?</{{ $page ? 'h1' : 'h2' }}>

        <div x-ref="kinds" role="group" aria-label="Jenis usaha" class="lp-kinds lp-kinds-live">
            @foreach ($kinds as $key => [$label, $picture])
                <button type="button" x-on:click="choose('{{ $key }}')" aria-pressed="false" x-bind:aria-pressed="($store.business.picked && type === '{{ $key }}').toString()" class="lp-kind">
                    <img src="{{ asset('images/layanan/'.$picture.'.svg') }}" alt="">
                    <span class="lp-kind-name">{{ $label }}</span>
                    <span class="lp-kind-sign" aria-hidden="true">
                        <svg class="lp-kind-play" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.2v13.6a1 1 0 0 0 1.5.86l11.2-6.8a1 1 0 0 0 0-1.72L9.5 4.34A1 1 0 0 0 8 5.2Z"/></svg>
                        <x-owner.icon name="check" class="lp-kind-tick" stroke-width="3.5" />
                    </span>
                </button>
            @endforeach
        </div>

        <noscript>
            <ul class="lp-kinds">
                @foreach ($kinds as [$label, $picture])
                    <li class="lp-kind"><img src="{{ asset('images/layanan/'.$picture.'.svg') }}" alt=""><span class="lp-kind-name">{{ $label }}</span></li>
                @endforeach
            </ul>
            <h3 class="mt-10 text-2xl font-bold">Lihat satu booking berjalan</h3>
            <ol class="mt-4 grid list-inside list-decimal gap-x-10 gap-y-3 rounded-bq-panel bg-bq-surface p-6 text-base font-semibold md:grid-cols-2">
                <li>Pelanggan memilih jam di link Anda.</li>
                <li>Lalu membayar.</li>
                <li>Booking langsung masuk ke kalender Anda.</li>
                <li>Ada yang bayar tunai? Catat, jamnya ikut tertutup.</li>
                <li>Ganti warnanya, halaman pelanggan ikut berubah.</li>
                <li>Uang online terkumpul, Anda tinggal mengajukan pencairan.</li>
            </ol>
            <p class="mt-4 text-bq-form">Untuk mencobanya sendiri, aktifkan JavaScript di browser Anda.</p>
        </noscript>

        <div class="lp-demo-room">
            <div x-cloak role="region" aria-label="Lihat satu booking berjalan">
                <div x-ref="bar" class="lp-story" x-bind:data-free="free ? '' : null">
                    <p class="lp-story-line" x-bind:aria-live="state === 'play' && acting ? 'off' : 'polite'" x-text="line"></p>

                    <div class="lp-story-tools">
                        <div role="group" aria-label="Layar" class="lp-story-sides" x-on:click.capture="touch($event)">
                            @foreach ($sides as $key => $label)
                                <button type="button" x-on:click="show('{{ $key }}')" x-bind:aria-pressed="(side === '{{ $key }}').toString()" class="lp-story-side">{{ $label }}
                                    <span x-show="unread.{{ $key }} && side !== '{{ $key }}'" class="lp-story-news"><span class="sr-only">, ada yang baru</span></span>
                                </button>
                            @endforeach
                        </div>
                        <button type="button" x-ref="lead" x-show="state !== 'still'" x-on:click="lead()" x-bind:data-strong="state === 'pause' || (state === 'play' && ! acting) ? '' : null" x-bind:data-compact="state === 'play' && acting ? '' : null" class="lp-story-button">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" x-show="state !== 'end'"><path x-bind:d="state === 'play' && acting ? 'M6.5 5h3.5v14H6.5zM14 5h3.5v14H14z' : 'M8 5.2v13.6a1 1 0 0 0 1.5.86l11.2-6.8a1 1 0 0 0 0-1.72L9.5 4.34A1 1 0 0 0 8 5.2Z'"/></svg>
                            <x-owner.icon name="undo" stroke-width="2.25" x-show="state === 'end'" />
                            <span x-text="leadLabel"></span>
                        </button>
                        <button type="button" x-show="! scene && (state === 'still' || (state === 'play' && acting))" x-on:click="next()" x-bind:data-compact="state === 'play' ? '' : null" class="lp-story-button">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 5.2v13.6a1 1 0 0 0 1.5.86L16 13.2V18a1 1 0 0 0 1 1h1.5a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H17a1 1 0 0 0-1 1v4.8L6.5 4.34A1 1 0 0 0 5 5.2Z"/></svg>
                            <span>Berikutnya</span>
                        </button>
                    </div>

                    <div x-show="! free" class="lp-story-steps" aria-hidden="true">
                        @for ($step = 0; $step < 6; $step++)
                            <i x-bind:data-on="chapter >= {{ $step }} ? '' : null"></i>
                        @endfor
                    </div>
                    <div x-show="free" role="group" aria-label="Coba bagian lainnya" class="lp-story-scenes">
                        @foreach ($scenes as $key => [$label, $icon])
                            <button type="button" x-on:click="startScene('{{ $key }}')" x-bind:aria-pressed="(scene === '{{ $key }}').toString()" class="lp-story-scene">
                                <x-owner.icon :name="$icon" stroke-width="2" /><span>{{ $label }}@if ($key === 'refund')<small>Hanya jika Anda aktifkan</small>@endif</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div x-ref="stage" class="lp-demo" x-on:click.capture="touch($event)" x-on:keyup.tab="touch($event)" x-bind:data-side="side" x-bind:data-both="showsBoth ? '' : null" x-bind:data-telling="state === 'play' || state === 'still' ? '' : null">
                    <div class="lp-demo-customer min-w-0" x-bind:data-dim="dim === 'customer' ? '' : null">
                        <p class="lp-demo-caption text-center">HP pelanggan</p>
                        <x-public.landing.demo-phone />
                    </div>
                    <div class="lp-demo-owner min-w-0" x-bind:data-dim="dim === 'owner' ? '' : null">
                        <p class="lp-demo-caption">Layar Anda</p>
                        <x-public.landing.demo-owner />
                    </div>
                </div>
            </div>
        </div>

        <div class="lp-demo-after">
            <label class="grid gap-1.5 text-bq-form font-semibold" x-cloak>Nama usaha Anda
                <input type="text" maxlength="40" autocomplete="off" placeholder="Contoh: Arena Juara" x-bind:value="$store.business.typed" x-on:input="$store.business.rename($event.target.value)"
                    class="h-13 w-full rounded-bq-control border border-bq-border-strong bg-bq-surface px-4 text-base font-semibold placeholder:font-medium placeholder:text-bq-text-muted focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-bq-primary">
            </label>
            @if ($isOpen && auth()->guest())
                <a href="{{ route('early-access') }}#daftar" class="bq-btn bq-btn-primary min-h-13! px-6 text-base">Buat halaman ini untuk usaha saya</a>
            @else
                <x-public.landing.account-action guest-label="Buat halaman ini untuk usaha saya" class="bq-btn-primary min-h-13! px-6 text-base" />
            @endif
            <p class="text-bq-form text-bq-text-muted">Contoh data dengan paket Premium, tanpa pembayaran sungguhan.</p>
        </div>
    </div>

    <svg x-ref="finger" class="lp-demo-finger" viewBox="0 0 34 38" aria-hidden="true"><path d="M11 5a3.2 3.2 0 0 1 6.4 0v10.2a2.7 2.7 0 0 1 4.4 1.3 2.7 2.7 0 0 1 4.3 1.4 2.5 2.5 0 0 1 4 2V26c0 5.6-3.8 9.5-9.2 9.5h-2.4c-3.2 0-5.3-1.3-7-3.9l-5.7-8.4c-1-1.5-.7-3.2.6-4 1.2-.8 2.7-.5 3.6.7L11 21.5Z"/></svg>
</section>
