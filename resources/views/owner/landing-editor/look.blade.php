{{-- Tab Warna & gaya. The page works out readable text colours by itself (App\Support\LandingPalette). --}}
<div x-show="tab === 'look'" x-cloak id="panel-look" role="tabpanel" aria-labelledby="tab-look" class="grid gap-6">
    <section>
        <h2 class="{{ $panelTitle }}">Warna siap pakai</h2>
        <div class="mt-3 grid grid-cols-4 gap-2">
            @foreach ($editor['palettes'] as $key => $palette)
                <button type="button" class="{{ $choice }} grid content-start gap-1.5 p-1.5 pb-2" x-bind:aria-pressed="(palette === @js($key)).toString()" x-on:click="usePalette(@js($key))">
                    <span class="flex h-12 overflow-hidden rounded-bq-small" aria-hidden="true">
                        <i class="flex-2" style="background: {{ $palette['primary'] }}"></i><i class="flex-1" style="background: {{ $palette['accent'] }}"></i><i class="flex-1" style="background: {{ $palette['companion'] }}"></i>
                    </span>{{ $palette['label'] }}
                </button>
            @endforeach
        </div>
    </section>
    <section>
        <h2 class="{{ $panelTitle }}">Warna sendiri</h2>
        <p class="mt-1 text-bq-text-muted">Tulisan di atasnya otomatis putih atau gelap supaya terbaca.</p>
        <div class="mt-3 grid grid-cols-3 gap-2">
            @foreach (['primary' => 'Utama', 'accent' => 'Aksen', 'companion' => 'Pendamping'] as $key => $colorLabel)
                <label class="grid cursor-pointer gap-1.5 text-bq-small font-semibold text-bq-ink">
                    <input type="color" class="h-12 w-full cursor-pointer rounded-bq-control border border-bq-border-strong bg-bq-surface p-1" x-bind:value="color(@js($key)).toLowerCase()" x-on:input="setColor(@js($key), $event.target.value)">
                    <span class="text-center">{{ $colorLabel }}</span>
                </label>
            @endforeach
        </div>
        <x-ui.button variant="ghost" size="sm" class="mt-2" x-show="!usesBrandColor" x-on:click="useBrandColor()">Ikuti warna merek dari Tampilan</x-ui.button>
    </section>
    <section>
        <h2 class="{{ $panelTitle }}">Huruf</h2>
        <div class="mt-3 grid grid-cols-3 gap-2">
            @foreach ($editor['fonts'] as $key => $font)
                <button type="button" class="{{ $choice }} grid gap-1 overflow-hidden px-1 py-2.5" x-bind:aria-pressed="(design.theme.font === @js($key)).toString()" x-on:click="setTheme('font', @js($key))">
                    <span class="truncate text-xl leading-7 text-bq-ink" style="font-family: '{{ $font['heading'] }}'; font-weight: {{ $key === 'sign' ? 400 : 700 }}" aria-hidden="true">{{ \Illuminate\Support\Str::words($tenant->namabisnis, 1, '') }}</span>{{ $font['label'] }}
                </button>
            @endforeach
        </div>
    </section>
    <section>
        <h2 class="{{ $panelTitle }}">Sudut</h2>
        <div class="mt-3 grid grid-cols-3 gap-2">
            @foreach ($editor['corners'] as $key => $cornerLabel)
                <button type="button" class="{{ $choice }} grid justify-items-center gap-2 px-2 pt-3.5 pb-2.5" x-bind:aria-pressed="(design.theme.corners === @js($key)).toString()" x-on:click="setTheme('corners', @js($key))">
                    <i class="h-7 w-16 {{ ['square' => 'rounded-none', 'rounded' => 'rounded-bq-control', 'pill' => 'rounded-full'][$key] }}" x-bind:style="{ background: color('primary') }" aria-hidden="true"></i>{{ $cornerLabel }}
                </button>
            @endforeach
        </div>
    </section>
    <section>
        <h2 class="{{ $panelTitle }}">Tombol</h2>
        <div class="mt-3 grid grid-cols-3 gap-2">
            @foreach ($editor['buttons'] as $key => $buttonLabel)
                <button type="button" class="{{ $choice }} grid justify-items-center gap-2 px-2 pt-3.5 pb-2.5" x-bind:aria-pressed="(design.theme.button === @js($key)).toString()" x-on:click="setTheme('button', @js($key))">
                    <i class="h-7 w-16 rounded-bq-small" aria-hidden="true" x-bind:style="{{ ['solid' => "{ background: color('primary') }", 'outline' => "{ boxShadow: 'inset 0 0 0 2.5px ' + color('primary') }", 'raised' => "{ background: color('primary'), boxShadow: '0 4px 0 color-mix(in srgb, ' + color('primary') + ' 60%, black)' }"][$key] }}"></i>{{ $buttonLabel }}
                </button>
            @endforeach
        </div>
    </section>
    <section class="rounded-bq-panel bg-bq-background px-4 py-2">
        <x-ui.switch end label="Gerakan saat halaman dibuka" description="Satu kali saja, lalu diam." x-bind:checked="design.theme.motion" x-on:change="settled = !$event.target.checked; setTheme('motion', $event.target.checked)" />
    </section>
    <x-ui.button variant="ghost" class="justify-self-start" x-on:click="templateLook()">Kembalikan gaya template</x-ui.button>
</div>
