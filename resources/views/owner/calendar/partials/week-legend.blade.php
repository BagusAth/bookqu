{{-- What the marks in the strips mean: only the ones on the page, and the hours a strip spans. --}}
<div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-bq-small text-bq-ink">
    @foreach (['paid' => 'Terisi', 'now' => 'Berlangsung', 'due' => 'Belum ditutup', 'pending' => 'Menunggu bayar', 'done' => 'Selesai', 'off' => 'Tidak datang', 'cancelled' => 'Dibatalkan', 'lapsed' => 'Waktu bayar habis', 'free' => 'Kosong', 'closed' => 'Ditutup'] as $state => $name)
        @continue(! in_array($state, $weekGrid['states'], true))
        <span class="inline-flex items-center gap-2"><span aria-hidden="true" class="bq-week-mark bq-week-{{ $state }} static! size-3.5"></span>{{ $name }}</span>
    @endforeach
    @if ($weekGrid['rows'] !== [])<span class="text-bq-text-muted">Garis: jam {{ $weekGrid['hours'] }}</span>@endif
</div>
