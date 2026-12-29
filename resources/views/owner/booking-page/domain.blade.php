{{-- Domain sendiri (Premium, D-005, AC-HBK-03/04): where the domain stands, and the records to add at the domain seller. --}}
@if (! $isPro)
    <x-owner.upgrade-prompt stage feature="Domain sendiri" plan="Premium" title="booking.namabisnis.com" description="Link BookQu Anda tetap berfungsi." :points="['Alamat atas nama bisnis Anda', 'Langkah pemasangan dipandu', 'Dicek otomatis setiap jam']" />
@else
    @php
        $connected = $domain['status'] === 'connected';
        $records = array_filter([
            $domain['cnameTarget'] !== '' ? ['CNAME', 'Mengarahkan alamat ke BookQu', $domain['name'], $domain['cnameTarget'], 'tujuan CNAME'] : null,
            $domain['txtValue'] !== '' ? ['TXT', 'Membuktikan domain ini milik Anda', $domain['txtHost'], $domain['txtValue'], 'nilai TXT'] : null,
        ]);
        $saved = $domain['name'] !== '';
        // Before and after: the same page behind the address of BookQu and behind the own one.
        $platform = \Illuminate\Support\Str::after($link, '://');
        $windows = [
            [$connected ? 'Link BookQu, tetap berfungsi' : 'Sekarang', false],
            [match (true) { $connected => 'Domain Anda, sudah terhubung', $saved => 'Setelah terhubung', default => 'Dengan domain sendiri' }, true],
        ];
    @endphp

    @if (! $domain['configured'])
        <x-ui.banner tone="warning" title="Domain belum bisa dihubungkan" description="Ada yang perlu kami siapkan dulu di pihak BookQu. Tanyakan ke kami lewat Bantuan. Link BookQu Anda tetap berfungsi.">
            <x-slot:action><x-ui.button :href="route('owner.help')">Buka Bantuan</x-ui.button></x-slot:action>
        </x-ui.banner>
    @endif

    <section @class(['rounded-bq-panel p-4 sm:p-6', 'bg-bq-success-bg' => $connected, 'bg-bq-primary-light' => ! $connected]) aria-label="Domain Anda" x-data="{ domain: @js((string) old('custom_domain', $domain['name'])) }">
        <div class="grid grid-cols-[minmax(0,1fr)] items-center gap-3.5 @3xl/page:grid-cols-[minmax(0,1fr)_2.75rem_minmax(0,1.15fr)]">
            @foreach ($windows as [$label, $own])
                <div class="min-w-0">
                    <p @class(['mb-2 flex items-center gap-1.5 text-bq-small font-semibold', 'text-bq-ink' => ! $own, 'text-bq-primary' => $own && ! $connected, 'text-bq-success' => $own && $connected])>@if ($own && $connected)<x-owner.icon name="check" class="size-4.5" />@endif{{ $label }}</p>
                    <div @class(['overflow-clip rounded-bq-control bg-bq-surface', 'border border-bq-disabled opacity-80' => ! $own, 'shadow-bq ring-2' => $own, 'ring-bq-primary' => $own && ! $connected, 'ring-bq-data' => $own && $connected]) aria-hidden="true">
                        <div class="flex items-center gap-1.5 bg-bq-surface-2 px-3 py-2.5">
                            <i class="size-2.5 shrink-0 rounded-full bg-bq-disabled"></i><i class="size-2.5 shrink-0 rounded-full bg-bq-disabled"></i>
                            <span @class(['ml-1 flex min-w-0 flex-1 items-center gap-1.5 rounded-bq-small bg-bq-surface px-2.5 py-1 text-bq-ink', 'font-bold' => $own])>
                                @if ($own)<x-owner.icon name="lock" class="size-3.5 shrink-0" /><span class="truncate" @unless ($connected) x-text="domain.trim().replace(/^https?:\/\//i, '').split('/')[0].toLowerCase() || 'booking.namabisnis.com'" @endunless>{{ $domain['name'] ?: 'booking.namabisnis.com' }}</span>
                                @else<span class="truncate">{{ $platform }}</span>@endif
                            </span>
                        </div>
                        <div class="flex items-center gap-3 p-3.5">
                            <x-ui.service-image :src="$domainPicture" :name="$tenant->jenisbisnis" class="size-16 shrink-0 rounded-bq-small" />
                            <div class="min-w-0"><p class="truncate font-semibold text-bq-ink">{{ $tenant->namabisnis }}</p><p class="line-clamp-2 text-bq-small text-bq-text-muted">{{ $tenant->deskripsi ?: 'Pilih layanan, pilih jam, lalu bayar.' }}</p></div>
                        </div>
                    </div>
                </div>
                @if (! $own)<span aria-hidden="true" @class(['mt-7 grid size-11 place-items-center rounded-bq-control bg-bq-surface @max-3xl/page:hidden', $connected ? 'text-bq-data' : 'text-bq-primary'])><x-owner.icon name="chevron-right" /></span>@endif
            @endforeach
        </div>

        <form method="POST" action="{{ route('owner.booking-page.domain') }}" class="mt-5 grid gap-1.5" x-data="{ sending: false }" x-on:submit="sending = true">
            @csrf
            <label for="custom-domain" class="bq-label">Domain Anda</label>
            <div class="flex flex-wrap items-start gap-2">
                <div class="min-w-0 flex-1 basis-60">
                <x-ui.input id="custom-domain" name="custom_domain" x-model="domain" inputmode="url" autocomplete="off" autocapitalize="none" spellcheck="false" :value="old('custom_domain', $domain['name'])" placeholder="booking.namabisnis.com" class="bg-bq-surface" :aria-invalid="$errors->has('custom_domain') ? 'true' : 'false'" />
                <x-owner.field-error name="custom_domain" />
                </div>
                <x-ui.button type="submit" :variant="$saved ? 'secondary' : 'primary'" x-bind:disabled="sending" class="max-sm:flex-1">Simpan domain</x-ui.button>
            </div>
        </form>
        @if ($saved)
            <div class="mt-3 flex flex-wrap gap-2">
                @if ($connected)<x-ui.button :href="'https://'.$domain['name']" target="_blank" rel="noopener" icon="external" class="max-w-full"><span class="truncate">Buka {{ $domain['name'] }}</span></x-ui.button>@endif
                <form id="remove-domain" method="POST" action="{{ route('owner.booking-page.domain') }}">
                    @csrf
                    <input type="hidden" name="custom_domain" value="">
                    <x-ui.button variant="ghost" class="text-bq-danger" x-data x-on:click="$dispatch('open-confirm', { title: 'Lepas domain?', message: 'Alamat ini tidak lagi membuka halaman bisnis Anda. Link BookQu tetap berfungsi.', detail: {{ \Illuminate\Support\Js::from($domain['name']) }}, formId: 'remove-domain', icon: 'globe', tone: 'danger', confirmText: 'Lepas domain', trigger: $el })">Lepas domain</x-ui.button>
                </form>
            </div>
        @endif
    </section>

    @if (! $saved)
        {{-- Nothing to copy yet: an example address in the DNS settings would do harm (audit PASAR-9). --}}
        <ol class="grid grid-cols-[minmax(0,1fr)] gap-4 @3xl/page:grid-cols-3" aria-label="Tiga langkah menghubungkan domain">
            @foreach ([
                ['Simpan alamatnya', 'Tulis domain yang sudah Anda beli, misalnya dengan awalan booking.', [['booking', '.namabisnis.com']]],
                ['Tambahkan dua catatan DNS', 'Di tempat Anda membeli domain. Isinya muncul di sini setelah disimpan'.($domain['cnameTarget'] !== '' ? ', mengarah ke '.$domain['cnameTarget'] : '').'.', [['CNAME', 'mengarahkan'], ['TXT', 'bukti milik Anda']]],
                ['Tunggu tersambung', 'BookQu mengecek otomatis setiap jam. Link lama tetap berfungsi.', [['Cek otomatis', 'tiap jam']]],
            ] as [$step, $text, $facts])
                <li class="bq-rows flex flex-col gap-3 p-4 sm:p-5">
                    <div class="flex items-center gap-3"><span aria-hidden="true" class="bq-num grid size-7.5 shrink-0 place-items-center rounded-bq-small bg-bq-ink font-bq-display font-bold text-white">{{ $loop->iteration }}</span><h2 class="text-bq-form font-bold text-bq-ink">{{ $step }}</h2></div>
                    <p class="flex-1 wrap-anywhere">{{ $text }}</p>
                    <div class="grid gap-2" aria-hidden="true">@foreach ($facts as [$name, $note])<p class="flex items-center justify-between gap-3 rounded-bq-small bg-bq-background px-3 py-2"><b class="text-bq-ink">{{ $name }}</b><span class="text-bq-small text-bq-text-muted">{{ $note }}</span></p>@endforeach</div>
                </li>
            @endforeach
        </ol>
    @else
        {{-- The check: what it found last time and what comes next. --}}
        <section class="bq-rows overflow-clip" aria-labelledby="check-title">
            <div @class(['flex flex-wrap items-center gap-x-4 gap-y-3 p-4 sm:px-5', 'bg-bq-accent-bg' => ! $connected])>
                <span aria-hidden="true" @class(['grid size-11 shrink-0 place-items-center rounded-bq-control', 'bg-bq-success-bg text-bq-success' => $connected, 'bg-bq-surface text-bq-warning' => ! $connected])><x-owner.icon :name="$connected ? 'check' : ($domain['status'] === 'not_connected' ? 'alert' : 'clock')" class="size-5" /></span>
                <div class="min-w-0 flex-1 basis-52" role="status">
                    <h2 id="check-title" class="text-bq-section text-bq-ink">{{ $domain['statusLabel'] }}</h2>
                    <p class="text-bq-ink">{{ $domain['checkedAt'] ? 'Dicek '.$domain['checkedAt'].'. ' : '' }}{{ $domain['configured'] ? 'BookQu mengecek otomatis setiap jam.' : ($connected ? 'Pelanggan bisa memakai alamat ini.' : 'Pengecekan mulai setelah BookQu siap menerimanya.') }}</p>
                    @if (session()->has('domain_dns'))<p class="mt-1 wrap-anywhere text-bq-ink">DNS {{ $domain['name'] }} saat ini: <b>{{ session('domain_dns') !== [] ? implode(', ', session('domain_dns')) : 'tidak ada catatan CNAME atau A' }}</b>.</p>@endif
                </div>
                @if ($domain['configured'])<form method="POST" action="{{ route('owner.booking-page.domain.check') }}" x-data="{ sending: false }" x-on:submit="sending = true">@csrf<x-ui.button type="submit" icon="redo" x-bind:disabled="sending"><span x-text="sending ? 'Mengecek…' : 'Cek sekarang'">Cek sekarang</span></x-ui.button></form>@endif
            </div>
        </section>

        @if (! $connected && $domain['configured'])
            <section class="bq-rows overflow-clip" aria-label="Catatan DNS">
                <x-ui.panel-head :title="count($records) > 1 ? 'Tambahkan dua catatan ini' : 'Tambahkan catatan ini'" description="Buka pengaturan DNS di tempat Anda membeli domain, lalu salin isinya satu per satu." icon="globe" />
                <ol class="grid grid-cols-[minmax(0,1fr)] gap-3 p-4 sm:p-5">
                    @foreach ($records as [$type, $why, $host, $target, $label])
                        <li class="grid grid-cols-[minmax(0,1fr)] gap-3 rounded-bq-control bg-bq-surface-2 p-3.5 @3xl/page:grid-cols-[13rem_minmax(0,1fr)] @3xl/page:items-center @3xl/page:gap-5">
                            <div class="flex items-center gap-3"><span aria-hidden="true" class="bq-num grid size-7.5 shrink-0 place-items-center rounded-bq-small bg-bq-ink font-bq-display font-bold text-white">{{ $loop->iteration }}</span><div class="min-w-0"><h3 class="font-bold text-bq-ink">Tipe {{ $type }}</h3><p class="text-bq-small text-bq-text-muted">{{ $why }}</p></div></div>
                            <dl class="grid grid-cols-[minmax(0,1fr)] gap-3 @2xl/page:grid-cols-2">
                                @foreach ([['Nama', $host, 'nama '.$type], [$type === 'TXT' ? 'Isi' : 'Tujuan', $target, $label]] as [$term, $text, $what])
                                    <div class="flex min-w-0 flex-col"><dt class="mb-1 text-bq-small text-bq-text-muted">{{ $term }}</dt><dd class="flex flex-1 items-center gap-2 rounded-bq-small bg-bq-surface py-1 pr-1 pl-3"><span class="min-w-0 flex-1 font-semibold break-all text-bq-ink">{{ $text }}</span>
                                        <x-ui.button icon="copy" x-data="ownerCopyText({{ \Illuminate\Support\Js::from($text) }})" x-on:click="copy()" aria-label="Salin {{ $what }}"><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span></x-ui.button></dd></div>
                                @endforeach
                            </dl>
                        </li>
                    @endforeach
                </ol>
                @if ($domain['addresses'] !== [])
                    <details class="border-t border-bq-border px-4 pt-1 pb-3 sm:px-5">
                        <summary class="min-h-11 cursor-pointer content-center font-semibold text-bq-primary">Memakai domain utama tanpa awalan, misalnya namabisnis.com?</summary>
                        <p class="text-bq-text-muted">Ganti catatan CNAME dengan tipe A ke {{ count($domain['addresses']) > 1 ? 'alamat-alamat ini' : 'alamat ini' }}.</p>
                        <ul class="mt-2 grid gap-2">@foreach ($domain['addresses'] as $address)<li class="flex max-w-sm items-center gap-2 rounded-bq-control bg-bq-background py-1 pr-1 pl-3"><b class="flex-1 text-bq-ink tabular-nums">{{ $address }}</b><x-ui.button icon="copy" x-data="ownerCopyText({{ \Illuminate\Support\Js::from($address) }})" x-on:click="copy()" aria-label="Salin alamat A {{ $address }}"><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span></x-ui.button></li>@endforeach</ul>
                    </details>
                @endif
            </section>
            <p class="flex items-start gap-2 px-1 text-bq-text-muted"><x-owner.icon name="info" class="mt-0.5 size-4.5 shrink-0" />Perubahan DNS bisa butuh beberapa jam. Selama menunggu, link BookQu Anda tetap berfungsi.</p>
        @endif
    @endif
@endif
