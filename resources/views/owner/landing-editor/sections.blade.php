{{-- Tab Bagian & isi: the list of sections, and one section at a time with its layout, texts and pictures. --}}
@include('owner.landing-editor.sketches')
<div x-show="tab === 'sections'" x-cloak id="panel-sections" role="tabpanel" aria-labelledby="tab-sections">
    <div x-show="!section">
        <h2 class="{{ $panelTitle }}">Bagian halaman</h2>
        <p class="mt-1 text-bq-text-muted">Tekan nama bagian untuk mengubah isinya. Pindahkan dengan panah<span class="max-[56rem]:hidden"> atau seret</span>.</p>
        <ul class="mt-3 divide-y divide-bq-border">
            <template x-for="(item, index) in design.sections" x-bind:key="item.id">
                <li class="flex items-center gap-1 bg-bq-surface py-1.5" x-bind:class="{ 'rounded-bq-control bg-bq-primary-light': dragged?.id === item.id }"
                    x-on:dragover.prevent="dragOver(item.id)" x-on:drop.prevent>
                    <span class="grid h-11 w-6 shrink-0 place-items-center max-[56rem]:hidden" x-bind:class="index > 0 && 'cursor-grab'" x-bind:draggable="(index > 0).toString()" x-on:dragstart="dragStart(item.id, $event)" x-on:dragend="dragEnd()" aria-hidden="true">
                        <svg x-show="index > 0" viewBox="0 0 12 20" class="h-5 w-3 fill-bq-disabled"><circle cx="3" cy="4" r="1.6"/><circle cx="9" cy="4" r="1.6"/><circle cx="3" cy="10" r="1.6"/><circle cx="9" cy="10" r="1.6"/><circle cx="3" cy="16" r="1.6"/><circle cx="9" cy="16" r="1.6"/></svg>
                    </span>
                    <button type="button" class="grid min-h-12 min-w-0 flex-1 cursor-pointer content-center rounded-bq-control px-1.5 text-left hover:bg-bq-background" x-bind:id="'section-' + item.id" x-on:click="open(item.id)">
                        <b class="truncate text-bq-form" x-bind:class="item.visible && !empty.includes(item.id) ? 'text-bq-ink' : 'text-bq-text-muted'" x-text="label(item)"></b>
                        <span class="text-bq-small text-bq-text-muted" x-text="summary(item)"></span>
                    </button>
                    <span class="flex shrink-0" x-show="index > 0">
                        <button type="button" class="bq-btn bq-btn-ghost w-11 px-0" data-move="up" x-bind:aria-label="'Naikkan ' + label(item)" x-bind:disabled="index < 2" x-on:click="move(item.id, -1, $el)"><x-owner.icon name="chevron-down" class="size-5 rotate-180" /></button>
                        <button type="button" class="bq-btn bq-btn-ghost w-11 px-0" data-move="down" x-bind:aria-label="'Turunkan ' + label(item)" x-bind:disabled="index === design.sections.length - 1" x-on:click="move(item.id, 1, $el)"><x-owner.icon name="chevron-down" class="size-5" /></button>
                    </span>
                    <span class="shrink-0" x-show="index > 0">
                        <label class="flex min-h-11 cursor-pointer items-center">
                            <input type="checkbox" role="switch" class="peer sr-only" x-bind:aria-label="'Tampilkan ' + label(item)" x-bind:checked="item.visible" x-on:change="toggle(item.id)">
                            <span aria-hidden="true" class="relative h-7 w-12 rounded-full bg-bq-disabled transition-colors duration-150 after:absolute after:top-[3px] after:left-[3px] after:size-5.5 after:rounded-full after:bg-bq-surface after:transition-transform after:duration-150 peer-checked:bg-bq-data peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-bq-primary"></span>
                        </label>
                    </span>
                </li>
            </template>
        </ul>
        <x-ui.button icon="plus" class="mt-4 w-full" x-show="canAdd" x-on:click="add()">Tambah bagian teks dan gambar</x-ui.button>
    </div>

    <template x-if="current">
        <div class="grid gap-5">
            <div>
                <x-ui.button variant="ghost" size="sm" icon="chevron-left" class="-ml-3" x-on:click="close()">Semua bagian</x-ui.button>
                <h2 x-ref="heading" tabindex="-1" class="mt-1 text-xl font-bold text-bq-ink focus:outline-none" x-text="types[current.type].label"></h2>
            </div>

            <div x-show="empty.includes(section) && emptyNotes[current.type]" class="rounded-bq-control bg-bq-warning-bg p-3.5 text-bq-warning-copy">
                <p x-text="emptyNotes[current.type]?.text"></p>
                <a x-show="emptyNotes[current.type]?.url" x-bind:href="emptyNotes[current.type]?.url" class="bq-link mt-1 inline-flex min-h-9 items-center" x-text="emptyNotes[current.type]?.label" x-on:click="finish($event)"></a>
            </div>
            <p x-show="!current.visible" class="rounded-bq-control bg-bq-background p-3.5 text-bq-text-muted">Bagian ini sedang disembunyikan. <button type="button" class="bq-link cursor-pointer" x-on:click="toggle(section)">Tampilkan</button></p>

            <div x-show="Object.keys(types[current.type].layouts).length > 1">
                <p class="bq-label">Susunan</p>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    <template x-for="[key, name] in Object.entries(types[current.type].layouts)" x-bind:key="key">
                        <button type="button" class="{{ $choice }} grid content-start gap-1.5 p-1.5 pb-2" x-bind:aria-pressed="(current.layout === key).toString()" x-on:click="current.layout !== key && edit((item) => { item.layout = key })">
                            <svg viewBox="0 0 120 72" class="w-full rounded-bq-small bg-bq-background" aria-hidden="true"><use x-bind:href="'#sketch-' + ({ picture: 'left', single: 'statement' }[key] ?? (current.type === 'location' && key === 'signature' ? 'left' : key))"/></svg>
                            <span x-text="name === 'Khas' ? 'Khas ' + templates[design.template].label : name"></span>
                        </button>
                    </template>
                </div>
            </div>

            <template x-for="[key, limit] in Object.entries(texts[current.type] ?? {})" x-bind:key="section + key">
                <label class="grid gap-1.5">
                    <span class="flex justify-between gap-2"><span class="bq-label" x-text="fieldLabel(key)"></span><span class="text-bq-small text-bq-text-muted" x-text="textOf(key).length + ' dari ' + limit + ' huruf'"></span></span>
                    <textarea class="bq-input min-h-0! w-full resize-none" x-bind:rows="limit > 200 ? 6 : (limit > 60 ? 3 : (limit > 30 ? 2 : 1))" x-bind:maxlength="limit" x-bind:data-edit="key" x-bind:placeholder="readyMade(key)"
                        x-effect="fill($el, textOf(key))" x-on:input="setText(key, $el.value)" x-on:blur="$el.value = textOf(key)" x-on:focus="picked = key; mark()"></textarea>
                    <span x-show="key === 'button'" class="bq-hint">Tombol ini selalu membuka halaman booking Anda.</span>
                </label>
            </template>

            <div x-show="pairs[current.type]" data-edit="items" tabindex="-1" class="focus:outline-none">
                <p class="bq-label" x-text="current.type === 'steps' ? 'Tiga langkah' : 'Pertanyaan dan jawaban'"></p>
                <div class="mt-2 grid gap-3">
                    <template x-for="(entry, index) in (pairs[current.type] ? items : [])" x-bind:key="section + index">
                        <div class="grid gap-2 rounded-bq-panel bg-bq-background p-3">
                            <div class="flex items-center gap-2">
                                <input type="text" class="bq-input min-w-0 flex-1" x-bind:data-item="index" x-bind:maxlength="pairs[current.type]?.title" x-bind:aria-label="(current.type === 'steps' ? 'Judul langkah ' : 'Pertanyaan ') + (index + 1)" x-bind:placeholder="current.type === 'steps' ? 'Judul langkah' : 'Pertanyaan'"
                                    x-effect="fill($el, entry.title)" x-on:input="setItem(index, 'title', $el.value)">
                                <x-ui.button variant="ghost" icon="trash" icon-only x-show="current.type === 'faq'" x-bind:aria-label="'Hapus pertanyaan ' + (index + 1)" x-on:click="removeItem(index)" />
                            </div>
                            <textarea rows="2" class="bq-input min-h-0! w-full resize-none" x-bind:maxlength="pairs[current.type]?.text" x-bind:aria-label="(current.type === 'steps' ? 'Penjelasan langkah ' : 'Jawaban ') + (index + 1)" x-bind:placeholder="current.type === 'steps' ? 'Penjelasan' : 'Jawaban'"
                                x-effect="fill($el, entry.text)" x-on:input="setItem(index, 'text', $el.value)"></textarea>
                        </div>
                    </template>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-ui.button size="sm" icon="plus" x-show="current.type === 'faq' && items.length < maxQuestions" x-on:click="addItem()">Tambah pertanyaan</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" x-show="current.content.items" x-on:click="edit((item) => { item.content.items = null })">Pakai tulisan siap pakai</x-ui.button>
                </div>
            </div>

            <div x-show="imageLimit > 0" data-edit="images" tabindex="-1" class="focus:outline-none">
                <p class="flex justify-between gap-2"><span class="bq-label">Gambar</span><span class="text-bq-small text-bq-text-muted" x-text="imageLimit > 1 ? chosenImages.length + ' dari ' + imageLimit + ' dipilih' : ''"></span></p>
                <p class="bq-hint mt-0.5" x-text="chosenImages.length ? 'Tekan lagi untuk melepas. Foto dipotong otomatis supaya pas.' : ({ gallery: 'Tanpa pilihan, foto terbaru dari Galeri yang tampil.', location: 'Tanpa pilihan, gambar peta yang tampil.', free: 'Boleh dikosongkan.' }[current.type] ?? 'Tanpa pilihan, gambar disiapkan otomatis.')"></p>
                <div class="mt-2 grid grid-cols-3 gap-2">
                    <label class="grid aspect-[1.15] cursor-pointer place-content-center justify-items-center gap-1 rounded-bq-control border border-dashed border-bq-selected-border text-center text-bq-small font-bold text-bq-primary hover:bg-bq-primary-light has-focus-visible:outline-2 has-focus-visible:outline-bq-primary">
                        <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" x-on:change="upload($event)" x-bind:disabled="uploading">
                        <x-owner.icon name="upload" class="size-5" /><span x-text="uploading ? 'Mengunggah…' : 'Unggah foto'">Unggah foto</span>
                    </label>
                    <template x-for="image in images" x-bind:key="image.id">
                        <button type="button" class="{{ $choice }} relative aspect-[1.15] overflow-hidden p-1" x-bind:aria-pressed="chosenImages.includes(image.id).toString()" x-bind:aria-label="image.alt || 'Gambar'" x-bind:title="image.alt" x-on:click="toggleImage(image.id)">
                            <img x-bind:src="image.url" alt="" loading="lazy" class="h-full w-full rounded-bq-small object-cover">
                            <span x-show="chosenImages.includes(image.id)" class="absolute top-2 left-2 grid size-6 place-items-center rounded-full bg-bq-primary text-bq-small font-bold text-bq-on-primary" x-text="chosenImages.indexOf(image.id) + 1"></span>
                        </button>
                    </template>
                </div>
            </div>

            <div x-show="current.type === 'services'">
                <p class="bq-label">Layanan yang tampil</p>
                <p class="bq-hint mt-0.5">Tanpa pilihan, layanan favorit tampil lebih dulu. Nama dan harga selalu mengikuti menu Layanan.</p>
                <div class="mt-2 grid gap-1.5">
                    <template x-for="service in services" x-bind:key="service.id">
                        <label class="bq-choice w-full"><input type="checkbox" class="sr-only" x-bind:checked="current?.content.serviceIds?.includes(service.id)" x-on:change="toggleService(service.id); $el.checked = current.content.serviceIds.includes(service.id)"><span class="min-w-0 flex-1 truncate" x-text="service.name"></span><span class="bq-num font-medium" x-text="service.price"></span></label>
                    </template>
                </div>
            </div>

            <div x-show="current.type === 'promo'">
                <p class="bq-label">Promo yang tampil</p>
                <p x-show="!vouchers.length" class="mt-1 text-bq-text-muted">Belum ada promo yang berlaku. <a class="bq-link" href="{{ route('owner.promos.create') }}" x-on:click="finish($event)">Buat promo</a></p>
                <div class="mt-2 grid gap-1.5">
                    <template x-for="voucher in vouchers" x-bind:key="voucher.id">
                        <label class="bq-choice w-full"><input type="radio" name="landing-voucher" class="sr-only" x-bind:checked="current?.content.voucherId === voucher.id" x-on:change="edit((item) => { item.content.voucherId = voucher.id; item.visible = true })"><span class="min-w-0 flex-1"><b x-text="voucher.code"></b> <span class="font-medium" x-text="voucher.offer"></span></span></label>
                    </template>
                </div>
                <x-ui.button size="sm" variant="ghost" class="mt-2" x-show="current.content.voucherId" x-on:click="edit((item) => { item.content.voucherId = null })">Tanpa promo</x-ui.button>
            </div>

            <p x-show="{{ \Illuminate\Support\Js::from(['reviews', 'team', 'hours', 'location']) }}.includes(current.type) && !empty.includes(section)" class="bq-hint" x-text="{ reviews: 'Tiga ulasan terbaru yang tidak disembunyikan. Rata-rata menghitung semua ulasan.', team: 'Dari anggota yang bisa dipilih pelanggan.', hours: 'Dari jam buka di menu Jadwal, termasuk hari tutup.', location: 'Alamat dan nomor WhatsApp dari Profil bisnis.' }[current.type]"></p>

            <div>
                <p class="bq-label">Latar</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($editor['tones'] as $key => $toneLabel)
                        <button type="button" class="{{ $choice }} inline-flex min-h-11 items-center gap-2 px-3" x-bind:aria-pressed="(current.tone === @js($key)).toString()" x-on:click="current.tone !== @js($key) && edit((item) => { item.tone = @js($key) })">
                            @if ($key !== 'auto')<i class="size-6 rounded-bq-tiny outline outline-bq-border" aria-hidden="true" x-bind:style="{ background: {{ ['plain' => "'white'", 'soft' => "'color-mix(in srgb, ' + color('primary') + ' 14%, white)'", 'companion' => "'color-mix(in srgb, ' + color('companion') + ' 20%, white)'", 'brand' => "color('primary')"][$key] }} }"></i>@endif{{ $toneLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            <x-ui.button variant="danger" icon="trash" class="justify-self-start" x-show="current.type === 'free'" x-on:click="remove()">Hapus bagian ini</x-ui.button>
        </div>
    </template>
</div>
