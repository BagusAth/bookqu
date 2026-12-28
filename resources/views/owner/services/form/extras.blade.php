{{-- Step 3: the units it uses as tiles, the extras as rows with their price. Both count what is chosen. --}}
@php
    $chosen = fn (string $key, array $options): int => count(array_intersect($ids($key), array_map(strval(...), array_keys($options))));
    $tick = 'grid size-5.5 shrink-0 place-items-center rounded-bq-tiny border-2 border-bq-border-strong bg-bq-surface text-white group-has-checked:border-bq-primary group-has-checked:bg-bq-primary group-has-focus-visible:outline-2 group-has-focus-visible:outline-offset-2 group-has-focus-visible:outline-bq-primary';
@endphp

<section class="bq-panel overflow-clip">
    <x-ui.panel-head number="3" title="Unit dan tambahan" description="Dua layanan di unit yang sama tidak akan bentrok" />
    <div class="grid grid-cols-[minmax(0,1fr)] gap-6 p-4 sm:p-5">
        @if ($unitOptions !== null)
            <fieldset class="min-w-0" x-data="{ chosen: {{ $chosen('unit_ids', $unitOptions) }} }" x-on:change="chosen = $root.querySelectorAll('input:checked').length">
                <legend class="bq-label mb-2">Memakai unit<span x-show="chosen > 0" x-text="', ' + chosen + ' dipilih'"></span></legend>
                <input type="hidden" name="unit_ids" value="">
                @if ($unitOptions === [])
                    <p class="rounded-bq-panel bg-bq-background px-4 py-3 text-bq-text-muted">Belum ada unit. <a class="bq-link" href="{{ route('owner.units') }}">Tambah unit</a></p>
                @else
                    <div class="-m-1 grid max-h-100 grid-cols-[minmax(0,1fr)] gap-2.5 overflow-y-auto p-1 sm:grid-cols-2">
                        @foreach ($unitOptions as $id => $unit)
                            <label class="group flex min-w-0 cursor-pointer items-center gap-3 rounded-bq-control border border-bq-border px-3 py-2.5 hover:bg-bq-background has-checked:border-transparent has-checked:bq-selected">
                                <input type="checkbox" name="unit_ids[]" value="{{ $id }}" class="sr-only" @checked(in_array((string) $id, $ids('unit_ids'), true))>
                                <span aria-hidden="true" class="{{ $tick }}"><x-owner.icon name="check" class="size-3.5 opacity-0 group-has-checked:opacity-100" /></span>
                                <span class="min-w-0"><b class="block truncate text-bq-ink" title="{{ $unit['name'] }}">{{ $unit['name'] }}</b><span class="block truncate text-bq-small text-bq-text-muted" title="{{ $unit['note'] }}">{{ $unit['note'] }}</span></span>
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-owner.field-error name="unit_ids" :form="$formKey" />
                <x-owner.field-error name="unit_ids.*" :form="$formKey" />
            </fieldset>
        @endif

        @if ($addOnOptions !== null)
            <fieldset class="min-w-0" x-data="{ chosen: {{ $chosen('additional_item_ids', $addOnOptions) }} }" x-on:change="chosen = $root.querySelectorAll('input:checked').length">
                <legend class="bq-label mb-1">Tambahan yang ditawarkan<span x-show="chosen > 0" x-text="', ' + chosen + ' dipilih'"></span></legend>
                <input type="hidden" name="additional_item_ids" value="">
                @if ($addOnOptions === [])
                    <p class="mt-1 rounded-bq-panel bg-bq-background px-4 py-3 text-bq-text-muted">Belum ada tambahan. <a class="bq-link" href="{{ route('owner.services', ['tab' => 'add-ons']) }}">Kelola tambahan</a></p>
                @else
                    <div class="-mx-2 max-h-112 divide-y divide-bq-border overflow-y-auto px-2">
                        @foreach ($addOnOptions as $id => $item)
                            <label class="group -mx-2 flex min-h-11 min-w-0 cursor-pointer items-center gap-3 px-2 py-2 hover:bg-bq-background">
                                <input type="checkbox" name="additional_item_ids[]" value="{{ $id }}" class="sr-only" @checked(in_array((string) $id, $ids('additional_item_ids'), true))>
                                <span aria-hidden="true" class="{{ $tick }}"><x-owner.icon name="check" class="size-3.5 opacity-0 group-has-checked:opacity-100" /></span>
                                <span class="min-w-0 flex-1 truncate font-semibold text-bq-ink" title="{{ $item['name'] }}">{{ $item['name'] }}</span>
                                <b class="bq-num shrink-0 text-bq-ink">{{ $item['price'] }}</b>
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-owner.field-error name="additional_item_ids" :form="$formKey" />
                <x-owner.field-error name="additional_item_ids.*" :form="$formKey" />
            </fieldset>
        @endif
    </div>
</section>
