{{--
    The demo: a small BookQu. The visitor books as a customer (demo-phone) and works as the owner (demo-owner); every change
    on one side shows on the other. It all happens in the browser (resources/js/public/landing/demo.js) with example data;
    nothing is sent, paid or stored on the server. On a phone one side shows at a time.
    `page` is true where the demo is the page itself: its title is then the main heading.
    `next` is where the closing button leads; without it that is the early access form while it is open, otherwise the account.
--}}
@props(['next' => null, 'page' => false])

@php
    $next ??= $isOpen && auth()->guest() ? route('early-access').'#daftar' : null;
    $fillsForm = str_ends_with((string) $next, '#daftar');
@endphp

<section id="demo" aria-labelledby="demo-title" x-data="bookingDemo({{ (float) config('payment.provider_fee_percent') }})" class="relative -scroll-mt-1 overflow-clip bg-bq-primary text-white">
    <div class="mx-auto max-w-[1296px] px-4 py-16 md:px-8 lg:pt-12 lg:pb-16 xl:px-12">
        <div class="grid items-end gap-8 lg:grid-cols-[minmax(0,1fr)_460px]">
            <{{ $page ? 'h1' : 'h2' }} id="demo-title" class="max-w-[18ch] text-[34px] font-bold leading-[1.06] tracking-[-.035em] text-balance md:text-[48px] xl:text-[52px]">Coba jadi pelanggan, lalu lihat layar pemilik</{{ $page ? 'h1' : 'h2' }}>
            <div class="grid gap-3">
                <label class="grid gap-1.5 text-bq-body font-semibold">Nama usaha Anda
                    <input type="text" maxlength="40" autocomplete="off" x-bind:value="$store.business.name" x-on:input="$store.business.rename($event.target.value)"
                        class="h-13 w-full rounded-bq-control border-0 bg-bq-surface px-4 text-base font-semibold text-bq-ink focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-bq-accent">
                </label>
                <div role="group" aria-label="Jenis usaha" class="flex flex-wrap gap-2">
                    @foreach (['court' => 'Lapangan', 'studio' => 'Studio', 'barber' => 'Barbershop', 'class' => 'Kelas', 'clinic' => 'Klinik'] as $key => $label)
                        <button type="button" x-on:click="$store.business.choose('{{ $key }}')" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" x-bind:aria-pressed="($store.business.type === '{{ $key }}').toString()"
                            class="inline-flex min-h-11 cursor-pointer items-center rounded-full border border-white/60 px-3.5 text-bq-body font-semibold transition-colors hover:bg-white/15 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-bq-accent aria-pressed:border-transparent aria-pressed:bg-bq-surface aria-pressed:text-bq-primary">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        <noscript><p class="mt-10 rounded-bq-panel bg-bq-surface p-5 text-bq-ink">Demo ini memerlukan JavaScript. Aktifkan JavaScript di browser untuk mencobanya.</p></noscript>

        <div class="mt-9 lg:mt-8" x-cloak>
            <div role="group" aria-label="Yang bisa dicoba" class="lp-demo-tasks">
                <template x-for="task in tasks" x-bind:key="task.key">
                    <button type="button" x-on:click="attempt(task)" x-bind:data-done="done.includes(task.key) ? '' : null" class="lp-demo-task">
                        <span class="lp-demo-tick"><x-owner.icon name="check" class="size-4" stroke-width="3" x-show="done.includes(task.key)" /></span><span x-text="task.label"></span><span x-show="done.includes(task.key)" class="sr-only">, sudah dicoba</span>
                    </button>
                </template>
            </div>

            <div role="group" aria-label="Layar" class="mt-5 grid grid-cols-2 gap-1 rounded-[16px] bg-white/15 p-1 text-bq-form font-bold lg:hidden">
                @foreach (['customer' => 'Pelanggan', 'owner' => 'Pemilik'] as $key => $label)
                    <button type="button" x-on:click="show('{{ $key }}')" x-bind:aria-pressed="(side === '{{ $key }}').toString()"
                        class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-[12px] focus-visible:outline-3 focus-visible:outline-bq-accent aria-pressed:bg-bq-surface aria-pressed:text-bq-primary">{{ $label }}
                        @if ($key === 'owner')
                            <span x-show="unread" x-text="unread" class="bq-num grid size-5 place-items-center rounded-full bg-bq-accent text-bq-small text-bq-ink"></span>
                        @endif
                    </button>
                @endforeach
            </div>

            <div class="lp-demo mt-5" x-bind:data-side="side">
                <div class="lp-demo-customer min-w-0">
                    <p class="mb-3 text-center text-bq-form font-semibold max-lg:sr-only">Anda sebagai pelanggan</p>
                    <x-public.landing.demo-phone />
                </div>
                <div class="lp-demo-owner min-w-0">
                    <p class="mb-3 text-bq-form font-semibold max-lg:sr-only">Anda sebagai pemilik, contoh tampilan</p>
                    <x-public.landing.demo-owner />
                </div>
            </div>
        </div>

        <div class="mt-8 flex min-h-14 flex-wrap items-center gap-x-6 gap-y-4">
            <div x-show="done.length" x-cloak x-transition.opacity.duration.300ms class="flex flex-wrap items-center gap-x-6 gap-y-3">
                @if ($next !== null)
                    <a href="{{ $next }}" class="bq-btn min-h-14 bg-bq-surface px-7 text-base text-bq-primary hover:bg-bq-primary-light">Buat halaman ini untuk usaha saya</a>
                    @if ($fillsForm)
                        <p class="text-bq-form" x-show="$store.business.named">Nama usaha Anda sudah terisi di formulir.</p>
                    @endif
                @else
                    <x-public.landing.account-action guest-label="Buat halaman ini untuk usaha saya" class="min-h-14 bg-bq-surface px-7 text-base text-bq-primary hover:bg-bq-primary-light" />
                @endif
            </div>
            <p class="text-bq-form">Contoh data. Tidak ada pembayaran sungguhan, dan nama usaha Anda tidak dikirim ke mana pun.</p>
        </div>
    </div>
</section>
