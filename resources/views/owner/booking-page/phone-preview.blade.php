{{-- Live phone-sized preview (D-009), built from the customer components so it matches the storefront (BQ-165). --}}
<section id="phone-preview" aria-label="Pratinjau di HP" class="@xl/page:sticky @xl/page:top-24">
    <p class="mb-2 text-center text-bq-small text-bq-text-muted">Pratinjau, dengan layanan Anda</p>
    <div class="mx-auto w-full max-w-72 overflow-hidden rounded-[2rem] border-8 border-bq-ink bg-sf-page text-sf-text" x-bind:style="previewStyle" inert>
        <div class="sf-hero px-3 pb-4 pt-3" x-bind:data-banner="image(look.cover_asset_id) ? '' : null">
            <template x-if="image(look.cover_asset_id)">
                <span><img x-bind:src="image(look.cover_asset_id)" alt="" class="sf-hero-banner"><span class="sf-hero-scrim"></span></span>
            </template>
            @foreach ($branding['patterns'] as $key => $label)
                <x-customer.hero-ornament :pattern="$key" rings="-right-16 top-2 size-40" x-show="pattern === {{ Js::from($key) }}" />
            @endforeach
            <div class="flex items-center gap-2">
                <template x-if="image(look.logo_asset_id)"><img x-bind:src="image(look.logo_asset_id)" alt="" class="size-8 rounded-sf-card-small bg-sf-surface object-cover"></template>
                <template x-if="!image(look.logo_asset_id)"><span class="grid size-8 place-items-center rounded-sf-card-small bg-sf-hero-faint text-xs font-bold">{{ \App\Support\Initials::of($tenant->namabisnis) ?: 'BQ' }}</span></template>
                <span class="text-[11px] font-semibold text-sf-hero-soft">Reservasi online</span>
            </div>
            <p class="mt-3 truncate text-lg font-bold" title="{{ $tenant->namabisnis }}">{{ $tenant->namabisnis }}</p>
            @if ($appearance['deskripsi'])
                <p class="mt-1 line-clamp-2 text-[11px] text-sf-hero-soft">{{ $appearance['deskripsi'] }}</p>
            @endif
        </div>
        <div class="space-y-2 p-3">
            <div class="flex gap-1.5">
                <span class="sf-chip min-h-8 px-3 text-xs" aria-pressed="true">Semua</span>
                <span class="sf-chip min-h-8 px-3 text-xs" aria-pressed="false">Kategori</span>
            </div>
            @forelse ($previewServices as $service)
                {{-- Phone layout of x-customer.service-row; the component's breakpoints follow the screen, not this frame. --}}
                <div class="sf-card-small flex items-center gap-3 p-2.5">
                    <img src="{{ $service['picture'] }}" alt="" class="size-12 shrink-0 rounded-sf-card-small object-cover">
                    <span class="min-w-0 grow">
                        <span class="block truncate text-[13px] font-bold" title="{{ $service['name'] }}">{{ $service['name'] }}</span>
                        <span class="block text-[11px] text-sf-muted">{{ $service['duration'] }} menit</span>
                        <span class="sf-num block text-[13px] font-bold text-sf-primary-text">{{ $service['price'] }}</span>
                    </span>
                </div>
            @empty
                <p class="text-xs text-sf-muted">Belum ada layanan aktif.</p>
            @endforelse
            @if ($previewServices)
                <span class="sf-btn sf-btn-sm w-full">Pilih jadwal</span>
            @endif
        </div>
    </div>
    <p class="mt-3 text-center @xl/page:hidden"><x-ui.button x-on:click="document.getElementById('look-start').scrollIntoView({ block: 'start' })">Kembali mengatur</x-ui.button></p>
</section>
