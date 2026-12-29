{{--
    Light header of every page after the storefront (design A §6, §7.2–§7.8): a clear mid tint of the brand
    colour with a hard lower edge; the full brand colour stays in the logo, the step marker and the main button. The
    first cards of the page lie half on it (`sf-lift`).
    Booking steps pass `step` (1–3); payment and manage pages pass `business`. `service` shows the chosen service
    with "Ganti". `done` marks a finished order: on phone a green check with the title and this line stands below. The default slot adds content under the title. All values are prepared by the server.
--}}
@props([
    'title',
    'step' => null,
    'backUrl' => null,
    'backLabel' => 'Kembali',
    'service' => null,
    'serviceMeta' => null,
    'serviceImage' => null,
    'changeUrl' => null,
    'business' => null,
    'homeUrl' => null,
    'logo' => null,
    'initials' => null,
    'waUrl' => null,
    'meta' => null,
    'done' => null,
    'width' => 'max-w-[1240px]',
    'pattern' => 'rings',
])

<header {{ $attributes->class('sf-head no-print') }}>
    <x-customer.hero-ornament :pattern="$pattern" rings="-right-[130px] -top-[150px] size-[340px] md:-right-[270px] md:-top-[160px] md:size-[620px]" />
    <div class="mx-auto {{ $width }} px-4 pb-[60px] pt-3 md:px-8 md:pb-[68px] md:pt-[18px] lg:px-14 lg:pt-6">
        <div class="flex items-center gap-3">
            @if ($backUrl)
                <a href="{{ $backUrl }}" aria-label="{{ $backLabel }}" class="sf-btn-secondary sf-btn-icon">
                    <x-customer.icon name="chevron-left" :stroke="2" />
                </a>
            @endif
            @if ($logo || $initials)
                <a href="{{ $homeUrl ?? '#' }}" class="shrink-0 rounded-sf-card-small" @if ($business) aria-label="Beranda {{ $business }}" @else aria-label="Beranda" @endif>
                    @if ($logo)
                        <img src="{{ $logo }}" alt="" class="size-11 rounded-sf-card-small bg-sf-surface object-cover">
                    @else
                        <span aria-hidden="true" class="grid size-11 place-items-center rounded-sf-card-small bg-sf-primary text-[15px] font-bold text-sf-on-primary">{{ $initials }}</span>
                    @endif
                </a>
            @endif
            <div class="min-w-0 grow">
                @if ($step)
                    <p class="truncate text-[13px] font-semibold leading-4 sf-head-soft">@if ($business)<span class="hidden md:inline">{{ $business }}</span><span class="md:hidden">Langkah {{ $step }} dari 3</span>@else Langkah {{ $step }} dari 3 @endif</p>
                @elseif ($business)
                    <p @class(['truncate text-[13px] font-semibold leading-4 sf-head-soft', 'max-md:text-[15px] max-md:font-bold max-md:leading-5' => $done])>{{ $business }}</p>
                @endif
                <h1 id="page-title" class="{{ $done ? 'hidden md:block ' : '' }}text-[17px] font-bold min-[350px]:text-[19px] leading-6 tracking-[-0.4px] min-[380px]:text-[20px] min-[380px]:leading-7 md:text-[30px] md:leading-9 md:tracking-[-0.6px]">{{ $title }}</h1>
                @if ($meta)
                    <p class="sf-num mt-0.5 text-[13px] sf-head-soft">{{ $meta }}</p>
                @endif
            </div>
            @if ($step)
                <ol class="sf-stepper hidden md:flex" aria-hidden="true">
                    @foreach (['Layanan', 'Jadwal', 'Data & bayar'] as $label)
                        <li @if ($loop->iteration < $step) data-done @elseif ($loop->iteration === (int) $step) data-current @endif>
                            <span>@if ($loop->iteration < $step)<x-customer.icon name="check" :size="14" :stroke="2.8" />@else{{ $loop->iteration }}@endif</span><span @class(['sf-stepper-label', 'hidden lg:inline' => $loop->iteration !== (int) $step])>{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
            {{ $actions ?? '' }}
            @if ($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Tanya bisnis lewat WhatsApp" class="sf-btn-secondary sf-btn-icon md:w-auto md:px-4 md:text-sm">
                    <x-customer.icon name="whatsapp" /><span class="hidden md:inline">Tanya bisnis</span>
                </a>
            @endif
        </div>
        @if ($step)
            <div class="sf-progress mt-3.5 md:hidden" aria-hidden="true">
                @foreach ([1, 2, 3] as $part)
                    <span @if ($part < $step) data-done @elseif ($part === (int) $step) data-current @endif></span>
                @endforeach
            </div>
        @endif
        @if ($service)
            <div class="mt-3.5 flex items-center gap-3 md:mt-4 lg:hidden">
                <x-customer.service-picture :src="$serviceImage" :name="$service" class="size-11 shrink-0 rounded-sf-card-small" />
                <span class="min-w-0 grow">
                    <span class="line-clamp-2 text-[15px] font-bold leading-5" title="{{ $service }}">{{ $service }}</span>
                    @if ($serviceMeta)
                        <span class="sf-num block text-[13px] sf-head-soft">{{ $serviceMeta }}</span>
                    @endif
                </span>
                @if ($changeUrl)
                    <a href="{{ $changeUrl }}" class="grid min-h-11 shrink-0 place-items-center px-2 text-sm font-bold underline underline-offset-4">Ganti</a>
                @endif
            </div>
        @endif
        @if ($done)
            <div class="mt-4 flex items-center gap-3.5 md:hidden">
                <span class="grid size-12 shrink-0 place-items-center rounded-full bg-sf-success text-sf-surface"><x-customer.icon name="check" :size="24" :stroke="2.8" /></span>
                <div class="min-w-0">
                    <p role="heading" aria-level="1" class="text-[22px] font-bold leading-7 tracking-[-0.5px]">{{ $title }}</p>
                    <p class="text-sm leading-5 [overflow-wrap:anywhere] sf-head-soft">{{ $done }}</p>
                </div>
            </div>
        @endif
        {{ $slot }}
    </div>
</header>
