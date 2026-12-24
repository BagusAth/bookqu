{{--
    Keyboard shortcuts. A control answers to a key through `data-shortcut`; pressing it clicks that control, so a
    key never does more than the visible button. This dialog lists them (?) and switches them off for this device.
--}}
<div x-data="ownerShortcuts" x-on:keydown.window="press($event)">
    <x-owner.dialog id="owner-shortcuts" title="Pintasan keyboard" description="Tidak berlaku saat Anda sedang mengetik.">
        <div class="grid gap-5">
            @foreach ([
                'Di semua halaman' => ['C' => 'Catat booking', '/' => 'Cari booking atau pelanggan', '1 – 4' => 'Buka Beranda, Kalender, Booking, Pelanggan', '?' => 'Buka daftar ini', 'Esc' => 'Tutup yang sedang terbuka'],
                'Di Kalender' => ['← →' => 'Hari, minggu, atau bulan sebelum dan sesudahnya', 'T' => 'Hari ini', 'H M B' => 'Tampilan hari, minggu, bulan', 'L U' => 'Kolom per layanan, per unit', 'F' => 'Filter'],
            ] as $group => $keys)
                <section>
                    <h3 class="mb-1 font-bold text-bq-ink">{{ $group }}</h3>
                    <dl class="grid">
                        @foreach ($keys as $key => $does)
                            <div class="flex min-h-11 items-center justify-between gap-4 border-t border-bq-border first:border-0">
                                <dt class="text-bq-text">{{ $does }}</dt>
                                <dd class="flex shrink-0 gap-1">@foreach (explode(' ', str_replace(' – ', '–', (string) $key)) as $cap)<kbd class="bq-num grid h-8 min-w-8 place-items-center rounded-bq-small border border-bq-border-strong bg-bq-background px-2 font-sans font-bold text-bq-ink">{{ $cap }}</kbd>@endforeach</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
            <label class="flex min-h-13 cursor-pointer items-center justify-between gap-4 rounded-bq-control bg-bq-background px-4 py-2">
                <span><span class="block font-bold text-bq-ink">Pakai pintasan</span><span class="block text-bq-small text-bq-text-muted">Berlaku di perangkat ini.</span></span>
                <input type="checkbox" class="size-5 accent-bq-primary" x-model="enabled" x-on:change="remember()">
            </label>
        </div>
    </x-owner.dialog>
</div>
