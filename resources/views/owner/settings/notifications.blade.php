<form method="POST" action="{{ route('owner.settings.notification-preferences') }}" data-guard="{{ $errors->any() ? 'edited' : '' }}" x-data="{ sending: false }" x-on:submit="sending = true" class="grid grid-cols-[minmax(0,1fr)] gap-4">
    @csrf
    @method('PATCH')
    @if ($notificationEvents === [])
        <section class="bq-rows">
            <x-ui.empty icon="bell" title="Peran Anda belum menerima notifikasi" description="Kabar booking, uang, dan paket dikirim ke pemilik bisnis. Booking dan jadwal terbaru selalu ada di Kalender dan Booking.">
                <x-slot:action><x-ui.button :href="route('owner.calendar')">Buka kalender</x-ui.button></x-slot:action>
            </x-ui.empty>
        </section>
    @else
        <section class="bq-rows" aria-label="Notifikasi per kejadian">
            <div class="grid grid-cols-[minmax(0,1fr)_5.5rem_3.5rem] gap-3 px-4 py-3 text-bq-small text-bq-text-muted sm:grid-cols-[minmax(0,1fr)_8rem_8rem] sm:px-5" aria-hidden="true"><span>Kejadian</span><span class="text-center">Di aplikasi</span><span class="text-center">Email</span></div>
            @foreach ($notificationEvents as $event => [$label, $detail])
                @continue($event === 'weekly_summary')
                <div class="grid min-h-15 grid-cols-[minmax(0,1fr)_5.5rem_3.5rem] items-center gap-3 border-t border-bq-border px-4 py-2 sm:grid-cols-[minmax(0,1fr)_8rem_8rem] sm:px-5">
                    <div class="min-w-0"><p class="font-semibold text-bq-ink">{{ $label }}</p>@if ($detail)<p class="text-bq-small text-bq-text-muted">{{ $detail }}</p>@endif<x-owner.field-error :name="'preferences.'.$event" /></div>
                    <span class="grid place-items-center text-bq-text-muted"><x-owner.icon name="check" /><span class="sr-only">Selalu tampil di aplikasi</span></span>
                    <span class="grid place-items-center"><input type="hidden" name="preferences[{{ $event }}]" value="0"><x-ui.switch :name="'preferences['.$event.']'" value="1" label="Email: {{ $label }}" hide-label :checked="(bool) old('preferences.'.$event, $notificationPreferences[$event] ?? true)" /></span>
                </div>
            @endforeach
        </section>
        @isset($notificationEvents['weekly_summary'])
            <section class="bq-rows px-4 py-2.5 sm:px-5">
                <input type="hidden" name="preferences[weekly_summary]" value="0">
                <x-ui.switch name="preferences[weekly_summary]" value="1" end label="Ringkasan mingguan" description="Tiap Senin pagi: pendapatan, jam sepi, dan yang perlu diurus." :checked="(bool) old('preferences.weekly_summary', $notificationPreferences['weekly_summary'] ?? true)" />
                <x-owner.field-error name="preferences.weekly_summary" />
            </section>
        @endisset
        <x-owner.field-error name="preferences" />
        <p class="px-1 text-bq-text-muted">Email dikirim ke <b class="break-all text-bq-text">{{ $accountUser?->email }}</b>. <a class="bq-link" href="{{ route('owner.settings', ['tab' => 'account']) }}">Ubah di tab Akun</a></p>
        @include('owner.settings.save', ['save' => 'Simpan pilihan'])
    @endif
</form>
