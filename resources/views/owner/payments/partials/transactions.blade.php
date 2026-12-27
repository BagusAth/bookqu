{{--
    Customer payments (owner-portal.md §8.12): who, for what, how, whether it arrived, and what the customer paid. Below the
    amount: the fees and what entered the balance (D-032 point 8). A row opens its booking. Rows are grouped by day; on a phone
    the status and dates sit behind "Filter" so the list starts on the first screen.
--}}
@php
    $filtering = array_filter($transactionFilters) !== [];
    $extraFilters = count(array_filter(\Illuminate\Support\Arr::except($transactionFilters, 'search')));
@endphp

@if ($transactions->total() === 0 && ! $filtering)
    <x-owner.first-time scene="podcast" title="Uang pertama akan tercatat di sini" description="Pembayaran pelanggan muncul begitu ada yang memesan, termasuk yang belum jadi dibayar.">
        <x-slot:action><x-ui.button variant="primary" :href="route('owner.booking-page')">Bagikan halaman booking</x-ui.button><x-ui.button :href="route('owner.payments', ['tab' => 'cara'])">Lihat cara kerjanya</x-ui.button></x-slot:action>
    </x-owner.first-time>
@else
    <form method="GET" action="{{ route('owner.payments') }}" class="bq-filter bq-filter-plain" x-data="{ more: @js($extraFilters > 0) }">
        <input type="hidden" name="tab" value="transaksi">
        <div class="min-w-0 flex-1 md:min-w-60"><x-ui.search name="search" maxlength="100" :value="$transactionFilters['search']" label="Cari nama atau order" wide /></div>
        <button type="button" class="bq-btn bq-btn-secondary md:hidden" x-on:click="more = ! more" x-bind:aria-expanded="more.toString()" aria-controls="transaction-status transaction-dates"><x-owner.icon name="filter" class="size-4.5" />Filter @if ($extraFilters > 0)<span class="tabular-nums">({{ $extraFilters }})</span>@endif</button>
        <select id="transaction-status" name="status" aria-label="Status pembayaran" class="bq-input max-md:w-full!" x-bind:class="more || 'max-md:hidden'" x-on:change="$el.form.requestSubmit()">
            <option value="">Semua status</option>
            @foreach ($transactionStatuses as $value => $label)<option value="{{ $value }}" @selected($transactionFilters['status'] === $value)>{{ $label }}</option>@endforeach
        </select>
        <div id="transaction-dates" class="flex min-w-0 items-center gap-2 max-md:w-full" x-bind:class="more || 'max-md:hidden'">
            @foreach (['from' => 'Dari tanggal', 'to' => 'Sampai tanggal'] as $key => $label)
                @if ($key === 'to')<span class="text-bq-text-muted">sampai</span>@endif
                <input type="date" name="{{ $key }}" aria-label="{{ $label }}" value="{{ $transactionFilters[$key] }}" class="bq-input min-w-0 max-md:flex-1" x-on:change="$el.form.requestSubmit()">
            @endforeach
        </div>
        <noscript><button class="bq-btn bq-btn-secondary">Cari</button></noscript>
        @if ($filtering)<a href="{{ route('owner.payments', ['tab' => 'transaksi']) }}" class="bq-btn bq-btn-ghost">Hapus filter</a>@endif
    </form>

    @if ($transactions->total() === 0)
        <x-ui.empty title="Tidak ada transaksi yang cocok" description="Coba nama lain, atau hapus filternya." />
    @else
        <section class="bq-rows" aria-label="Transaksi pembayaran">
            <div class="hidden grid-cols-[3.5rem_2.75rem_minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)_11rem] gap-x-4 px-5 py-3 text-bq-small text-bq-text-muted @3xl/page:grid" aria-hidden="true"><span>Waktu</span><span class="col-span-2">Pelanggan</span><span>Cara bayar</span><span>Status</span><span class="text-right">Dibayar</span></div>
            @foreach ($transactions->getCollection()->groupBy('day') as $day => $rows)
            <h2 class="border-bq-border bg-bq-background px-3.5 py-2 text-bq-small font-bold text-bq-ink not-first:border-t sm:px-5 @max-3xl/page:first-of-type:rounded-t-bq-panel @max-3xl/page:first-of-type:border-t-0">{{ $day ?: 'Tanpa tanggal' }}</h2>
            <ul>
                @foreach ($rows as $row)
                    @php $tone = $row['status']['tone'] === 'danger' ? 'neutral' : $row['status']['tone']; @endphp
                    <li @class(['relative grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-3 gap-y-0.5 border-t border-bq-border px-3.5 py-3 sm:gap-x-4 sm:px-5 @3xl/page:grid-cols-[3.5rem_auto_minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)_11rem]', 'hover:bg-bq-background' => $row['bookingPanel']])>
                        <b class="bq-num hidden text-bq-ink @3xl/page:block">{{ $row['clock'] }}</b>
                        <x-ui.service-image :src="$row['picture']" :name="$row['service']" class="size-11 rounded-bq-control @max-3xl/page:row-span-2 @max-3xl/page:self-start" />
                        <span class="min-w-0">
                            @if ($row['bookingPanel'])
                                <a href="{{ $row['bookingHref'] }}" x-data class="block truncate font-semibold text-bq-ink after:absolute after:inset-0" title="{{ $row['customer'] }}, {{ $row['bookingCode'] }}"
                                    x-on:click.prevent="$dispatch('open-booking-panel', { url: @js($row['bookingPanel']), trigger: $el })">{{ $row['customer'] }}</a>
                            @else
                                <b class="block truncate text-bq-ink">{{ $row['customer'] }}</b>
                            @endif
                            <span class="block truncate text-bq-small text-bq-text-muted" title="{{ $row['service'] }}">{{ $row['service'] }}</span>
                            <span class="sr-only">{{ $row['orderId'] }}</span>
                        </span>
                        <span class="hidden truncate text-bq-text-muted @3xl/page:block" title="{{ $row['method'] }}">{{ $row['method'] === '-' ? 'Belum dipilih' : $row['method'] }}</span>
                        <x-ui.status-dot :$tone class="hidden! @3xl/page:inline-flex!">{{ $row['status']['label'] }}</x-ui.status-dot>
                        <span class="text-right">
                            <span class="sr-only">Dibayar pelanggan</span>
                            <b @class(['bq-num block text-bq-form', 'text-bq-ink' => $row['status']['tone'] === 'success', 'text-bq-text-muted' => $row['status']['tone'] !== 'success'])>{{ $row['amount'] }}</b>
                            @if ($row['refund'])<span class="block text-bq-small font-medium text-bq-danger">{{ $row['refund'] }}</span>@endif
                            @foreach ($row['balance'] as $line)
                                @continue(count($row['balance']) === 1 && $line['amount'] === $row['amount'])
                                <span @class(['text-bq-small text-bq-text-muted', 'block' => $loop->last, 'hidden @3xl/page:block' => ! $loop->last])>{{ $line['label'] }} <span class="bq-num">{{ $line['amount'] }}</span></span>
                            @endforeach
                        </span>
                        <span class="col-span-2 col-start-2 flex flex-wrap items-center gap-x-3 text-bq-small text-bq-text-muted @3xl/page:hidden"><x-ui.status-dot :$tone>{{ $row['status']['label'] }}</x-ui.status-dot><span class="bq-num">{{ $row['clock'] }}</span></span>
                    </li>
                @endforeach
            </ul>
            @endforeach
            <x-ui.pager :paginator="$transactions" noun="transaksi" />
        </section>
    @endif
@endif
