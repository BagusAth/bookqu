{{-- One add-on as a ticket: what is left on the stub, what it is and where it is offered beside the tear line. --}}
@php
    $payload = ['price' => (float) $item->price] + $item->only(['id', 'name', 'description', 'stock']) + ['is_active' => $item->is_active ? '1' : '0', 'service_ids' => $item->services->modelKeys()];
    $offered = $item->services->pluck('namalayanan')->join(', ');
    $stub = ! $item->is_active ? 'bg-bq-surface-2' : match ($item->stock_level) {
        'habis' => 'bg-bq-danger-bg',
        'hampir' => 'bg-bq-warning-bg',
        'cukup' => 'bg-bq-success-bg',
        default => 'bg-bq-primary-light',
    };
@endphp

<li class="bq-panel grid min-h-32 grid-cols-[6rem_minmax(0,1fr)] sm:grid-cols-[8rem_minmax(0,1fr)]">
    <div class="grid place-content-center justify-items-center gap-0.5 rounded-l-bq-panel border-r-2 border-dashed border-bq-surface px-2 py-3 text-center text-bq-ink {{ $stub }}">
        @if ($item->stock_level === 'tanpa-batas')
            <b class="font-bq-display text-bq-figure-medium leading-6">Tanpa<br>batas</b>
        @elseif ($item->stock_level === 'habis')
            <b class="font-bq-display text-3xl leading-8 text-bq-danger">Habis</b>
            <x-ui.button size="sm" class="mt-1.5 px-3" aria-label="Isi stok {{ $item->name }}" x-on:click="refill({{ \Illuminate\Support\Js::from($payload) }}, $el)">Isi stok</x-ui.button>
        @else
            <b @class(['bq-num font-bq-display leading-none', 'text-5xl' => $item->stock < 1000, 'text-3xl' => $item->stock >= 1000])>{{ number_format($item->stock, 0, ',', '.') }}</b>
            <span class="text-bq-small">tersisa</span>
        @endif
    </div>
    <div class="grid min-w-0 grid-cols-[minmax(0,1fr)] gap-2.5 p-4">
        <div class="flex items-start gap-2">
            <div class="min-w-0 flex-1">
                <h2 class="line-clamp-2 text-base leading-5.5 font-bold text-bq-ink" title="{{ $item->name }}">{{ $item->name }}</h2>
                @if (! $item->is_active)
                    <p class="text-bq-small font-semibold text-bq-text-muted">Nonaktif, tidak bisa dipilih pelanggan</p>
                @elseif ($item->description)
                    <p class="line-clamp-2 text-bq-small text-bq-text-muted" title="{{ $item->description }}">{{ $item->description }}</p>
                @endif
            </div>
            <x-ui.menu :id="'addon-actions-'.$item->id" :label="'Tindakan '.$item->name" class="-mt-3 -mr-3 [&>.bq-btn]:text-bq-text-muted">
                <button role="menuitem" tabindex="-1" type="button" x-on:click="edit({{ \Illuminate\Support\Js::from($payload) }}, $el)">Ubah</button>
                <form method="POST" action="{{ route($itemRoute.'.toggle', $item->id) }}" class="grid">
                    @csrf
                    @method('PATCH')
                    <button role="menuitem" tabindex="-1" type="submit">{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
                <form id="delete-addon-{{ $item->id }}" method="POST" action="{{ route($itemRoute.'.destroy', $item->id) }}" class="grid">
                    @csrf
                    @method('DELETE')
                    <button role="menuitem" tabindex="-1" type="button" class="text-bq-danger"
                        x-on:click="$dispatch('open-confirm', { title: @js('Hapus '.$item->name.'?'), detail: @js(\App\Support\Rupiah::format($item->price).($offered === '' ? '' : ', ditawarkan di '.$item->services->count().' layanan')), message: 'Pelanggan tidak bisa memilihnya lagi saat memesan.', icon: 'trash', formId: $el.form.id, tone: 'danger' })">Hapus</button>
                </form>
            </x-ui.menu>
        </div>
        <div class="mt-auto flex items-center gap-x-2 gap-y-1">
            <span class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2.5 gap-y-1">
                @if ($offered !== '')
                    <span class="flex -space-x-2" role="img" aria-label="Ditawarkan di {{ $offered }}" title="{{ $offered }}">
                        @foreach ($item->services->take(3) as $service)<x-ui.service-image :src="$service->picture_url" class="size-7.5 rounded-bq-small ring-2 ring-bq-surface" />@endforeach
                        @if ($item->services->count() > 3)<span class="grid h-7.5 min-w-7.5 place-items-center rounded-bq-small bg-bq-primary-light px-1 text-xs font-bold text-bq-primary ring-2 ring-bq-surface">+{{ $item->services->count() - 3 }}</span>@endif
                    </span>
                @else
                    <span class="text-bq-small text-bq-warning">Belum ditawarkan</span>
                @endif
                <span class="bq-num text-bq-small text-bq-text-muted">{{ number_format($sales[$item->id] ?? 0, 0, ',', '.') }} terjual</span>
            </span>
            <b class="bq-num shrink-0 font-bq-display text-xl text-bq-ink">{{ \App\Support\Rupiah::format($item->price) }}</b>
        </div>
    </div>
</li>
