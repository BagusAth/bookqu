{{-- Price, unit and duration of a service on the landing page. --}}
@props(['service'])

<p class="price"><b>@if ($service['priceVaries'])<small>mulai</small> @endif{{ $service['price'] }}</b><span>/{{ $service['unit'] }}</span><em>{{ $service['duration'] }}</em></p>
