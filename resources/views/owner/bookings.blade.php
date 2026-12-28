@extends('owner.layouts.app')

@section('title', 'Booking')

@php
    $topbarPrimary = $daftarbooking->isNotEmpty() || ! $storefrontUrl;
    $purpose = match (true) {
        $tab === 'action' && $tabCounts['action'] > 0 => 'Urus '.$tabCounts['action'].' ini, sisanya berjalan sendiri.',
        $tab === 'pending' && $tabCounts['pending'] > 0 => $tabCounts['pending'].' booking menunggu dibayar.',
        $tab === 'completed' && $tabCounts['completed'] > 0 => $tabCounts['completed'].' booking selesai atau tidak datang.',
        $tab === 'cancelled' && $tabCounts['cancelled'] > 0 => $tabCounts['cancelled'].' booking dibatalkan atau tidak dibayar.',
        $tab === 'all' && $tabCounts['all'] > 0 => $tabCounts['all'].' booking sejak Anda memakai BookQu.',
        default => $tabCounts['upcoming'].' akan datang, '.($tabCounts['action'] ? $tabCounts['action'].' perlu Anda urus.' : 'tidak ada yang perlu diurus.'),
    };
@endphp

@section('content')
<div class="bq-cards-edgeless mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)] gap-4" @if ($tab === 'upcoming') x-data="ownerDockList" @else x-data @endif data-refresh-after-move
    @if ($initialPanelUrl)
        x-init="$nextTick(() => $dispatch('open-booking-panel', { url: @js($initialPanelUrl) }))"
    @endif
>
    <x-owner.page-header lift title="Booking" :purpose="$purpose">
        @if ($exportUrl)
            <x-slot:action><a class="bq-btn bq-btn-secondary max-md:hidden" href="{{ $exportUrl }}"><x-owner.icon name="download" class="size-4.5" />Ekspor CSV</a></x-slot:action>
        @endif
    </x-owner.page-header>
    <x-owner.tabs :tabs="$tabs" :active="$tab" :counts="$tabCounts" label="Bagian halaman Booking" chips />

    @if ($cancellationRequests?->isNotEmpty())
        <section id="permintaan-pembatalan" class="space-y-3 rounded-bq-panel bg-bq-accent-bg p-4 sm:p-5">
            <h2 class="flex items-center gap-2 text-base font-semibold text-bq-ink"><x-owner.icon name="alert" class="h-5 w-5 text-bq-warning" />Permintaan pembatalan</h2>
            @foreach ($cancellationRequests as $item)
                <article class="space-y-2 rounded-bq-control bg-bq-surface p-4">
                    <button type="button" class="bq-link"
                        @click="$dispatch('open-booking-panel', { url: @js(route('owner.bookings.panel', $item->booking_id)), trigger: $el })">
                        {{ $item->booking_code ?? 'BKQ-'.$item->booking_id }}
                    </button>
                    <p>{{ $item->namapelanggan }} · {{ $item->session }}</p>
                    @include('owner.bookings.partials.cancellation-review', ['item' => $item, 'serviceName' => $item->service])
                </article>
            @endforeach
            {{ $cancellationRequests->links() }}
        </section>
    @endif

    <section @if ($tab === 'action') id="permintaan-pembatalan" @endif role="tabpanel" aria-label="Daftar booking" class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-3">
        @php
            $activeFilters = collect(['range', 'service'])->filter(fn ($key) => filled($filters[$key] ?? null))->count();
        @endphp
        <form method="GET" action="{{ route('owner.bookings') }}" class="bq-filter bq-filter-plain" x-data="{ more: false }"
            x-on:pageshow.window="if ($event.persisted || performance.getEntriesByType('navigation')[0]?.type === 'back_forward') $el.reset()">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-ui.search name="katakunci" :value="$filters['katakunci'] ?? ''" label="Cari nama, kode atau nomor HP" />
            <div class="contents" :class="more ? '' : 'max-md:hidden'">
                <select name="range" aria-label="Tanggal" @change="$el.form.requestSubmit()" class="bq-input max-md:w-full">
                    @foreach (['' => 'Semua tanggal', 'today' => 'Hari ini', 'next7' => '7 hari ke depan', 'month' => 'Bulan ini'] as $key => $label)
                        <option value="{{ $key }}" @selected($key === ($filters['range'] ?? ''))>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="service" aria-label="Layanan" @change="$el.form.requestSubmit()" class="bq-input max-w-56 max-md:w-full max-md:max-w-none">
                    <option value="">Semua layanan</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected($service->id == ($filters['service'] ?? null))>{{ $service->namalayanan }}</option>
                    @endforeach
                </select>
                @if (filled($filters['source'] ?? null))<input type="hidden" name="source" value="{{ $filters['source'] }}">@endif
                <select name="sort" aria-label="Urutkan" @change="$el.form.requestSubmit()" class="bq-input max-md:w-full">
                    @foreach ($sortOptions as $key => $label)
                        <option value="{{ $key }}" @selected($key === ($filters['sort'] ?? ''))>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" class="bq-btn bq-btn-secondary bq-btn-sm md:hidden" @click="more = !more" :aria-expanded="more">
                <x-owner.icon name="filter" class="h-4 w-4" />Filter{{ $activeFilters ? ' ('.$activeFilters.')' : '' }}
            </button>
            <noscript><button class="bq-btn bq-btn-secondary bq-btn-sm">Cari</button></noscript>
        </form>
        @if ($resultLabel)<p role="status" class="break-words text-bq-text-muted">{{ $resultLabel }}</p>@endif
        @if ($daftarbooking->isEmpty())
            @if ($storefrontUrl)
                <x-owner.first-time scene="foto" title="Belum ada booking" description="Booking masuk dari halaman booking Anda. Bagikan linknya ke pelanggan, atau catat booking yang datang lewat telepon."
                    :hints="[['bookings', 'Semua booking di satu daftar', 'Dari halaman booking dan yang Anda catat'], ['check', 'Yang perlu Anda urus', 'Tandai selesai, tidak datang, atau refund'], ['whatsapp', 'Kirim pengingat', 'Email H-1 terkirim otomatis, WhatsApp tinggal kirim']]">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="$storefrontUrl" target="_blank" rel="noopener">Bagikan link booking</x-ui.button>
                        <x-ui.button :href="route('owner.bookings.create')">Catat booking</x-ui.button>
                    </x-slot:action>
                </x-owner.first-time>
            @else
                <x-ui.empty class="bq-panel" :title="$emptyTitle" :description="$narrowed ? 'Coba tab lain atau hapus filter.' : null" icon="bookings">
                    @if ($narrowed)
                        <x-slot:action><x-ui.button :href="route('owner.bookings', ['tab' => $tab])">Hapus filter</x-ui.button></x-slot:action>
                    @endif
                </x-ui.empty>
            @endif
        @else
            @php
                $actionTab = $tab === 'action';
                $bulk = $actionTab && $canComplete && $endedCount > 0;
            @endphp
            <div x-data="{ picked: 0 }" x-on:change="picked = $el.querySelectorAll('input[form=bulk-complete]:checked').length" class="grid grid-cols-[minmax(0,1fr)] gap-3">
            {{-- What a customer asked for comes before the sessions to close --}}
            @foreach ($daftarbooking->getCollection()->filter(fn ($booking) => $refunds->has($booking->id)) as $booking)
                <article class="bq-panel grid gap-4 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.service-image :src="$rows[$booking->id]['picture']" class="size-13 rounded-bq-control" />
                        <div class="min-w-0 flex-1 basis-48">
                            <h2 class="font-bold break-words text-bq-ink">{{ $booking->namapelanggan }} minta refund {{ $refunds[$booking->id]['amount'] }}</h2>
                            <p class="text-bq-small text-bq-text-muted">{{ $booking->layanan?->namalayanan ?? 'Layanan dihapus' }}, {{ $booking->tanggalbooking?->locale('id')->translatedFormat('l, j F') }} {{ str_replace(':', '.', $rows[$booking->id]['time']) }}</p>
                        </div>
                        <span class="bq-badge bg-bq-accent text-bq-ink">Menunggu keputusan Anda</span>
                    </div>
                    @if ($refunds[$booking->id]['reason'] !== '')
                        <blockquote class="rounded-bq-control bg-bq-background px-4 py-3 text-bq-form break-words text-bq-ink">{{ $refunds[$booking->id]['reason'] }}</blockquote>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button variant="soft" :data-booking-panel-url="route('owner.bookings.panel', $booking)"
                            x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })">Putuskan refund</x-ui.button>
                    </div>
                </article>
            @endforeach
            @if ($bulk)
                <form id="bulk-complete" method="POST" action="{{ route('owner.bookings.complete-many') }}" class="hidden">@csrf</form>
                <form id="bulk-complete-all" method="POST" action="{{ route('owner.bookings.complete-many') }}" class="hidden">@csrf<input type="hidden" name="all_ended" value="1"></form>
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-bq-panel bg-bq-accent-bg px-4 py-3.5 sm:px-5">
                    <p class="min-w-0 flex-1 basis-56"><b class="text-bq-ink">{{ $endedCount }} sesi sudah lewat dan belum ditutup.</b> Centang yang datang, atau tandai semuanya sekaligus.</p>
                    <span class="flex flex-wrap gap-2">
                        <x-ui.button
                            x-on:click="$dispatch('open-confirm', { title: 'Tandai {{ $endedCount }} booking selesai?', message: 'Semua sesi yang sudah lewat dan belum ditutup ditandai selesai, kecuali yang sedang minta refund atau pembatalan. Tandai dulu pelanggan yang tidak datang.', formId: 'bulk-complete-all', icon: 'check', confirmText: 'Tandai {{ $endedCount }} selesai', tone: 'primary' })">
                            Tandai selesai semua ({{ $endedCount }})
                        </x-ui.button>
                    </span>
                </div>
            @endif
            @php $listed = $daftarbooking->getCollection()->reject(fn ($booking) => $refunds->has($booking->id) && ! $cancellationsByBooking->has($booking->id)); @endphp
            <div class="bq-booking-table">
            {{-- A row of Menunggu bayar ends with its remaining time, so the column heads would not stand above their columns --}}
            @if ($listed->isNotEmpty() && ! $actionTab && $tab !== 'pending')
                <div aria-hidden="true" class="bq-booking-head"><span>Waktu</span><span>Pelanggan</span><span class="col-span-2">Layanan</span><span>{{ $canViewRevenue ? 'Jumlah' : 'Status' }}</span></div>
            @endif
            @foreach ($listed->groupBy(fn ($booking) => $actionTab ? 'all' : $booking->tanggalbooking?->toDateString()) as $bookingsOnDate)
                <section class="bq-entries">
                    @unless ($actionTab)
                        @php $groupDate = $bookingsOnDate->first()->tanggalbooking; @endphp
                        <h2 class="bq-entries-title md:sr-only">{{ $groupDate?->isToday() ? 'Hari ini, ' : ($groupDate?->isTomorrow() ? 'Besok, ' : '') }}{{ $groupDate?->locale('id')->translatedFormat('l, j M') }} <span class="font-normal text-bq-text-muted">{{ $bookingsOnDate->count() }} booking</span></h2>
                    @endunless
                    <ul>
                    @foreach ($bookingsOnDate as $booking)
                        @php
                            $row = $rows[$booking->id];
                            [$statusLabel, $statusTone] = $row['status'];
                            $panel = route('owner.bookings.panel', $booking);
                            $item = $cancellationsByBooking->get($booking->id);
                            $people = $row['participants'] > 1 ? $row['participants'].' orang' : null;
                        @endphp
                        <x-owner.booking-row :$panel :time="$row['time']" :picture="$row['picture']" :customer="$booking->namapelanggan"
                            :date="$booking->tanggalbooking?->isToday() ? 'Hari ini' : ($booking->tanggalbooking?->isTomorrow() ? 'Besok' : $booking->tanggalbooking?->locale('id')->translatedFormat($booking->tanggalbooking->isCurrentYear() ? 'D j M' : 'j M Y'))" :always="$actionTab" :people="$people"
                            :service="$booking->layanan?->namalayanan ?? 'Layanan dihapus'" :detail="implode(', ', array_filter([$row['staff'], $row['units']]))"
                            :status="$actionTab ? ($row['task'] === 'complete' ? 'Belum ditutup' : $row['reasons'][0] ?? $statusLabel) : $statusLabel" :tone="$actionTab ? 'warning' : ($statusTone === 'info' ? 'brand' : $statusTone)"
                            :note="$actionTab || $row['hold'] ? null : $row['waiting']" :reason="$row['cancelled']" :amount="$canViewRevenue && ! $actionTab ? $row['amount'] : null" :due="$canViewRevenue && ! $actionTab && $row['due']" :muted="$tab === 'cancelled' || $booking->status === 'cancelled'">
                            @if ($bulk)
                                <x-slot:selection>
                                    @if ($row['task'] === 'complete')
                                        <x-ui.checkbox name="ids[]" :value="$booking->id" form="bulk-complete" :label="'Pilih '.$booking->namapelanggan" hide-label />
                                    @endif
                                </x-slot:selection>
                            @endif
                            @if ($row['hold'])
                                <x-slot:action>
                                    <div class="min-w-0 flex-1 basis-56" x-data="ownerCountdown(@js($row['hold']['from']), @js($row['hold']['until']))">
                                        <p class="flex items-baseline justify-between gap-3 text-bq-small text-bq-text-muted"><span>Sisa waktu bayar, sampai {{ $row['hold']['time'] }}</span><b class="bq-num font-bq-display text-bq-section whitespace-nowrap text-bq-ink" x-text="left">{{ $row['hold']['time'] }}</b></p>
                                        <span aria-hidden="true" class="mt-1 block h-1.5 overflow-hidden rounded-full bg-bq-accent-bg"><span class="block h-full rounded-full bg-bq-accent" x-bind:style="'width:' + share + '%'"></span></span>
                                    </div>
                                    @if ($row['reminder'])<x-ui.button size="sm" icon="whatsapp" :href="$row['reminder']" target="_blank" rel="noopener" title="Membuka WhatsApp Anda dengan pesan yang sudah siap">Ingatkan</x-ui.button>@endif
                                </x-slot:action>
                            @elseif ($actionTab && ($row['task'] !== null || $item))
                                <x-slot:action @class(['bq-entry-action-short' => ! $item])>
                                    @if ($row['task'] === 'complete')
                                        <form id="complete-booking-{{ $booking->id }}" method="POST" action="{{ route('owner.bookings.status', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="completed">
                                            <x-ui.button size="sm"
                                                x-on:click="$dispatch('open-confirm', { title: 'Tandai booking selesai?', icon: 'check', message: 'Pastikan sesi pelanggan sudah selesai. Jam berurutan yang sudah dimulai di booking yang sama ikut ditandai.', detail: {{ \Illuminate\Support\Js::from($booking->namapelanggan) }}, formId: $el.form.id, confirmText: 'Tandai selesai', tone: 'primary' })">Tandai selesai</x-ui.button>
                                        </form>
                                    @elseif ($row['task'] === 'refund')
                                        <x-ui.button size="sm" variant="soft" :data-booking-panel-url="$panel"
                                            x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })">Putuskan refund</x-ui.button>
                                    @endif
                                    @if ($item)
                                        <details class="basis-full">
                                            <summary class="flex min-h-11 cursor-pointer items-center font-semibold text-bq-primary">Tinjau pembatalan</summary>
                                            <div class="mt-1 space-y-2 whitespace-normal">
                                                @include('owner.bookings.partials.cancellation-review', ['item' => $item, 'serviceName' => $booking->layanan?->namalayanan])
                                            </div>
                                        </details>
                                    @endif
                                </x-slot:action>
                            @endif
                        </x-owner.booking-row>
                    @endforeach
                    </ul>
                </section>
            @endforeach
            </div>
            @if ($bulk)
                <div x-show="picked > 0" x-cloak class="bq-dirtybar justify-between">
                    <p role="status" class="font-bold text-bq-ink" x-text="picked + ' dipilih'"></p>
                    <span class="flex flex-wrap gap-2">
                        <x-ui.button x-on:click="$root.querySelectorAll('input[form=bulk-complete]:checked').forEach((box) => box.checked = false); picked = 0">Batal pilih</x-ui.button>
                        <x-ui.button variant="primary"
                            x-on:click="$dispatch('open-confirm', { title: 'Tandai booking terpilih selesai?', message: 'Jam berurutan yang sudah lewat di booking yang sama ikut ditandai. Booking yang sedang minta refund atau pembatalan dilewati.', formId: 'bulk-complete', icon: 'check', confirmText: 'Tandai selesai', tone: 'primary' })">
                            Tandai selesai
                        </x-ui.button>
                    </span>
                </div>
            @endif
            </div>
            @if ($tab === 'pending')
                <p class="flex items-start gap-2.5 rounded-bq-control bg-bq-surface-2 px-4 py-3 text-bq-text-muted"><x-owner.icon name="info" class="mt-0.5 size-4.5 shrink-0" />Pelanggan yang membayar tunai di tempat bisa Anda tandai lunas dari detail booking.</p>
            @endif
            <x-ui.pager :paginator="$daftarbooking" noun="booking" />
        @endif
    </section>
</div>
@endsection
