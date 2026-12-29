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
        <div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,2.35fr)_minmax(0,1fr)]">
            <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
                @foreach ($notificationGroups as $group)
                    <section class="bq-rows overflow-clip" aria-labelledby="group-{{ $group['icon'] }}">
                        <div @class(['flex items-center gap-3 px-4 py-3 text-bq-ink sm:px-5', 'bg-bq-primary-light' => $group['tone'] === 'brand', 'bg-bq-success-bg' => $group['tone'] === 'data', 'bg-bq-accent-bg' => $group['tone'] === 'now'])>
                            <x-owner.icon :name="$group['icon']" class="size-5 shrink-0" />
                            <h2 id="group-{{ $group['icon'] }}" class="min-w-0 flex-1 text-bq-section">{{ $group['title'] }}</h2>
                            <span class="w-14 text-center text-bq-small" aria-hidden="true">Lonceng</span><span class="w-14 text-center text-bq-small" aria-hidden="true">Email</span>
                        </div>
                        @foreach ($group['events'] as $event => [$label, $detail])
                            <div class="flex min-h-15 items-center gap-3 border-t border-bq-border px-4 py-2 first-of-type:border-t-0 sm:px-5">
                                <div class="min-w-0 flex-1"><p class="font-semibold text-bq-ink">{{ $label }}</p>@if ($detail)<p class="text-bq-small text-bq-text-muted">{{ $detail }}</p>@endif<x-owner.field-error :name="'preferences.'.$event" /></div>
                                <span class="grid w-14 place-items-center text-bq-text-muted"><x-owner.icon name="check" class="size-5" /><span class="sr-only">Selalu tampil di lonceng</span></span>
                                <span class="grid w-14 place-items-center"><input type="hidden" name="preferences[{{ $event }}]" value="0"><x-ui.switch :name="'preferences['.$event.']'" value="1" label="Email: {{ $label }}" hide-label :checked="(bool) old('preferences.'.$event, $notificationPreferences[$event] ?? true)" /></span>
                            </div>
                        @endforeach
                    </section>
                @endforeach
            </div>

            <aside class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @2xl/page:@max-4xl/page:grid-cols-2">
                @isset($notificationEvents['weekly_summary'])
                    <section class="bq-rows order-last overflow-clip" aria-label="Ringkasan mingguan">
                        <div class="px-4 py-3.5 sm:px-5">
                            <input type="hidden" name="preferences[weekly_summary]" value="0">
                            <x-ui.switch name="preferences[weekly_summary]" value="1" end label="Ringkasan mingguan" description="Email tiap Senin pagi" :checked="(bool) old('preferences.weekly_summary', $notificationPreferences['weekly_summary'] ?? true)" />
                            <x-owner.field-error name="preferences.weekly_summary" />
                        </div>
                        <ul class="grid grid-cols-3 divide-x divide-bq-border border-t border-bq-border text-center" aria-label="Isi ringkasan">
                            @foreach (['wallet' => 'Pendapatan', 'chart' => 'Slot terisi', 'bell' => 'Perlu diurus'] as $icon => $name)<li class="grid justify-items-center gap-1 px-1 py-3.5 text-bq-small font-semibold text-bq-ink"><x-owner.icon :name="$icon" class="size-5 text-bq-primary" />{{ $name }}</li>@endforeach
                        </ul>
                    </section>
                @endisset
                <section class="rounded-bq-panel bg-bq-primary-light p-4 text-bq-ink sm:p-5" aria-labelledby="sample-title">
                    <h2 id="sample-title" class="font-semibold">{{ isset($notificationEvents['new_booking']) ? 'Contoh email yang Anda terima' : 'Dikirim ke email Anda' }}</h2>
                    <div class="mt-3 overflow-clip rounded-bq-control bg-bq-surface shadow-bq">
                        <div class="flex items-center gap-3 px-4 py-3">
                            <img src="{{ asset('images/logo-icon.png') }}" alt="" width="32" height="32" class="size-8 shrink-0">
                            <p class="min-w-0"><b class="block text-bq-small">BookQu</b><span class="block text-bq-small wrap-anywhere text-bq-text-muted">ke {{ \Illuminate\Support\Str::before((string) $accountUser?->email, '@') }}<wbr>{{ '@'.\Illuminate\Support\Str::after((string) $accountUser?->email, '@') }}</span></p>
                        </div>
                        @isset($notificationEvents['new_booking'])
                            <div class="grid gap-3 border-t border-bq-border p-4">
                                <p class="text-bq-section break-words">Booking baru masuk: {{ $tenant->namabisnis }}</p>
                                <dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1.5 text-bq-small">
                                    @foreach (['Pelanggan' => 'Deni (contoh)', 'Layanan' => $sampleService ?? 'Nama layanan', 'Tanggal' => now()->addDay()->locale('id')->translatedFormat('l, j F Y').' pukul 09.00'] as $term => $value)
                                        <dt class="text-bq-text-muted">{{ $term }}</dt><dd class="font-semibold break-words">{{ $value }}</dd>
                                    @endforeach
                                </dl>
                                <span class="justify-self-start rounded-bq-small bg-bq-primary-light px-3 py-1.5 text-bq-small font-semibold text-bq-primary" aria-hidden="true">Buka booking</span>
                            </div>
                        @endisset
                    </div>
                    <p class="mt-3 text-bq-small">Ganti alamat email di <a class="bq-link font-semibold" href="{{ route('owner.settings', ['tab' => 'account']) }}">tab Akun</a>.</p>
                </section>
            </aside>
        </div>
        <x-owner.field-error name="preferences" />
        @include('owner.settings.save', ['save' => 'Simpan pilihan'])
    @endif
</form>
