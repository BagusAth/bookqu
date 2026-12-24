        {{-- ── Tab Layanan ── --}}
        {{-- BQ-162: one toolbar as in the prototype (#/layanan): view switch, then the plan quota on the right. --}}
        @php
            $percent = $usage['unlimited'] || $usage['max'] <= 0 ? 0 : min(100, (int) round($usage['used'] / $usage['max'] * 100));
            $categoryName = collect($categoryOptions)->firstWhere('id', $filters['category'])['name'] ?? null;
        @endphp
        <div class="bq-toolbar">
            <x-ui.segmented label="Tampilan layanan" :selected="request('tampil') === 'kisi' ? 'grid' : 'list'" :options="[
                'list' => ['label' => 'Daftar', 'href' => route('owner.services', request()->except(['tampil', 'page']))],
                'grid' => ['label' => 'Kisi bergambar', 'href' => route('owner.services', ['tampil' => 'kisi'] + request()->except('page'))],
            ]" />
            @if ($categoryName || $filters['katakunci'] !== '')
                <a class="bq-btn bq-btn-secondary bq-btn-sm" href="{{ route('owner.services', request()->only('tampil')) }}" title="Hapus saringan">
                    {{ $categoryName ? 'Kategori: '.$categoryName : 'Cari: '.$filters['katakunci'] }} <x-owner.icon name="x" class="h-3.5 w-3.5" />
                </a>
            @endif
            <span class="ml-auto">
                @if ($usage['unlimited'])
                    <span id="usage-meter-label" class="text-bq-small text-bq-text-muted">Tanpa batas jumlah layanan di paket Anda</span>
                @else
                    <span class="grid w-56 gap-1.5">
                        <span class="flex justify-between text-bq-small"><span id="usage-meter-label" class="text-bq-text-muted">Layanan</span><span class="bq-num font-semibold">{{ $usage['used'] }} dari {{ $usage['max'] }}</span></span>
                        <span class="block h-1.5 overflow-hidden rounded-full bg-bq-surface-2" role="progressbar" aria-labelledby="usage-meter-label" aria-valuemin="0" aria-valuemax="{{ $usage['max'] }}" aria-valuenow="{{ $usage['used'] }}">
                            <span class="block h-full rounded-full {{ $percent >= 80 ? 'bg-bq-warning-dot' : 'bg-bq-primary' }}" style="width: {{ $percent }}%"></span>
                        </span>
                    </span>
                @endif
            </span>
        </div>

        @if ($modeChoiceNames)
            {{-- BQ-194: older services keep working as shared until the owner chooses. --}}
            <x-ui.banner tone="warning" title="Pilih cara dijual: {{ implode(', ', $modeChoiceNames) }}"
                description="Saat ini orang lain masih bisa memesan jam yang sama dan harga dikalikan jumlah peserta. Buka Ubah pada layanan itu, lalu pilih “Disewa satu pihak” atau “Dipakai bersama per orang”." />
        @endif

        @unless ($usage['canCreate'])
            {{-- AC-LYN-01: the server refuses a service above the limit; this explains why and where to go. --}}
            <x-owner.upgrade-prompt feature="Layanan tambahan" plan="Basic+" :description="$usage['message']" />
        @endunless

        @if (count($serviceCards) === 0)
            @if ($filters['katakunci'] !== '' || $filters['category'] !== null)
                <x-owner.empty-state title="Tidak ada layanan yang cocok" description="Ubah kata kunci atau kategori untuk melihat layanan lain." action-label="Tampilkan semua" :action-href="route('owner.services')" />
            @else
                <x-owner.empty-state title="Belum ada layanan" description="Tambahkan layanan pertama Anda. Setelah disimpan, buka Jam Buka & Harga agar pelanggan bisa memilih slot.">
                    @if ($usage['canCreate'])
                        <x-slot:action>
                            <button type="button" class="{{ $buttonPrimary }}" x-on:click="openService(null, $el)">Tambah layanan</button>
                        </x-slot:action>
                    @endif
                </x-owner.empty-state>
            @endif
        @else
            @if (request('tampil') === 'kisi')
            <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Daftar layanan">
                @foreach ($serviceCards as $card)
                    <li class="flex flex-col overflow-hidden bq-panel {{ $card['isActive'] ? '' : 'opacity-75' }}">
                        <div @class(['relative', 'aspect-[16/9] bg-bq-surface-2' => $card['imageUrl'], 'h-20 bg-bq-primary-light' => ! $card['imageUrl']])>
                            @if ($card['imageUrl'])
                                <img src="{{ $card['imageUrl'] }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <div class="flex h-full items-center justify-end px-4 text-bq-primary/40" aria-hidden="true">
                                    <x-owner.icon name="services" class="h-10 w-10" />
                                </div>
                            @endif
                            @if ($card['isPopular'])
                                <span class="absolute left-3 top-3 rounded-full bg-bq-accent px-2.5 py-0.5 text-xs font-bold text-bq-ink">Populer</span>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col gap-2 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="min-w-0 break-words text-base font-semibold text-bq-text">{{ $card['name'] }}</h3>
                                <x-owner.status-badge type="availability" :status="$card['isActive'] ? 'active' : 'inactive'" />
                            </div>
                            @if ($card['categoryName'])
                                <p class="flex items-center gap-1.5 text-xs text-bq-text-muted">
                                    <span class="h-2 w-2 rounded-full" style="background-color: {{ $card['categoryColor'] }}" aria-hidden="true"></span>
                                    {{ $card['categoryName'] }}
                                </p>
                            @endif
                            <p class="text-sm text-bq-text">
                                <span class="font-semibold">{{ $card['priceLabel'] }}</span>
                                <span class="text-bq-text-muted">/ {{ $card['priceUnit'] }} · {{ $card['duration'] }} menit</span>
                            </p>
                            @if ($card['saleLabel'])<p class="text-xs text-bq-text-muted">{{ $card['saleLabel'] }}</p>@endif
                            <p class="text-xs text-bq-text-muted">{{ $card['bookingCount'] > 0 ? $card['bookingCount'].' booking tercatat' : 'Belum pernah dibooking' }}</p>

                            @include('owner.services.service-actions')
                        </div>
                    </li>
                @endforeach
            </ul>

            @else
                @php
                    $columns = $unitOptions === null ? ['Layanan', 'Harga', 'Durasi'] : ['Layanan', 'Harga', 'Durasi', 'Unit'];
                @endphp
                <x-ui.table :columns="$columns" :widths="$unitOptions === null ? 'minmax(240px, 2fr) auto auto' : 'minmax(240px, 2fr) auto auto minmax(0, 1fr)'" label="Daftar layanan" actions>
                    @if ($commonSlotDate)
                        <x-slot:note>
                            <x-ui.table-note>
                                <span class="inline-flex items-center gap-2"><x-owner.icon name="info" class="h-4 w-4 shrink-0" />Slot semua layanan terbuka sampai {{ \Carbon\Carbon::parse($commonSlotDate)->locale('id')->translatedFormat('j M') }}, kecuali yang ditandai.</span>
                                <x-slot:action><a class="bq-link" href="{{ route('owner.schedule', ['tab' => 'slots']) }}">Atur slot</a></x-slot:action>
                            </x-ui.table-note>
                        </x-slot:note>
                    @endif
                    @foreach ($serviceCards as $card)
                        @php
                            $until = $slotRunway[$card['id']] ?? null;
                            $slotNote = ! $card['isActive'] ? 'Nonaktif' : match (true) {
                                $until === null => 'Belum ada slot terbuka',
                                $until !== $commonSlotDate => 'Slot sampai '.\Carbon\Carbon::parse($until)->locale('id')->translatedFormat('j M'),
                                default => '',
                            };
                            $caption = implode(' · ', array_filter([$card['categoryName'], $card['saleLabel'], $slotNote]));
                            $unitNames = implode(', ', $card['unitNames']);
                        @endphp
                        <div role="row" class="bq-table-row bq-table-double">
                            <div role="cell" class="bq-table-cell bq-table-main min-w-0">
                                <span class="block truncate font-medium text-bq-ink" title="{{ $card['name'] }}">{{ $card['name'] }}</span>
                                @if ($caption)<span class="bq-table-caption block truncate text-bq-small text-bq-text-muted" title="{{ $caption }}">{{ $caption }}</span>@endif
                            </div>
                            <div role="cell" class="bq-table-cell bq-table-end bq-num">{{ $card['priceLabel'] }}</div>
                            <div role="cell" class="bq-table-cell"><x-ui.duration :minutes="$card['duration']" /></div>
                            @if ($unitOptions !== null)
                                <div role="cell" class="bq-table-cell truncate" title="{{ $unitNames }}">
                                    @if ($card['unitNames'] === [])
                                        <span class="text-bq-text-muted">—</span>
                                    @else
                                        {{ $card['unitNames'][0] }}@if (count($card['unitNames']) > 1) <span class="text-bq-text-muted">+{{ count($card['unitNames']) - 1 }}</span>@endif
                                    @endif
                                </div>
                            @endif
                            <div role="cell" class="bq-table-action">
                                <x-ui.menu :id="'service-actions-'.$card['id']" :label="'Tindakan '.$card['name']">
                                    @include('owner.services.service-actions', ['inMenu' => true])
                                </x-ui.menu>
                            </div>
                        </div>
                    @endforeach
                </x-ui.table>
            @endif

            @if ($services->hasPages())<x-ui.pager class="bq-panel" :paginator="$services" noun="layanan" />@endif
        @endif

        {{-- Service form (create and edit) --}}
        <x-owner.dialog id="service-form-dialog" title="Layanan" size="lg">
            <form id="service-form" method="POST" enctype="multipart/form-data" class="space-y-4"
                  x-bind:action="service.id ? url(@js($serviceUpdateUrl), service.id) : @js(route('owner.services.store'))">
                @csrf
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="!service.id">
                <input type="hidden" name="_form" :value="service.id ? 'service-edit-' + service.id : 'service-create'">
                <input type="hidden" name="editing_id" x-bind:value="service.id || ''">
                {{-- Unit links are managed on the Unit page; send the current ones back unchanged (BQ-045). --}}

                <p class="text-sm font-semibold text-bq-text" x-text="service.id ? 'Ubah layanan' : 'Tambah layanan'"></p>

                <div>
                    <label for="service-name" class="{{ $labelClass }}">Nama layanan</label>
                    <input id="service-name" name="namalayanan" type="text" required maxlength="255" x-model="service.namalayanan" class="{{ $inputClass }}">
                    <x-owner.field-error name="namalayanan" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                </div>

                <div>
                    <label for="service-category" class="{{ $labelClass }}">Kategori <span class="font-normal text-bq-text-muted">(opsional)</span></label>
                    <select id="service-category" name="idcategory" x-model="service.idcategory" class="{{ $inputClass }}">
                        <option value="">Tanpa kategori</option>
                        @foreach ($categoryOptions as $option)
                            <option value="{{ $option['id'] }}">{{ $option['name'] }}</option>
                        @endforeach
                    </select>
                    <x-owner.field-error name="idcategory" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="service-price" class="{{ $labelClass }}">Harga dasar (Rp)</label>
                        <input id="service-price" name="harga" type="number" min="0" step="1" required x-model="service.harga" class="{{ $inputClass }}">
                    <x-owner.field-error name="harga" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                    </div>
                    <div>
                        <label for="service-price-unit" class="{{ $labelClass }}">Satuan harga</label>
                        <input id="service-price-unit" name="satuan_harga" type="text" maxlength="20" list="service-price-units" x-model="service.satuan_harga" class="{{ $inputClass }}">
                    <x-owner.field-error name="satuan_harga" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                        <datalist id="service-price-units"><option value="sesi"><option value="orang"><option value="jam"><option value="paket"></datalist>
                        <p class="mt-1 text-xs text-bq-text-muted">Tampil ke pelanggan, misalnya "Rp 150.000 / sesi".</p>
                    </div>
                    <div>
                        <label for="service-duration" class="{{ $labelClass }}">Durasi (menit)</label>
                        <input id="service-duration" name="durasi" type="number" min="5" max="480" step="5" required x-model="service.durasi" class="{{ $inputClass }}">
                    <x-owner.field-error name="durasi" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                    </div>
                    <div>
                        <label for="service-duration-unit" class="{{ $labelClass }}">Label durasi di halaman booking</label>
                        <input id="service-duration-unit" name="satuan_durasi" type="text" maxlength="20" list="service-duration-units" x-model="service.satuan_durasi" class="{{ $inputClass }}">
                    <x-owner.field-error name="satuan_durasi" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                        <datalist id="service-duration-units"><option value="menit"><option value="jam"><option value="sesi"></datalist>
                    </div>
                    <div class="sm:col-span-2 text-xs" data-duration-preview>
                        <p class="text-bq-text-muted">Pelanggan melihat: <strong class="text-bq-text" x-text="(service.durasi || 0) + ' ' + ((service.satuan_durasi || '').trim() || 'menit')"></strong></p>
                        <p x-cloak x-show="['jam', 'hari'].includes((service.satuan_durasi || '').trim().toLowerCase())" class="mt-1 text-bq-warning">
                            Durasi diisi dalam menit. Dengan label ini pelanggan melihat angka menit diikuti "<span x-text="(service.satuan_durasi || '').trim()"></span>". Pakai label "menit", atau label seperti "sesi".
                        </p>
                    </div>
                </div>

                {{-- AC-LYN-03 --}}
                <fieldset>
                    <legend class="{{ $labelClass }}">Cara dijual</legend>
                    <input type="hidden" name="booking_mode" value="">
                    <div class="mt-1 grid gap-2 sm:grid-cols-2">
                        <x-ui.radio-card name="booking_mode" value="private" x-model="service.booking_mode" required label="Disewa satu pihak"
                            description="Satu booking menutup slot. Harga dihitung per slot, berapa pun orangnya." />
                        <x-ui.radio-card name="booking_mode" value="shared" x-model="service.booking_mode" required label="Dipakai bersama per orang"
                            description="Beberapa pelanggan bisa memesan slot yang sama. Harga dihitung per orang." />
                    </div>
                    <x-owner.field-error name="booking_mode" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                </fieldset>
                <div x-cloak x-show="service.booking_mode === 'private'">
                    <label for="service-max-people" class="{{ $labelClass }}">Maksimal orang <span class="font-normal text-bq-text-muted">(opsional)</span></label>
                    <input id="service-max-people" name="max_people" type="number" min="1" max="9999" x-model="service.max_people" x-bind:disabled="service.booking_mode !== 'private'" class="{{ $inputClass }}">
                    <p class="bq-hint">Hanya info untuk pelanggan. Tidak mengubah harga atau ketersediaan slot.</p>
                    <x-owner.field-error name="max_people" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                </div>
                <div x-cloak x-show="service.booking_mode === 'shared' || (service.booking_mode === 'private' && service.hasStaff)">
                    <label for="service-capacity" class="{{ $labelClass }}" x-text="service.booking_mode === 'private' ? 'Booking bersamaan' : 'Kuota peserta'">Kuota peserta</label>
                    <input id="service-capacity" name="kapasitas" type="number" min="1" max="9999" required x-model="service.kapasitas" x-bind:disabled="! (service.booking_mode === 'shared' || (service.booking_mode === 'private' && service.hasStaff))" class="{{ $inputClass }}">
                    <p class="bq-hint" x-text="service.booking_mode === 'private' ? 'Jumlah pelanggan yang bisa dilayani di jam yang sama. Isi sesuai jumlah staf.' : 'Jumlah orang yang bisa ikut dalam satu slot.'"></p>
                    <x-owner.field-error name="kapasitas" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                </div>
                @if ($unitOptions !== null)
                    <fieldset>
                        <legend class="{{ $labelClass }}">Unit</legend>
                        <input type="hidden" name="unit_ids" value="">
                        @forelse ($unitOptions as $unit)
                            <label class="mt-2 flex items-center gap-2 text-sm">
                                <input type="checkbox" name="unit_ids[]" value="{{ $unit['id'] }}" x-model="service.unit_ids">
                                {{ $unit['name'] }}
                            </label>
                        @empty
                            <p class="text-sm text-bq-text-muted">Belum ada unit. <a class="text-bq-primary" href="{{ route('owner.units') }}">Kelola unit</a></p>
                        @endforelse
                        <x-owner.field-error name="unit_ids.*" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                    </fieldset>
                @endif

                @isset($addOnOptions)
                    <fieldset class="space-y-2">
                        <legend class="{{ $labelClass }}">Tambahan yang ditautkan</legend>
                        <input type="hidden" name="additional_item_ids" value="">
                        @forelse ($addOnOptions as $item)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="additional_item_ids[]" value="{{ $item->id }}" x-model="service.additional_item_ids">
                                {{ $item->name }}
                            </label>
                        @empty
                            <p class="text-sm text-bq-text-muted">Belum ada tambahan. <a class="text-bq-primary" href="{{ route('owner.services', ['tab' => 'add-ons']) }}">Kelola tambahan</a></p>
                        @endforelse
                        <x-owner.field-error name="additional_item_ids.*" :form="$oldForm" />
                    </fieldset>
                @endisset

                <p x-show="service.id" class="rounded-lg bg-bq-warning-bg px-3 py-2 text-xs text-bq-warning">
                    Perubahan harga dan durasi hanya berlaku untuk booking baru. Booking yang sudah ada tetap memakai jam dan nominalnya.
                </p>

                <div>
                    <label for="service-description" class="{{ $labelClass }}">Deskripsi <span class="font-normal text-bq-text-muted">(opsional)</span></label>
                    <textarea id="service-description" name="deskripsi" rows="3" maxlength="1000" x-model="service.deskripsi" class="{{ $inputClass }}"></textarea>
                    <x-owner.field-error name="deskripsi" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                </div>

                {{-- BQ-142 (FR-ASSET-005): pick from the gallery, or upload a new image into it --}}
                <fieldset class="space-y-2">
                    <legend class="{{ $labelClass }}">Gambar <span class="font-normal text-bq-text-muted">(opsional)</span></legend>
                    <x-owner.gallery-picker
                        name="image_asset_id"
                        :images="$pickerImages"
                        model="service.image_asset_id"
                        label="Pilih gambar layanan dari galeri"
                        :gallery-url="$galleryUrl"
                    />
                    <x-owner.field-error name="image_asset_id" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                    <label for="service-image" class="block text-xs text-bq-text-muted">Atau unggah gambar baru ke galeri (JPG, PNG, WEBP, maks. 10 MB)</label>
                    <input id="service-image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-bq-text-muted">
                    <x-owner.field-error name="cover_image" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                    <label x-show="service.imageUrl" class="inline-flex items-center gap-2 text-sm text-bq-text">
                        <input type="checkbox" name="remove_image" value="1" x-model="service.remove_image" class="rounded border-bq-border text-bq-primary"> Lepas gambar dari layanan
                    </label>
                </fieldset>

                <div class="grid gap-1">
                    <label class="inline-flex items-center gap-2 text-sm text-bq-text">
                        <input type="hidden" name="auto_open_slots" value="0">
                        <input type="checkbox" name="auto_open_slots" value="1" x-model="service.auto_open_slots" class="rounded border-bq-border text-bq-primary">
                        Buka slot otomatis dari jam buka
                    </label>
                    <p class="text-bq-small text-bq-text-muted">Setiap malam sistem membuka slot sampai 30 hari ke depan memakai durasi layanan. Slot yang sudah ada atau Anda tutup tidak diubah.</p>
                    <x-owner.field-error name="auto_open_slots" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:gap-6">
                    <label class="inline-flex items-center gap-2 text-sm text-bq-text">
                        <input type="hidden" name="is_popular" value="0">
                        <input type="checkbox" name="is_popular" value="1" x-model="service.is_popular" class="rounded border-bq-border text-bq-primary">
                    <x-owner.field-error name="is_popular" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                        Tandai populer di halaman booking
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-bq-text">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="service.is_active" class="rounded border-bq-border text-bq-primary">
                    <x-owner.field-error name="is_active" :form="$oldForm" x-cloak x-show="{{ \Illuminate\Support\Js::from($oldForm) }} === (service.id ? 'service-edit-' + service.id : 'service-create')" />
                        Aktif (bisa dibooking)
                    </label>
                </div>
            </form>
            <x-slot:footer>
                <button type="button" class="{{ $buttonSecondary }} py-2" x-on:click="$dispatch('close-dialog', { id: 'service-form-dialog' })">Batal</button>
                <button type="submit" form="service-form" class="{{ $buttonPrimary }}">Simpan</button>
            </x-slot:footer>
        </x-owner.dialog>
