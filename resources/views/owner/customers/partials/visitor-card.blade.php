{{-- A customer on a phone: who, when next, and a stamp per visit; open stamps are bookings still to come (D-046). --}}
@php $next = $customer->next_visit; $stamps = $customer->stamps; @endphp
<span class="bq-visitor-card">
    <span class="flex items-start gap-3">
        <x-ui.service-image :src="$customer->picture" class="size-13 rounded-bq-control" />
        <span class="min-w-0 flex-1">
            <span class="flex flex-wrap items-start justify-between gap-x-2">
                <span class="flex min-w-0 flex-1 basis-26 flex-wrap items-center gap-x-2 gap-y-1"><b class="min-w-0 text-bq-section wrap-anywhere text-bq-ink">{{ $name }}</b>
                    @if ($customer->segment)<x-ui.badge :tone="$customer->segment === 'Baru' ? 'brand' : 'warning'">{{ $customer->segment }}</x-ui.badge>@endif</span>
                @if ($canViewRevenue)<b class="bq-num shrink-0 font-bq-display text-bq-section text-bq-ink">{{ $customer->formatted_spent }}</b>@endif
            </span>
            <span class="bq-num block wrap-anywhere text-bq-text-muted">{{ $customer->phone ?: $customer->email }}</span>
            <span class="block text-bq-small wrap-anywhere text-bq-text-muted">{{ $customer->total_bookings }} booking{{ $customer->usual_service ? ', biasanya '.$customer->usual_service : '' }}</span>
        </span>
    </span>
    <span @class(['mt-3 flex flex-wrap items-baseline justify-between gap-x-3 rounded-bq-control px-3 py-2.5 text-bq-ink', 'bg-bq-accent-bg' => $next && $next['today'], 'bg-bq-primary-light' => $next && ! $next['today'], 'bg-bq-surface-2 text-bq-text-muted' => ! $next])>
        @if ($next)<span>Datang lagi <b @class(['tabular-nums', 'text-bq-warning' => $next['today'], 'text-bq-primary' => ! $next['today']])>{{ $next['when'] }}</b></span>@if ($next['date'])<span class="text-bq-text-muted">{{ $next['date'] }}</span>@endif
        @else Belum ada booking berikutnya @endif
    </span>
    @if ($stamps['came'] + $stamps['ahead'] > 0)
        <span class="mt-3 flex items-center gap-1.25" aria-hidden="true">
            @for ($stamp = 0; $stamp < $stamps['came_shown']; $stamp++)<span class="bq-stamp border-0! bg-bq-heat-4 text-white"><x-owner.icon name="check" class="size-3.5" /></span>@endfor
            @for ($stamp = 0; $stamp < $stamps['ahead_shown']; $stamp++)<span @class(['bq-stamp', 'border-0! bg-bq-accent' => $stamp === 0 && $next['today'], 'border-solid! border-bq-primary! bg-bq-primary-light' => $stamp === 0 && ! $next['today']])></span>@endfor
            @if ($stamps['more'] > 0)<b class="text-bq-small text-bq-text-muted">+{{ $stamps['more'] }}</b>@endif
        </span>
    @endif
    <span class="mt-1.5 block text-bq-small text-bq-text-muted">{{ $stamps['came'] > 0 ? $stamps['came'].' kali datang' : 'Belum pernah datang' }}{{ $stamps['ahead'] > 0 ? ', '.$stamps['ahead'].' booking berikutnya' : '' }}{{ $stamps['came'] > 0 ? '. '.$last : '' }}</span>
</span>
