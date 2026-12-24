{{--
    Owner sidebar (BQ-128, owner-portal.md §4.1): the single navigation definition filtered by module,
    plan and role on the server (GetOwnerShell). Desktop and tablet only; phones use the bottom bar.
    On a tablet every menu keeps its name under the icon; when the list is longer than the screen it fades at the
    end that hides more, and the active menu scrolls into view.
    A locked menu opens the shared upgrade prompt instead of navigating.
--}}
<aside
    id="owner-sidebar"
    aria-label="Navigasi utama"
    class="fixed inset-y-0 left-0 z-50 hidden w-bq-rail flex-col border-r border-bq-border bg-bq-sidebar text-bq-sidebar-text md:flex owner-wide:w-bq-sidebar"
>
    <div class="flex h-bq-topbar shrink-0 items-center justify-center gap-2.5 px-3 owner-wide:justify-start owner-wide:px-5">
        <img src="{{ asset('images/logo-icon.png') }}" alt="" class="h-9 w-9.5 shrink-0 object-contain" width="38" height="36">
        <div class="hidden min-w-0 owner-wide:block">
            <p class="text-bq-form font-bold leading-5">BookQu</p>
            <p class="truncate text-bq-small text-bq-sidebar-muted" title="{{ $shell['business'] }}">{{ $shell['user']['role'] === 'Pemilik' ? $shell['business'] : $shell['user']['role'].', '.$shell['business'] }}</p>
        </div>
    </div>

    <nav class="sidebar-scroll bq-rail-scroll min-h-0 flex-1 overflow-y-auto px-1.5 pb-4 owner-wide:px-3" aria-label="Menu"
        x-data="{ above: false, below: false, check() { this.above = $el.scrollTop > 4; this.below = $el.scrollTop + $el.clientHeight < $el.scrollHeight - 4 } }"
        x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ block: 'center' }); check(); document.fonts?.ready.then(() => check())"
        x-on:scroll.passive="check()" x-on:resize.window="check()" x-bind:data-above="above" x-bind:data-below="below">
        @foreach ($shell['sections'] as $section)
            <div @class(['mt-2 border-t border-bq-border pt-2 owner-wide:mt-3 owner-wide:border-0 owner-wide:pt-0' => ! $loop->first])>
                @if ($section['title'])
                    <p class="mb-1 hidden px-3 text-bq-small font-medium text-bq-sidebar-muted owner-wide:block">{{ $section['title'] }}</p>
                @endif
                <ul class="space-y-0.5">
                    @foreach ($section['items'] as $item)
                        <li>
                            @if ($item['locked'])
                                <button
                                    type="button"
                                    data-nav-id="{{ $item['id'] }}"
                                    title="{{ $item['label'] }}"
                                    data-locked="true"
                                    x-data
                                    x-on:click="$dispatch('open-upgrade', { feature: @js($item['label']) }); $dispatch('open-dialog', { id: 'owner-upgrade-dialog', trigger: $el })"
                                    class="bq-rail-item w-full cursor-pointer font-medium text-bq-sidebar-muted hover:bg-bq-background"
                                >
                                    <x-owner.icon :name="$item['icon']" class="size-5 shrink-0 opacity-80" />
                                    <span class="owner-wide:flex-1">{{ $item['label'] }}</span>
                                    <x-owner.icon name="lock" class="absolute top-1.5 left-1/2 ml-3.5 size-3.5 owner-wide:static owner-wide:ml-0 owner-wide:size-4" />
                                    <span class="sr-only">(perlu naik paket)</span>
                                </button>
                            @else
                                <a
                                    href="{{ $item['href'] }}"
                                    data-nav-id="{{ $item['id'] }}"
                                    title="{{ $item['label'] }}"
                                    @if ($loop->parent->first) data-shortcut="{{ $loop->iteration }}" @endif
                                    @if ($item['active']) aria-current="page" @endif
                                    @class([
                                        'bq-rail-item',
                                        'bg-bq-sidebar-active font-bold text-bq-sidebar-active-text owner-wide:before:absolute owner-wide:before:inset-y-2 owner-wide:before:left-0 owner-wide:before:w-1 owner-wide:before:rounded-r-full owner-wide:before:bg-bq-primary' => $item['active'],
                                        'font-medium hover:bg-bq-background' => ! $item['active'],
                                    ])
                                >
                                    <x-owner.icon :name="$item['icon']" class="size-5 shrink-0" />
                                    <span class="owner-wide:flex-1">{{ $item['label'] }}</span>
                                    @if ($item['badge'])
                                        <span
                                            title="{{ $item['badge']['label'] }}"
                                            @class([
                                                'bq-num rounded-bq-tiny px-1 text-bq-phone-nav leading-4 font-bold owner-wide:px-1.5 owner-wide:text-bq-small owner-wide:leading-5',
                                                'absolute top-1 left-1/2 ml-3 min-w-4 bg-bq-accent text-center text-bq-ink owner-wide:static owner-wide:ml-0' => $item['badge']['tone'] === 'warning',
                                                'bg-bq-surface-2 text-bq-sidebar-muted' => $item['badge']['tone'] !== 'warning',
                                            ])
                                        >{{ $item['badge']['text'] }}<span class="sr-only">, {{ $item['badge']['label'] }}</span></span>
                                    @endif
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
</aside>
