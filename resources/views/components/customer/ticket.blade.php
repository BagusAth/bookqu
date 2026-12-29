{{--
    Reservation ticket (BQ-216): picture with the status, service, date and time side by side, place, a tear line and the
    code. `ticket` comes from App\Actions\Customer\GetCustomerTicket. Slots: `action` stands in the stub from tablet up
    (`stub="side"` puts the stub at the right on desktop); the default slot adds lines above the tear.
--}}
@props(['ticket', 'tone' => 'success', 'status', 'code' => null, 'codeLabel' => 'Kode reservasi', 'location' => null, 'mapsUrl' => null, 'struck' => false, 'stub' => 'below'])

<article aria-label="Tiket reservasi" data-stub="{{ $stub }}" {{ $attributes->class('sf-card-raised sf-ticket') }}>
    <div class="sf-ticket-picture">
        <x-customer.service-picture :src="$ticket['picture']" :name="$ticket['service']" @class(['opacity-60 grayscale' => $struck]) />
        <span class="sf-pill" data-tone="{{ $tone }}">{{ $status }}</span>
    </div>
    <div class="sf-ticket-body min-w-0 px-5 pb-4 pt-4 md:px-7 md:pt-6">
        <h2 @class(['text-xl font-bold leading-[26px] tracking-[-0.3px] [overflow-wrap:anywhere] md:text-2xl md:leading-[30px]', 'line-through decoration-sf-muted' => $struck])>{{ $ticket['service'] }}</h2>
        <p class="sr-only">{{ $ticket['fullDate'] }}, {{ $ticket['time'] }} WIB</p>
        <div class="sf-ticket-when sf-num mt-3.5" aria-hidden="true">
            <div>
                <p class="text-[13px] leading-[18px] text-sf-muted">Tanggal</p>
                <p @class(['text-xl font-bold leading-7 md:text-[22px]', 'line-through decoration-sf-muted' => $struck])>{{ $ticket['date'] }}</p>
                <p class="text-[13px] leading-[18px] text-sf-muted">{{ $ticket['year'] }}</p>
            </div>
            <div>
                <p class="text-[13px] leading-[18px] text-sf-muted">Jam (WIB)</p>
                <p @class(['text-xl font-bold leading-7 md:text-[22px]', 'line-through decoration-sf-muted' => $struck])>{{ $ticket['start'] }}</p>
                @if ($ticket['end'])<p class="text-[13px] leading-[18px] text-sf-muted">sampai {{ $ticket['end'] }}</p>@endif
            </div>
        </div>
        @if ($ticket['details'] !== [])
            <p class="sf-num mt-2.5 text-[13px] leading-[19px] text-sf-muted">{{ implode(' · ', $ticket['details']) }}</p>
        @endif
        @if (count($ticket['sessions']) > 1)
            <ul class="mt-3 divide-y divide-sf-divider rounded-sf-card-small bg-sf-page px-3.5 text-sm">
                @foreach ($ticket['sessions'] as $session)
                    <li class="flex flex-wrap justify-between gap-x-3 py-2"><span class="min-w-0 font-semibold [overflow-wrap:anywhere]">{{ $session['service'] }}</span><span class="sf-num text-sf-muted">{{ $session['time'] }} WIB</span></li>
                @endforeach
            </ul>
        @endif
        @if ($location)
            <div class="mt-3 flex items-start gap-2.5 text-sm leading-5">
                <x-customer.icon name="map-pin" class="text-sf-primary-text" />
                <span class="min-w-0 grow [overflow-wrap:anywhere]">{{ $location }}</span>
                @if ($mapsUrl)<a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Petunjuk arah" class="-my-3 inline-flex min-h-11 shrink-0 items-center px-1 font-bold text-sf-primary-text">Arah</a>@endif
            </div>
        @endif
        {{ $slot }}
    </div>
    <div class="sf-ticket-stub min-w-0">
        <div class="sf-ticket-tear" aria-hidden="true"></div>
        @if ($code)
            <div class="flex flex-wrap items-center justify-between gap-x-3 px-5 pb-3 pt-3.5 md:px-7">
                <div class="min-w-0">
                    <p class="text-[13px] leading-[18px] text-sf-muted">{{ $codeLabel }}</p>
                    <p class="sf-num sf-ticket-code break-all text-[15px] font-bold leading-[22px] tracking-tight">{{ $code }}</p>
                </div>
                <x-customer.copy :value="$code" :name="mb_strtolower($codeLabel)" />
            </div>
        @endif
        @isset($action)
            <div class="hidden px-7 pb-6 pt-1 md:block">{{ $action }}</div>
        @endisset
    </div>
</article>
