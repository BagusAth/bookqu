{{-- Links of the admin header; scrolls sideways where they do not fit. Needs `$adminNavigation`. --}}
<nav aria-label="Navigasi admin" x-data x-init="$el.scrollLeft = ($el.querySelector('[aria-current]')?.offsetLeft ?? 0) - 60" class="-mx-4 flex gap-1 overflow-x-auto px-4 [scrollbar-width:none] md:mx-0 md:px-0">
    @foreach ($adminNavigation as $item)
        <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif
            @class([
                'flex min-h-11 shrink-0 items-center gap-2 rounded-bq-control px-3.5 text-bq-body font-semibold focus-visible:-outline-offset-2 focus-visible:outline-white',
                'bg-white text-bq-primary' => $item['active'],
                'text-white/90 hover:bg-white/10 hover:text-white' => ! $item['active'],
            ])>
            <x-owner.icon :name="$item['icon']" class="size-4.5 shrink-0" />
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
