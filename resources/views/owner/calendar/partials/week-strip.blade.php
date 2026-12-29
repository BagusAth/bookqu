{{-- The hours of one service on one day: a mark per session, a dashed one per free hour. --}}
<span class="bq-week-strip" aria-hidden="true">@foreach ($cell['bars'] as $bar)<span class="bq-week-mark bq-week-{{ $bar['state'] }}" style="left: {{ $bar['left'] }}%; width: calc({{ $bar['width'] }}% - 2px)"></span>@endforeach</span>
