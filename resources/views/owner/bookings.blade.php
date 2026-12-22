@extends('layouts.owner-layout')

@section('title', 'Booking')

@section('content')
<div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)] gap-4" x-data="ownerDockList" data-refresh-after-move
    @if ($initialPanelUrl)
        x-init="$nextTick(() => $dispatch('open-booking-panel', { url: @js($initialPanelUrl) }))"
    @endif
>
    <x-owner.page-header lift title="Booking" :purpose="$tabCounts['upcoming'].' akan datang, '.($tabCounts['action'] ? $tabCounts['action'].' perlu Anda urus.' : 'tidak ada yang perlu diurus.')" />
    <x-owner.tabs :tabs="$tabs" :active="$tab" :counts="$tabCounts" label="Bagian halaman Booking" />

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
                    @include('owner.partials.bookings.cancellation-review', ['item' => $item])
                </article>
            @endforeach
            {{ $cancellationRequests->links() }}
        </section>
    @endif

    <section @if ($tab === 'action') id="permintaan-pembatalan" @endif role="tabpanel" aria-label="Daftar booking" class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-3">
        @php
            $pastTab = in_array($tab, ['completed', 'cancelled', 'all'], true);
            $activeFilters = collect(['range', 'service'])->filter(fn ($key) => filled($filters[$key] ?? null))->count();
        @endphp
        <form method="GET" action="{{ route('owner.bookings') }}" class="bq-filter bq-filter-plain" x-data="{ more: false }">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-ui.search name="katakunci" :value="$filters['katakunci'] ?? ''" label="Cari nama, kode atau layanan" />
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
                    <option value="desc" @selected(($filters['sort'] ?? null) === 'desc')>{{ $pastTab ? 'Terbaru dulu' : 'Sesi terjauh' }}</option>
                    <option value="asc" @selected(($filters['sort'] ?? null) === 'asc')>{{ $pastTab ? 'Terlama dulu' : 'Sesi terdekat' }}</option>
                </select>
            </div>
            <button type="button" class="bq-btn bq-btn-secondary bq-btn-sm md:hidden" @click="more = !more" :aria-expanded="more">
                <x-owner.icon name="filter" class="h-4 w-4" />Filter{{ $activeFilters ? ' ('.$activeFilters.')' : '' }}
            </button>
            <noscript><button class="bq-btn bq-btn-secondary bq-btn-sm">Cari</button></noscript>
            @if ($exportUrl)
                <a class="bq-btn bq-btn-secondary bq-btn-sm ml-auto max-md:hidden" href="{{ $exportUrl }}"><x-owner.icon name="download" class="h-4 w-4" />Ekspor CSV</a>
            @endif
        </form>
        @if ($daftarbooking->isEmpty())
            @if ($storefrontUrl)
                <x-owner.first-time scene="foto" title="Belum ada booking" description="Booking masuk dari halaman booking Anda. Bagikan linknya ke pelanggan, atau catat booking yang datang lewat telepon."
                    :hints="[['bookings', 'Semua booking di satu daftar', 'Dari halaman booking dan yang Anda catat'], ['check', 'Yang perlu Anda urus', 'Tandai selesai, tidak datang, atau refund'], ['whatsapp', 'Kirim pengingat', 'Pesan WhatsApp sudah disiapkan']]">
                    <x-slot:action>
                        <x-ui.button variant="primary" :href="$storefrontUrl" target="_blank" rel="noopener">Bagikan link booking</x-ui.button>
                        <x-ui.button :href="route('owner.bookings.create')">Catat booking</x-ui.button>
                    </x-slot:action>
                </x-owner.first-time>
            @else
                <x-ui.empty class="bq-panel" :title="$emptyTitle" description="Coba tab lain atau ubah filter." icon="bookings" />
            @endif
        @else
            @php
                $actionTab = $tab === 'action';
                $bulk = $actionTab && $canComplete && $endedCount > 0;
            @endphp
            <div x-data="{ picked: 0 }" x-on:change="picked = $el.querySelectorAll('input[form=bulk-complete]:checked').length" class="grid grid-cols-[minmax(0,1fr)] gap-3">
            @if ($bulk)
                <form id="bulk-complete" method="POST" action="{{ route('owner.bookings.complete-many') }}" class="hidden">@csrf</form>
                <form id="bulk-complete-all" method="POST" action="{{ route('owner.bookings.complete-many') }}" class="hidden">@csrf<input type="hidden" name="all_ended" value="1"></form>
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-bq-panel bg-bq-accent-bg px-4 py-3.5 sm:px-5">
                    <p class="min-w-0 flex-1 basis-56"><b class="text-bq-ink">{{ $endedCount }} sesi sudah lewat dan belum ditutup.</b> Centang yang datang, atau tandai semuanya sekaligus.</p>
                    <span class="flex flex-wrap gap-2">
                        <x-ui.button variant="primary" x-show="picked > 0" x-cloak
                            x-on:click="$dispatch('open-confirm', { title: 'Tandai booking terpilih selesai?', message: 'Booking yang sedang minta refund atau pembatalan dilewati.', formId: 'bulk-complete', confirmText: 'Tandai selesai', tone: 'primary' })">
                            <span x-text="'Tandai selesai (' + picked + ')'">Tandai selesai</span>
                        </x-ui.button>
                        <x-ui.button
                            x-on:click="$dispatch('open-confirm', { title: 'Tandai {{ $endedCount }} booking selesai?', message: 'Semua sesi yang sudah lewat dan belum ditutup ditandai selesai, kecuali yang sedang minta refund atau pembatalan. Tandai dulu pelanggan yang tidak datang.', formId: 'bulk-complete-all', confirmText: 'Tandai {{ $endedCount }} selesai', tone: 'primary' })">
                            Tandai selesai semua ({{ $endedCount }})
                        </x-ui.button>
                    </span>
                </div>
            @endif
            @foreach ($daftarbooking->getCollection()->groupBy(fn ($booking) => $actionTab ? 'all' : $booking->tanggalbooking?->toDateString()) as $bookingsOnDate)
                <section class="bq-entries">
                    @unless ($actionTab)
                        @php $groupDate = $bookingsOnDate->first()->tanggalbooking; @endphp
                        <h2 class="bq-entries-title">{{ $groupDate?->isToday() ? 'Hari ini, ' : ($groupDate?->isTomorrow() ? 'Besok, ' : '') }}{{ $groupDate?->locale('id')->translatedFormat('l j M') }} <span class="font-normal text-bq-text-muted">{{ $bookingsOnDate->count() }} booking</span></h2>
                    @endunless
                    <ul>
                    @foreach ($bookingsOnDate as $booking)
                        @php
                            $row = $rows[$booking->id];
                            [$statusLabel, $statusTone] = \App\Support\StatusBadge::for('booking', $booking->status);
                            $panel = route('owner.bookings.panel', $booking);
                            $item = $cancellationsByBooking->get($booking->id);
                            $people = $row['participants'] > 1 ? $row['participants'].' orang' : null;
                        @endphp
                        <x-owner.booking-row :$panel :time="$row['time']" :picture="$row['picture']" :customer="$booking->namapelanggan"
                            :date="$actionTab ? $booking->tanggalbooking?->locale('id')->translatedFormat('j M') : null"
                            :service="$booking->layanan?->namalayanan ?? 'Layanan dihapus'" :detail="implode(', ', array_filter([$people, $row['staff'], $row['units']]))"
                            :status="$actionTab ? ($row['reasons'][0] ?? $statusLabel) : $statusLabel" :tone="$actionTab ? 'warning' : ($statusTone === 'info' ? 'brand' : $statusTone)"
                            :note="$actionTab ? null : $row['waiting']" :amount="$canViewRevenue && ! $actionTab ? $row['amount'] : null" :muted="$booking->status === 'cancelled'">
                            @if ($bulk)
                                <x-slot:selection>
                                    @if ($row['task'] === 'complete')
                                        <x-ui.checkbox name="ids[]" :value="$booking->id" form="bulk-complete" :label="'Pilih '.$booking->namapelanggan" hide-label />
                                    @endif
                                </x-slot:selection>
                            @endif
                            @if ($actionTab && ($row['task'] !== null || $item))
                                <x-slot:action>
                                    @if ($row['task'] === 'complete')
                                        <form id="complete-booking-{{ $booking->id }}" method="POST" action="{{ route('owner.bookings.status', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="completed">
                                            <x-ui.button size="sm"
                                                x-on:click="$dispatch('open-confirm', { title: 'Tandai booking selesai?', message: 'Pastikan sesi pelanggan sudah selesai.', detail: {{ \Illuminate\Support\Js::from($booking->namapelanggan) }}, formId: $el.form.id, confirmText: 'Tandai selesai', tone: 'primary' })">Tandai selesai</x-ui.button>
                                        </form>
                                    @elseif ($row['task'] === 'refund')
                                        <x-ui.button size="sm" variant="primary" :data-booking-panel-url="$panel"
                                            x-on:click="$dispatch('open-booking-panel', { url: $el.dataset.bookingPanelUrl, trigger: $el })">Putuskan refund</x-ui.button>
                                    @endif
                                    @if ($item)
                                        <details class="basis-full">
                                            <summary class="flex min-h-11 cursor-pointer items-center font-semibold text-bq-primary">Tinjau pembatalan</summary>
                                            <div class="mt-1 space-y-2 whitespace-normal">
                                                @include('owner.partials.bookings.cancellation-review', ['item' => $item])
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
            <x-ui.pager :paginator="$daftarbooking" noun="booking" />
        @endif
    </section>
</div>
@endsection
