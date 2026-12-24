{{-- Halaman depan (Premium, FR-PUBLIC-007, D-036, AC-HBK-03): where the page stands and a picture of the draft. It is edited in the full-screen editor. --}}
@if (! $isPro)
    <x-owner.upgrade-prompt stage feature="Halaman depan" plan="Premium" title="Sambut pelanggan dengan halaman sendiri" description="Halaman booking biasa tetap berjalan." :points="['4 template yang bisa diatur sendiri', 'Warna, huruf, tulisan, dan foto Anda', 'Tampil di domain sendiri']" />
@else
    @php
        $domainName = $domain['name'];
        $connected = $domain['status'] === 'connected';
        [$statusTone, $statusTitle, $statusText] = match (true) {
            $landing['published'] && $connected => ['success', 'Tampil di '.$domainName, 'Pelanggan memesan di '.$domainName.'/booking. Link BookQu Anda langsung membuka halaman booking.'],
            $landing['published'] => ['warning', 'Belum terlihat pelanggan', $domainName !== '' ? 'Halaman depan tampil setelah '.$domainName.' terhubung. Link BookQu Anda tetap membuka halaman booking.' : 'Hubungkan domain sendiri supaya halaman depan tampil. Link BookQu Anda tetap membuka halaman booking.'],
            $connected => ['neutral', 'Belum diterbitkan', $domainName.' sekarang membuka halaman booking. Setelah diterbitkan, halaman depan tampil di sana.'],
            default => ['neutral', 'Halaman depan tampil di domain sendiri', 'Terbitkan halaman ini dan hubungkan domain Anda. Link BookQu Anda tetap membuka halaman booking.'],
        };
        $editorUrl = route('owner.booking-page.landing.editor');
    @endphp
    <x-ui.banner :tone="$statusTone" :title="$statusTitle" :description="$statusText" data-landing-status>
        <x-slot:action>
            @if ($connected)
                <x-ui.button :href="'https://'.$domainName" target="_blank" rel="noopener" icon="external">Buka {{ $domainName }}</x-ui.button>
            @else
                <x-ui.button :href="route('owner.booking-page', ['section' => 'domain'])">{{ $domainName !== '' ? 'Lihat status domain' : 'Hubungkan domain' }}</x-ui.button>
            @endif
        </x-slot:action>
    </x-ui.banner>
    <section class="bq-panel grid grid-cols-[minmax(0,1fr)] items-center gap-6 overflow-clip p-5 @3xl/page:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] @3xl/page:p-8" aria-label="Halaman depan">
        <div class="grid justify-items-start gap-3">
            <h2 class="text-bq-title-phone text-balance text-bq-ink md:text-bq-title">{{ $landing['started'] ? 'Lanjutkan halaman depan Anda' : 'Halaman depan Anda sudah terisi' }}</h2>
            <p class="max-w-prose text-bq-form text-bq-text-muted">{{ $landing['started'] ? 'Perubahan tersimpan sendiri. Pelanggan baru melihatnya setelah Anda menerbitkan.' : 'Kami susun dari data bisnis Anda. Ganti template, warna, tulisan, dan fotonya, lalu terbitkan.' }}</p>
            <div class="mt-1 flex flex-wrap gap-2">
                <x-ui.button variant="primary" icon="edit" :href="$editorUrl">Atur halaman depan</x-ui.button>
                <x-ui.button icon="external" :href="route('owner.booking-page.landing.preview')" target="_blank" rel="noopener">Pratinjau penuh</x-ui.button>
            </div>
        </div>
        <a href="{{ $editorUrl }}" tabindex="-1" aria-hidden="true" class="relative block aspect-[16/11] overflow-hidden rounded-bq-panel bg-bq-surface-2 shadow-bq" x-data="{ scale: 0.4 }" x-init="new ResizeObserver(() => { scale = $el.clientWidth / 1280 }).observe($el)">
            <iframe tabindex="-1" scrolling="no" title="Halaman depan" loading="lazy" src="{{ route('owner.booking-page.landing.preview', ['frame' => 1]) }}" class="pointer-events-none absolute top-0 left-0 h-[880px] w-[1280px] origin-top-left border-0" x-bind:style="`transform:scale(${scale})`"></iframe>
        </a>
    </section>
@endif
