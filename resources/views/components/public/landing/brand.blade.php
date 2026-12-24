{{-- BookQu mark on the light bars of the public pages: the logo and the name. --}}
<a href="{{ url('/') }}" {{ $attributes->class('inline-flex min-h-11 items-center gap-2.5 rounded-bq-control text-[19px] font-bold text-bq-ink') }}>
    <img src="{{ asset('images/logo-icon.png') }}" alt="" class="size-9 object-contain">
    BookQu
</a>
