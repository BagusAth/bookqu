{{-- The features of one block. On a phone the first two show, and a button opens the rest. --}}
<div x-data="{ all: false }" x-bind:data-all="all" class="lp-features">
    <ul {{ $attributes }}>{{ $slot }}</ul>
    <button type="button" x-show="! all" x-on:click="all = true" class="inline-flex min-h-11 cursor-pointer items-center text-bq-form font-bold underline underline-offset-4 md:hidden">Lihat semua</button>
</div>
