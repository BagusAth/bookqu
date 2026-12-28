{{-- Menu items of one service. Inside a card the switch and the buttons are already on the card (`withToggle` false). --}}
@if ($withToggle)
    <a role="menuitem" tabindex="-1" href="{{ route('owner.services.edit', $card['id']) }}">Ubah</a>
@endif
@if ($withToggle || ($card['isActive'] && $card['needsSlots']))
    <a role="menuitem" tabindex="-1" href="{{ route('owner.schedule', ['tab' => 'slots', 'layanan' => $card['id']]) }}">Lihat slot</a>
@endif
<a role="menuitem" tabindex="-1" href="{{ route('owner.schedule', ['tab' => 'prices']) }}">Aturan harga semua layanan</a>
@if ($withToggle)
    <form method="POST" id="toggle-service-{{ $card['id'] }}" action="{{ route('owner.services.toggle', ['id' => $card['id']]) }}" class="grid">
        @csrf
        @method('PATCH')
        <button role="menuitem" tabindex="-1" data-service-{{ $card['isActive'] ? 'deactivate' : 'activate' }}="{{ $card['id'] }}"
            @if ($card['isActive'] && $card['futureBookingCount'] > 0)
                type="button" x-on:click="$dispatch('open-confirm', { title: @js('Nonaktifkan '.$card['name'].'?'), detail: @js($card['priceLabel'].' / '.$card['priceUnit'].', '.$card['duration'].' menit'), picture: @js($card['picture']), message: @js($card['futureBookingCount'].' booking mendatang tetap berlaku. Pelanggan tidak dapat membuat booking baru untuk layanan ini.'), formId: $el.form.id, confirmText: 'Nonaktifkan', tone: 'primary' })"
            @else
                type="submit"
            @endif>{{ $card['isActive'] ? 'Nonaktifkan' : 'Aktifkan' }}</button>
    </form>
@endif
@if ($card['canDelete'])
    <button role="menuitem" tabindex="-1" type="button" class="text-bq-danger" data-service-delete="{{ $card['id'] }}"
        x-on:click="$dispatch('open-confirm', {
            title: @js('Hapus '.$card['name'].'?'),
            detail: @js($card['priceLabel'].' / '.$card['priceUnit'].', '.$card['duration'].' menit'),
            picture: @js($card['picture']),
            message: @js('Dihapus permanen. Layanan ini belum pernah dibooking.'),
            actionUrl: @js(route('owner.services.destroy', ['program' => $card['id']])),
            method: 'DELETE',
            trigger: $el,
        })">Hapus</button>
@else
    <p class="max-w-56 border-t border-bq-border px-3 pt-2 pb-1 text-bq-small text-bq-text-muted">Sudah pernah dibooking, jadi hanya bisa dinonaktifkan.</p>
@endif
