{{-- The quietest hour, with the promo that fills it (D-026). --}}
@if ($occupancy['quietestDay'])
    @php $quietRate = $occupancy['heatmap']['rates'][$occupancy['heatmap']['quietest'][0]][$occupancy['heatmap']['quietest'][1]] ?? 0; @endphp
    <section class="rounded-bq-panel bg-bq-warning-bg p-4 sm:p-5" aria-labelledby="quiet-title">
        <h2 id="quiet-title" class="text-bq-section text-bq-ink">{{ $dayNames[$occupancy['quietestDay']] }} pukul {{ $occupancy['quietestHour'] }} paling sepi</h2>
        <p class="mt-1 text-bq-warning-copy">{{ $quietRate === 0 ? 'Belum ada kursi yang terisi di jam itu.' : 'Baru terisi '.$quietRate.'%.' }} Potongan harga khusus jam itu bisa membantu.</p>
        @if (\Illuminate\Support\Facades\Route::has('owner.promos.create'))<x-ui.button variant="primary" class="mt-4" :href="route('owner.promos.create', ['sepi' => 1])">Buat promo jam sepi</x-ui.button>@endif
    </section>
@endif
