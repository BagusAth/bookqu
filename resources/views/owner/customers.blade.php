@extends('layouts.owner-layout')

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
        <form method="GET" action="{{ route('owner.customers') }}" role="search" class="bq-filter bq-filter-plain [&_.bq-search]:max-w-none [&_.bq-search]:flex-1">
            @if ($filter)
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <x-ui.search id="customer-search" name="search" :value="$search" label="Cari nama, telepon atau email" />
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
                    <x-ui.empty icon="search" :title="'Tidak ada pelanggan bernama “'.$search.'”'" description="Periksa ejaannya, atau cari dengan nomor telepon.">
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
                        <x-owner.inline-form as="li" :id="$formId" :title="'Sapa '.$name" description="Pesan dibuka di WhatsApp Anda, tidak ada yang terkirim otomatis." class="col-span-full">
                            <div x-data="{ message: {{ \Illuminate\Support\Js::from($customer->greetings[0]['text'] ?? '') }}, starts: {{ \Illuminate\Support\Js::from($customer->greetings) }} }" class="grid max-w-2xl gap-3">
                                @if (count($customer->greetings) > 1)
                                    <div role="group" aria-label="Mulai dari">
                                        <p class="bq-label mb-1.5">Mulai dari</p>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="start in starts" x-bind:key="start.label"><button type="button" class="bq-chip border border-bq-border-strong" x-bind:class="{ 'bq-chip-on': message === start.text }" x-bind:aria-pressed="message === start.text" x-on:click="message = start.text" x-text="start.label"></button></template>
                                        </div>
                                    </div>
                                @endif
                                <label for="{{ $formId }}-text" class="bq-label">Pesan, ubah sesuai gaya Anda</label>
                                <div class="rounded-bq-panel bg-bq-success-bg p-3"><textarea id="{{ $formId }}-text" rows="4" x-model="message" class="bq-input w-full border-transparent"></textarea></div>
                                <div class="flex justify-end gap-2">
                                    <x-ui.button x-on:click="hide()">Batal</x-ui.button>
                                    <x-ui.button variant="primary" :href="$customer->whatsapp_url" target="_blank" rel="noopener" icon="whatsapp" x-bind:href="{{ \Illuminate\Support\Js::from($customer->whatsapp_url) }} + '?text=' + encodeURIComponent(message)">Buka WhatsApp</x-ui.button>
                                </div>
                            </div>
                        </x-owner.inline-form>
                    @endif
                @endforeach
            </ul>
            <x-ui.pager :paginator="$customers" noun="pelanggan" />
        @else
            <section aria-label="Daftar pelanggan">
                <div class="bq-booking-table">
                <div aria-hidden="true" class="bq-customer-head"><span class="col-span-2">Pelanggan</span><span class="text-right">Booking{{ $sort === 'bookings' ? ' ↓' : '' }}</span><span class="text-right">{{ $canViewRevenue ? 'Total dibayar'.($sort === 'spent' ? ' ↓' : '') : '' }}</span><span class="pl-6">Terakhir{{ $sort === 'recent' ? ' ↓' : '' }}</span><span>Berikutnya</span></div>
                <ul class="bq-entries">
                    @foreach ($customers as $customer)
                        @php $name = $customer->name ?: 'Tanpa nama'; @endphp
                        <li class="bq-entry" data-dock-row="{{ $customer->panel_url }}" data-dock-event="open-customer-panel">
                            <button type="button" class="bq-entry-main bq-entry-person" data-customer-panel-url="{{ $customer->panel_url }}"
                                x-on:click="$dispatch('open-customer-panel', { url: $el.dataset.customerPanelUrl, trigger: $el })">
                                <x-ui.avatar :name="$name" class="shrink-0" />
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1"><b class="break-words text-bq-ink">{{ $name }}</b>
                                        @if ($customer->segment)<x-ui.badge :tone="$customer->segment === 'Baru' ? 'brand' : 'warning'">{{ $customer->segment }}</x-ui.badge>@endif
                                    </span>
                                    <span class="bq-num block truncate text-bq-text-muted" title="{{ $customer->phone ?: $customer->email }}">{{ $customer->phone ?: $customer->email }}</span>
                                </span>
                                <span class="bq-num hidden text-right text-bq-ink md:@3xl/page:block">{{ $customer->total_bookings }}</span>
                                <span class="bq-num hidden text-right font-bold text-bq-ink md:@3xl/page:block">{{ $canViewRevenue ? $customer->formatted_spent : '' }}</span>
                                <span class="bq-num hidden pl-6 text-bq-ink md:@3xl/page:block">{{ $customer->last_booking === '—' ? 'Belum pernah' : $customer->last_booking }}</span>
                                <span @class(['bq-num hidden md:@3xl/page:block', 'text-bq-ink' => $customer->upcoming_booking, 'text-bq-text-muted' => ! $customer->upcoming_booking])>{{ $customer->upcoming_booking ?? 'Belum ada' }}</span>
                                <span class="text-right md:text-left md:@3xl/page:hidden"><span class="bq-num block font-bold text-bq-ink">{{ $canViewRevenue ? $customer->formatted_spent : $customer->total_bookings.' booking' }}</span>@if ($canViewRevenue)<span class="block text-bq-small text-bq-text-muted">{{ $customer->total_bookings }} booking</span>@endif</span>
                                <span class="text-bq-small max-md:col-span-2 max-md:col-start-2 md:@3xl/page:hidden"><span class="text-bq-text-muted">{{ $customer->upcoming_booking ? 'Berikutnya' : 'Terakhir datang' }}</span> <span class="bq-num font-semibold text-bq-ink md:block">{{ $customer->upcoming_booking ?? ($customer->last_booking === '—' ? 'Belum pernah' : $customer->last_booking) }}</span></span>
                            </button>
                        </li>
                    @endforeach
                </ul>
                </div>
            </section>
            <x-ui.pager :paginator="$customers" noun="pelanggan" />
            @if ($counts['dormant'] > 0 && $filter !== 'new' && $search === '')
                <section class="flex flex-wrap items-center gap-x-4 gap-y-3 rounded-bq-panel bg-bq-surface px-4 py-4 shadow-bq-card sm:px-5">
                    <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-success-bg text-bq-success"><x-owner.icon name="whatsapp" class="size-5" /></span>
                    <div class="min-w-0 flex-1 basis-56"><b class="block text-bq-ink">{{ $counts['dormant'] }} pelanggan tidak datang lebih dari 60 hari</b><span>Sapa satu per satu lewat WhatsApp Anda. Pesannya sudah disiapkan.</span></div>
                    <x-ui.button :href="route('owner.customers', ['filter' => 'dormant'])">Lihat {{ $counts['dormant'] }} orang</x-ui.button>
                </section>
            @endif
        @endif
    @endif
</div>
@endsection
