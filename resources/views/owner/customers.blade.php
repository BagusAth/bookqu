@extends('owner.layouts.app')

@section('title', 'Pelanggan')

{{-- Pelanggan (owner-portal.md §8.5), Variation 4: the list with the customer beside it; people who stayed away as cards. --}}
@php
    $tabs = ['' => 'Semua', 'new' => 'Baru bulan ini', 'regular' => 'Tetap', 'dormant' => 'Lama tidak datang'];
    $dormant = $filter === 'dormant';
    $title = match (true) {
        $counts[''] === 0 => 'Pelanggan',
        $dormant && $counts['dormant'] > 0 => $counts['dormant'].' pelanggan lama tidak datang',
        $filter === 'new' && $counts['new'] > 0 => $counts['new'].' pelanggan baru bulan ini',
        default => $counts[''].' pelanggan, '.$counts['regular'].' tetap',
    };
    $purpose = match (true) {
        $counts[''] === 0 => 'Terisi sendiri dari booking.',
        $dormant => 'Tidak ada booking lebih dari 60 hari. Sapa satu per satu lewat WhatsApp Anda.',
        $filter === 'new' => 'Booking pertamanya di bulan ini.',
        default => 'Tetap berarti 3 booking atau lebih.',
    };
@endphp

@section('content')
<div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)] gap-4" @if ($filter === 'regular') x-data="ownerDockList()" @else x-data @endif>
    <x-owner.page-header lift :title="$title" :purpose="$purpose" />
    <x-owner.tabs :tabs="$tabs" :counts="$counts" param="filter" :active="$filter ?? ''" label="Segmen pelanggan" />

    @if ($counts[''] === 0)
        <x-owner.first-time scene="pelanggan" title="Pelanggan tercatat otomatis" description="Pelanggan muncul otomatis setelah booking pertama. Riwayat dan total belanjanya ikut tercatat, Anda tidak perlu mengetik apa pun."
            :hints="[['customers', 'Siapa yang sering datang', 'Dan yang sudah lama tidak'], ['whatsapp', 'Sapa dari sini', 'Pesan WhatsApp sudah disiapkan'], ['bookings', 'Catatan Anda', 'Permintaan khusus tiap orang']]">
            <x-slot:action><x-ui.button variant="primary" icon="plus" :href="route('owner.bookings.create')">Catat booking pertama</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        @if ($highlights)
            @include('owner.customers.partials.highlights', ['dormant' => $counts['dormant']])
        @endif

        <form method="GET" action="{{ route('owner.customers') }}" role="search" class="bq-filter bq-filter-plain [&_.bq-search]:max-w-none [&_.bq-search]:flex-1">
            @if ($filter)
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <x-ui.search id="customer-search" name="search" :value="$search" label="Cari nama, nomor HP atau email" />
            <label class="sr-only" for="customer-sort">Urutkan pelanggan</label>
            <select id="customer-sort" name="sort" x-on:change="$el.form.requestSubmit()" class="bq-input max-md:w-full">
                @foreach ($sortOptions as $key => $option)
                    <option value="{{ $key }}" @selected($sort === $key)>{{ $option }}</option>
                @endforeach
            </select>
        </form>

        @if ($customers->total() === 0)
            <section class="bq-panel">
                @if ($search !== '')
                    <x-ui.empty icon="search" :title="'Tidak ada pelanggan bernama “'.$search.'”'" description="Periksa ejaannya, atau cari dengan nomor HP.">
                        <x-slot:action><x-ui.button :href="route('owner.customers', array_filter(['filter' => $filter]))">Hapus pencarian</x-ui.button></x-slot:action>
                    </x-ui.empty>
                @elseif ($dormant)
                    <x-ui.empty icon="check" tone="success" title="Semua pelanggan masih datang" description="Pelanggan yang tidak booking lebih dari 60 hari akan muncul di sini." />
                @else
                    <x-ui.empty icon="customers" title="Belum ada pelanggan di segmen ini" :description="$filter === 'new' ? 'Pelanggan yang pertama kali booking bulan ini akan muncul di sini.' : 'Pelanggan dengan 3 booking atau lebih akan muncul di sini.'" />
                @endif
            </section>
        @elseif ($dormant)
            <ul class="grid grid-flow-row-dense grid-cols-[minmax(0,1fr)] gap-3 @2xl/page:grid-cols-2 @4xl/page:grid-cols-3">
                @foreach ($customers as $customer)
                    @php $name = $customer->name ?: 'Tanpa nama'; $formId = 'greet-'.$loop->iteration; @endphp
                    <li class="bq-panel grid content-between gap-3 p-4">
                        <button type="button" class="flex min-w-0 items-start gap-3 rounded-bq-control text-left" data-customer-panel-url="{{ $customer->panel_url }}"
                            x-on:click="$dispatch('open-customer-panel', { url: $el.dataset.customerPanelUrl, trigger: $el })">
                            <x-ui.avatar :name="$name" class="shrink-0" />
                            <span class="min-w-0 flex-1"><b class="block break-words text-bq-ink">{{ $name }}</b><span class="block text-bq-small text-bq-text-muted">{{ $customer->total_bookings }} booking{{ $customer->usual_service ? ', biasanya '.$customer->usual_service : '' }}</span></span>
                            <x-ui.service-image :src="$customer->picture" class="size-11 rounded-bq-control" />
                        </button>
                        <div class="flex items-end justify-between gap-2">
                            <p><span class="bq-num block font-bq-display text-bq-figure-medium font-bold text-bq-ink">{{ $customer->days_away }} hari</span><span class="text-bq-small text-bq-text-muted">sejak {{ $customer->last_booking }}</span></p>
                            @if ($customer->whatsapp_url)
                                <x-ui.button icon="whatsapp" class="border-transparent bg-bq-success-bg text-bq-success hover:border-transparent hover:bg-bq-success-border" x-on:click="$dispatch('open-dialog', { id: '{{ $formId }}', trigger: $el })">Sapa</x-ui.button>
                            @endif
                        </div>
                    </li>
                    @if ($customer->whatsapp_url)
                        @include('owner.customers.partials.greeting-form')
                    @endif
                @endforeach
            </ul>
            <x-ui.pager :paginator="$customers" noun="pelanggan" />
        @else
            <section aria-label="Daftar pelanggan" @class(['bq-visitors-list', 'bq-visitors-plain' => ! $canViewRevenue])>
                <div aria-hidden="true" class="bq-visitors-head">
                    <span class="col-span-2">Pelanggan</span><span>Biasanya memesan</span><span>Datang, {{ $visitMonths[0] }} sampai {{ end($visitMonths) }}</span>
                    <span class="text-right">Booking{{ $sort === 'bookings' ? ' ↓' : '' }}</span>
                    @if ($canViewRevenue)<span class="text-right">Total dibayar{{ $sort === 'spent' ? ' ↓' : '' }}</span>@endif
                    <span class="pl-3">Berikutnya</span>
                </div>
                <ul>
                    @foreach ($customers as $customer)
                        @php
                            $name = $customer->name ?: 'Tanpa nama';
                            $last = $customer->last_booking === '—' ? 'Belum pernah datang' : 'Terakhir '.$customer->last_booking;
                        @endphp
                        <li class="bq-visitor-item data-selected:bg-bq-primary-light data-selected:[&_.bg-bq-surface-2]:bg-bq-surface" data-dock-row="{{ $customer->panel_url }}" data-dock-event="open-customer-panel">
                            <button type="button" class="bq-visitor" data-customer-panel-url="{{ $customer->panel_url }}"
                                x-on:click="$dispatch('open-customer-panel', { url: $el.dataset.customerPanelUrl, trigger: $el })">
                                @include('owner.customers.partials.visitor-card')
                                <x-ui.avatar :name="$name" class="@max-[42rem]/page:hidden" />
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1"><b class="break-words text-bq-ink">{{ $name }}</b>
                                        @if ($customer->segment)<x-ui.badge :tone="$customer->segment === 'Baru' ? 'brand' : 'warning'">{{ $customer->segment }}</x-ui.badge>@endif
                                    </span>
                                    <span class="bq-num block truncate text-bq-text-muted" title="{{ $customer->phone ?: $customer->email }}">{{ $customer->phone ?: $customer->email }}</span>
                                    <span class="line-clamp-2 text-bq-small break-words text-bq-text-muted @4xl/page:hidden">{{ collect([$canViewRevenue ? $customer->total_bookings.' booking' : null, $customer->usual_service ? 'biasanya '.$customer->usual_service : null])->filter()->implode(', ') }}</span>
                                </span>
                                <span class="bq-visitor-usual">
                                    @if ($customer->usual_service)
                                        <x-ui.service-image :src="$customer->picture" class="size-9 rounded-bq-small" />
                                        <span class="min-w-0 truncate text-bq-ink" title="{{ $customer->usual_service }}">{{ $customer->usual_service }}</span>
                                    @else
                                        <span class="text-bq-text-muted">Layanan sudah dihapus</span>
                                    @endif
                                </span>
                                <span class="bq-visitor-heat">@include('owner.customers.partials.visit-heat', ['visits' => $customer->visits, 'months' => $visitMonths])</span>
                                <span class="bq-visitor-count"><span class="bq-num font-bq-display text-lg font-bold text-bq-ink">{{ $customer->total_bookings }}</span><span class="@4xl/page:sr-only"> booking</span></span>
                                @if ($canViewRevenue)<span class="bq-visitor-total bq-num font-bold text-bq-ink">{{ $customer->formatted_spent }}</span>@endif
                                <span class="bq-visitor-next bq-num">
                                    <span class="sr-only">Berikutnya</span>
                                    <span @class(['block', 'font-bold text-bq-ink' => $customer->upcoming_booking, 'text-bq-text-muted' => ! $customer->upcoming_booking])>{{ $customer->upcoming_booking ?? 'Belum ada' }}</span>
                                    <span class="block text-bq-small text-bq-text-muted">{{ $last }}</span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>
            <x-ui.pager :paginator="$customers" noun="pelanggan" />
        @endif
    @endif
</div>
@endsection
