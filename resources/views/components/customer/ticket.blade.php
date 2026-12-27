{{--
    Reservation ticket on the success page (design A §6, §7.5): date block, service, time, location, a tear line
    and the reservation code with a copy button. All values are prepared by the controller.
--}}
@props(['month', 'day', 'weekday', 'service', 'time', 'location' => null, 'code', 'image' => null, 'struck' => false])

<article aria-label="Tiket reservasi" {{ $attributes->class('sf-card overflow-hidden') }}>
    <x-customer.service-picture :src="$image" :name="$service" class="h-[140px] w-full" />
    <div class="flex items-center gap-4 p-5">
        <x-customer.date-block :month="$month" :day="$day" :weekday="$weekday" :struck="$struck" />
        <div class="min-w-0">
            <p class="text-[17px] font-bold leading-[23px]">{{ $service }}</p>
            <p @class(['sf-num mt-1 text-[15px] font-bold', 'text-sf-primary-text' => ! $struck, 'text-sf-muted line-through' => $struck])>{{ $time }}</p>
            @if ($location)
                <p class="mt-0.5 text-[13px] text-sf-muted">{{ $location }}</p>
            @endif
        </div>
    </div>
    <div class="sf-ticket-tear" aria-hidden="true"></div>
    <div class="flex items-center justify-between gap-3 px-5 pb-[18px] pt-3.5" x-data="{ copied: false }">
        <div class="min-w-0">
            <p class="text-[13px] text-sf-muted">Kode reservasi</p>
            <p class="sf-num break-words text-[15px] font-bold tracking-tight sm:text-base">{{ $code }}</p>
        </div>
        <input x-ref="code" type="text" readonly value="{{ $code }}" tabindex="-1" aria-hidden="true" class="sr-only">
        <button type="button" class="sf-btn-secondary shrink-0 px-3 text-sm"
            x-on:click="
                const done = () => { copied = true; setTimeout(() => copied = false, 2000) };
                const fallback = () => { $refs.code.select(); if (document.execCommand('copy')) done(); };
                navigator.clipboard ? navigator.clipboard.writeText(@js($code)).then(done, fallback) : fallback();
            ">
            <x-customer.icon name="copy" :size="16" :stroke="2" />
            <span x-text="copied ? 'Disalin' : 'Salin'">Salin</span>
        </button>
        <span class="sr-only" aria-live="polite" x-text="copied ? 'Kode reservasi disalin' : ''"></span>
    </div>
    {{ $slot }}
</article>
