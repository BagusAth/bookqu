{{--
    Keyboard shortcuts. A control answers to a key through `data-shortcut`; pressing it clicks that control, so a
    key never does more than the visible button. This dialog lists them (?) and switches them off for this device.
--}}
<div x-data="ownerShortcuts" x-on:keydown.window="press($event)">
    <x-owner.dialog id="owner-shortcuts" title="Pintasan keyboard" description="Tidak berlaku saat Anda sedang mengetik." icon="keyboard" size="lg">
        <div class="grid items-start gap-4 sm:grid-cols-2">
            @foreach ([
                ['Di semua halaman', 'dashboard', ['C' => 'Catat booking', '/' => 'Cari booking atau pelanggan', '1 – 4' => 'Buka Beranda, Kalender, Booking, Pelanggan', '?' => 'Buka daftar ini', 'Esc' => 'Tutup yang sedang terbuka']],
                ['Di Kalender', 'calendar', ['← →' => 'Hari, minggu, atau bulan sebelum dan sesudahnya', 'T' => 'Hari ini', 'H M B' => 'Tampilan hari, minggu, bulan', 'L U' => 'Kolom per layanan, per unit', 'F' => 'Filter']],
            ] as [$group, $icon, $keys])
                <section class="overflow-clip rounded-bq-control ring-1 ring-bq-border">
                    <h3 class="flex items-center gap-2 bg-bq-surface-2 px-3.5 py-2.5 font-bold text-bq-ink"><x-owner.icon :name="$icon" class="size-4.5" />{{ $group }}</h3>
                    <dl class="grid">
                        @foreach ($keys as $key => $does)
                            <div class="flex min-h-12 items-center justify-between gap-3 border-t border-bq-border px-3.5 py-1.5 first:border-0">
                                <dt class="text-bq-text">{{ $does }}</dt>
                                <dd class="flex shrink-0 gap-1">@foreach (explode(' ', str_replace(' – ', '–', (string) $key)) as $cap)<kbd class="bq-num grid h-8 min-w-8 place-items-center rounded-bq-small border border-b-2 border-bq-border-strong bg-bq-surface px-2 font-sans font-bold text-bq-ink">{{ $cap }}</kbd>@endforeach</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
        <div class="mt-4 rounded-bq-control bg-bq-background px-4 py-1.5">
            <x-ui.switch label="Pakai pintasan" description="Berlaku di perangkat ini." end x-model="enabled" x-on:change="remember()" />
        </div>
    </x-owner.dialog>
</div>
