{{-- Halaman depan (Premium, FR-PUBLIC-007, AC-HBK-03). The preview follows the fields; nothing is public until published. --}}
@if (! $isPro)
    <x-owner.upgrade-prompt stage feature="Halaman depan" plan="Premium" title="Sambut pelanggan dengan halaman sendiri" description="Halaman booking biasa tetap berjalan." :points="['3 susunan siap pakai', 'Judul, banner, dan layanan unggulan', 'Bisa dipasang di domain sendiri']" />
@else
    @php
        $state = ['template' => (string) old('template', $landing['template']), 'headline' => (string) old('headline', $landing['headline']), 'sections' => array_values(array_filter((array) old('sections', $errors->any() ? [] : $landing['sections']), is_string(...))), 'banner' => (string) old('banner_asset_id', $landing['banner_asset_id'] ?? '')];
        $brand = $appearance['theme_color'];
    @endphp
    <form method="POST" action="{{ route('owner.booking-page.landing') }}" class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @xl/page:grid-cols-[minmax(0,1fr)_15rem] @4xl/page:grid-cols-[minmax(0,1fr)_21rem]" data-guard x-bind:data-dirty="dirty.toString()"
        x-data="ownerLanding({{ \Illuminate\Support\Js::from(['fields' => $state, 'published' => $landing['published'], 'edited' => $errors->any(), 'previewUrl' => route('owner.booking-page.landing.preview-form')]) }})">
        @csrf
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
            <fieldset class="bq-rows p-4 sm:p-5">
                <legend class="sr-only">Susunan</legend>
                <p class="text-bq-section text-bq-ink" aria-hidden="true">Susunan</p>
                <div class="mt-3 grid grid-cols-3 gap-2 sm:gap-3">
                    @foreach ($landing['templates'] as $key => $templateLabel)
                        <label class="bq-look">
                            <input type="radio" name="template" value="{{ $key }}" x-model="template" @checked($state['template'] === $key) class="sr-only">
                            {{-- Each layout as customers get it on a wide screen, in the brand colour. --}}
                            <span class="block h-24 overflow-clip rounded-bq-control bg-sf-page p-2 sm:h-28" style="--sf-primary: {{ $brand }}; --sf-tint-strong: color-mix(in srgb, {{ $brand }} 24%, #FFFFFF)" aria-hidden="true">
                                @if ($key === 'creative')
                                    <span class="grid h-full grid-cols-2 overflow-clip rounded-bq-small bg-sf-surface"><span class="grid content-center gap-1.5 p-2"><span class="h-2 rounded-full bg-sf-text"></span><span class="h-2 w-2/3 rounded-full bg-sf-text"></span><span class="mt-1 h-3 w-3/5 rounded-full bg-sf-primary"></span></span><span class="bg-sf-tint-strong"></span></span>
                                @elseif ($key === 'clinic')
                                    <span class="grid h-full grid-rows-[1fr_auto] overflow-clip rounded-bq-small bg-sf-surface"><span class="bg-sf-tint-strong"></span><span class="flex items-center justify-between gap-2 p-2"><span class="h-2 w-2/5 rounded-full bg-sf-text"></span><span class="h-3 w-1/3 rounded-full bg-sf-primary"></span></span></span>
                                @else
                                    <span class="flex h-full items-end rounded-bq-small bg-sf-tint-strong p-1.5"><span class="grid w-3/5 gap-1.5 rounded-bq-tiny bg-sf-surface p-2"><span class="h-2 rounded-full bg-sf-text"></span><span class="h-3 w-3/5 rounded-full bg-sf-primary"></span></span></span>
                                @endif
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
            <div class="bq-dirtybar" x-show="dirty || !published" @if ($landing['published']) x-cloak @endif>
                <span class="mr-auto font-semibold text-bq-ink max-sm:sr-only sm:@max-4xl/page:basis-full" role="status" x-text="dirty ? 'Belum disimpan' : 'Belum diterbitkan'">Belum diterbitkan</span>
                <x-ui.button class="@xl/page:hidden max-sm:px-3.5" x-on:click="document.getElementById('landing-preview').scrollIntoView({ block: 'center' })">Lihat</x-ui.button>
                @unless ($landing['published'])<x-ui.button type="submit" name="action" value="save" class="max-sm:px-3.5 sm:@max-4xl/page:flex-1">Simpan dulu</x-ui.button>@endunless
                <x-ui.button type="submit" name="action" value="publish" variant="primary" class="@max-4xl/page:flex-1">{{ $landing['published'] ? 'Simpan dan terbitkan' : 'Terbitkan' }}</x-ui.button>
            </div>
        </div>
        <section id="landing-preview" aria-label="Pratinjau halaman depan" class="grid min-w-0 gap-3 @xl/page:sticky @xl/page:top-24">
            <div class="flex items-center justify-between gap-2">
                <p class="text-bq-text-muted">Pratinjau</p>
                <div class="flex gap-1.5" role="group" aria-label="Ukuran layar">
                    @foreach (['phone' => 'HP', 'desktop' => 'Komputer'] as $device => $deviceLabel)
                        <button type="button" class="bq-chip min-h-9 px-3 {{ $device === 'phone' ? 'bq-chip-on' : '' }}" x-bind:class="{ 'bq-chip-on': device === @js($device) }" x-bind:aria-pressed="(device === @js($device)).toString()" x-on:click="show(@js($device))">{{ $deviceLabel }}</button>
                    @endforeach
                </div>
            </div>
            <div class="mx-auto w-full overflow-clip border-bq-ink bg-bq-surface shadow-bq" x-bind:class="device === 'phone' ? 'max-w-72 rounded-[2rem] border-8' : 'rounded-bq-control border-4'">
                <div x-ref="frame" class="relative h-136 overflow-clip" x-bind:class="device === 'desktop' && 'h-72!'">
                    <iframe title="Pratinjau halaman depan" tabindex="-1" sandbox="allow-same-origin" class="absolute top-0 left-0 origin-top-left border-0" x-bind:srcdoc="html"
                        x-bind:style="`width:${frameWidth}px;height:${100 / scale}%;transform:scale(${scale})`"></iframe>
                    <div x-show="failed" x-cloak class="absolute inset-x-3 bottom-3 grid justify-items-start gap-2 rounded-bq-control bg-bq-surface p-3 shadow-bq" role="status">
                        <p>Pratinjau belum bisa dimuat. Isian Anda tetap ada.</p>
                        <x-ui.button size="sm" x-on:click="refresh()">Coba lagi</x-ui.button>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap justify-center gap-2">
                <x-ui.button type="submit" name="action" value="save" :formaction="route('owner.booking-page.landing.preview-form')" formtarget="_blank" icon="external">Pratinjau penuh</x-ui.button>
                @if ($landing['published'])<x-ui.button type="submit" name="action" value="unpublish" variant="ghost">Sembunyikan</x-ui.button>@endif
            </div>
        </section>
    </form>
@endif
