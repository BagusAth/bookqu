{{--
    Side summary on desktop: the service picture (`image` or `imageName`), detail rows, total, the primary action and a
    short rule. Sticky when `sticky`. `rows` are prepared label => value pairs; the default slot adds more
    (Alpine-bound rows, steppers). Slots: `action` (primary button), `note` (rule text).
--}}
@props(['title', 'eyebrow' => 'Pilihan Anda', 'rows' => [], 'total' => null, 'totalLabel' => 'Total', 'sticky' => true, 'image' => null, 'imageName' => null])

<aside aria-label="{{ $eyebrow }}" {{ $attributes->class(['sf-card-raised overflow-hidden', 'lg:sticky lg:top-6' => $sticky]) }}>
    @if ($image || $imageName)
        <x-customer.service-picture :src="$image" :name="$imageName" class="h-32 w-full" />
    @endif
    <div class="px-5 pt-[18px]">
        <p class="text-[13px] text-sf-muted">{{ $eyebrow }}</p>
        <p class="mt-0.5 text-lg leading-6 font-bold [overflow-wrap:anywhere]">{{ $title }}</p>
    </div>
    <div class="px-5 py-[18px]">
        @if ($rows !== [] || $slot->hasActualContent())
            <dl class="flex flex-col gap-2.5 text-sm">
                @foreach ($rows as $label => $value)
                    <div class="flex justify-between gap-4">
                        <dt class="text-sf-muted">{{ $label }}</dt>
                        <dd class="sf-num text-right font-bold">{{ $value }}</dd>
                    </div>
                @endforeach
                {{ $slot }}
            </dl>
        @endif
        @if ($total !== null)
            <div class="mt-4 flex items-baseline justify-between gap-4 border-t border-sf-divider pt-3.5">
                <span class="text-sm text-sf-muted">{{ $totalLabel }}</span>
                <span class="sf-num text-2xl font-bold">{{ $total }}</span>
            </div>
        @endif
        @isset($action)
            <div class="mt-4">{{ $action }}</div>
        @endisset
        @isset($note)
            <div class="mt-3.5 text-[13px] leading-[19px] text-sf-muted">{{ $note }}</div>
        @endisset
    </div>
</aside>
