{{-- One unit: its picture with what it is doing now, the day on one line with a mark at the present, and its services. --}}
@php
    $usage = $unit['usage_today'];
    $hours = $usage ? rtrim(rtrim(number_format($usage['usedMinutes'] / 60, 1, ',', ''), '0'), ',') : '0';
    $serviceNames = implode(', ', $unit['service_names']);
    $kind = $unit['type'].($unit['lokasi'] ? ', '.$unit['lokasi'] : '');
    $busyTimes = $unit['today'] ? collect($unit['today']['blocks'])->pluck('label')->join(', ') : '';
@endphp

<article class="bq-panel flex flex-col overflow-clip" aria-labelledby="unit-{{ $unit['id'] }}-name">
    <div class="relative h-33 shrink-0">
        <x-ui.service-image :src="$unit['image_url']" :name="($unit['service_names'][0] ?? '').' '.$unit['name']" @class(['h-full w-full rounded-none object-cover object-[50%_56%]', 'opacity-50 grayscale' => ! $unit['is_active']]) />
        <span class="bq-picture-badge"><x-ui.status-dot :tone="['busy' => 'warning', 'free' => 'success'][$unit['state']['key']] ?? 'neutral'">{{ $unit['state']['label'] }}</x-ui.status-dot></span>
    </div>
    <div class="flex flex-1 flex-col gap-3 p-4">
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 id="unit-{{ $unit['id'] }}-name" class="line-clamp-2 text-base leading-5.5 font-bold text-bq-ink" title="{{ $unit['name'] }}">{{ $unit['name'] }}</h2>
                <p class="truncate text-bq-small text-bq-text-muted" title="{{ $kind }}">{{ $kind }}</p>
            </div>
            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-bq-surface-2 px-2.5 py-1 text-bq-small font-semibold text-bq-ink" title="Kapasitas {{ $unit['kapasitas'] }} orang"><x-owner.icon name="customers" class="size-4" /><span class="bq-num">{{ $unit['kapasitas'] }}</span><span class="sr-only"> orang</span></span>
        </div>
        <div class="mt-auto">
            @if ($unit['today'])
                <div class="relative h-3.5 rounded-bq-tiny bg-bq-surface-2" role="img" aria-label="Dipakai {{ $hours }} jam hari ini: {{ $busyTimes ?: 'belum ada booking' }}">
                    @foreach ($unit['today']['blocks'] as $block)
                        <span @class(['absolute inset-y-0 rounded-bq-tiny border-x border-bq-surface', $block['state'] === 'now' ? 'bg-bq-accent' : 'bg-bq-data']) style="left: {{ $block['left'] }}%; width: {{ $block['width'] }}%" title="{{ $block['label'] }}"></span>
                    @endforeach
                    @if ($unit['today']['now'] !== null)<span class="absolute -inset-y-0.5 w-0.5 -translate-x-1/2 rounded-full bg-bq-warning ring-1 ring-bq-surface" style="left: {{ $unit['today']['now'] }}%" title="Sekarang"></span>@endif
                </div>
                <p class="mt-1.5 flex justify-between gap-2 text-bq-small text-bq-text-muted tabular-nums" aria-hidden="true"><span>{{ $unit['today']['from'] }}</span><span class="text-bq-ink">{{ $busyTimes ? "Dipakai {$hours} jam hari ini" : "Belum dipakai hari ini" }}</span><span>{{ $unit['today']['to'] }}</span></p>
            @else
                <p class="text-bq-small text-bq-text-muted">{{ $unit['is_active'] ? 'Belum ada slot yang dibuka untuk hari ini.' : 'Tidak menjaga jam layanan mana pun.' }}</p>
            @endif
        </div>
        <div class="flex items-center gap-2.5 border-t border-bq-border pt-3">
            @if ($unit['services'] === [])
                <span class="min-w-0 flex-1 text-bq-small text-bq-warning">Belum dipakai layanan</span>
            @else
                <span class="flex min-w-0 flex-1 items-center gap-2" title="{{ $serviceNames }}">
                    <span class="flex shrink-0 gap-1" aria-hidden="true">@foreach ($unit['services'] as $service)<x-ui.service-image :src="$service['picture']" class="size-7.5 rounded-bq-small" />@endforeach</span>
                    <span class="truncate text-bq-small text-bq-text-muted">{{ count($unit['service_ids']) }} layanan<span class="sr-only">: {{ $serviceNames }}</span></span>
                </span>
            @endif
            <x-ui.button :aria-label="'Ubah '.$unit['name']" x-on:click="$dispatch('open-dialog', { id: 'unit-edit-{{ $unit['id'] }}', trigger: $el })">Ubah</x-ui.button>
        </div>
    </div>
</article>
