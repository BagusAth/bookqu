{{-- Two bookings on one unit at the same time, drawn on one line so the overlap is visible (Variation 4). --}}
@foreach ($conflicts as $conflict)
    @php
        $details = collect($conflict['booking_ids'])->map(fn ($id) => $bookingDetails[$id] ?? null)->filter()->sortBy('start')->values();
        $from = $details->min('start') ?? 0;
        $length = max(1, ($details->max('end') ?? 1) - $from);
    @endphp
    @if ($details->count() === 2)
        <article class="grid gap-3 not-first:border-t not-first:border-bq-warning-border not-first:pt-4">
            <div>
                <h3 class="font-semibold text-bq-ink">{{ $conflict['unit_name'] }} dipakai dua booking, {{ $details[0]['day_label'] }}</h3>
                <p class="text-bq-small text-bq-warning-copy">{{ ($upcoming ?? false) ? 'Pindahkan salah satunya sebelum hari itu.' : 'Sesi sudah lewat.' }}</p>
            </div>
            <div class="grid gap-1.5 rounded-bq-control bg-bq-surface p-2.5">
                @foreach ($details as $booking)
                    <button type="button" x-data x-on:click="$dispatch('open-booking-panel', { url: @js($booking['url']), trigger: $el })"
                        @class(['flex min-h-11 min-w-0 cursor-pointer items-center justify-between gap-2 rounded-lg px-3 text-left font-semibold', 'bg-bq-primary text-white' => $loop->first, 'bg-bq-accent text-bq-ink' => ! $loop->first])
                        style="margin-left: {{ min(45, round(($booking['start'] - $from) / $length * 100, 1)) }}%; width: {{ max(55, round(($booking['end'] - $booking['start']) / $length * 100, 1)) }}%"
                        title="{{ $booking['customer'] }}, {{ $booking['time'] }}">
                        <span class="truncate">{{ $booking['customer'] }}</span><span class="shrink-0 text-bq-small tabular-nums">{{ $booking['time'] }}</span>
                    </button>
                @endforeach
            </div>
            @if ($upcoming ?? false)
                <div class="flex flex-wrap gap-2">
                    @foreach ($details as $booking)
                        <x-ui.button size="sm" :variant="$loop->first ? 'primary' : 'secondary'" x-data x-on:click="$dispatch('open-owner-reschedule', { panel: {{ \Illuminate\Support\Js::from($booking['url']) }}, trigger: $el })">Pindahkan {{ \Illuminate\Support\Str::before($booking['customer'], ' ') }}</x-ui.button>
                    @endforeach
                </div>
            @endif
        </article>
    @endif
@endforeach
