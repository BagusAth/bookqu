{{-- Included with from, to, carries (or null) and tone. Two named places joined by a dashed line: what goes from where to where. `from` and `to` are [icon, label]; the icon `logo` is the BookQu mark. `carries` names what travels and adds the arrow. --}}
<div @class(['flex items-start justify-center px-4 py-5 text-bq-ink sm:px-7', 'bg-bq-primary-light' => $tone === 'brand', 'bg-bq-success-bg' => $tone === 'data'])>
    @foreach ([$from, $to] as [$icon, $label])
        <span class="grid w-20 shrink-0 justify-items-center gap-2 text-center text-bq-small font-semibold sm:w-30">
            <span aria-hidden="true" @class(['grid size-15 place-items-center rounded-bq-panel bg-bq-surface shadow-bq-card', $tone === 'data' ? 'text-bq-data' : 'text-bq-primary'])>
                @switch($icon)
                    @case('logo')<img src="{{ asset('images/logo-icon.png') }}" alt="" width="36" height="36">@break
                    @case('meta')<svg class="size-8 text-bq-ink" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M16 16c-3-5-5-7-7.5-7S4 12 4 16s2 7 4.500 7 4.500-2 7.500-7 5-7 7.500-7S28 12 28 16s-2 7-4.500 7-4.500-2-7.500-7Z"/></svg>@break
                    @default<x-owner.icon :name="$icon" class="size-7" />
                @endswitch
            </span>
            {{ $label }}
        </span>
        @if ($loop->first)
            <span class="grid max-w-60 min-w-6 flex-1 justify-items-center gap-1.5 {{ $carries ? 'pt-0.5' : 'pt-7' }}">
                @if ($carries)<span class="rounded-bq-small bg-bq-surface px-2.5 py-0.5 text-bq-small font-semibold">{{ $carries }}</span>@endif
                <span class="flex w-full items-center text-bq-primary" aria-hidden="true"><span class="flex-1 border-t-2 border-dashed border-bq-selected-border"></span>@if ($carries)<x-owner.icon name="chevron-right" class="-ml-1.5 size-4.5" />@endif</span>
            </span>
        @endif
    @endforeach
</div>
