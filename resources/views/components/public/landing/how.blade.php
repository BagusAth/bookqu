{{--
    How BookQu works, drawn as the schedule board of the hero: one lane for the owner, one for the customer, time from
    left to right. On a phone the steps stand below each other, the customer's steps moved to the right.
--}}
@php
    $steps = [
        ['who' => 'owner', 'place' => 'lg:col-start-2 lg:row-start-2', 'icon' => 'services', 'title' => 'Isi layanan dan jam buka', 'text' => 'Nama, harga, dan durasi. Slot bisa terbuka sendiri mengikuti jam buka.'],
        ['who' => 'owner', 'place' => 'lg:col-start-3 lg:row-start-2', 'icon' => 'link', 'title' => 'Bagikan satu link', 'text' => 'Taruh di bio Instagram, kirim lewat WhatsApp, atau cetak kode QR-nya.'],
        ['who' => 'customer', 'place' => 'lg:col-start-4 lg:row-start-3', 'icon' => 'calendar', 'title' => 'Pilih jam lalu bayar', 'text' => 'Dari browser HP, tanpa aplikasi dan tanpa membuat akun.'],
        ['who' => 'owner', 'place' => 'lg:col-start-5 lg:row-start-2', 'icon' => 'bell', 'title' => 'Booking masuk ke kalender', 'text' => 'Jamnya langsung tertutup untuk orang lain dan Anda diberi tahu.'],
        ['who' => 'customer', 'place' => 'lg:col-start-5 lg:row-start-3', 'icon' => 'check', 'title' => 'Terima konfirmasi di email', 'text' => 'Ada link untuk melihat bukti bayar dan memindahkan jadwal.'],
    ];
@endphp

<section id="cara-kerja" aria-labelledby="how-title" class="mx-auto max-w-[1296px] scroll-mt-20 px-4 pt-20 md:px-8 md:pt-28 xl:px-12">
    <h2 id="how-title" class="text-[28px] font-bold leading-tight tracking-[-.02em] text-balance md:text-[40px]">Anda menyiapkan sekali, pelanggan memesan sendiri</h2>
    <div class="mt-6 rounded-[24px] bg-bq-data-soft p-4 md:mt-8 md:p-6 lg:p-8">
        <ol class="grid gap-3 lg:grid-cols-[104px_repeat(4,minmax(0,1fr))] lg:grid-rows-[auto_auto_auto] lg:gap-x-3 lg:gap-y-4">
            {{-- Axis and lanes: the picture of a board, not steps. --}}
            <li role="presentation" aria-hidden="true" class="hidden text-bq-body font-semibold text-bq-text-muted lg:contents">
                <span class="col-span-2 col-start-2 row-start-1 border-b-2 border-bq-heat-2 pb-2">Sekali di awal</span>
                <span class="col-start-4 row-start-1 border-b-2 border-bq-heat-2 pb-2">Kapan saja</span>
                <span class="col-start-5 row-start-1 border-b-2 border-bq-accent pb-2 text-bq-ink">Saat itu juga</span>
                <span class="col-start-1 row-start-2 self-center text-lg font-bold text-bq-ink">Anda</span>
                <span class="col-start-1 row-start-3 self-center text-lg font-bold text-bq-ink">Pelanggan</span>
                <span class="col-span-4 col-start-2 row-start-2 -mx-1.5 rounded-[20px] bg-bq-surface"></span>
                <span class="col-span-4 col-start-2 row-start-3 -mx-1.5 rounded-[20px] bg-bq-surface"></span>
            </li>
            @foreach ($steps as $step)
                <li @class(['relative rounded-bq-panel p-4 lg:my-1.5 lg:p-5', $step['place'],
                    'mr-8 bg-bq-primary-light shadow-[inset_5px_0_0_var(--color-bq-primary)] md:mr-[30%] lg:mr-0' => $step['who'] === 'owner',
                    'ml-8 bg-bq-data-bg shadow-[inset_5px_0_0_var(--color-bq-data)] md:ml-[30%] lg:ml-0' => $step['who'] === 'customer'])>
                    <p class="flex items-center gap-2 text-bq-small font-semibold lg:mb-3">
                        <span @class(['grid size-9 place-items-center rounded-full bg-bq-surface', 'text-bq-primary' => $step['who'] === 'owner', 'text-bq-data-text' => $step['who'] === 'customer'])><x-owner.icon :name="$step['icon']" class="size-4.5" /></span>
                        <span class="lg:sr-only">{{ $step['who'] === 'owner' ? 'Anda' : 'Pelanggan' }}</span>
                    </p>
                    <h3 class="mt-2 text-bq-section font-bold text-balance">{{ $step['title'] }}</h3>
                    <p class="mt-1 text-bq-form text-bq-text-muted">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
