{{--
    A form or a set of choices that opens in its place on the page (Variation 4): no overlay, nothing covered.
    Same events as x-owner.dialog: open-dialog and close-dialog with this id; focus moves to the first field and
    returns to the button on close. `reopen-for` keeps it open after a refused form (`_form`); `?buka={id}` in
    the address opens it directly. `icon` says what the form is about; it stands in the coloured head, so an open form is
    recognised at once. `title-expr` is an Alpine expression when one form adds and changes. `footer` holds the buttons.
--}}
@props(['id', 'title', 'description' => null, 'reopenFor' => null, 'initiallyOpen' => false, 'as' => 'section', 'titleExpr' => null, 'icon' => null])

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
    <header class="flex items-center gap-3 bg-bq-primary-light px-4 py-3 sm:px-6 sm:py-3.5">
        @if ($icon)<span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-primary"><x-owner.icon :name="$icon" class="size-5" /></span>@endif
        <div class="min-w-0 flex-1">
            <h2 id="{{ $id }}-title" class="text-bq-section text-bq-ink" @if ($titleExpr) x-text="{{ $titleExpr }}" @endif>{{ $title }}</h2>
            @if ($description)<p class="text-bq-small text-bq-text-muted">{{ $description }}</p>@endif
        </div>
        <button type="button" x-on:click="hide()" aria-label="Tutup" class="-mr-2 grid size-11 shrink-0 cursor-pointer place-items-center rounded-bq-control text-bq-text-muted hover:bg-bq-surface hover:text-bq-ink"><x-owner.icon name="x" /></button>
    </header>
    <div class="px-4 pt-4 pb-5 sm:px-6">{{ $slot }}</div>
    @isset($footer)<footer class="bq-inline-footer">{{ $footer }}</footer>@endisset
</{{ $as }}>
