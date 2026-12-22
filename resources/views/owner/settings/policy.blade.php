<form method="POST" action="{{ route('owner.settings.booking-policy') }}" class="grid grid-cols-[minmax(0,1fr)] gap-4"
    x-data="ownerPolicy({{ \Illuminate\Support\Js::from(['refunds' => (bool) old('refunds_enabled', $bookingPolicy['refunds_enabled']), 'cancel_before_hours' => (int) old('cancel_before_hours', $bookingPolicy['cancel_before_hours']), 'reschedule_before_hours' => (int) old('reschedule_before_hours', $bookingPolicy['reschedule_before_hours'])]) }})"
    x-on:input="follow($event.target)" x-on:submit="sending = true">
    @csrf
    @method('PATCH')
    <section class="bq-ringed rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-labelledby="line-title">
        <h2 id="line-title" class="text-bq-section text-bq-ink">Yang dialami pelanggan</h2>
        <p class="text-bq-text-muted">Contoh untuk sesi <span x-text="when(0)">Sabtu 13.00</span>. Berubah mengikuti pilihan Anda di bawah.</p>
        <dl class="mt-4 grid gap-4">
            @foreach (['reschedule_before_hours' => 'Pindah jadwal sendiri', 'cancel_before_hours' => 'Minta refund'] as $field => $term)
                <div>
                    <dt class="mb-1.5 font-semibold text-bq-ink">{{ $term }}</dt>
                    <dd class="flex min-h-11 gap-1 text-bq-small leading-tight font-bold" @if ($field === 'cancel_before_hours') x-show="refunds" @endif>
                        <span class="flex min-w-0 flex-[6] items-center rounded-bq-control bg-bq-success px-3 text-white"><span class="py-1.5" x-text="'Bisa' + ({{ $field }} > 0 ? ' sampai ' + when({{ $field }}) : ' sampai sesi mulai')"></span></span>
                        <span class="flex min-w-0 flex-[3] items-center rounded-bq-control bg-bq-heat-2 px-3 text-bq-ink" x-show="{{ $field }} > 0"><span class="py-1.5">Hubungi Anda</span></span>
                        <span class="flex min-w-0 flex-[2] items-center justify-center rounded-bq-control bg-bq-accent px-2 text-bq-ink"><span class="truncate">Sesi</span></span>
                    </dd>
                    @if ($field === 'cancel_before_hours')<dd x-show="! refunds" x-cloak class="flex min-h-11 items-center rounded-bq-control bg-bq-surface px-3 py-1.5 text-bq-text-muted">Tidak ada tombol refund. Pelanggan menghubungi Anda.</dd>@endif
                </div>
            @endforeach
        </dl>
        <details class="mt-3"><summary class="bq-link inline-flex min-h-11 cursor-pointer items-center font-semibold">Tulisan di halaman booking saat ini</summary><x-customer.booking-policy :policy="$bookingPolicy" /></details>
    </section>

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @3xl/page:grid-cols-2">
        <section class="bq-rows px-4 py-4 sm:px-5" aria-labelledby="change-title">
            <h2 id="change-title" class="text-bq-section text-bq-ink">Ubah dan batal</h2>
            <div class="divide-y divide-bq-border">
                <div class="py-2">
                    <input type="hidden" name="refunds_enabled" value="0">
                    <x-ui.switch name="refunds_enabled" value="1" end label="Pelanggan boleh minta refund" description="Permintaan masuk ke Anda. Anda yang memutuskan." :checked="(bool) old('refunds_enabled', $bookingPolicy['refunds_enabled'])" />
                    <x-owner.field-error name="refunds_enabled" />
                </div>
                <x-ui.stepper name="cancel_before_hours" label="Batas minta refund" description="Sebelum sesi dimulai" :value="old('cancel_before_hours', $bookingPolicy['cancel_before_hours'])" max="8760" unit="jam" hours x-bind:class="refunds || 'opacity-50'" />
                <x-ui.stepper name="reschedule_before_hours" label="Batas pindah jadwal" description="Sebelum sesi dimulai" :value="old('reschedule_before_hours', $bookingPolicy['reschedule_before_hours'])" max="8760" unit="jam" hours />
            </div>
        </section>
        <section class="bq-rows px-4 py-4 sm:px-5" aria-labelledby="order-title">
            <h2 id="order-title" class="text-bq-section text-bq-ink">Memesan</h2>
            <div class="divide-y divide-bq-border">
                <x-ui.stepper name="booking_min_lead_hours" label="Pesan paling lambat" description="Sebelum sesi dimulai" :value="old('booking_min_lead_hours', $bookingPolicy['booking_min_lead_hours'])" max="8760" unit="jam" hours />
                <x-ui.stepper name="booking_max_days_ahead" label="Pesan paling jauh" description="Dari hari ini" :value="old('booking_max_days_ahead', $bookingPolicy['booking_max_days_ahead'])" min="1" max="365" unit="hari" />
                <x-ui.stepper name="booking_buffer_minutes" label="Jeda antarbooking" description="Untuk beres-beres" :value="old('booking_buffer_minutes', $bookingPolicy['booking_buffer_minutes'])" max="1440" step="5" unit="menit" />
                <div class="py-2">
                    @if ($hasAutomation)
                        <input type="hidden" name="auto_complete_bookings" value="0">
                        <x-ui.switch name="auto_complete_bookings" value="1" end :checked="(bool) old('auto_complete_bookings', $bookingPolicy['auto_complete_bookings'] ?? true)" label="Tandai selesai otomatis" description="6 jam setelah sesi berakhir, kecuali yang ditandai tidak datang atau sedang minta refund atau batal." />
                        <x-owner.field-error name="auto_complete_bookings" />
                    @else
                        <p class="py-1.5 text-bq-text-muted">Selesai otomatis tersedia mulai paket Basic+. Di paket Basic, tandai booking selesai satu per satu. <a href="{{ route('owner.subscription') }}" class="bq-link">Lihat paket</a></p>
                    @endif
                </div>
            </div>
        </section>
    </div>
    @include('owner.settings.save', ['save' => 'Simpan kebijakan'])
</form>
