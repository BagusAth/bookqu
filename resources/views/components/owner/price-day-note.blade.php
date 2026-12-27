{{-- What the price simulator says about a day besides its prices: closed, or why these are the prices. Inside `schedulePriceSimulator`. --}}
<div {{ $attributes->class('contents') }}>
    <div x-show="closed" x-cloak class="flex items-center gap-3 rounded-bq-control bg-bq-surface-2 px-3.5 py-3">
        <x-owner.icon name="calendar" class="size-5 shrink-0 text-bq-text-muted" />
        <p class="min-w-0"><b class="block text-bq-ink">Tutup</b><span class="block text-bq-small break-words text-bq-text-muted" x-text="message"></span></p>
    </div>
    <p x-show="!closed && message" x-cloak x-text="message" class="rounded-bq-control bg-bq-surface-2 px-3.5 py-3 text-bq-small text-bq-text-muted"></p>
</div>
