{{--
    Customer payments (owner-portal.md §8.12): what came in and how it was paid, then the payments per day. The band and the
    day totals come from aggregates (App\Actions\Payout\GetCustomerPayments), so they stay true when a day shows only its first
    payments; "Tampilkan N lainnya" opens that day alone. A row opens its booking.
--}}
@php
    $filtering = array_filter($transactionFilters) !== [];
    $dated = $transactionFilters['from'] !== null || $transactionFilters['to'] !== null;
    $narrowed = $transactionFilters['search'] !== '' || $dated;
    $totals = $transactionTotals;
    // Rp10.000.000.000 and more: smaller and one method per line on a phone, so no amount breaks in two.
    $long = strlen($totals['paid']) > 15;
    $shades = ['bg-bq-heat-4', 'bg-bq-heat-3', 'bg-bq-heat-2', 'bg-bq-heat-1 shadow-[inset_0_0_0_1px_var(--color-bq-heat-2)]'];
    $methodIcon = fn (string $method): string => match (true) {
        $method === 'QRIS' => 'qr',
        in_array($method, ['Kartu kredit', 'Transfer bank', 'Virtual account'], true) => 'card',
        in_array($method, ['E-wallet', 'GoPay', 'ShopeePay', 'OVO', 'DANA'], true) => 'phone',
        $method === 'Belum dipilih' => 'clock',
        $method === 'Pembayaran online' => 'globe',
        default => 'wallet',
    };
    $statusHref = fn (string $status): string => route('owner.payments', array_filter(['tab' => 'transaksi', 'status' => $status] + $transactionFilters));
@endphp

@if ($transactionDays->isEmpty() && ! $filtering)
    <x-owner.first-time scene="podcast" title="Uang pertama akan tercatat di sini" description="Pembayaran pelanggan muncul begitu ada yang memesan, termasuk yang belum jadi dibayar.">
        <x-slot:action><x-ui.button variant="primary" :href="route('owner.booking-page')">Bagikan halaman booking</x-ui.button><x-ui.button :href="route('owner.payments', ['tab' => 'cara'])">Lihat cara kerjanya</x-ui.button></x-slot:action>
    </x-owner.first-time>
@else
    <section class="bq-rows overflow-clip" aria-labelledby="paid-title">
        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3 bg-bq-success-bg p-4 sm:p-5">
            <div class="min-w-0">
                <h2 id="paid-title" class="text-bq-body font-semibold text-bq-ink">Sudah dibayar pelanggan</h2>
                <p @class(['bq-num font-bq-display font-bold break-words text-bq-ink', 'text-bq-figure' => ! $long, 'text-2xl sm:text-bq-figure' => $long])>{{ $totals['paid'] }}</p>
                @if ($narrowed || $totals['refunded'])
                    <p class="text-bq-small text-bq-text">
                        @if ($narrowed){{ $transactionPeriodLabel }}@if ($transactionFilters['search'] !== ''), yang cocok dengan “{{ $transactionFilters['search'] }}”@endif.@endif
                        @if ($totals['refunded']) <span class="bq-num">{{ $totals['refunded'] }}</span> di antaranya dikembalikan.@endif
                    </p>
                @endif
            </div>
            <dl class="flex gap-6">
                @foreach (['sukses' => 'berhasil', 'pending' => 'menunggu bayar', 'gagal' => 'tidak jadi'] as $key => $label)
                    <div class="flex flex-col-reverse justify-end"><dt class="text-bq-small text-bq-text">{{ $label }}</dt><dd class="bq-num font-bq-display text-bq-figure-medium font-bold text-bq-ink">{{ $totals['counts'][$key] }}</dd></div>
                @endforeach
            </dl>
        </div>
        @if ($totals['methods'] !== [])
            <div class="px-4 pt-4 sm:px-5">
                <div class="flex h-3.5 gap-1" aria-hidden="true">
                    @foreach ($totals['methods'] as $method)<span class="min-w-1.5 rounded-bq-tiny {{ $shades[$loop->index] }}" style="flex: {{ $method['share'] }} 1 0"></span>@endforeach
                </div>
            </div>
            <ul @class(['grid gap-x-3 gap-y-4 px-4 pt-4 pb-4 sm:px-5 sm:pb-5 @3xl/page:grid-cols-4', 'grid-cols-2' => ! $long, 'grid-cols-1 sm:grid-cols-2' => $long]) aria-label="Pembagian menurut cara bayar">
                @foreach ($totals['methods'] as $method)
                    <li class="flex min-w-0 items-center gap-2.5">
                        <span aria-hidden="true" class="h-9 w-2.5 shrink-0 rounded-full {{ $shades[$loop->index] }}"></span>
                        <span class="min-w-0">
                            <b class="block truncate text-bq-ink" title="{{ $method['label'] }}">{{ $method['label'] }}</b>
                            <span class="block text-bq-small text-bq-text-muted">{{ $method['count'] }} pembayaran</span>
                            <b class="bq-num block text-bq-small text-bq-ink">{{ $method['amount'] }}</b>
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="px-4 py-3.5 text-bq-text-muted sm:px-5">Belum ada pembayaran yang masuk{{ $narrowed ? ' di pilihan ini' : '' }}.</p>
        @endif
    </section>

    <div x-data="{ dates: @js($transactionDates['reversed']), from: @js((string) $transactionDates['from']), to: @js((string) $transactionDates['to']), get reversed() { return this.from !== '' && this.to !== '' && this.from > this.to } }" class="grid grid-cols-[minmax(0,1fr)] gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('owner.payments') }}" class="bq-filter-plain min-w-0 flex-1 basis-60 max-md:basis-full" role="search">
                <input type="hidden" name="tab" value="transaksi">
                @foreach (['status', 'from', 'to'] as $key)@if ($transactionFilters[$key])<input type="hidden" name="{{ $key }}" value="{{ $transactionFilters[$key] }}">@endif @endforeach
                <x-ui.search name="search" maxlength="100" :value="$transactionFilters['search']" label="Cari nama atau order" wide />
                <noscript><button class="bq-btn bq-btn-secondary mt-2">Cari</button></noscript>
            </form>
            <nav class="no-scrollbar flex max-w-full gap-1.5 max-md:gap-1 max-md:-mx-3 max-md:overflow-x-auto max-md:px-3 max-md:py-0.5" aria-label="Status pembayaran">
                @foreach (['' => 'Semua'] + \App\Actions\Payout\GetCustomerPayments::STATUSES as $value => $label)
                    <a href="{{ $statusHref($value) }}" @if ($transactionFilters['status'] === $value) aria-current="true" @endif @class(['bq-chip min-h-bq-control px-3.5 max-md:px-3', 'bq-chip-on' => $transactionFilters['status'] === $value, 'shadow-bq-card' => $transactionFilters['status'] !== $value])>{{ $label }}</a>
                @endforeach
            </nav>
            <button type="button" x-on:click="dates = ! dates" x-bind:aria-expanded="dates.toString()" aria-expanded="{{ $transactionDates['reversed'] ? 'true' : 'false' }}" aria-controls="transaction-dates" @class(['bq-btn', 'bq-selected' => $dated, 'bq-btn-secondary' => ! $dated])>
                <x-owner.icon name="calendar" class="size-4.5" />{{ $transactionPeriodLabel }}
            </button>
            @if ($filtering)<a href="{{ route('owner.payments', ['tab' => 'transaksi']) }}" class="bq-btn bq-btn-ghost">Hapus filter</a>@endif
        </div>

        <form id="transaction-dates" method="GET" action="{{ route('owner.payments') }}" x-show="dates" @unless ($transactionDates['reversed']) x-cloak @endunless class="bq-rows grid gap-4 p-4 sm:p-5">
            <input type="hidden" name="tab" value="transaksi">
            @foreach (['status', 'search'] as $key)@if ($transactionFilters[$key])<input type="hidden" name="{{ $key }}" value="{{ $transactionFilters[$key] }}">@endif @endforeach
            <div>
                <p class="bq-label">Pilih cepat</p>
                <div class="mt-1.5 flex flex-wrap gap-2">
                    @foreach ($transactionPeriods as $period)<a href="{{ $period['href'] }}" @if ($period['active']) aria-current="true" @endif @class(['bq-chip', 'shadow-[inset_0_0_0_1px_var(--color-bq-border)]' => ! $period['active'], 'bq-chip-on' => $period['active']])>{{ $period['label'] }}</a>@endforeach
                </div>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <x-ui.field label="Dari tanggal" for="transaction-from" class="max-sm:w-full"><x-ui.input type="date" id="transaction-from" name="from" :value="$transactionDates['from']" x-model="from" x-bind:aria-invalid="reversed" x-bind:aria-describedby="reversed && 'transaction-dates-error'" /></x-ui.field>
                <x-ui.field label="Sampai tanggal" for="transaction-to" class="max-sm:w-full"><x-ui.input type="date" id="transaction-to" name="to" :value="$transactionDates['to']" x-model="to" x-bind:min="from" x-bind:aria-invalid="reversed" x-bind:aria-describedby="reversed && 'transaction-dates-error'" /></x-ui.field>
                <x-ui.button type="submit" variant="soft" class="max-sm:w-full" x-bind:disabled="reversed">Terapkan tanggal</x-ui.button>
            </div>
            <p id="transaction-dates-error" x-show="reversed" @unless ($transactionDates['reversed']) x-cloak @endunless aria-live="polite" class="font-medium text-bq-danger" data-field-error>Tanggal akhir harus sesudah tanggal awal.</p>
        </form>
    </div>

    @if ($transactionDays->isEmpty())
        <section class="bq-rows"><x-ui.empty icon="search" title="Tidak ada transaksi yang cocok" description="Coba nama lain, atau hapus filternya."><x-slot:action><x-ui.button :href="route('owner.payments', ['tab' => 'transaksi'])">Hapus filter</x-ui.button></x-slot:action></x-ui.empty></section>
    @else
        @foreach ($transactionDays as $day)
            <section class="bq-rows grid grid-cols-[minmax(0,1fr)] overflow-clip @3xl/page:grid-cols-[13rem_minmax(0,1fr)]" aria-labelledby="day-{{ $day['date'] }}">
                <div class="flex items-center justify-between gap-4 bg-bq-surface-2 px-4 py-3 @3xl/page:block @3xl/page:p-5">
                    <div class="min-w-0">
                        <h2 id="day-{{ $day['date'] }}" class="text-bq-section text-bq-ink">{{ $day['title'] }}</h2>
                        <p class="text-bq-small text-bq-text-muted">{{ $day['subtitle'] }}</p>
                    </div>
                    <div class="text-right @3xl/page:mt-3.5 @3xl/page:text-left">
                        <p @class(['bq-num font-bq-display font-bold whitespace-nowrap', strlen($day['amount']) > 14 ? 'text-bq-section' : 'text-bq-figure-medium', 'text-bq-ink' => $day['isPaid'], 'text-bq-text-muted' => ! $day['isPaid']])>{{ $day['amount'] }}</p>
                        <p class="text-bq-small text-bq-text">{{ $day['summary'] }}</p>
                    </div>
                </div>
                <div class="min-w-0">
                    <ul>
                        @foreach ($day['rows'] as $row)
                            <li @class(['relative flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 @2xl/page:flex-nowrap px-4 py-2.5 not-first:border-t not-first:border-bq-border sm:px-5', 'hover:bg-bq-background' => $row['bookingPanel']])>
                                <x-ui.service-image :src="$row['picture']" :name="$row['service']" @class(['size-10.5 rounded-bq-control', 'opacity-60' => ! $row['paid']]) />
                                <span class="min-w-0 flex-1 basis-0">
                                    @if ($row['bookingPanel'])
                                        <a href="{{ $row['bookingHref'] }}" x-data class="line-clamp-2 font-bold wrap-anywhere text-bq-ink after:absolute after:inset-0" title="{{ $row['customer'] }}, {{ $row['bookingCode'] }}"
                                            x-on:click.prevent="$dispatch('open-booking-panel', { url: @js($row['bookingPanel']), trigger: $el })">{{ $row['customer'] }}</a>
                                    @else
                                        <b class="line-clamp-2 wrap-anywhere text-bq-ink" title="{{ $row['customer'] }}">{{ $row['customer'] }}</b>
                                    @endif
                                    <span class="line-clamp-2 text-bq-small wrap-anywhere text-bq-text-muted" title="{{ $row['service'] }}">{{ $row['service'] }}</span>
                                    @unless ($row['paid'])<x-ui.status-dot :tone="$row['status']['tone']">{{ $row['status']['label'] }}</x-ui.status-dot>@endunless
                                    <span class="sr-only">{{ $row['orderId'] }}</span>
                                </span>
                                <span class="hidden w-40 min-w-0 shrink-0 items-center gap-2 @2xl/page:flex">
                                    <x-owner.icon :name="$methodIcon($row['method'])" class="size-4.5 shrink-0 text-bq-text-muted" />
                                    <span class="min-w-0"><span class="block truncate text-bq-text" title="{{ $row['method'] }}">{{ $row['method'] }}</span><span class="bq-num block text-bq-small text-bq-text-muted">{{ $row['clock'] }}</span></span>
                                </span>
                                <span class="shrink-0 text-right @2xl/page:min-w-32">
                                    <span class="sr-only">{{ $row['paid'] ? 'Dibayar pelanggan' : 'Belum dibayar' }}</span>
                                    <b @class(['bq-num block font-bq-display text-lg/6 font-bold', 'text-bq-ink' => $row['paid'], 'text-bq-text-muted' => ! $row['paid']])>{{ $row['amount'] }}</b>
                                    @if ($row['refund'])<span class="hidden text-bq-small font-medium text-bq-danger @2xl/page:block">{{ $row['refund'] }}</span>@endif
                                    @foreach ($row['balance'] as $line)
                                        @continue(count($row['balance']) === 1 && $line['amount'] === $row['amount'])
                                        <span @class(['text-bq-small text-bq-text-muted', 'hidden', '@2xl/page:block' => $loop->last, '@3xl/page:block' => ! $loop->last])>{{ $line['label'] }} <span class="bq-num">{{ $line['amount'] }}</span></span>
                                    @endforeach
                                </span>
                                {{-- Phone: how, when and what reached the balance on a line of their own, so the name keeps its room. --}}
                                @php $last = end($row['balance']) ?: null; @endphp
                                <span class="flex basis-full flex-wrap gap-x-3 pl-13.5 text-bq-small text-bq-text-muted @2xl/page:hidden">
                                    <span>{{ $row['method'] }}, <span class="bq-num">{{ $row['clock'] }}</span></span>
                                    @if ($last && ! (count($row['balance']) === 1 && $last['amount'] === $row['amount']))<span>{{ $last['label'] }} <span class="bq-num">{{ $last['amount'] }}</span></span>@endif
                                    @if ($row['refund'])<span class="font-medium text-bq-danger">{{ $row['refund'] }}</span>@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($day['more'] > 0)
                        <a href="{{ $day['href'] }}" class="flex min-h-11 items-center border-t border-bq-border px-4 py-2.5 font-semibold text-bq-primary hover:bg-bq-primary-light sm:px-5">Tampilkan {{ $day['more'] }} lainnya<span class="sr-only"> pada {{ $day['title'] }}</span></a>
                    @endif
                </div>
            </section>
        @endforeach
        @if ($transactionPager->hasPages())<x-ui.pager :paginator="$transactionPager" :noun="$transactionPagerNoun" class="bq-rows" />@endif
    @endif
@endif
