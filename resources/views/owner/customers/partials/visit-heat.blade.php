{{-- How many sessions a customer came to in each of the last months. Darker means more often; the number says it too; the letter names the month where the table has no head. --}}
@php $shades = ['bg-bq-surface-2 text-transparent', 'bg-bq-heat-1 text-bq-ink', 'bg-bq-heat-2 text-bq-ink', 'bg-bq-heat-3 text-bq-ink', 'bg-bq-heat-4 text-white']; @endphp

<span role="img" class="flex gap-0.75"
    aria-label="Datang: {{ collect($months)->map(fn (string $month, int $index): string => $month.' '.$visits[$index].' kali')->implode(', ') }}">
    @foreach ($visits as $index => $count)
        <span title="{{ $months[$index] }}: datang {{ $count }} kali" class="grid justify-items-center"><span class="bq-num grid h-6.5 w-6 place-items-center rounded-bq-tiny font-bq-display text-xs font-bold {{ $shades[min(4, $count)] }}">{{ $count }}</span><span class="text-bq-small text-bq-text-muted @4xl/page:hidden">{{ mb_substr($months[$index], 0, 1) }}</span></span>
    @endforeach
</span>
