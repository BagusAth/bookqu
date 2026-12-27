@extends('owner.layouts.app')

@section('title', 'Ulasan')

{{--
    Ulasan (owner-portal.md §8.11), Variation 4: what still needs an answer first, the reply written under the review,
    the average and the services beside it. Data comes from App\Actions\Review\GetReviewsPage.
--}}
@php
    $average = number_format($summary['average'], 1, ',', '.');
    $purpose = match (true) {
        $summary['total'] === 0 => 'Dari pelanggan yang sudah selesai sesinya.',
        $activeTab === 'semua' => ($tabCounts['semua'] - $tabCounts['belum']).' dari '.$tabCounts['semua'].' sudah Anda balas.',
        $activeTab === 'disembunyikan' => 'Tidak tampil di halaman depan, tetapi tetap dihitung di rata-rata Anda.',
        default => $tabCounts['belum'] > 0 ? $tabCounts['belum'].' belum dibalas.' : 'Semua sudah Anda balas.',
    };
    $filtered = $search !== '' || $stars > 0 || $serviceId > 0;
@endphp

@section('content')
<div class="bq-page" x-data>
    <x-owner.page-header lift title="Ulasan" :purpose="$purpose" />
    <x-owner.tabs :tabs="\App\Actions\Review\GetReviewsPage::TABS" :counts="$tabCounts" :attention-tabs="['belum']" :active="$activeTab" :base-url="route('owner.reviews')" label="Daftar ulasan" />

    @if ($summary['total'] === 0)
        <x-owner.first-time title="Ulasan datang setelah sesi selesai" scene="ulasan"
            description="Pelanggan memberi ulasan lewat link akses booking mereka. Karena itu, jangan lupa menandai sesi yang sudah lewat sebagai selesai."
            :hints="[['star', 'Nilai rata-rata', 'Keseluruhan dan per layanan'], ['edit', 'Balasan Anda', 'Tampil di halaman pesanan pelanggan'], ['services', 'Layanan yang perlu dibenahi', 'Yang nilainya paling rendah']]">
            <x-slot:action><x-ui.button variant="primary" :href="route('owner.bookings', ['tab' => 'action'])">Lihat sesi yang belum ditutup</x-ui.button></x-slot:action>
        </x-owner.first-time>
    @else
        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,1fr)_19rem]">
            <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
                <form method="GET" action="{{ route('owner.reviews') }}" role="search" @class(['bq-filter-plain grid gap-2 [&_.bq-search]:w-full [&_.bq-search]:max-w-none sm:grid-cols-[minmax(0,1fr)_auto_auto_auto]', 'hidden' => ! $filtered && ($tabCounts[$activeTab] === 0 || ($activeTab === 'belum' && $tabCounts['belum'] < 6))])>
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <x-ui.search wide id="review-search" name="search" :value="$search" label="Cari nama atau isi ulasan" />
                    <div class="grid grid-cols-2 gap-2 sm:contents">
                        <x-ui.select name="bintang" aria-label="Bintang" x-on:change="$el.form.requestSubmit()" class="sm:w-44">
                            <option value="">Semua bintang</option>
                            @foreach ([5, 4, 3, 2, 1] as $count)<option value="{{ $count }}" @selected($stars === $count)>{{ $count }} bintang</option>@endforeach
                        </x-ui.select>
                        <x-ui.select name="layanan" aria-label="Layanan" x-on:change="$el.form.requestSubmit()" class="sm:w-48">
                            <option value="">Semua layanan</option>
                            @foreach ($serviceOptions as $id => $name)<option value="{{ $id }}" @selected($serviceId === $id)>{{ $name }}</option>@endforeach
                        </x-ui.select>
                    </div>
                    <x-ui.button type="submit" class="max-sm:sr-only">Cari</x-ui.button>
                </form>

                @if ($reviews->total() === 0)
                    <section class="bq-rows">
                        @if ($filtered)
                            <x-ui.empty icon="search" title="Tidak ada ulasan yang cocok" description="Ubah kata kunci atau saringannya."><x-slot:action><x-ui.button :href="route('owner.reviews', ['tab' => $activeTab])">Hapus saringan</x-ui.button></x-slot:action></x-ui.empty>
                        @elseif ($activeTab === 'belum')
                            <x-ui.empty icon="check" title="Semua ulasan sudah dibalas" description="Ulasan baru yang belum dibalas muncul di sini." />
                        @else
                            <x-ui.empty icon="star" title="Tidak ada ulasan yang disembunyikan" description="Ulasan yang Anda sembunyikan tidak tampil di halaman depan dan muncul di sini." />
                        @endif
                    </section>
                @else
                    <ul class="grid grid-cols-[minmax(0,1fr)] gap-3" aria-label="Ulasan">
                        @foreach ($reviews as $review)
                            @php
                                $formId = 'review-reply-'.$review['id'];
                                $hasError = (string) old('reply_review') === (string) $review['id'] && $errors->has('balasan');
                                $answered = $review['reply'] !== '';
                                $isOpen = $hasError || (! $answered && $activeTab === 'belum' && $loop->first && ! $errors->any());
                            @endphp
                            <li class="bq-rows grid grid-cols-[minmax(0,1fr)] gap-3 p-4 sm:p-5" x-data="{ open: @js($isOpen), text: @js($hasError ? (string) old('balasan') : $review['reply']) }">
                                <div class="flex items-start gap-3">
                                    <x-ui.avatar :name="$review['customer']" />
                                    <div class="min-w-0 flex-1">
                                        <h2 class="truncate text-bq-body font-bold text-bq-ink" title="{{ $review['customer'] }}">{{ $review['customer'] }}</h2>
                                        <p class="truncate text-bq-small text-bq-text-muted" title="{{ $review['service'] }}">{{ $review['createdAt'] }}{{ $review['service'] !== '' ? ', '.$review['service'] : '' }}</p>
                                    </div>
                                    <x-ui.menu :id="'review-menu-'.$review['id']" :label="'Pilihan lain untuk ulasan '.$review['customer']" class="-mt-1.5 -mr-2">
                                        @if ($review['bookingCode'] !== '')
                                            <a role="menuitem" href="{{ $review['bookingUrl'] }}" title="{{ $review['bookingCode'] }}"
                                                @if ($review['panelUrl']) x-on:click.prevent="$dispatch('open-booking-panel', { url: @js($review['panelUrl']), trigger: $el })" @endif>Lihat booking</a>
                                        @endif
                                        <form method="POST" action="{{ route('owner.reviews.toggle', ['id' => $review['id']]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" role="menuitem" class="w-full cursor-pointer">{{ $review['hidden'] ? 'Tampilkan lagi' : 'Sembunyikan' }}</button>
                                        </form>
                                    </x-ui.menu>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.stars :value="$review['rating']" />
                                    @if ($review['rating'] <= 2)<x-ui.badge tone="warning">Nilai rendah</x-ui.badge>@endif
                                    @if ($review['hidden'])<x-ui.badge tone="neutral">Disembunyikan</x-ui.badge>@endif
                                </div>
                                <p @class(['text-bq-form break-words whitespace-pre-line', 'text-bq-text-muted' => $review['comment'] === '', 'text-bq-ink' => $review['comment'] !== ''])>{{ $review['comment'] !== '' ? $review['comment'] : 'Tanpa komentar.' }}</p>
                                @if ($answered)
                                    <div x-show="!open" @if ($isOpen) x-cloak @endif class="rounded-bq-control bg-bq-primary-light px-4 py-3">
                                        <div class="flex items-center justify-between gap-3">
                                            <p class="text-bq-small font-bold text-bq-ink">Balasan Anda{{ $review['repliedAt'] ? ', '.$review['repliedAt'] : '' }}</p>
                                            <button type="button" x-ref="reply" class="bq-link -my-3 inline-flex min-h-11 cursor-pointer items-center" aria-label="Ubah balasan untuk {{ $review['customer'] }}" x-on:click="open = true; $nextTick(() => $refs.text.focus())">Ubah</button>
                                        </div>
                                        <p class="break-words whitespace-pre-line">{{ $review['reply'] }}</p>
                                    </div>
                                @endif
                                <form id="{{ $formId }}" method="POST" action="{{ route('owner.reviews.reply', ['id' => $review['id']]) }}" x-show="open" @unless ($isOpen) x-cloak @endunless class="grid gap-3 rounded-bq-control bg-bq-background p-3 sm:p-4">
                                    @csrf
                                    <input type="hidden" name="reply_review" value="{{ $review['id'] }}">
                                    <div class="grid gap-2">
                                        <p class="text-bq-small text-bq-text-muted">Mulai dari kalimat ini</p>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($suggestions[$review['tone']] as $index => $sentence)
                                                <button type="button" class="bq-chip" title="{{ $sentence }}" x-on:click="text = @js($sentence); $refs.text.focus()">{{ \App\Actions\Review\GetReviewsPage::SUGGESTION_LABELS[$review['tone']][$index] }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <label for="{{ $formId }}-text" class="sr-only">Balasan untuk {{ $review['customer'] }}</label>
                                    <x-ui.textarea :id="$formId.'-text'" x-ref="text" x-model="text" name="balasan" rows="3" required :maxlength="\App\Actions\Review\ReplyToReview::MAX_LENGTH" :aria-invalid="$hasError ? 'true' : 'false'" placeholder="Balasan tampil di halaman pesanan pelanggan">{{ $hasError ? old('balasan') : $review['reply'] }}</x-ui.textarea>
                                    @if ($hasError)<p class="text-bq-danger" role="alert">{{ $errors->first('balasan') }}</p>@endif
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.button type="submit" variant="primary">{{ $answered ? 'Simpan balasan' : 'Kirim balasan' }}</x-ui.button>
                                        <x-ui.button variant="ghost" x-on:click="open = false; $nextTick(() => $refs.reply.focus())">Batal</x-ui.button>
                                        <span class="ml-auto text-bq-small text-bq-text-muted tabular-nums" x-text="text.length + ' dari {{ number_format(\App\Actions\Review\ReplyToReview::MAX_LENGTH, 0, ',', '.') }} huruf'"></span>
                                    </div>
                                </form>
                                @unless ($answered)
                                    <x-ui.button x-ref="reply" x-show="!open" :x-cloak="$isOpen" variant="soft" class="justify-self-start" x-on:click="open = true; $nextTick(() => $refs.text.focus())">Balas</x-ui.button>
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                    @if ($reviews->hasPages())<x-ui.pager :paginator="$reviews" noun="ulasan" class="border-0 px-0" />@endif
                @endif
            </div>

            <div class="grid grid-cols-[minmax(0,1fr)] gap-4 max-md:order-first">
                <section class="bq-rows p-4 sm:p-5" aria-label="Ringkasan ulasan">
                    <div class="flex items-center gap-4">
                        <p class="font-bq-display text-5xl leading-none font-bold text-bq-ink">{{ $average }}</p>
                        <div><x-ui.stars :value="$summary['average']" /><p class="mt-1 text-bq-small text-bq-text-muted">dari {{ $summary['total'] }} ulasan</p></div>
                    </div>
                    <dl aria-label="Sebaran bintang" class="mt-4 grid gap-1.5">
                        @foreach ($summary['distribution'] as $level => $count)
                            <div class="grid grid-cols-[0.75rem_minmax(0,1fr)_2rem] items-center gap-3 text-bq-small tabular-nums">
                                <dt>{{ $level }}<span class="sr-only"> bintang</span></dt>
                                <dd class="contents"><span class="h-2 overflow-hidden rounded-full bg-bq-surface-2" aria-hidden="true"><span class="block h-full rounded-full {{ $level <= 2 ? 'bg-bq-warning-dot' : 'bg-bq-data' }}" style="width: {{ (int) round($count / $summary['total'] * 100) }}%"></span></span><span class="text-right">{{ $count }}</span></dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
                @if (count($byService) > 1)
                    <section class="bq-rows p-4 max-md:hidden sm:p-5">
                        <h2 class="text-bq-section text-bq-ink">Per layanan</h2>
                        <ul class="mt-3 grid grid-cols-[minmax(0,1fr)] gap-3">
                            @foreach ($byService as $row)
                                @php $isLow = $row['average'] < 3; @endphp
                                <li class="flex items-center gap-3"><x-ui.service-image :src="$row['picture']" class="size-10 rounded-bq-control" /><span class="min-w-0 flex-1"><span class="block truncate" title="{{ $row['name'] }}, {{ $row['total'] }} ulasan">{{ $row['name'] }}</span>@if ($isLow)<span class="block text-bq-small font-semibold text-bq-warning">Perlu perhatian</span>@endif</span><b @class(['font-bq-display text-bq-figure-small', 'text-bq-warning' => $isLow, 'text-bq-ink' => ! $isLow])>{{ number_format($row['average'], 1, ',', '.') }}</b></li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
