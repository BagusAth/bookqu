{{-- Tab Template: each card is the owner's own page in that template, drawn by the server. --}}
<div x-show="tab === 'template'" id="panel-template" role="tabpanel" aria-labelledby="tab-template">
    <h2 class="{{ $panelTitle }}">Pilih tampilan</h2>
    <p class="mt-1 text-bq-text-muted">Sudah terisi data bisnis Anda. Tulisan, gambar, dan warna tetap sama saat berganti template.</p>
    <div class="mt-4 grid grid-cols-2 gap-3">
        @foreach ($editor['templates'] as $key => $template)
            <button type="button" class="bq-look relative" x-bind:aria-pressed="(design.template === @js($key)).toString()" x-on:click="useTemplate(@js($key))">
                <span class="relative block aspect-[4/4.4] overflow-hidden rounded-bq-control bg-bq-surface-2" aria-hidden="true" x-data="{ scale: 0.14 }" x-init="new ResizeObserver(() => { scale = $el.clientWidth / 1280 }).observe($el)">
                    <iframe tabindex="-1" scrolling="no" loading="lazy" class="pointer-events-none absolute top-0 left-0 h-[1500px] w-[1280px] origin-top-left border-0" x-bind:src="cardUrl(@js($key))" x-bind:style="`transform:scale(${scale})`"></iframe>
                </span>
                <span class="px-1 pb-0.5"><b class="block text-bq-form text-bq-ink">{{ $template['label'] }}</b><span class="text-bq-small text-bq-text-muted">{{ $template['note'] }}</span></span>
            </button>
        @endforeach
    </div>
    <div class="mt-4 grid justify-items-start gap-3 rounded-bq-panel bg-bq-background p-4">
        <div><p class="font-bold text-bq-ink">Belum punya bayangan?</p><p class="text-bq-text-muted">Coba campuran warna, huruf, dan bentuk yang sudah serasi.</p></div>
        <x-ui.button icon="shuffle" x-on:click="shuffle()">Acak gaya</x-ui.button>
    </div>
</div>
