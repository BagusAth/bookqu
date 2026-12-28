{{-- On/off of one service. Turning off a service with coming bookings asks first; those bookings stay. --}}
<form method="POST" id="toggle-service-{{ $card['id'] }}" action="{{ route('owner.services.toggle', ['id' => $card['id']]) }}" class="shrink-0">
    @csrf
    @method('PATCH')
    <button class="bq-switch" role="switch" aria-checked="{{ $card['isActive'] ? 'true' : 'false' }}" aria-label="{{ $card['name'] }} bisa dipesan" title="{{ $card['isActive'] ? 'Bisa dipesan' : 'Tidak bisa dipesan' }}"
        data-service-{{ $card['isActive'] ? 'deactivate' : 'activate' }}="{{ $card['id'] }}"
        @if ($card['isActive'] && $card['futureBookingCount'] > 0)
            type="button" x-data x-on:click="$dispatch('open-confirm', { title: @js('Nonaktifkan '.$card['name'].'?'), message: @js($card['futureBookingCount'].' booking mendatang tetap berlaku. Pelanggan tidak dapat membuat booking baru untuk layanan ini.'), formId: $el.form.id, confirmText: 'Nonaktifkan', tone: 'primary', detail: @js($card['priceLabel'].' / '.$card['priceUnit'].', '.$card['duration'].' menit'), picture: @js($card['picture']), trigger: $el })"
        @else
            type="submit"
        @endif></button>
</form>
