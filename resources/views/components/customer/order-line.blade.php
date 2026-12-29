{{-- One small line that says which order this is: picture, service and a few short lines. `muted` for a released session. --}}
@props(['service', 'image' => null, 'lines' => [], 'muted' => false])

<div {{ $attributes->class('flex items-center gap-3.5') }}>
    <x-customer.service-picture :src="$image" :name="$service" @class(['size-16 shrink-0 rounded-sf-card-small', 'opacity-60 grayscale' => $muted]) />
    <div class="min-w-0 grow [overflow-wrap:anywhere]">
        <p class="text-[15px] font-bold leading-5">{{ $service }}</p>
        @foreach (array_filter($lines) as $line)
            <p class="sf-num text-[13px] leading-[19px] text-sf-muted">{{ $line }}</p>
        @endforeach
    </div>
    {{ $slot }}
</div>
