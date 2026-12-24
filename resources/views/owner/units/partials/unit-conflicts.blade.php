{{--
    Two bookings on one unit at the same time (Variation 4), one row per conflict: what clashes, both bookings on one
    time scale in the colours of their status, and the buttons. The shared part is striped. Geometry comes from
    App\Actions\Unit\GetUnitsOverview.
--}}
@foreach ($conflicts as $conflict)
    <article class="grid items-center gap-x-6 gap-y-2.5 not-first:border-t not-first:border-bq-border not-first:pt-3.5 @4xl/page:grid-cols-[minmax(0,15rem)_minmax(0,1fr)_auto]">
        <div class="min-w-0">
            <h3 class="font-bold text-bq-ink">{{ $conflict['unit_name'] }}</h3>
            <p class="text-bq-small text-bq-text-muted">{{ $conflict['is_today'] ? 'Hari ini' : $conflict['day'] }}, bentrok <b class="font-semibold text-bq-danger tabular-nums">{{ $conflict['overlap'] }}</b></p>
        </div>
        <div class="grid min-w-0">
            @foreach ($conflict['bars'] as $bar)
                <button type="button" x-data x-on:click="$dispatch('open-booking-panel', { url: @js($bar['url']), trigger: $el })"
                    class="group grid min-h-11 cursor-pointer grid-cols-[minmax(0,8.5rem)_minmax(0,1fr)] items-center gap-3 rounded-bq-small text-left @4xl/page:min-h-9"
                    title="{{ $bar['customer'] }}, {{ $bar['time'] }}{{ $bar['pending'] ? ', menunggu bayar' : '' }}">
                    <span class="min-w-0"><span class="block truncate font-semibold text-bq-ink group-hover:underline">{{ $bar['customer'] }}</span><span class="block text-bq-small leading-4 text-bq-text-muted tabular-nums">{{ $bar['time'] }}</span></span>
                    <span aria-hidden="true" class="relative block h-5 rounded-bq-tiny bg-bq-background">
                        <span @class(['absolute inset-y-0 rounded-bq-tiny', 'bg-bq-data-bg ring-1 ring-bq-data ring-inset' => ! $bar['pending'], 'border border-dashed border-bq-warning-dot bg-bq-surface' => $bar['pending']]) style="left: {{ $bar['left'] }}%; width: {{ $bar['width'] }}%"></span>
                        <span class="bq-clash absolute inset-y-0" style="left: {{ $bar['clash_left'] }}%; width: {{ $bar['clash_width'] }}%"></span>
                    </span>
                </button>
            @endforeach
        </div>
        @if ($upcoming ?? false)
            <div class="flex flex-wrap gap-2">
                @foreach ($conflict['bars'] as $bar)
                    <x-ui.button size="sm" x-data x-on:click="$dispatch('open-owner-reschedule', { panel: {{ \Illuminate\Support\Js::from($bar['url']) }}, trigger: $el })">Pindahkan {{ \Illuminate\Support\Str::before($bar['customer'], ' ') }}</x-ui.button>
                @endforeach
            </div>
        @endif
    </article>
@endforeach
