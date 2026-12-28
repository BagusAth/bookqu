{{--
    Accessible dialog (BQ-129, owner-portal.md §9). Open with
    $dispatch('open-dialog', { id: '…', trigger: $el }); close with $dispatch('close-dialog', { id: '…' }).
    `icon` and `tone` (brand, danger) colour the head, so a dialog that deletes never looks like one that informs.
    Focus moves in, Tab stays inside, Escape closes, focus returns to the trigger (resources/js/owner/ui.js).
--}}
@props([
    'id',
    'title',
    'description' => null,
    'size' => 'md',
    'reopenFor' => null,
    'sheet' => false,
    'icon' => null,
    'tone' => 'brand',
])

@php
    $width = match ($size) {
        'sm' => 'max-w-105',
        'lg' => 'max-w-2xl',
        default => 'max-w-130',
    };
@endphp

<div
    id="{{ $id }}"
    x-data="ownerDialog(@js($id))"
    x-on:open-dialog.window="onOpenEvent($event)"
    x-on:close-dialog.window="onCloseEvent($event)"
    @if ($reopenFor !== null && $errors->any() && old('_form') === $reopenFor)
        data-reopen-dialog="{{ $id }}"
        x-init="$nextTick(() => $dispatch('open-dialog', { id: $el.dataset.reopenDialog }))"
    @endif
    {{ $attributes->except(['x-data']) }}
>
    <div x-show="open" x-cloak class="fixed inset-0 z-[100] bg-bq-ink/45" x-on:click="hide()" aria-hidden="true"></div>

    <div x-show="open" x-cloak
        x-transition:enter="transition-transform duration-200"
        x-transition:enter-start="{{ $sheet ? 'translate-y-full' : 'max-sm:translate-y-full' }}"
        x-transition:enter-end="translate-y-0"
        @class([
        'fixed inset-0 z-[110] flex items-end justify-center pointer-events-none',
        'bq-dialog-stage sm:items-center sm:p-4' => ! $sheet,
    ])>
        <div
            x-ref="panel"
            role="dialog"
            aria-modal="true"
            aria-labelledby="{{ $id }}-title"
            @if ($description) aria-describedby="{{ $id }}-description" @endif
            tabindex="-1"
            x-on:keydown="trap($event)"
            x-on:keydown.escape.stop="hide()"
            @class([
                'pointer-events-auto w-full max-h-[90dvh] overflow-y-auto rounded-t-bq-overlay bg-bq-surface shadow-bq focus:outline-none',
                $width.' sm:rounded-bq-overlay' => ! $sheet,
            ])
        >
            <div @class(['sticky top-0 z-10 flex items-center gap-3 px-5 py-4 sm:px-6', $tone === 'danger' ? 'bg-bq-danger-bg' : 'bg-bq-primary-light'])>
                @if ($icon)<span aria-hidden="true" @class(['grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-surface', $tone === 'danger' ? 'text-bq-danger' : 'text-bq-primary'])><x-owner.icon :name="$icon" /></span>@endif
                <div class="min-w-0 flex-1">
                    <h2 id="{{ $id }}-title" class="text-xl leading-7 font-bold tracking-tight text-bq-ink">{{ $title }}</h2>
                    @if ($description)
                        <p id="{{ $id }}-description" class="mt-0.5 text-bq-body text-bq-text-muted">{{ $description }}</p>
                    @endif
                </div>
                <button type="button" x-on:click="hide()" aria-label="Tutup" class="-mr-2 grid size-11 shrink-0 cursor-pointer place-items-center self-start rounded-bq-control text-bq-text-muted hover:bg-bq-surface hover:text-bq-text">
                    <x-owner.icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <div class="px-5 pt-5 pb-6 text-bq-body text-bq-text sm:px-6">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="sticky bottom-0 flex flex-col-reverse gap-2 border-t border-bq-border bg-bq-background px-5 py-4 sm:flex-row sm:px-6 sm:justify-end">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
