{{-- The hours that can still be filled, before the map that shows them, with the promo for them (D-026, D-046). --}}
@php $map = $occupancy['heatmap']; $quietCount = count($map['quietCells']); @endphp
@if ($map['quietest'] !== null)
    <section class="grid grid-cols-[minmax(0,1fr)] items-center gap-4 rounded-bq-panel bg-bq-primary-light p-4 sm:p-5 @3xl/page:grid-cols-[minmax(0,1fr)_auto]" aria-labelledby="quiet-title">
        <div class="min-w-0">
            <h2 id="quiet-title" class="text-bq-body font-normal text-bq-text">Masih bisa diisi<b class="mt-0.5 block font-bq-display text-bq-title text-bq-ink">{{ $quietCount }} jam {{ $occupancy['quietestRate'] === 0 ? 'sepi' : 'paling sepi' }}</b></h2>
            <p class="text-bq-text">{{ $occupancy['quietestRate'] === 0 ? 'Belum ada kursi yang terisi di jam ini pada periode ini.' : 'Baru terisi '.$occupancy['quietestRate'].'% di periode ini.' }}</p>
            <ul class="mt-3 flex flex-wrap gap-1.5">@foreach ($map['quietHours'] as $line)<li class="rounded-bq-small border-[1.5px] border-dashed border-bq-primary px-2.5 py-1 font-semibold text-bq-primary tabular-nums">{{ $line }}</li>@endforeach</ul>
        </div>
        @if (\Illuminate\Support\Facades\Route::has('owner.promos.create'))<x-ui.button variant="primary" :href="route('owner.promos.create', ['sepi' => 1])">Buat promo jam sepi</x-ui.button>@endif
    </section>
@endif
