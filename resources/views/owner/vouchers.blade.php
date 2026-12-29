@extends('owner.layouts.app')

@section('title', 'Promo')

{{-- Promo (owner-portal.md §8.10), Variation 4: each promo as a ticket with how much of its quota is used. --}}
@section('content')
<div class="bq-page" x-data="{
    async copyCode(code) {
        try {
            await navigator.clipboard.writeText(code);
            $dispatch('toast', { message: 'Kode ' + code + ' disalin.', type: 'success' });
        } catch {
            $dispatch('toast', { message: 'Kode tidak dapat disalin. Salin secara manual.', type: 'error' });
        }
    }
}">
    <x-owner.page-header lift title="Promo" :purpose="$promoFigures['uses'] > 0
        ? $promoFigures['uses'].' kali dipakai dan mendatangkan '.\App\Support\Rupiah::format($promoFigures['revenue']).', dengan potongan '.\App\Support\Rupiah::format($promoFigures['discount']).'.'
        : 'Kode potongan harga untuk pelanggan.'">
        @if ($tabCounts['all'] > 0)
            <x-slot:action><x-ui.button variant="primary" icon="plus" :href="route('owner.promos.create')">Buat promo</x-ui.button></x-slot:action>
        @endif
    </x-owner.page-header>
    <x-owner.tabs :tabs="$promoTabs" :active="$tab" :counts="$tabCounts" :attention-tabs="[]" label="Status promo" />

    @if ($search)
        <a class="bq-btn bq-btn-secondary w-fit" href="{{ route('owner.promos', ['tab' => $tab]) }}">Cari: {{ $search }} <x-owner.icon name="x" class="size-4" /></a>
    @endif

    @if ($tabCounts['all'] === 0)
        <x-owner.first-time title="Mulai dari jam yang sepi" scene="promo"
            description="Promo paling berguna saat tempat Anda kosong. Batasi potongan ke hari dan jam yang jarang terisi, supaya jam ramai tetap berharga penuh."
            :hints="[['tag', 'Kode seperti tiket', 'Mudah dibaca dan dibagikan'], ['chart', 'Berapa yang memakai', 'Dan uang yang masuk karenanya'], ['clock', 'Batas waktu dan kuota', 'Berhenti sendiri']]">
            <x-slot:action>
                @if ($quiet)<x-ui.button variant="primary" icon="plus" :href="route('owner.promos.create', ['sepi' => 1])">Buat promo jam sepi</x-ui.button>@endif
                <x-ui.button :variant="$quiet ? 'secondary' : 'primary'" :href="route('owner.promos.create')">Buat promo{{ $quiet ? ' sendiri' : '' }}</x-ui.button>
            </x-slot:action>
        </x-owner.first-time>
    @elseif ($vouchers->isEmpty())
        <section class="bq-rows">
            <x-ui.empty icon="tag" :title="$search ? 'Tidak ada promo dengan kode itu' : match ($tab) { 'scheduled' => 'Tidak ada promo terjadwal', 'expired' => 'Belum ada promo yang berakhir', default => 'Tidak ada promo aktif' }"
                :description="match ($tab) { 'scheduled' => 'Promo dengan tanggal mulai di masa depan muncul di sini.', 'expired' => 'Promo yang melewati tanggal berakhir atau kuotanya habis muncul di sini.', default => 'Buat promo baru, atau aktifkan lagi yang lama dari tab Semua.' }" />
        </section>
    @else
        <ul class="grid gap-3" aria-label="Promo">
            @foreach ($vouchers as $v)
                @php
                    $card = $cards[$v->id];
                    $off = in_array($card['state'], ['Berakhir', 'Nonaktif', 'Kuota habis'], true);
                    $isPercentage = $v->discount_type === 'percentage';
                @endphp
                <li class="bq-promo">
                    <div class="bq-promo-stub" @if ($off) data-off @endif>
                        @if ($isPercentage)<span class="bq-promo-mark" aria-hidden="true">%</span>@endif
                        <p class="text-bq-small font-semibold text-bq-text-muted">{{ $isPercentage ? 'Diskon' : 'Potongan' }}</p>
                        <p @class(['font-bq-display leading-none font-bold', strlen($card['value']) > 9 ? 'text-2xl' : 'text-4xl', 'text-bq-text-muted' => $off, 'text-bq-primary' => ! $off])>{{ $card['value'] }}</p>
                    </div>
                    <div class="min-w-0 self-center px-4 sm:px-6 @3xl/page:py-4">
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                            <h2 class="min-w-0 font-bq-display text-xl leading-tight font-bold break-all text-bq-ink uppercase">{{ $v->code }}</h2>
                            @if ($card['state'] !== 'Aktif')<x-ui.badge :tone="match ($card['state']) { 'Terjadwal' => 'info', 'Kuota habis' => 'warning', default => 'neutral' }">{{ $card['state'] }}</x-ui.badge>@endif
                        </div>
                        @if ($card['terms'])<p class="font-semibold text-bq-ink" data-promo-terms>{{ $card['terms'] }}</p>@endif
                        @if ($card['limits'])<p class="font-semibold text-bq-ink" data-promo-limits>Hanya {{ $card['limits'] }}</p>@endif
                        <p class="line-clamp-2 text-bq-text-muted" title="{{ $card['services'] }}">{{ $card['services'] }}, {{ lcfirst($card['period']) }}</p>
                    </div>
                    <div class="grid content-center gap-1.5 px-4 sm:px-5">
                        @if ($card['quota'] !== null)
                            <p class="flex justify-between gap-3 text-bq-small"><span class="text-bq-text-muted">Terpakai</span><b class="text-bq-ink tabular-nums">{{ $card['used'] }} dari {{ $card['quota'] }}</b></p>
                            <x-ui.fill-line :value="100 * $v->used_count / $v->usage_limit" :now="$card['almostOut'] && $card['state'] === 'Aktif'" :label="$card['used'].' dari '.$card['quota'].' kuota terpakai'" />
                            @if ($card['almostOut'] && $card['state'] === 'Aktif')<p class="text-bq-small font-semibold text-bq-warning">Hampir habis</p>@endif
                        @else
                            <p class="text-bq-text-muted"><b class="text-bq-ink">{{ $card['used'] }}</b> kali dipakai, tanpa batas</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 px-4 pb-4 @3xl/page:py-4 @3xl/page:pr-5 @3xl/page:pl-0">
                        <x-ui.button icon="copy" icon-only :aria-label="'Salin kode '.$v->code" x-on:click="copyCode({{ \Illuminate\Support\Js::from($v->code) }})" />
                        @if ($card['state'] === 'Aktif')
                            <a class="bq-btn bq-btn-secondary flex-1" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode($card['share']) }}" aria-label="Bagikan {{ $v->code }} lewat WhatsApp"><x-owner.icon name="whatsapp" class="size-4.5" />Bagikan</a>
                        @elseif ($card['state'] === 'Kuota habis')
                            <x-ui.button class="flex-1" :href="route('owner.promos.edit', $v->id).'#promo-limit'" :aria-label="'Tambah kuota '.$v->code">Tambah kuota</x-ui.button>
                        @endif
                        <x-ui.button class="flex-1" :href="route('owner.promos.edit', $v->id)" :aria-label="'Ubah '.$v->code">Ubah</x-ui.button>
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($tab === 'active' && $quiet)
            {{-- A suggestion, not a warning: a ticket that is still empty. --}}
            <section class="bq-promo bq-promo-empty" aria-label="Saran promo">
                <div class="bq-promo-stub">
                    <x-owner.icon name="clock" class="bq-promo-mark bq-promo-coin" />
                    <p class="text-bq-small font-semibold text-bq-text-muted">{{ $quiet['dayName'] }} sekitar pukul</p>
                    <p class="font-bq-display text-4xl leading-none font-bold text-bq-ink">{{ $quiet['hour'] }}</p>
                </div>
                <div class="min-w-0 self-center px-4 sm:px-6 @3xl/page:col-span-2 @3xl/page:py-4">
                    <h2 class="text-bq-form font-bold text-bq-ink">Jam paling sepi 30 hari terakhir</h2>
                    <p class="text-bq-text-muted">Promo yang hanya berlaku di jam itu tidak memotong harga di jam ramai.</p>
                </div>
                <div class="flex items-center px-4 pb-4 @3xl/page:py-4 @3xl/page:pr-5 @3xl/page:pl-0"><x-ui.button class="max-sm:flex-1" :href="route('owner.promos.create', ['sepi' => 1])">Buat promo jam sepi</x-ui.button></div>
            </section>
        @endif
    @endif
</div>
@endsection
