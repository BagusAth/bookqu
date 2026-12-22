{{--
    A form or a set of choices that opens in its place on the page (Variation 4): no overlay, nothing covered.
    Same events as x-owner.dialog: open-dialog and close-dialog with this id; focus moves to the first field and
    returns to the button on close. `reopen-for` keeps it open after a refused form (`_form`); `?buka={id}` in
    the address opens it directly. `title-expr` is an Alpine expression when one form adds and changes. `footer` holds the buttons.
--}}
@props(['id', 'title', 'description' => null, 'reopenFor' => null, 'initiallyOpen' => false, 'as' => 'section', 'titleExpr' => null])

@php $isOpen = $initiallyOpen || (request()->query('buka') === $id && ! session()->has('sukses')) || ($reopenFor !== null && $errors->any() && old('_form') === $reopenFor); @endphp

<{{ $as }}
    id="{{ $id }}"
    x-data="ownerInline(@js($id), @js($isOpen))"
    x-show="open"
    @unless ($isOpen) x-cloak @endunless
    x-ref="panel"
    x-on:open-dialog.window="onOpenEvent($event)"
    x-on:close-dialog.window="onCloseEvent($event)"
    x-on:keydown.escape.stop="hide()"
    aria-labelledby="{{ $id }}-title"
    {{ $attributes->class('bq-inline') }}
>
    <header class="flex items-start justify-between gap-3 px-4 pt-4 sm:px-6 sm:pt-5">
        <div class="min-w-0">
            <h2 id="{{ $id }}-title" class="text-bq-section text-bq-ink" @if ($titleExpr) x-text="{{ $titleExpr }}" @endif>{{ $title }}</h2>
            @if ($description)<p class="text-bq-text-muted">{{ $description }}</p>@endif
        </div>
        <button type="button" x-on:click="hide()" aria-label="Tutup" class="-mt-1.5 -mr-2 grid size-11 shrink-0 cursor-pointer place-items-center rounded-bq-control text-bq-text-muted hover:bg-bq-background hover:text-bq-ink"><x-owner.icon name="x" /></button>
    </header>
    <div class="px-4 pt-3 pb-5 sm:px-6">{{ $slot }}</div>
    @isset($footer)<footer class="bq-inline-footer">{{ $footer }}</footer>@endisset
</{{ $as }}>
