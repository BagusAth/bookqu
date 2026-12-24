{{--
    Landing page of a Pro business (BQ-154, FR-PUBLIC-007), shown at the top of the storefront home
    and in the owner preview. Data from App\Actions\Tenant\GetLandingPage; every value is escaped.
    Templates: modern (banner behind the headline), creative (banner beside it), clinic (quiet, light).
--}}

@php
    $template = $landing['template'];
    $sections = $landing['sections'];
@endphp

<section data-landing-template="{{ $template }}" aria-labelledby="landing-headline" class="w-full space-y-4 md:space-y-6">
    @if ($template === 'creative')
        <div class="sf-card grid items-center overflow-hidden md:grid-cols-2">
            @if ($landing['bannerUrl'])
                <img src="{{ $landing['bannerUrl'] }}" alt="" class="aspect-[4/3] w-full object-cover md:order-last md:h-full">
            @endif
            <div @class(['p-6 md:p-12', 'md:col-span-2' => ! $landing['bannerUrl']])>
                <p class="text-sm font-semibold text-sf-primary-text">{{ $tenant->namabisnis }}</p>
                <h2 id="landing-headline" class="mt-2 text-[28px] font-bold leading-tight tracking-[-.02em] break-words md:text-[44px]">{{ $landing['headline'] }}</h2>
                <a href="#booking-services-root" class="sf-btn mt-6">Pilih layanan</a>
            </div>
        </div>
    @elseif ($template === 'clinic')
        <div class="sf-card overflow-hidden">
            @if ($landing['bannerUrl'])
                <img src="{{ $landing['bannerUrl'] }}" alt="" class="h-40 w-full object-cover md:h-60">
            @endif
            <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-5 p-6 md:p-9">
                <div class="min-w-0">
                    <h2 id="landing-headline" class="max-w-[24ch] text-2xl font-bold leading-snug break-words md:text-[34px]">{{ $landing['headline'] }}</h2>
                    <p class="mt-1.5 text-sm text-sf-muted">{{ $tenant->namabisnis }}</p>
                </div>
                <a href="#booking-services-root" class="sf-btn">Buat janji</a>
            </div>
        </div>
    @else
        <div class="sf-card relative isolate overflow-hidden">
            @if ($landing['bannerUrl'])
                <img src="{{ $landing['bannerUrl'] }}" alt="" class="absolute inset-0 -z-10 size-full object-cover">
            @endif
            <div @class(['flex', 'min-h-[320px] items-end p-3 md:min-h-[420px] md:p-6' => $landing['bannerUrl']])>
                <div @class(['w-full p-6 md:p-9', 'max-w-[560px] rounded-sf-area bg-sf-surface' => $landing['bannerUrl']])>
                    <p class="text-sm font-semibold text-sf-primary-text">{{ $tenant->namabisnis }}</p>
                    <h2 id="landing-headline" class="mt-1.5 text-[26px] font-bold leading-tight tracking-[-.02em] break-words md:text-[40px]">{{ $landing['headline'] }}</h2>
                    <a href="#booking-services-root" class="sf-btn mt-5">Pilih layanan</a>
                </div>
            </div>
        </div>
    @endif

    @if ($sections !== [])
        <div class="grid grid-cols-[minmax(0,1fr)] gap-4 md:grid-cols-3 md:gap-6">
            @isset($sections['tentang'])
                <div @class(['sf-card p-5 md:p-7', 'md:col-span-2' => isset($sections['kontak']), 'md:col-span-3' => ! isset($sections['kontak'])])>
                    <h3 class="text-lg font-bold">Tentang kami</h3>
                    <p class="mt-2 max-w-[68ch] whitespace-pre-line break-words text-[15px] leading-relaxed text-sf-muted">{{ $sections['tentang'] }}</p>
                </div>
            @endisset
            @isset($sections['kontak'])
                <div @class(['sf-card p-5 md:p-7', 'md:col-span-3' => ! isset($sections['tentang'])])>
                    <h3 class="text-lg font-bold">Lokasi &amp; kontak</h3>
                    @if ($sections['kontak']['address'] !== '')
                        <p class="mt-2 text-sm text-sf-muted">{{ $sections['kontak']['address'] }}</p>
                    @endif
                    @if ($sections['kontak']['whatsappUrl'])
                        <a href="{{ $sections['kontak']['whatsappUrl'] }}" target="_blank" rel="noopener" class="sf-btn-secondary sf-btn-sm mt-4"><x-customer.icon name="whatsapp" :size="18" />WhatsApp {{ $sections['kontak']['phone'] }}</a>
                    @endif
                </div>
            @endisset
            @isset($sections['layanan'])
                <div class="md:col-span-3">
                    <h3 class="text-lg font-bold">Layanan unggulan</h3>
                    <ul class="mt-3 grid grid-cols-[minmax(0,1fr)] gap-3 md:grid-cols-3 md:gap-6">
                        @foreach ($sections['layanan'] as $service)
                            <li class="sf-card flex items-center gap-4 overflow-hidden p-3 md:block md:p-0">
                                <x-customer.service-picture :src="$service['picture']" :name="$service['name']" class="size-20 rounded-sf-card-small md:h-40 md:w-full md:rounded-none" />
                                <div class="min-w-0 md:p-5">
                                    <p class="font-bold break-words">{{ $service['name'] }}</p>
                                    <p class="sf-num mt-0.5 text-sm text-sf-muted">{{ $service['price'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endisset
        </div>
    @endif
</section>
