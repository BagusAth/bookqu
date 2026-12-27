{{-- Link, QR code and ready texts (FR-PUBLIC-006, AC-HBK-02). --}}
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_19rem]">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <section class="bq-ringed rounded-bq-panel bg-bq-primary-light p-5 max-sm:before:hidden sm:p-7" x-data="ownerBookingLink(@js(['url' => $link, 'share_text' => 'Booking '.($tenant->namabisnis ?: 'kami').' online: '.$link]), @js(route('owner.dashboard.link-shared')))">
            <h2 class="text-bq-text-muted">Link booking Anda</h2>
            {{-- Without the scheme, as people say it; a long address breaks after a slash first. --}}
            <p class="mt-1 font-bq-heading text-lg font-bold wrap-anywhere text-bq-ink sm:max-w-[85%] sm:text-2xl" title="{{ $link }}">{!! str_replace('/', '/<wbr>', e((string) preg_replace('#^https?://#', '', $link))) !!}</p>
            <div class="mt-5 flex flex-wrap gap-2">
                <x-ui.button variant="primary" icon="copy" x-on:click="copy()"><span x-text="copied ? 'Tersalin' : 'Salin link'">Salin link</span></x-ui.button>
                <x-ui.button :href="$whatsappShareUrl" target="_blank" rel="noopener" icon="whatsapp" x-on:click="mark()">Bagikan ke WhatsApp</x-ui.button>
            </div>
        </section>
        <section class="grid grid-cols-[minmax(0,1fr)] gap-4" aria-label="Teks siap pakai">
            <h2 class="text-bq-section text-bq-ink">Teks siap pakai</h2>
            <div class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:grid-cols-2">
                @foreach ([['Bio Instagram', 'instagram', 'Salin teks bio Instagram', 'Tempel di bagian bio profil.'], ['Pesan WhatsApp', 'whatsapp', 'Salin pesan WhatsApp', 'Untuk status atau balasan otomatis.']] as [$title, $key, $action, $hint])
                    <div class="bq-rows flex flex-col gap-3 p-4 sm:p-5" x-data="ownerCopyText(@js($materials[$key]))">
                        <div><h3 class="font-bold text-bq-ink">{{ $title }}</h3><p class="text-bq-small text-bq-text-muted">{{ $hint }}</p></div>
                        <p class="flex-1 rounded-bq-panel rounded-tl-bq-small bg-bq-background px-4 py-3 break-words whitespace-pre-line text-bq-ink">{{ $materials[$key] }}</p>
                        <x-ui.button icon="copy" class="self-start" x-on:click="copy()"><span x-text="copied ? 'Tersalin' : @js($action)">{{ $action }}</span></x-ui.button>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
    <section class="bq-rows p-4 text-center sm:p-5">
        <h2 class="text-bq-section text-bq-ink">Kode QR</h2>
        <p class="text-bq-small text-bq-text-muted">Pasang di meja kasir atau pintu masuk.</p>
        <div class="mx-auto my-4 w-full max-w-52 rounded-bq-panel bg-bq-primary-light p-4"><div class="rounded-bq-control bg-bq-surface p-2 [&>svg]:h-auto [&>svg]:w-full" role="img" aria-label="Kode QR untuk {{ $link }}">{!! $qrSvg !!}</div></div>
        <div class="grid gap-2">
            <x-ui.button :href="route('owner.booking-page.poster')" icon="external">Buka poster</x-ui.button>
            <x-ui.button :href="route('owner.booking-page.qr')" icon="download">Unduh QR</x-ui.button>
        </div>
    </section>
</div>
