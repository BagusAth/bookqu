{{-- The quietest hour of the map, with the promo that fills it (D-026). Not shown while no slot has passed, or when it is also the busiest. --}}
@if ($occupancy['heatmap']['quietest'] !== null)
    <section class="flex gap-4 rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-labelledby="quiet-title">
        <span class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-primary" aria-hidden="true"><x-owner.icon name="clock" /></span>
        <div class="min-w-0 flex-1">
            <h2 id="quiet-title" class="text-bq-section text-bq-ink">{{ $dayNames[$occupancy['quietestDay']] }} pukul {{ $occupancy['quietestHour'] }} {{ $occupancy['quietestTies'] > 0 ? 'termasuk yang paling sepi' : 'paling sepi' }}</h2>
            <p class="mt-1 text-bq-text">{{ $occupancy['quietestRate'] === 0 ? 'Belum ada kursi yang terisi di jam itu' : 'Baru terisi '.$occupancy['quietestRate'].'%' }}{{ $occupancy['quietestTies'] > 0 ? ', sama dengan '.$occupancy['quietestTies'].' jam lain.' : '.' }} Potongan harga khusus jam itu bisa membantu.</p>
            @if (\Illuminate\Support\Facades\Route::has('owner.promos.create'))<x-ui.button class="mt-4" :href="route('owner.promos.create', ['sepi' => 1])">Buat promo jam sepi</x-ui.button>@endif
        </div>
    </section>
@endif
