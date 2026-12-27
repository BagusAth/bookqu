{{-- Name of a service on the landing page. The whole item is the target: it opens the schedule of this service, or the booking page while the business takes no online booking. --}}
@props(['service', 'landing', 'storefrontUrl'])

<h3>
    @if ($landing['canPick'])
        <button class="pick" type="submit" form="pilih-layanan" name="service_id" value="{{ $service['id'] }}"><span class="sr">Lihat jadwal </span>{{ $service['name'] }}</button>
    @else
        <a class="pick" href="{{ $storefrontUrl }}">{{ $service['name'] }}</a>
    @endif
</h3>
