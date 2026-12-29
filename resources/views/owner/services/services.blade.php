{{-- ── Tab Layanan ── the cards look like the ones customers see (Variation 4); "Daftar" is the compact view. --}}
@php
    $asList = request('tampil') === 'daftar';
    $categoryName = collect($categoryOptions)->firstWhere('id', $filters['category'])['name'] ?? null;
    $filtered = $categoryName || $filters['katakunci'] !== '';
@endphp

@if ($modeChoiceNames)
    {{-- BQ-194: older services keep working as shared until the owner chooses. --}}
    <x-ui.banner tone="warning" :title="'Pilih cara dijual: '.collect($modeChoiceNames)->take(3)->implode(', ').(count($modeChoiceNames) > 3 ? ', dan '.(count($modeChoiceNames) - 3).' lainnya' : '')"
        description="Saat ini orang lain masih bisa memesan jam yang sama dan harga dikalikan jumlah peserta. Ubah layanan itu, lalu pilih “Disewa satu pihak” atau “Dipakai bersama per orang”." />
@endif

@unless ($usage['canCreate'])
    {{-- AC-LYN-01: the server refuses a service above the limit; this explains why and where to go. --}}
    <x-owner.upgrade-prompt feature="Layanan tambahan" plan="Basic+" :description="$usage['message']" />
@endunless

@if ($usage['used'] === 0)
    <x-owner.first-time title="Tambahkan layanan pertama Anda" scene="foto"
        description="Cukup nama, harga, dan durasi. Setelah disimpan, atur jam buka supaya pelanggan bisa memilih waktu."
        :hints="[['services', 'Kartu seperti di halaman booking', 'Gambar, harga, dan durasi'], ['clock', 'Slot sampai kapan', 'Terlihat bila hampir habis'], $showUnits ? ['units', 'Unit yang dipakai', 'Mencegah dua booking bentrok'] : ['check', 'Sakelar bisa dipesan', 'Matikan layanan tanpa menghapusnya']]">
        @if ($usage['canCreate'])
            <x-slot:action><x-ui.button :href="route('owner.services.create')" variant="primary" icon="plus">Tambah layanan</x-ui.button></x-slot:action>
        @endif
    </x-owner.first-time>
@else
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2" role="group" aria-label="Cari dan tampilan">
        <form method="GET" action="{{ route('owner.services') }}" role="search" class="bq-filter-plain flex min-w-0 flex-1 basis-40 sm:max-w-80">
            @if ($asList)<input type="hidden" name="tampil" value="daftar">@endif
            @if ($filters['category'])<input type="hidden" name="category" value="{{ $filters['category'] }}">@endif
            <x-ui.search name="katakunci" :value="$filters['katakunci']" maxlength="100" label="Cari layanan" wide />
        </form>
        @if ($filtered)
            <a class="bq-chip" href="{{ route('owner.services', request()->only('tampil')) }}" title="Hapus saringan">
                {{ $categoryName ? 'Kategori: '.$categoryName : 'Cari: '.$filters['katakunci'] }} <x-owner.icon name="x" class="size-3.5" />
            </a>
        @endif
        <div class="ml-auto flex items-center gap-4">
            @unless ($usage['unlimited'])
                <span class="grid gap-1.5 text-bq-small text-bq-text-muted">
                    <span>{{ $usage['used'] }} dari {{ $usage['max'] }} layanan paket Anda</span>
                    <x-ui.fill-line :value="$usage['used'] / max(1, $usage['max']) * 100" :now="! $usage['canCreate']" :label="$usage['used'].' dari '.$usage['max'].' layanan terpakai'" />
                </span>
            @endunless
            <x-ui.segmented label="Tampilan layanan" :selected="$asList ? 'list' : 'cards'" :options="[
                'cards' => ['label' => 'Kartu', 'href' => route('owner.services', request()->except(['tampil', 'page']))],
                'list' => ['label' => 'Daftar', 'href' => route('owner.services', ['tampil' => 'daftar'] + request()->except('page'))],
            ]" />
        </div>
    </div>

    @if (count($serviceCards) === 0)
        <x-ui.empty title="Tidak ada layanan yang cocok" description="Ubah kata kunci atau kategori untuk melihat layanan lain.">
            <x-slot:action><x-ui.button :href="route('owner.services')">Tampilkan semua</x-ui.button></x-slot:action>
        </x-ui.empty>
    @elseif ($asList)
        <x-ui.table :columns="$showUnits ? ['Layanan', 'Harga', 'Durasi', 'Dipakai di', 'Slot sampai'] : ['Layanan', 'Harga', 'Durasi', 'Slot sampai']"
            :widths="$showUnits ? 'minmax(220px, 2fr) auto auto minmax(0, 1fr) auto' : 'minmax(220px, 2fr) auto auto auto'" label="Daftar layanan" actions>
            @foreach ($serviceCards as $card)
                @php
                    $caption = implode(', ', array_filter([$card['categoryName'], $card['saleLabel']]));
                    $unitNames = implode(', ', $card['unitNames']);
                @endphp
                <div role="row" class="bq-table-row bq-table-double">
                    <div role="cell" class="bq-table-cell bq-table-main min-w-0 max-md:col-span-2! max-md:py-3">
                        <a href="{{ route('owner.services.edit', $card['id']) }}" class="group flex min-w-0 items-center gap-3">
                            <x-ui.service-image :src="$card['picture']" />
                            <span class="min-w-0">
                                <span class="line-clamp-2 font-semibold text-bq-ink group-hover:underline" title="{{ $card['name'] }}">{{ $card['name'] }}</span>
                                <span class="bq-table-caption block truncate text-bq-small text-bq-text-muted" title="{{ $caption }}">{{ $card['isActive'] ? ($caption ?: 'Tanpa kategori') : 'Nonaktif, tidak bisa dipesan' }}</span>
                                {{-- The columns a phone has no room for. --}}
                                <span class="block text-bq-small text-bq-text-muted md:hidden">
                                    <span class="block"><span class="bq-num font-semibold text-bq-ink">{{ $card['priceLabel'] }}</span> untuk <x-ui.duration :minutes="$card['duration']" /></span>
                                    @if ($card['isActive'])<span @class(['block', 'font-semibold text-bq-warning' => $card['needsSlots']])>{{ $card['needsSlots'] ? ($card['nextOpen'] ? 'Tidak ada slot minggu ini' : ($card['openUntil'] ? 'Slot sampai '.$card['openUntil'] : 'Belum ada slot')) : 'Slot sampai '.$card['openUntil'] }}</span>@endif
                                    @if ($showUnits && $unitNames !== '')<span class="line-clamp-2 break-words">{{ $unitNames }}</span>@endif
                                </span>
                            </span>
                        </a>
                    </div>
                    <div role="cell" class="bq-table-cell bq-table-end bq-num max-md:hidden!">{{ $card['priceLabel'] }}</div>
                    <div role="cell" class="bq-table-cell"><x-ui.duration :minutes="$card['duration']" /></div>
                    @if ($showUnits)
                        <div role="cell" class="bq-table-cell truncate" title="{{ $unitNames }}">{{ $unitNames ?: 'Tanpa unit' }}</div>
                    @endif
                    <div role="cell" class="bq-table-cell">
                        @if (! $card['isActive'])
                            <span class="text-bq-text-muted">Nonaktif</span>
                        @elseif ($card['needsSlots'])
                            <a href="{{ route('owner.schedule', ['tab' => 'slots', 'layanan' => $card['id']]) }}" class="bq-count" title="{{ $card['slotProblem'] }}">{{ $card['nextOpen'] ? 'Tidak ada minggu ini' : ($card['openUntil'] ?? 'Belum ada') }}</a>
                        @else
                            {{ $card['openUntil'] }}
                        @endif
                    </div>
                    <div role="cell" class="bq-table-action">
                        <x-ui.menu framed :id="'service-actions-'.$card['id']" :label="'Tindakan '.$card['name']">
                            @include('owner.services.service-actions', ['withToggle' => true])
                        </x-ui.menu>
                    </div>
                </div>
            @endforeach
        </x-ui.table>
    @else
        <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(17.5rem,100%),1fr))] gap-4" aria-label="Daftar layanan">
            @foreach ($serviceCards as $card)
                <li class="flex min-w-0 flex-col rounded-bq-panel bg-bq-surface shadow-bq-card max-sm:flex-row max-sm:gap-3 max-sm:p-3">
                    <div class="relative h-36 overflow-clip rounded-t-bq-panel max-sm:size-20 max-sm:shrink-0 max-sm:rounded-bq-control">
                        <img src="{{ $card['picture'] }}" alt="" loading="lazy" @class(['size-full bg-bq-primary-light object-cover object-[50%_32%]', 'opacity-50 grayscale' => ! $card['isActive']])>
                        @if ($card['isPopular'])<span class="bq-picture-badge max-sm:hidden">Favorit</span>@endif
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col sm:p-4 sm:px-4.5 sm:pt-3">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="line-clamp-2 min-w-0 text-bq-section break-words sm:min-h-12" title="{{ $card['name'] }}">{{ $card['name'] }}</h2>
                            @include('owner.services.toggle')
                        </div>
                        <p class="text-bq-body text-bq-text-muted">
                            {{ $card['duration'] }} menit, <strong class="bq-num text-bq-ink">{{ $card['priceLabel'] }}</strong>{{ $card['priceUnit'] === 'sesi' ? '' : ' / '.$card['priceUnit'] }}{{ $card['saleLabel'] !== '' ? ', '.$card['saleLabel'] : '' }}@if ($card['isPopular'])<span class="font-semibold text-bq-primary sm:hidden">, favorit</span>@endif
                        </p>
                        @if (! $card['isActive'])
                            <p class="mt-3 text-bq-small text-bq-text-muted">Tidak tampil di halaman booking. {{ $card['futureBookingCount'] > 0 ? $card['futureBookingCount'].' booking mendatang tetap berlaku.' : '' }}</p>
                        @else
                            @if ($card['fill'] !== null)
                                <p class="mt-3 mb-1.5 flex justify-between gap-3 text-bq-small text-bq-text-muted max-sm:mt-1.5">Terisi 7 hari ke depan <strong class="tabular-nums text-bq-ink">{{ $card['fill'] }}%</strong></p>
                                <x-ui.fill-line :value="$card['fill']" :label="$card['fill'].' persen slot terisi 7 hari ke depan'" />
                            @endif
                            <p @class(['mt-3 text-bq-small', 'text-bq-warning' => $card['needsSlots'], 'text-bq-text-muted max-sm:mt-1' => ! $card['needsSlots']])>
                                @if (! $card['needsSlots'])
                                    Slot terbuka sampai {{ $card['openUntil'] }}
                                @else
                                    <strong>{{ $card['slotProblem'] }}.</strong> {{ $card['nextOpen'] ? 'Jam kosong berikutnya '.$card['nextOpen'].'.' : ($card['slotsUnopened'] ? 'Pelanggan belum bisa memesan.' : 'Buka lagi supaya tetap bisa dipesan.') }}
                                @endif
                            </p>
                        @endif
                        <div class="mt-auto flex flex-wrap items-center gap-2 pt-3.5">
                            @if ($card['isActive'] && $card['needsSlots'])
                                <x-ui.button class="flex-1" variant="soft" :href="route('owner.schedule', ['tab' => 'slots', 'buat' => 1, 'layanan' => $card['id']])">Buka slot</x-ui.button>
                            @endif
                            <x-ui.button class="flex-1" :href="route('owner.services.edit', $card['id'])" :aria-label="'Ubah '.$card['name']">Ubah</x-ui.button>
                            @unless ($card['isActive'] && $card['needsSlots'])
                                <x-ui.button class="flex-1" :href="route('owner.schedule', ['tab' => 'slots', 'layanan' => $card['id']])" :aria-label="'Lihat slot '.$card['name']">Lihat slot</x-ui.button>
                            @endunless
                            <x-ui.menu framed :id="'service-actions-'.$card['id']" :label="'Tindakan '.$card['name']">
                                @include('owner.services.service-actions', ['withToggle' => false])
                            </x-ui.menu>
                        </div>
                    </div>
                </li>
            @endforeach
            @if ($usage['canCreate'] && ! $filtered && count($serviceCards) <= 3)
                <li class="flex min-h-40">
                    <a href="{{ route('owner.services.create') }}" class="flex w-full flex-col items-center justify-center gap-2 rounded-bq-panel border-2 border-dashed border-bq-selected-border font-semibold text-bq-primary hover:bg-bq-primary-light">
                        <x-owner.icon name="plus" class="size-6" />Tambah layanan
                    </a>
                </li>
            @endif
        </ul>
    @endif

    @if ($services->hasPages())<x-ui.pager class="bq-panel" :paginator="$services" noun="layanan" />@endif
@endif
