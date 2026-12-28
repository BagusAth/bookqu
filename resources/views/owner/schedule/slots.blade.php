{{-- Slot: all services side by side over seven days; choosing one opens its board, one column per day. A slot opens the same dock as the calendar. --}}
@if ($daftarlayanan->isEmpty())
    <x-owner.first-time title="Buat layanan dulu" scene="foto" description="Slot adalah jam yang bisa dipesan untuk satu layanan. Setelah layanan pertama dibuat, slotnya dibuka di sini.">
        <x-slot:action><x-ui.button variant="primary" icon="plus" :href="route('owner.services.create')">Tambah layanan</x-ui.button></x-slot:action>
    </x-owner.first-time>
@else
    @include('owner.schedule.bulk-form')

    @if ($overview['open_until'] === null && ($board['total'] ?? $matrix['filled'] + $matrix['partial'] + $matrix['free']) === 0)
        <x-owner.first-time title="Belum ada slot terbuka" scene="foto" description="Isi jam buka dan biarkan slot dibuat otomatis setiap hari, atau buka sendiri untuk tanggal tertentu.">
            <x-slot:action>
                <x-ui.button :href="route('owner.schedule', ['tab' => 'hours'])">Atur jam buka</x-ui.button>
                <x-ui.button x-on:click="$dispatch('open-dialog', { id: 'slot-bulk', trigger: $el })">Buka slot sekaligus</x-ui.button>
            </x-slot:action>
        </x-owner.first-time>
    @endif

    <div x-data="{ picked: [], operation: 'close', choosing: false, day: {{ $board['firstDay'] ?? 0 }} }" x-bind:data-choosing="choosing || null" class="grid grid-cols-[minmax(0,1fr)] gap-4">
        @include($board ? 'owner.schedule.slot-board' : 'owner.schedule.slot-matrix')

        <form id="selected-slots" method="POST" action="{{ route('owner.schedule.slots.bulk') }}" x-show="picked.length" x-cloak
            class="bq-dirtybar max-sm:flex-nowrap max-sm:px-2.5 max-sm:py-2 border border-bq-primary sm:px-5" aria-label="Slot yang dipilih">
            @csrf
            <input type="hidden" name="operation" :value="operation">
            <b class="mr-auto flex min-w-0 items-center gap-2.5 max-sm:gap-1.5 text-bq-ink"><span class="grid h-9 min-w-9 place-items-center rounded-bq-small bg-bq-primary-light px-2 font-bq-display text-bq-section text-bq-primary" x-text="picked.length"></span><span role="status" class="truncate">slot<span class="max-sm:sr-only"> dipilih</span></span></b>
            <x-ui.button x-on:click="operation = 'close'; $dispatch('open-confirm', { title: 'Tutup ' + picked.length + ' slot?', message: 'Pelanggan tidak bisa memilih jam ini. Anda bisa membukanya lagi kapan saja.', formId: 'selected-slots', tone: 'primary', icon: 'lock', confirmText: 'Tutup slot', trigger: $el })"><span>Tutup<span class="max-sm:sr-only"> slot</span></span></x-ui.button>
            <x-ui.button variant="danger" x-on:click="operation = 'delete'; $dispatch('open-confirm', { title: 'Hapus ' + picked.length + ' slot?', message: 'Slot kosong yang dipilih dihapus dan tidak bisa dipesan lagi.', formId: 'selected-slots', tone: 'danger', icon: 'trash', confirmText: 'Hapus slot', trigger: $el })"><span>Hapus<span class="max-sm:sr-only"> slot</span></span></x-ui.button>
            <x-ui.button variant="ghost" class="max-sm:px-2.5" x-on:click="picked = []; choosing = false">Batal</x-ui.button>
        </form>
    </div>

    @push('dock')
        @include('owner.calendar.partials.slot-dock')
    @endpush
@endif
