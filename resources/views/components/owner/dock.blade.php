{{--
    Dock: details beside the page, never on top of it (Variation 4). From 1200 px it is a column next to
    the content; below that it takes the place of the content and offers "Kembali". Rendered in the shell's
    dock column by the owner layout. `behaviour` defaults to ownerDock (resources/js/owner/ui.js); the booking
    and customer details use ownerPanel. Opening one dock closes the other.
--}}
@props([
    'id',
    'title',
    'behaviour' => null,
])

<section
    id="{{ $id }}"
    x-data="{{ $behaviour ?? 'ownerDock('.\Illuminate\Support\Js::from($id).')' }}"
    x-show="open"
    x-cloak
    x-ref="panel"
    x-on:dock-opening.window="yieldTo($event)"
    x-on:open-dialog.window="onOpenEvent($event)"
    x-on:close-dialog.window="onCloseEvent($event)"
    x-on:keydown.escape.stop="hide()"
    aria-labelledby="{{ $id }}-title"
    {{ $attributes->class('bq-dock') }}
>
    <header class="bq-dock-header">
        <button type="button" x-on:click="back()" class="bq-dock-back" aria-label="Kembali"><x-owner.icon name="chevron-left" /></button>
        <div class="min-w-0 flex-1">
            <h2 id="{{ $id }}-title" tabindex="-1" x-ref="heading" class="truncate text-bq-section focus:outline-none">
                @isset($heading){{ $heading }}@else{{ $title }}@endisset
            </h2>
            @isset($subheading)<p class="truncate text-bq-small opacity-80">{{ $subheading }}</p>@endisset
        </div>
        <button type="button" x-on:click="hide()" aria-label="Tutup" class="bq-dock-close"><x-owner.icon name="x" /></button>
    </header>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-3.5 px-4 pb-5 text-bq-body text-bq-text sm:px-5">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="bq-dock-footer">{{ $footer }}</div>
    @endisset
</section>
