@extends('layouts.owner-layout')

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
            <a role="tab" href="{{ route('owner.notifications', $query) }}" aria-selected="{{ $on ? 'true' : 'false' }}" @if ($on) aria-current="page" @endif @class(['bq-chip', 'bq-chip-on' => $on])>{{ $label }}@if ($count > 0)<span @class(['bq-count' => $query === ['type' => 'perlu'], 'bq-num text-bq-small font-semibold opacity-75' => $query !== ['type' => 'perlu']])>{{ $count }}</span>@endif</a>
        @endforeach
    </nav>

    @if ($notifications->total() === 0)
        @if ($here === [] || $filter === 'unread' || $type === 'perlu')
            <x-owner.first-time scene="wisuda" :title="$here === [] ? 'Belum ada kabar' : 'Semua sudah dibaca'" description="Booking baru, refund, pencairan, dan kabar paket muncul di sini dan di lonceng. Untuk hal penting Anda juga menerima email.">
                <x-slot:action>
                    @if ($here !== [])<x-ui.button variant="primary" :href="route('owner.notifications')">Lihat semua notifikasi</x-ui.button>@endif
                    <x-ui.button :href="route('owner.settings', ['tab' => 'notifications'])">Atur notifikasi</x-ui.button>
                </x-slot:action>
            </x-owner.first-time>
        @else
            <x-ui.empty title="Belum ada notifikasi jenis ini" description="Coba lihat semua notifikasi.">
                <x-slot:action><x-ui.button :href="route('owner.notifications')">Lihat semua notifikasi</x-ui.button></x-slot:action>
            </x-ui.empty>
        @endif
    @else
        <div class="bq-rows overflow-clip" aria-label="Daftar notifikasi">
            @foreach ($notifications->getCollection()->groupBy('day') as $day => $items)
                <h2 class="px-4 pt-4 pb-3 text-bq-section text-bq-ink sm:px-5">{{ $day }}</h2>
                <ul>
                    @foreach ($items as $item)
                        <li @class(['flex items-start gap-3 border-t border-bq-border px-4 py-3 sm:items-center sm:px-5', 'border-white bg-bq-primary-light' => $item['unread']])>
                            <span @class(['grid size-10 shrink-0 place-items-center rounded-bq-control', 'bg-bq-warning-bg text-bq-warning' => $item['needsYou'], 'bg-bq-surface text-bq-primary' => ! $item['needsYou'] && $item['unread'], 'bg-bq-background text-bq-primary' => ! $item['needsYou'] && ! $item['unread']]) aria-hidden="true"><x-owner.icon :name="$item['icon']" class="size-5" /></span>
                            <form method="POST" action="{{ $item['readUrl'] }}" class="flex min-w-0 flex-1 flex-col gap-x-4 gap-y-2 sm:flex-row sm:items-center">
                                @csrf
                                <div class="min-w-0 flex-1">
                                    <h3 class="font-bold break-words text-bq-ink">{{ $item['title'] }}@if ($item['unread'])<span class="sr-only">, belum dibaca</span>@endif</h3>
                                    @if ($item['message'] !== '')<p class="break-words text-bq-text-muted">{{ $item['message'] }}</p>@endif
                                </div>
                                @if ($item['time'])<time datetime="{{ $item['dateTime'] }}" title="{{ $item['timeLabel'] }}" class="shrink-0 text-bq-small text-bq-text-muted">{{ $item['time'] }}</time>@endif
                                <x-ui.button type="submit" :variant="$item['needsYou'] && $item['unread'] ? 'primary' : 'secondary'" class="self-start sm:self-center" aria-label="{{ $item['actionLabel'] }}: {{ $item['title'] }}">{{ $item['actionLabel'] }}</x-ui.button>
                            </form>
                            <x-ui.menu framed :id="'notification-menu-'.$item['id']" :label="'Opsi '.$item['title']" class="shrink-0">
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
