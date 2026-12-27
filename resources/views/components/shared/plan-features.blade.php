{{-- `short` shows only the first features and folds the rest, for pages that compare plans side by side. --}}
@php($folds = $short !== null && count($features) + count($comingSoon) > $short + 2)

<ul {{ $attributes->class(['space-y-2.5 text-sm']) }} data-plan-features="{{ $key }}">
    @foreach ($folds ? array_slice($features, 0, $short) : $features as $feature)
        <x-shared.plan-feature :class="$folds && $phoneShort !== null && $loop->index >= $phoneShort ? 'max-md:hidden' : ''">{{ $feature }}</x-shared.plan-feature>
    @endforeach
    @if ($folds)
        <li>
            <details class="group">
                <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-1.5 font-bold text-bq-primary [&::-webkit-details-marker]:hidden">
                    <span class="group-open:hidden">Lihat semua isi paket</span>
                    <span class="hidden group-open:inline">Tampilkan lebih sedikit</span>
                    <x-owner.icon name="chevron-down" class="size-4 group-open:rotate-180" />
                </summary>
                <ul class="space-y-2.5 pt-1">
                    @foreach ($phoneShort !== null ? array_slice($features, $phoneShort, $short - $phoneShort) : [] as $feature)
                        <x-shared.plan-feature class="md:hidden">{{ $feature }}</x-shared.plan-feature>
                    @endforeach
                    @foreach (array_slice($features, $short) as $feature)
                        <x-shared.plan-feature>{{ $feature }}</x-shared.plan-feature>
                    @endforeach
                    @foreach ($comingSoon as $feature)
                        <x-shared.plan-feature soon>{{ $feature }}</x-shared.plan-feature>
                    @endforeach
                </ul>
            </details>
        </li>
    @else
        @foreach ($comingSoon as $feature)
            <x-shared.plan-feature soon>{{ $feature }}</x-shared.plan-feature>
        @endforeach
    @endif
</ul>
