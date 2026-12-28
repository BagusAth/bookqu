{{-- Tampilan (FR-PUBLIC-003, AC-HBK-01, D-028): one form; the phone beside it shows every choice before saving. --}}
@php
    $brand = \App\Support\StorefrontBranding::class;
    $patterns = \App\Support\HeaderPattern::class;
    $look = collect($appearance)->only(['theme_color', 'button_style', 'card_style', 'font_family', 'header_pattern', 'logo_asset_id', 'cover_asset_id'])->map(fn ($value, $key): string => (string) old($key, $value ?? ''))->all();
    // After a refused save the fields show the refused look, which is not the saved one.
    $savedLook = collect($look)->map(fn ($value, $key): string => (string) ($appearance[$key] ?? ''))->all();
    $currentTemplate = $brand::templateKey($look['button_style'], $look['card_style'], $look['font_family']);
    $initials = \App\Support\Initials::of($tenant->namabisnis) ?: 'BQ';
@endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @xl/page:grid-cols-[minmax(0,1fr)_15rem] @4xl/page:grid-cols-[minmax(0,1fr)_19rem]"
    x-data="ownerAppearance({{ \Illuminate\Support\Js::from(['look' => $look, 'savedLook' => $savedLook, 'images' => $pickerImages, 'templates' => $brand::TEMPLATES, 'shapes' => $brand::SHAPES, 'surfaces' => $brand::SURFACES, 'colors' => $colors, 'automaticPattern' => $branding['automaticPattern'], 'colorsUrl' => route('owner.booking-page.appearance.colors', [], false)]) }})">
    <form method="POST" action="{{ route('owner.booking-page.appearance') }}" data-guard x-bind:data-dirty="dirty.toString()" class="grid grid-cols-[minmax(0,1fr)] gap-4">
        @csrf
        <x-ui.button icon="phone" class="justify-self-start @xl/page:hidden" x-on:click="document.getElementById('phone-preview').scrollIntoView({ block: 'center' })">Lihat pratinjau</x-ui.button>
        <section id="look-start" class="bq-rows scroll-mt-24 p-4 sm:p-5" x-data="{ detail: @js($currentTemplate === 'custom' || $errors->hasAny(['button_style', 'card_style', 'font_family'])) }">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                <h2 class="text-bq-section text-bq-ink">Gaya</h2>
                <p class="text-bq-small text-bq-text-muted" aria-live="polite">Dipakai: <b class="text-bq-ink" x-text="template === 'custom' ? 'Kustom' : templates[template].label">{{ $currentTemplate === 'custom' ? 'Kustom' : $brand::TEMPLATES[$currentTemplate]['label'] }}</b></p>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2 sm:gap-3">
                @foreach ($brand::TEMPLATES as $key => $template)
                    <button type="button" data-template="{{ $key }}" aria-pressed="{{ $currentTemplate === $key ? 'true' : 'false' }}" x-on:click="applyTemplate(@js($key))" x-bind:aria-pressed="(template === @js($key)).toString()" class="bq-look">
                        {{-- A small piece of the real page: one service card and its button, in the brand colour chosen below. --}}
                        <span class="grid h-32 content-center overflow-clip rounded-bq-control bg-sf-page p-2 @4xl/page:p-3" x-bind:style="previewStyle" style="{{ $colors['style'] }}" aria-hidden="true">
                            <span class="grid gap-2 bg-sf-surface p-2.5 @4xl/page:p-3" style="font-family: '{{ $template['font_family'] }}', sans-serif; border-radius: {{ $brand::SHAPES[$template['button_style']]['card'] }}; box-shadow: {{ $brand::SURFACES[$template['card_style']]['card'] }}">
                                <span class="block truncate text-bq-form font-bold text-sf-text">Foto</span>
                                <span class="grid min-h-8 place-items-center bg-sf-primary text-bq-small font-bold text-sf-on-primary @4xl/page:justify-self-start @4xl/page:px-4" style="border-radius: {{ $brand::SHAPES[$template['button_style']]['control'] }}">Pesan</span>
                            </span>
                        </span>
                        <span class="px-0.5"><b class="block text-bq-ink">{{ $template['label'] }}</b><span class="block text-bq-small text-bq-text-muted max-sm:sr-only">{{ $brand::BUTTON_STYLES[$template['button_style']]['label'] }} · {{ $brand::CARD_STYLES[$template['card_style']]['label'] }} · {{ $template['font_family'] }}</span></span>
                    </button>
                @endforeach
            </div>
            <button type="button" class="bq-link mt-3 inline-flex min-h-11 items-center gap-1.5" x-on:click="detail = !detail" x-bind:aria-expanded="detail.toString()" aria-controls="look-detail"><span x-text="detail ? 'Tutup pengaturan sendiri' : 'Atur sendiri tombol, kartu, dan huruf'">Atur sendiri tombol, kartu, dan huruf</span><x-owner.icon name="chevron-down" class="size-4" x-bind:class="detail && 'rotate-180'" /></button>
            <div id="look-detail" x-show="detail" @unless ($currentTemplate === 'custom') x-cloak @endunless class="mt-2 grid gap-4 border-t border-bq-border pt-4">
                @foreach ([['button_style', 'Tombol', $branding['buttons']], ['card_style', 'Kartu', $branding['cards']], ['font_family', 'Huruf', array_combine($branding['fonts'], array_map(fn ($font) => ['label' => $font], $branding['fonts']))]] as [$name, $legend, $choices])
                    <fieldset>
                        <legend class="bq-label mb-2">{{ $legend }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($choices as $key => $choice)<x-ui.choice-chip type="radio" :name="$name" :value="$key" :label="$choice['label']" :x-model="'look.'.$name" :checked="$look[$name] === $key" />@endforeach
                        </div>
                        <x-owner.field-error :name="$name" />
                    </fieldset>
                @endforeach
            </div>
        </section>

        <section class="bq-rows p-4 sm:p-5" x-data="{ custom: @js($errors->has('theme_color') || ! in_array(strtoupper($look['theme_color']), $branding['colors'], true)) }">
            <h2 class="text-bq-section text-bq-ink">Warna merek</h2>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                @foreach ($branding['colors'] as $color)
                    <button type="button" class="bq-swatch" style="background-color: {{ $color }}" aria-label="Warna {{ $color }}" x-on:click="look.theme_color = @js($color)" x-bind:aria-pressed="(look.theme_color.toUpperCase() === @js($color)).toString()"></button>
                @endforeach
                <x-ui.button x-on:click="custom = !custom; if (custom) $nextTick(() => $refs.hex.focus())" x-bind:aria-expanded="custom.toString()">Warna lain</x-ui.button>
            </div>
            <div x-show="custom" @unless ($errors->has('theme_color')) x-cloak @endunless class="mt-4 grid max-w-xs gap-1.5">
                <label for="theme-color" class="bq-label">Kode warna</label>
                <div class="flex gap-2">
                    <input type="color" aria-label="Pilih warna" class="h-11 w-14 shrink-0 cursor-pointer rounded-bq-control border border-bq-control bg-bq-surface p-1" x-bind:value="hex ?? '#5746D9'" x-on:input="look.theme_color = $event.target.value.toUpperCase()">
                    <x-ui.input id="theme-color" x-ref="hex" name="theme_color" x-model="look.theme_color" :value="$look['theme_color']" maxlength="7" spellcheck="false" autocomplete="off" class="uppercase tabular-nums" />
                </div>
            </div>
            <x-owner.field-error name="theme_color" />
            <p class="mt-3 flex items-center gap-2 text-bq-small text-bq-text-muted" aria-live="polite"><x-owner.icon name="info" class="size-4 shrink-0" /><span x-text="colorNote"></span></p>
        </section>

        <section class="bq-rows p-4 sm:p-5">
            <fieldset aria-describedby="header-pattern-hint">
                <legend class="text-bq-section text-bq-ink">Pola header</legend>
                <p id="header-pattern-hint" class="text-bq-small text-bq-text-muted">Gambar garis di bagian atas halaman booking. <span x-show="image(look.cover_asset_id)" @unless ($look['cover_asset_id']) x-cloak @endunless>Halaman utama memakai foto sampul Anda, jadi pola ini tampil di halaman jadwal dan pembayaran.</span></p>
                <div class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(max(7rem,30%),1fr))] gap-2 sm:gap-3">
                    @foreach ([$patterns::AUTOMATIC => 'Otomatis', ...$branding['patterns']] as $key => $label)
                        <label class="bq-look relative" data-pattern-choice="{{ $key }}">
                            <input type="radio" name="header_pattern" value="{{ $key }}" x-model="look.header_pattern" class="sr-only" @checked($look['header_pattern'] === $key)>
                            <span class="sf-hero block h-16 rounded-bq-control sm:h-20" x-bind:style="previewStyle" style="{{ $colors['style'] }}" aria-hidden="true"><x-customer.hero-ornament :pattern="$key === $patterns::AUTOMATIC ? $branding['automaticPattern'] : $key" rings="-right-6 -top-3 size-28" class="w-full" /></span>
                            <span class="px-0.5"><b class="block text-bq-ink">{{ $label }}</b>@if ($key === $patterns::AUTOMATIC)<span class="block text-bq-small text-bq-text-muted">Sesuai jenis bisnis</span>@endif</span>
                        </label>
                    @endforeach
                </div>
                <x-owner.field-error name="header_pattern" />
            </fieldset>
        </section>

        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-2">
            @foreach ([['logo_asset_id', 'Logo', 'Tanpa logo, inisial nama bisnis yang tampil.', 'Pilih logo'], ['cover_asset_id', 'Foto sampul', 'Muncul paling atas di halaman booking.', 'Pilih sampul']] as [$name, $title, $hint, $pickLabel])
                <section class="bq-rows p-4 sm:p-5" x-data="{ open: @js($errors->has($name)) }">
                    <div class="flex items-center gap-4">
                        <template x-if="image(look.{{ $name }})"><img x-bind:src="image(look.{{ $name }})" alt="" class="size-16 shrink-0 rounded-bq-panel object-cover"></template>
                        @if ($name === 'logo_asset_id')
                            <span x-show="!image(look.logo_asset_id)" x-bind:style="previewStyle" class="grid size-16 shrink-0 place-items-center rounded-bq-panel bg-sf-tint-strong text-lg font-bold text-sf-primary-text" aria-hidden="true">{{ $initials }}</span>
                        @else
                            {{-- Without a cover the storefront shows the brand colour with the chosen pattern; so does this example. --}}
                            <span x-show="!image(look.cover_asset_id)" x-bind:style="previewStyle" class="block w-24 shrink-0 overflow-clip rounded-bq-control bg-sf-page shadow-bq-card" aria-hidden="true"><span class="sf-hero block h-9">@foreach ($branding['patterns'] as $key => $label)<x-customer.hero-ornament :pattern="$key" rings="-top-8 -right-6 size-20" x-show="pattern === {{ Js::from($key) }}" />@endforeach</span><span class="mx-2 my-1.5 grid gap-1"><span class="h-1.5 w-3/5 rounded-full bg-bq-border-strong"></span><span class="h-1.5 rounded-full bg-bq-border"></span></span></span>
                        @endif
                        <div class="min-w-0"><h2 class="text-bq-section text-bq-ink">{{ $title }}</h2><p class="text-bq-small text-bq-text-muted">{{ $hint }}</p></div>
                    </div>
                    <x-ui.button class="mt-3" x-on:click="open = !open" x-bind:aria-expanded="open.toString()"><span x-text="open ? 'Tutup' : (look.{{ $name }} ? 'Ganti' : @js($pickLabel))">{{ $pickLabel }}</span></x-ui.button>
                    <div x-show="open" @unless ($errors->has($name)) x-cloak @endunless class="mt-4 border-t border-bq-border pt-4">
                        <x-owner.gallery-picker :name="$name" :images="$pickerImages" :model="'look.'.$name" :label="$pickLabel" :gallery-url="route('owner.booking-page', ['section' => 'galeri', 'buka' => 'unggah'])" />
                    </div>
                    <x-owner.field-error :name="$name" />
                </section>
            @endforeach
        </div>

        <p class="px-1 text-bq-text-muted">Nama dan deskripsi bisnis diambil dari <a href="{{ route('owner.settings', ['tab' => 'profile']) }}" class="bq-link">Profil bisnis</a>.</p>

        <div class="bq-dirtybar" x-show="dirty" x-cloak role="status">
            <span class="mr-auto font-semibold text-bq-ink max-sm:sr-only">Belum disimpan</span>
            <x-ui.button class="@xl/page:hidden max-sm:px-3.5" x-on:click="document.getElementById('phone-preview').scrollIntoView({ block: 'center' })">Lihat</x-ui.button>
            <x-ui.button variant="ghost" class="max-sm:px-2.5" x-on:click="undo()">Batalkan</x-ui.button>
            <x-ui.button type="submit" variant="primary" class="max-sm:flex-1"><span>Simpan<span class="max-lg:sr-only"> tampilan</span></span></x-ui.button>
        </div>
    </form>

    @include('owner.booking-page.phone-preview')
</div>
