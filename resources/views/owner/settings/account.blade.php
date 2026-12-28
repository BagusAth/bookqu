@php
    $accountHasPassword = $accountUser?->hasPassword() ?? true;
    $accountFields = ['namalengkap', 'email', 'nomorhp', 'password', 'password_confirmation', 'current_password'];
    // Money still on the balance: the server refuses the deletion, so the dialog says it before asking for anything.
    $deletionWaits = ($deletion['balance'] ?? 0) > 0;
@endphp
<div class="grid grid-cols-[minmax(0,1fr)] items-start gap-4 @4xl/page:grid-cols-[minmax(0,3fr)_minmax(0,7fr)]">
    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 @2xl/page:@max-4xl/page:grid-cols-2 @2xl/page:@max-4xl/page:items-start">
        <section class="bq-rows overflow-clip" aria-labelledby="identity-title">
            <div class="h-20 bg-bq-primary-light" aria-hidden="true"></div>
            <div class="px-4 pb-5 sm:px-5">
                <x-ui.avatar :name="$accountUser?->namalengkap ?? 'Akun'" class="-mt-11 size-22! rounded-bq-overlay! border-4 border-bq-surface bg-bq-primary! text-3xl! text-white!" />
                <h2 id="identity-title" class="mt-2 line-clamp-2 text-xl leading-7 font-bold tracking-tight break-words text-bq-ink" title="{{ $accountUser?->namalengkap }}">{{ $accountUser?->namalengkap }}</h2>
                <p class="break-words text-bq-text">{{ $roleLabel }}{{ $tenant->namabisnis ? ' '.$tenant->namabisnis : '' }}</p>
                <ul class="mt-3.5 grid grid-cols-[minmax(0,1fr)] gap-2 text-bq-text">
                    <li class="flex gap-2.5"><x-owner.icon name="mail" class="mt-0.5 size-4.5 shrink-0 text-bq-text-muted" /><span class="min-w-0 break-all">{{ $accountUser?->email }}</span></li>
                    @if ($accountUser?->nomorhp)<li class="flex gap-2.5"><x-owner.icon name="phone" class="mt-0.5 size-4.5 shrink-0 text-bq-text-muted" /><span class="bq-num">{{ $accountUser->nomorhp }}</span></li>@endif
                    @if ($accountUser?->created_at)<li class="flex gap-2.5"><x-owner.icon name="calendar" class="mt-0.5 size-4.5 shrink-0 text-bq-text-muted" />Bergabung {{ \Carbon\Carbon::parse($accountUser->created_at)->locale('id')->translatedFormat('F Y') }}</li>@endif
                </ul>
            </div>
        </section>
        @include('owner.settings.sign-in')
    </div>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4">
        <form method="POST" action="{{ route('owner.settings.account') }}" data-guard="{{ $errors->hasAny($accountFields) ? 'edited' : '' }}" x-data="{ password: '', sending: false }" x-on:submit="sending = true" class="bq-rows overflow-clip">
            @csrf
            <section aria-labelledby="data-title">
                <h2 id="data-title" class="border-b border-bq-border px-4 py-4 text-bq-section text-bq-ink sm:px-5">Data Anda</h2>
                <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
                    <x-ui.field label="Nama lengkap" for="account-name" name="namalengkap" class="sm:col-span-2"><x-ui.input id="account-name" name="namalengkap" required :value="old('namalengkap', $accountUser?->namalengkap)" autocomplete="name" /></x-ui.field>
                    <x-ui.field label="Email" for="account-email" name="email" :hint="$accountHasPassword ? 'Email lama dipakai sampai yang baru dikonfirmasi.' : 'Buat kata sandi dulu untuk mengganti email.'"><x-ui.input type="email" id="account-email" name="email" required :value="old('email', $accountUser?->email)" autocomplete="email" :readonly="! $accountHasPassword" /></x-ui.field>
                    <x-ui.field label="Nomor HP" for="account-phone" name="nomorhp"><x-ui.input type="tel" id="account-phone" name="nomorhp" required :value="old('nomorhp', $accountUser?->nomorhp)" autocomplete="tel" /></x-ui.field>
                    @if ($accountUser?->pending_email)
                        <x-ui.banner class="sm:col-span-2" :title="'Menunggu konfirmasi '.$accountUser->pending_email" description="Buka link yang kami kirim ke email itu. Belum masuk? Simpan lagi email yang sama untuk mengirim ulang.">
                            <x-slot:action><x-ui.button type="submit" form="settings-pending-email">Batalkan</x-ui.button></x-slot:action>
                        </x-ui.banner>
                    @endif
                </div>
            </section>

            @if ($accountHasPassword)
                <section class="border-t border-bq-border" aria-labelledby="password-title">
                    <div class="border-b border-bq-border px-4 py-3.5 sm:px-5"><h2 id="password-title" class="text-bq-section text-bq-ink">Kata sandi baru</h2><p class="text-bq-small text-bq-text-muted">Kosongkan bila tidak diganti.</p></div>
                    <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
                        <x-ui.field label="Kata sandi baru" for="account-new" name="password" hint="Minimal 8 karakter."><x-ui.input type="password" id="account-new" name="password" x-model="password" autocomplete="new-password" minlength="8" /></x-ui.field>
                        <x-ui.field label="Ulangi kata sandi baru" for="account-repeat" name="password_confirmation"><x-ui.input type="password" id="account-repeat" name="password_confirmation" autocomplete="new-password" x-bind:required="password !== ''" /></x-ui.field>
                    </div>
                </section>
            @endif
            <footer @class(['grid grid-cols-[minmax(0,1fr)] gap-4 p-4 sm:p-5', 'bg-bq-primary-light' => $accountHasPassword, 'border-t border-bq-border' => ! $accountHasPassword])>
                @if ($accountHasPassword)
                    <div class="grid grid-cols-[minmax(0,1fr)] items-center gap-3 @2xl/page:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] @2xl/page:gap-5">
                        <div class="flex items-center gap-3.5">
                            <span aria-hidden="true" class="grid size-11 shrink-0 place-items-center rounded-bq-control bg-bq-surface text-bq-primary"><x-owner.icon name="lock" class="size-5" /></span>
                            <div class="min-w-0"><h2 class="font-semibold text-bq-ink">Pastikan ini Anda</h2><p class="text-bq-small text-bq-ink">Perlu untuk menyimpan perubahan apa pun, termasuk nama dan nomor HP.</p></div>
                        </div>
                        <x-ui.field label="Kata sandi saat ini" for="account-current" name="current_password"><x-ui.input type="password" id="account-current" name="current_password" autocomplete="current-password" required /></x-ui.field>
                    </div>
                @endif
                @include('owner.settings.save', ['save' => 'Simpan akun'])
            </footer>
        </form>

        @if ($canDeleteBusiness && $accountHasPassword)
            <section class="bq-rows flex flex-wrap items-center gap-x-6 gap-y-3 p-4 sm:px-5" aria-labelledby="delete-title">
                <div class="min-w-0 flex-1 basis-60"><h2 id="delete-title" class="font-semibold text-bq-ink">Hapus akun bisnis</h2><p class="text-bq-small text-bq-text-muted">Semua data hilang permanen dan tidak bisa dikembalikan.</p></div>
                <x-ui.button variant="danger" x-data x-on:click="$dispatch('open-dialog', { id: 'settings-delete-business', trigger: $el })">Hapus akun bisnis</x-ui.button>
            </section>
        @endif
    </div>
</div>

@if ($accountUser?->pending_email)
    <form id="settings-pending-email" method="POST" action="{{ route('owner.settings.account.pending-email') }}" class="hidden">@csrf @method('DELETE')</form>
@endif

@if ($canDeleteBusiness && $accountHasPassword)
    <x-owner.dialog id="settings-delete-business" icon="trash" tone="danger" reopen-for="settings-delete-business" :title="'Hapus '.$tenant->namabisnis.'?'" description="Ini tidak bisa dibatalkan.">
        <form method="POST" action="{{ route('owner.settings.account.delete') }}" id="form-delete-business" class="grid gap-4">
            @csrf
            @method('DELETE')
            <input type="hidden" name="_form" value="settings-delete-business">
            <dl class="grid grid-cols-2 gap-2.5 text-bq-ink">
                @foreach (['customers' => 'pelanggan terhapus', 'bookings' => 'booking terhapus'] as $key => $label)
                    <div class="flex flex-col-reverse rounded-bq-control bg-bq-surface-2 px-4 py-3"><dt class="text-bq-small">{{ $label }}</dt><dd class="bq-num font-bq-display text-3xl leading-8 font-bold">{{ number_format($deletion[$key], 0, ',', '.') }}</dd></div>
                @endforeach
            </dl>
            <p class="flex gap-2.5"><x-owner.icon name="globe" class="mt-0.5 size-5 shrink-0 text-bq-danger" />Halaman booking langsung tertutup.</p>
            @if ($deletionWaits)<p id="delete-waits" class="flex gap-2.5 rounded-bq-control bg-bq-accent-bg px-4 py-3 text-bq-ink"><x-owner.icon name="wallet" class="mt-0.5 size-5 shrink-0 text-bq-warning" /><span>Masih ada saldo {{ \App\Support\Rupiah::format($deletion['balance']) }}. <a class="bq-link font-semibold" href="{{ route('owner.payments') }}">Cairkan saldo</a> dulu, baru bisnis bisa dihapus.</span></p>@endif
            <x-owner.field-error name="error" form="settings-delete-business" />
            @unless ($deletionWaits)
            <x-ui.field label="Ketik email akun Anda" for="delete-email" name="confirm_account"><x-ui.input type="email" id="delete-email" name="confirm_account" :value="old('confirm_account')" :placeholder="$accountUser?->email" required autocomplete="off" /></x-ui.field>
            <x-ui.field label="Kata sandi saat ini" for="delete-password" name="delete_password"><x-ui.input type="password" id="delete-password" name="delete_password" required autocomplete="current-password" /></x-ui.field>
            @endunless
        </form>
        <x-slot:footer>
            <x-ui.button x-on:click="$dispatch('close-dialog', { id: 'settings-delete-business' })">Batal</x-ui.button>
            <button type="submit" form="form-delete-business" class="bq-btn bq-btn-danger-solid" @if ($deletionWaits) disabled aria-describedby="delete-waits" @endif>Hapus permanen</button>
        </x-slot:footer>
    </x-owner.dialog>
@endif
