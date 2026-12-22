{{-- Halaman depan (Premium, FR-PUBLIC-007, AC-HBK-03). The preview follows the fields; nothing is public until published. --}}
@if (! $isPro)
    <x-owner.upgrade-prompt stage feature="Halaman depan" plan="Premium" title="Sambut pelanggan dengan halaman sendiri" description="Halaman booking biasa tetap berjalan." :points="['3 susunan siap pakai', 'Judul, banner, dan layanan unggulan', 'Bisa dipasang di domain sendiri']" />
@else
    @php
        $state = ['template' => (string) old('template', $landing['template']), 'headline' => (string) old('headline', $landing['headline']), 'sections' => array_values(array_filter((array) old('sections', $errors->any() ? [] : $landing['sections']), is_string(...))), 'banner' => (string) old('banner_asset_id', $landing['banner_asset_id'] ?? ''), 'images' => array_column($pickerImages, 'url', 'id')];
    @endphp
    <form method="POST" action="{{ route('owner.booking-page.landing') }}" class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_21rem]" x-data="{{ \Illuminate\Support\Js::from($state) }}">
        @csrf
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
            <fieldset class="bq-rows p-4 sm:p-5">
                <legend class="sr-only">Susunan</legend>
                <p class="text-bq-section text-bq-ink" aria-hidden="true">Susunan</p>
                <div class="mt-3 grid grid-cols-3 gap-2 sm:gap-3">
                    @foreach ($landing['templates'] as $key => $templateLabel)
                        <label class="bq-look">
                            <input type="radio" name="template" value="{{ $key }}" x-model="template" @checked($state['template'] === $key) class="sr-only">
                            <span class="bq-look-art" aria-hidden="true">
                                @if ($key === 'creative')<span class="grid h-full grid-cols-2 gap-1.5"><span class="rounded-bq-small bg-bq-primary"></span><span class="h-1/2 rounded-bq-small bg-bq-accent"></span></span>
                                @elseif ($key === 'clinic')<span class="grid h-full content-center justify-items-center gap-1.5 rounded-bq-small bg-bq-surface"><span class="h-2 w-3/5 rounded-full bg-bq-primary"></span><span class="h-1.5 w-2/5 rounded-full bg-bq-selected-border"></span></span>
                                @else<span class="grid h-full grid-cols-3 grid-rows-2 gap-1.5"><span class="col-span-3 rounded-bq-small bg-bq-primary"></span><span class="rounded-bq-small bg-bq-surface"></span><span class="rounded-bq-small bg-bq-surface"></span><span class="rounded-bq-small bg-bq-surface"></span></span>@endif
                            </span>
                            <b class="px-0.5 text-bq-ink">{{ $templateLabel }}</b>
                        </label>
                    @endforeach
                </div>
                <x-owner.field-error name="template" />
            </fieldset>
            <section class="bq-rows grid gap-5 p-4 sm:p-5">
                <x-ui.field label="Judul" for="landing-headline-input" name="headline" hint="Kosongkan untuk memakai nama bisnis.">
                    <x-ui.input id="landing-headline-input" name="headline" maxlength="120" x-model="headline" :value="$state['headline']" :placeholder="$tenant->namabisnis" />
                </x-ui.field>
                <div class="grid gap-2">
                    <p class="bq-label">Banner</p>
                    <x-owner.gallery-picker name="banner_asset_id" :images="$pickerImages" model="banner" :gallery-url="route('owner.booking-page', ['section' => 'galeri', 'buka' => 'unggah'])" label="Pilih banner" />
                    <x-owner.field-error name="banner_asset_id" />
                </div>
            </section>
            <fieldset class="bq-rows p-4 sm:p-5">
                <legend class="sr-only">Bagian yang tampil</legend>
                <p class="mb-1 text-bq-section text-bq-ink" aria-hidden="true">Bagian yang tampil</p>
                <div class="divide-y divide-bq-border">
                    @foreach ($landing['sectionLabels'] as $key => $sectionLabel)
                        <div class="py-1.5"><x-ui.switch end name="sections[]" :value="$key" x-model="sections" :checked="in_array($key, $state['sections'], true)" :label="$sectionLabel" :description="['tentang' => 'Dari deskripsi di Profil bisnis', 'layanan' => 'Tiga layanan, yang favorit lebih dulu', 'kontak' => 'Alamat dan WhatsApp dari Profil bisnis'][$key] ?? null" /></div>
                    @endforeach
                </div>
                <x-owner.field-error name="sections.*" />
            </fieldset>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="submit" name="action" value="publish" variant="primary">{{ $landing['published'] ? 'Simpan dan terbitkan' : 'Terbitkan' }}</x-ui.button>
                <x-ui.button type="submit" name="action" value="save">{{ $landing['published'] ? 'Simpan' : 'Simpan dulu' }}</x-ui.button>
                <x-ui.button type="submit" name="action" value="save" :formaction="route('owner.booking-page.landing.preview-form')" formtarget="_blank" icon="external">Pratinjau penuh</x-ui.button>
                @if ($landing['published'])<x-ui.button type="submit" name="action" value="unpublish" class="sm:ml-auto">Sembunyikan</x-ui.button>@endif
            </div>
        </div>
        <section aria-label="Pratinjau halaman depan" class="@4xl/page:sticky @4xl/page:top-24">
            <p class="mb-2 text-center text-bq-small text-bq-text-muted">Pratinjau</p>
            <div class="overflow-clip rounded-bq-panel bg-bq-surface shadow-bq" inert>
                <div class="grid" x-bind:class="{ 'bg-bq-ink text-bq-surface': template !== 'clinic', 'grid-cols-2 items-center': template === 'creative' && images[banner] }">
                    <template x-if="images[banner]"><img x-bind:src="images[banner]" alt="" class="aspect-2/1 size-full object-cover" x-bind:class="{ 'order-last': template === 'creative', 'opacity-60 [grid-area:1/1]': template === 'modern' }"></template>
                    <div class="relative self-end p-4" x-bind:class="template === 'modern' && images[banner] && '[grid-area:1/1]'">
                        <p class="font-bq-heading text-lg leading-tight font-bold break-words" x-text="headline.trim() || @js($tenant->namabisnis)"></p>
                        <span class="mt-3 inline-block rounded-bq-control bg-bq-primary px-3 py-2 text-bq-small font-semibold text-bq-surface" x-text="template === 'clinic' ? 'Buat janji' : 'Pilih layanan'"></span>
                    </div>
                </div>
                <div class="grid gap-4 p-4 empty:hidden">
                    @if (trim((string) $tenant->deskripsi) !== '')<div x-show="sections.includes('tentang')"><b class="text-bq-ink">Tentang kami</b><p class="line-clamp-3 text-bq-small text-bq-text-muted">{{ $tenant->deskripsi }}</p></div>@endif
                    @if ($previewServices)<ul x-show="sections.includes('layanan')" class="grid grid-cols-3 gap-2">@foreach ($previewServices as $service)<li class="min-w-0"><img src="{{ $service['picture'] }}" alt="" class="mb-1 aspect-3/2 w-full rounded-bq-control object-cover"><p class="line-clamp-2 text-bq-small leading-tight font-semibold text-bq-ink">{{ $service['name'] }}</p><p class="text-bq-small text-bq-text-muted">{{ $service['price'] }}</p></li>@endforeach</ul>@endif
                    @if (trim((string) $tenant->alamat) !== '')<div x-show="sections.includes('kontak')"><b class="text-bq-ink">Lokasi dan kontak</b><p class="line-clamp-2 text-bq-small text-bq-text-muted">{{ $tenant->alamat }}</p></div>@endif
                </div>
            </div>
        </section>
    </form>
@endif
