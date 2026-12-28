<form method="POST" action="{{ route('owner.settings.booking-policy') }}" data-guard="{{ $errors->any() ? 'edited' : '' }}" class="grid grid-cols-[minmax(0,1fr)] gap-4"
    x-data="ownerPolicy({{ \Illuminate\Support\Js::from(['refunds' => (bool) old('refunds_enabled', $bookingPolicy['refunds_enabled']), 'cancel_before_hours' => (int) old('cancel_before_hours', $bookingPolicy['cancel_before_hours']), 'reschedule_before_hours' => (int) old('reschedule_before_hours', $bookingPolicy['reschedule_before_hours'])]) }})"
    x-on:input="follow($event.target)" x-on:submit="sending = true">
    @csrf
    @method('PATCH')
    <section class="bq-rows overflow-clip" aria-label="Yang dialami pelanggan">
        <x-ui.panel-head title="Yang dialami pelanggan" icon="customers" tone="brand" />
        <div class="p-4 sm:p-5">
        <p class="text-bq-text-muted">Contoh untuk sesi <span x-text="when(0)">Sabtu 13.00</span>. Berubah mengikuti pilihan Anda di bawah.</p>
        <dl class="mt-5 grid gap-6">
            {{-- One line per rule: green while the customer decides alone, dashed when they have to ask. The same limit is drawn once. --}}
            @foreach (['reschedule_before_hours', 'cancel_before_hours'] as $field)
                <div @if ($field === 'cancel_before_hours') x-show="refunds && cancel_before_hours !== reschedule_before_hours" @endif>
                    <dt class="font-semibold text-bq-ink">@if ($field === 'cancel_before_hours')Minta refund @else Pindah jadwal sendiri<span x-show="refunds && cancel_before_hours === reschedule_before_hours"> dan minta refund</span>@endif</dt>
                    <dd class="mt-2 flex text-bq-small leading-tight">
                        <div class="min-w-0 flex-[6]">
                            <div class="flex h-5 items-center"><span class="size-3 shrink-0 rounded-full bg-bq-success" aria-hidden="true"></span><span class="h-1.5 w-full bg-bq-success-border" aria-hidden="true"></span></div>
                            <p class="mt-1 pr-3"><b class="block font-semibold text-bq-success">Bisa sendiri</b><span class="text-bq-text-muted" x-text="{{ $field }} > 0 ? 'sampai ' + when({{ $field }}) : 'sampai sesi mulai'"></span></p>
                        </div>
                        <div class="min-w-0 flex-[4]" x-show="{{ $field }} > 0">
                            <div class="flex h-5 items-center"><span class="size-3 shrink-0 rounded-full border-2 border-bq-disabled bg-bq-surface" aria-hidden="true"></span><span class="w-full border-t-2 border-dashed border-bq-border-strong" aria-hidden="true"></span></div>
                            <p class="mt-1 pr-3"><b class="block font-semibold text-bq-ink">Hubungi Anda</b><span class="text-bq-text-muted">Anda yang memutuskan</span></p>
                        </div>
                        <div class="w-20 shrink-0 sm:w-28">
                            <div class="flex h-5 items-center"><span class="grid size-5 shrink-0 place-items-center rounded-full border-2 border-bq-primary bg-bq-primary-light text-bq-primary" aria-hidden="true"><x-owner.icon name="clock" class="size-3" /></span></div>
                            <p class="mt-1"><b class="block font-semibold text-bq-ink">Sesi</b><span class="text-bq-text-muted" x-text="when(0)">Sabtu 13.00</span></p>
                        </div>
                    </dd>
                </div>
            @endforeach
            <div x-show="! refunds" x-cloak><dt class="font-semibold text-bq-ink">Minta refund</dt><dd class="mt-1 text-bq-text-muted">Tidak ada tombol refund. Pelanggan menghubungi Anda.</dd></div>
        </dl>
        <details class="group mt-4"><summary class="bq-link inline-flex min-h-11 cursor-pointer list-none items-center gap-1.5 font-semibold">Tulisan di halaman booking saat ini<x-owner.icon name="chevron-down" class="size-4.5 transition-transform group-open:rotate-180" /></summary><x-customer.booking-policy :policy="$bookingPolicy" /></details>
        </div>
    </section>

    <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @3xl/page:grid-cols-2">
        <section class="bq-rows overflow-clip" aria-label="Ubah dan batal">
            <x-ui.panel-head title="Ubah dan batal" description="Setelah booking dibuat" icon="shuffle" />
            <div class="divide-y divide-bq-border px-4 py-1.5 sm:px-5">
                <div class="py-2">
                    <input type="hidden" name="refunds_enabled" value="0">
                    <x-ui.switch name="refunds_enabled" value="1" end label="Pelanggan boleh minta refund" description="Permintaan masuk ke Anda. Anda yang memutuskan." :checked="(bool) old('refunds_enabled', $bookingPolicy['refunds_enabled'])" />
                    <x-owner.field-error name="refunds_enabled" />
                </div>
                <x-ui.stepper name="cancel_before_hours" label="Batas minta refund" description="Sebelum sesi dimulai" :value="old('cancel_before_hours', $bookingPolicy['cancel_before_hours'])" max="8760" unit="jam" hours x-show="refunds" />
                <x-ui.stepper name="reschedule_before_hours" label="Batas pindah jadwal" description="Sebelum sesi dimulai" :value="old('reschedule_before_hours', $bookingPolicy['reschedule_before_hours'])" max="8760" unit="jam" hours />
            </div>
        </section>
        <section class="bq-rows overflow-clip" aria-label="Memesan">
            <x-ui.panel-head title="Memesan" description="Kapan pelanggan boleh memesan" icon="calendar" />
            <div class="divide-y divide-bq-border px-4 py-1.5 sm:px-5">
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
