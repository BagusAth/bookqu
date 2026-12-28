@extends('owner.layouts.app')

@section('title', 'Notifikasi')

{{--
    Notifikasi (BQ-145, owner-portal.md §8.16): every notification meant for this role, by day, with the
    unread and type filters. Opening an item marks it read and lands on its target (AC-NTF-01);
    delete goes through the shared confirm dialog (BQ-102). Data from App\Actions\Team\GetNotificationsPage.
--}}

@php
    $here = array_filter(['filter' => $filter === 'unread' ? 'unread' : null, 'type' => $type]);
    $chips = [['Semua', [], $here === [], 0], ['Belum dibaca', ['filter' => 'unread'], $filter === 'unread' && $type === null, $unreadCount]];
    foreach ($groups as $key => $label) {
        $chips[] = [$label, ['type' => $key], $type === $key, $key === 'perlu' ? $needsYouCount : 0];
    }
    // An older link may still ask for one category that has no chip of its own.
    if ($type !== null && ! isset($groups[$type])) {
        $chips[] = [$typeFilters[$type], ['type' => $type], true, 0];
    }
@endphp

@section('content')
<div class="bq-page">
    <x-owner.page-header title="Notifikasi" :purpose="$unreadCount > 0 ? $unreadCount.' belum dibaca.' : 'Semua sudah dibaca.'" lift>
        @if ($unreadCount > 0)
            <x-slot:action>
                <form method="POST" action="{{ route('owner.notifications.read-all') }}">@csrf<x-ui.button type="submit" icon="check">Tandai semua dibaca</x-ui.button></form>
            </x-slot:action>
        @endif
    </x-owner.page-header>

    <nav role="tablist" aria-label="Saring notifikasi" class="no-scrollbar flex gap-1.5 overflow-x-auto max-md:-mx-3 max-md:px-3">
        @foreach ($chips as [$label, $query, $on, $count])
            <a role="tab" href="{{ route('owner.notifications', $query) }}" aria-selected="{{ $on ? 'true' : 'false' }}" @if ($on) aria-current="page" @endif @class(['bq-chip', 'bq-chip-on' => $on])>{{ $label }}@if ($count > 0)<span @class(['bq-count' => $query === ['type' => 'perlu'], 'bq-num text-bq-small font-semibold' => $query !== ['type' => 'perlu']])>{{ $count }}</span>@endif</a>
        @endforeach
    </nav>

    @if ($notifications->total() === 0)
        @if ($here === [] || $filter === 'unread' || $type === 'perlu')
            <section class="bq-ringed grid items-center gap-5 rounded-bq-panel bg-bq-primary-light p-5 sm:p-7 @2xl/page:grid-cols-[minmax(0,13rem)_minmax(0,1fr)] @2xl/page:gap-8">
                <svg viewBox="0 0 220 170" class="w-full max-w-40 @2xl/page:max-w-none" fill="none" aria-hidden="true">
                    <rect x="22" y="58" width="150" height="92" rx="16" class="fill-bq-surface stroke-bq-primary-border" stroke-width="2" />
                    <path d="M26 72l62 42a16 16 0 0 0 18 0l62-42" class="stroke-bq-selected-border" stroke-width="3" stroke-linecap="round" />
                    <circle cx="164" cy="60" r="40" class="fill-bq-surface stroke-bq-primary-border" stroke-width="2" />
                    <path d="M164 36a16 16 0 0 0-16 16v9c0 3-2 6-5 9h42c-3-3-5-6-5-9v-9a16 16 0 0 0-16-16Z" class="fill-bq-primary-light stroke-bq-primary" stroke-width="3" stroke-linejoin="round" />
                    <path d="M158 76a6 6 0 0 0 12 0" class="stroke-bq-primary" stroke-width="3" stroke-linecap="round" />
                    <path d="M44 132h44M44 120h22" class="stroke-bq-heat-2" stroke-width="5" stroke-linecap="round" />
                </svg>
                <div class="grid justify-items-start gap-2">
                    <h2 class="text-xl font-bold text-balance text-bq-ink">{{ match (true) { $here === [] => 'Belum ada kabar', $type === 'perlu' => 'Tidak ada yang menunggu Anda', default => 'Semua sudah dibaca' } }}</h2>
                    <p class="max-w-prose text-bq-form text-pretty text-bq-text-muted">{{ match (true) {
                        isset($typeFilters['paket']) => 'Booking baru, refund, pencairan, dan kabar paket muncul di sini dan di lonceng. Untuk hal penting Anda juga menerima email.',
                        isset($typeFilters['refund']) => 'Permintaan refund dari pelanggan muncul di sini dan di lonceng. Booking terbaru ada di Kalender.',
                        default => 'Kabar booking dikirim ke pemilik bisnis. Booking dan jadwal terbaru selalu ada di Kalender.',
                    } }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @if ($here !== [])<x-ui.button :href="route('owner.notifications')">Lihat semua notifikasi</x-ui.button>@endif
                        @if (isset($typeFilters['refund']))<x-ui.button :href="route('owner.settings', ['tab' => 'notifications'])">Atur notifikasi</x-ui.button>@else<x-ui.button :href="route('owner.calendar')">Buka kalender</x-ui.button>@endif
                    </div>
                </div>
            </section>
        @else
            <x-ui.empty title="Belum ada notifikasi jenis ini" icon="bell" description="Coba lihat semua notifikasi.">
                <x-slot:action><x-ui.button :href="route('owner.notifications')">Lihat semua notifikasi</x-ui.button></x-slot:action>
            </x-ui.empty>
        @endif
    @else
        {{-- The whole row opens the item; a button shows only where someone has to act. Unread is a dot and a bold title. --}}
        <div class="bq-rows" aria-label="Daftar notifikasi">
            @foreach ($notifications->getCollection()->groupBy('day') as $day => $items)
                <h2 @class(['bg-bq-surface-2 px-4 py-2.5 font-bold text-bq-ink sm:px-5', 'border-t border-bq-border' => ! $loop->first])>{{ $day }}</h2>
                <ul>
                    @foreach ($items as $item)
                        <li @class(['relative flex items-start gap-3 px-4 py-3.5 not-first:border-t not-first:border-bq-border hover:bg-bq-surface-2 sm:items-center sm:px-5', 'bg-bq-background' => $item['unread']])>
                            <span @class(['relative grid size-11 shrink-0 place-items-center rounded-bq-control', match (true) { $item['needsYou'] && $item['unread'] => 'bg-bq-warning-bg text-bq-warning', in_array($item['icon'], ['card', 'wallet'], true) => 'bg-bq-success-bg text-bq-data', default => 'bg-bq-primary-light text-bq-primary' }]) aria-hidden="true">
                                <x-owner.icon :name="$item['icon']" class="size-5" />
                                @if ($item['unread'])<span class="absolute -top-1 -right-1 size-3 rounded-full border-2 border-bq-surface bg-bq-primary"></span>@endif
                            </span>
                            <form method="POST" action="{{ $item['readUrl'] }}" class="flex min-w-0 flex-1 flex-col gap-x-4 gap-y-1 sm:flex-row sm:items-center">
                                @csrf
                                <div class="min-w-0 flex-1">
                                    <h3><button type="submit" @class(['cursor-pointer text-left break-words text-bq-ink after:absolute after:inset-0 after:rounded-bq-control focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:-outline-offset-2 focus-visible:after:outline-bq-primary', 'font-bold' => $item['unread'], 'font-medium' => ! $item['unread']])>{{ $item['title'] }}<span class="sr-only">{{ $item['unread'] ? ', belum dibaca' : '' }}. {{ $item['actionLabel'] }}</span></button></h3>
                                    @if ($item['message'] !== '')<p class="break-words text-bq-text-muted">{{ $item['message'] }}</p>@endif
                                </div>
                                @if ($item['time'])<time datetime="{{ $item['dateTime'] }}" title="{{ $item['timeLabel'] }}" class="shrink-0 text-bq-small text-bq-text-muted">{{ $item['time'] }}</time>@endif
                                @if ($item['needsYou'] && $item['unread'])<span class="bq-btn bq-btn-soft bq-btn-sm mt-1 self-start sm:mt-0 sm:self-center" aria-hidden="true">{{ $item['actionLabel'] }}</span>@endif
                            </form>
                            <x-ui.menu :id="'notification-menu-'.$item['id']" :label="'Opsi '.$item['title']" class="z-1 -mr-2 shrink-0 focus-within:z-20">
                                @if ($item['unread'])
                                    <form method="POST" action="{{ $item['readUrl'] }}" role="none">
                                        @csrf
                                        <input type="hidden" name="redirect" value="{{ route('owner.notifications', $here) }}">
                                        <button type="submit" role="menuitem" tabindex="-1" class="w-full text-bq-body">Tandai dibaca</button>
                                    </form>
                                @endif
                                <button type="button" role="menuitem" tabindex="-1" class="text-bq-body text-bq-danger"
                                    x-on:click="$dispatch('open-confirm', { title: 'Hapus notifikasi?', message: 'Notifikasi ini akan dihapus dari daftar Anda.', detail: @js($item['title']), actionUrl: @js($item['destroyUrl']), method: 'DELETE', trigger: $refs.trigger })"
                                >Hapus</button>
                            </x-ui.menu>
                        </li>
                    @endforeach
                </ul>
            @endforeach
            <x-ui.pager :paginator="$notifications" noun="notifikasi" />
        </div>
    @endif
</div>
@endsection
