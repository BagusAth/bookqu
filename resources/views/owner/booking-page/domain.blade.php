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
    @endphp
    <section class="bq-ringed rounded-bq-panel bg-bq-primary-light p-5 sm:p-6">
        <form method="POST" action="{{ route('owner.booking-page.domain') }}" class="grid gap-1.5" x-data="{ sending: false }" x-on:submit="sending = true">
            @csrf
            <label for="custom-domain" class="bq-label">Domain</label>
            <div class="flex flex-wrap gap-2">
                <x-ui.input id="custom-domain" name="custom_domain" inputmode="url" autocomplete="off" autocapitalize="none" spellcheck="false" :value="old('custom_domain', $domain['name'])" placeholder="booking.namabisnis.com" class="min-w-0 flex-1 basis-60 bg-bq-surface" :aria-invalid="$errors->has('custom_domain') ? 'true' : 'false'" />
                <x-ui.button type="submit" variant="primary" x-bind:disabled="sending">Simpan domain</x-ui.button>
            </div>
            <x-owner.field-error name="custom_domain" />
        </form>
        @if ($domain['name'] !== '')
            <ol class="mt-5 grid grid-cols-3 gap-2" aria-label="Kemajuan domain">
                @foreach ([['Domain disimpan', $domain['name'], 'done'], [$domain['status'] === 'not_connected' ? 'Belum terhubung' : ($connected ? 'DNS benar' : 'Menunggu DNS'), $domain['checkedAt'] ? 'Dicek '.$domain['checkedAt'].' WIB' : 'Sedang dicek', $connected ? 'done' : 'now'], ['Terhubung', $connected ? 'Pelanggan bisa membukanya' : 'Setelah catatan DNS benar', $connected ? 'done' : 'next']] as [$step, $text, $state])
                    <li class="min-w-0" @if ($state === 'now') aria-current="step" @endif>
                        <span @class(['mb-2 block h-1.5 rounded-full', 'bg-bq-primary' => $state === 'done', 'bg-bq-accent' => $state === 'now', 'bg-bq-surface' => $state === 'next']) aria-hidden="true"></span>
                        <b @class(['block', 'text-bq-ink' => $state !== 'next', 'text-bq-text-muted' => $state === 'next'])>{{ $step }}</b>
                        <span class="block truncate text-bq-small text-bq-text-muted" title="{{ $text }}">{{ $text }}</span>
                    </li>
                @endforeach
            </ol>
            <div class="mt-5 flex flex-wrap gap-2">
                @if ($connected)<x-ui.button :href="'https://'.$domain['name']" target="_blank" rel="noopener" icon="external">Buka {{ $domain['name'] }}</x-ui.button>@endif
                <form method="POST" action="{{ route('owner.booking-page.domain.check') }}" x-data="{ sending: false }" x-on:submit="sending = true">@csrf<x-ui.button type="submit" x-bind:disabled="sending">Cek sekarang</x-ui.button></form>
                <form id="remove-domain" method="POST" action="{{ route('owner.booking-page.domain') }}">
                    @csrf
                    <input type="hidden" name="custom_domain" value="">
                    <x-ui.button variant="ghost" x-data x-on:click="$dispatch('open-confirm', { title: 'Lepas domain?', message: {{ \Illuminate\Support\Js::from($domain['name'].' tidak lagi membuka halaman booking Anda. Link BookQu tetap berfungsi.') }}, formId: 'remove-domain', confirmText: 'Lepas domain', trigger: $el })">Lepas domain</x-ui.button>
                </form>
            </div>
            @if (session()->has('domain_dns'))<p class="mt-3 break-words">DNS {{ $domain['name'] }} saat ini: {{ session('domain_dns') !== [] ? implode(', ', session('domain_dns')) : 'tidak ada catatan CNAME atau A' }}.</p>@endif
        @endif
    </section>

    @if (! $domain['configured'])
        <x-ui.banner tone="warning" title="Domain belum bisa dihubungkan" description="Tujuan DNS BookQu belum diatur. Hubungi tim BookQu sebelum menghubungkan domain." />
    @elseif ($domain['name'] === '')
        {{-- Nothing to copy yet: an example address in the DNS settings would do harm (audit PASAR-9). --}}
        <section class="bq-rows p-4 sm:p-6">
            <h2 class="text-bq-section text-bq-ink">Tiga langkah</h2>
            <ol class="mt-4 grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:grid-cols-3 @2xl/page:gap-6">
                @foreach ([['Simpan alamatnya', 'Tulis domain yang sudah Anda beli, misalnya dengan awalan booking.'], ['Tambahkan dua catatan DNS', 'Di tempat Anda membeli domain. Isinya muncul di sini setelah alamat disimpan, mengarah ke '.($domain['cnameTarget'] ?: 'BookQu').'.'], ['Tunggu tersambung', 'BookQu mengecek setiap jam. Link BookQu Anda tetap berfungsi.']] as [$step, $text])
                    <li class="flex items-start gap-3 @2xl/page:grid @2xl/page:content-start"><span class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-primary-light font-bold text-bq-primary" aria-hidden="true">{{ $loop->iteration }}</span><span class="min-w-0"><b class="block text-bq-ink">{{ $step }}</b><span class="block wrap-anywhere text-bq-text-muted">{{ $text }}</span></span></li>
                @endforeach
            </ol>
        </section>
    @elseif (! $connected)
        <section class="bq-rows p-4 sm:p-6">
            <h2 class="text-bq-section text-bq-ink">{{ count($records) > 1 ? 'Tambahkan dua catatan ini' : 'Tambahkan catatan ini' }}</h2>
            <p class="text-bq-text-muted">Buka pengaturan DNS di tempat Anda membeli domain.</p>
            <ol class="mt-4 grid grid-cols-[minmax(0,1fr)] gap-5">
                @foreach ($records as [$type, $why, $host, $target, $label])
                    <li class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 gap-y-3">
                        <span class="grid size-10 place-items-center rounded-bq-control bg-bq-primary-light font-bold text-bq-primary" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div><h3 class="font-bold text-bq-ink">Tipe {{ $type }}</h3><p class="text-bq-small text-bq-text-muted">{{ $why }}</p></div>
                        <dl class="col-span-2 grid grid-cols-[minmax(0,1fr)] gap-3 @2xl/page:col-span-1 @2xl/page:col-start-2 @2xl/page:grid-cols-2">
                            @foreach ([['Nama', $host, 'nama '.$type], [$type === 'TXT' ? 'Isi' : 'Tujuan', $target, $label]] as [$term, $text, $what])
                                <div class="min-w-0"><dt class="mb-1 text-bq-small text-bq-text-muted">{{ $term }}</dt><dd class="flex items-center gap-2 rounded-bq-control bg-bq-background py-1 pr-1 pl-3"><span class="min-w-0 flex-1 font-semibold break-all text-bq-ink">{{ $text }}</span>
                                    <x-ui.button icon="copy" x-data="ownerCopyText({{ \Illuminate\Support\Js::from($text) }})" x-on:click="copy()" aria-label="Salin {{ $what }}"><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span></x-ui.button></dd></div>
                            @endforeach
                        </dl>
                    </li>
                @endforeach
            </ol>
            @if ($domain['addresses'] !== [])
                <details class="mt-5 border-t border-bq-border pt-3">
                    <summary class="min-h-11 cursor-pointer content-center font-semibold text-bq-primary">Memakai domain utama tanpa awalan, misalnya namabisnis.com?</summary>
                    <p class="text-bq-text-muted">Ganti catatan CNAME dengan tipe A ke {{ count($domain['addresses']) > 1 ? 'alamat-alamat ini' : 'alamat ini' }}.</p>
                    <ul class="mt-2 grid gap-2">@foreach ($domain['addresses'] as $address)<li class="flex max-w-sm items-center gap-2 rounded-bq-control bg-bq-background py-1 pr-1 pl-3"><b class="flex-1 text-bq-ink tabular-nums">{{ $address }}</b><x-ui.button icon="copy" x-data="ownerCopyText({{ \Illuminate\Support\Js::from($address) }})" x-on:click="copy()" aria-label="Salin alamat A {{ $address }}"><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span></x-ui.button></li>@endforeach</ul>
                </details>
            @endif
        </section>
        <p class="flex items-start gap-2 px-1 text-bq-text-muted"><x-owner.icon name="info" class="mt-0.5 size-4.5 shrink-0" />Perubahan DNS bisa butuh beberapa jam. Selama menunggu, link BookQu Anda tetap berfungsi.</p>
    @endif
@endif
