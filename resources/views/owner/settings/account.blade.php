@php($accountHasPassword = $accountUser?->hasPassword() ?? true)
<form method="POST" action="{{ route('owner.settings.account') }}" x-data="{ password: '', sending: false }" x-on:submit="sending = true" class="grid grid-cols-[minmax(0,1fr)] gap-4">
    @csrf
    <section class="bq-rows p-4 sm:p-5" aria-label="Data diri">
        <div class="mb-4 flex items-center gap-3">
            <x-ui.avatar :name="$accountUser?->namalengkap ?? 'Akun'" class="size-12 text-bq-form" />
            <div class="min-w-0"><p class="truncate text-bq-form font-bold text-bq-ink" title="{{ $accountUser?->namalengkap }}">{{ $accountUser?->namalengkap }}</p><p class="text-bq-text-muted">{{ $accountHasPassword ? ($accountUser?->created_at ? 'Bergabung '.\Carbon\Carbon::parse($accountUser->created_at)->locale('id')->translatedFormat('F Y') : '') : 'Masuk lewat Google' }}</p></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 @4xl/page:grid-cols-3">
            <x-ui.field label="Nama lengkap" for="account-name" name="namalengkap"><x-ui.input id="account-name" name="namalengkap" required :value="old('namalengkap', $accountUser?->namalengkap)" autocomplete="name" /></x-ui.field>
            <x-ui.field label="Email" for="account-email" name="email" :hint="$accountHasPassword ? 'Email baru perlu diverifikasi lagi.' : null"><x-ui.input type="email" id="account-email" name="email" required :value="old('email', $accountUser?->email)" autocomplete="email" :readonly="! $accountHasPassword" /></x-ui.field>
            <x-ui.field label="Nomor telepon" for="account-phone" name="nomorhp"><x-ui.input type="tel" id="account-phone" name="nomorhp" required :value="old('nomorhp', $accountUser?->nomorhp)" autocomplete="tel" /></x-ui.field>
        </div>
    </section>

    @if ($accountHasPassword)
        <section class="bq-rows p-4 sm:p-5" aria-labelledby="password-title">
            <h2 id="password-title" class="text-bq-section text-bq-ink">Ganti kata sandi</h2>
            <p class="text-bq-text-muted">Kosongkan bila tidak diganti.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 @4xl/page:grid-cols-3">
                <x-ui.field label="Kata sandi baru" for="account-new" name="password" hint="Minimal 8 karakter."><x-ui.input type="password" id="account-new" name="password" x-model="password" autocomplete="new-password" minlength="8" /></x-ui.field>
                <x-ui.field label="Ulangi kata sandi baru" for="account-repeat" name="password_confirmation"><x-ui.input type="password" id="account-repeat" name="password_confirmation" autocomplete="new-password" x-bind:required="password !== ''" /></x-ui.field>
            </div>
        </section>
        <section class="bq-rows grid items-center gap-x-6 gap-y-3 p-4 sm:p-5 @3xl/page:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]" aria-labelledby="confirm-title">
            <div><h2 id="confirm-title" class="text-bq-section text-bq-ink">Pastikan ini Anda</h2><p class="text-bq-text-muted">Wajib diisi untuk menyimpan perubahan apa pun di tab ini, termasuk nama dan nomor telepon.</p></div>
            <x-ui.field label="Kata sandi saat ini" for="account-current" name="current_password"><x-ui.input type="password" id="account-current" name="current_password" autocomplete="current-password" required /></x-ui.field>
        </section>
    @else
        {{-- BQ-172 (D-029): an account created through Google sets its first password through the email link. --}}
        <section class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-bq-panel bg-bq-primary-light p-4 sm:p-5" aria-labelledby="password-title">
            <div class="min-w-0 flex-1 basis-72"><h2 id="password-title" class="font-bold text-bq-ink">Akun ini belum punya kata sandi</h2><p class="text-bq-text-muted">Diperlukan untuk mengganti email, mengubah rekening, atau menghapus akun. Link dikirim ke <span class="break-all">{{ $accountUser?->email }}</span>; Anda akan keluar, lalu masuk lagi setelah membuatnya.</p></div>
            <x-ui.button type="submit" variant="primary" form="settings-password-link">Kirim link ke email</x-ui.button>
        </section>
    @endif
    @include('owner.settings.save', ['save' => 'Simpan akun'])
</form>

@unless ($accountHasPassword)
    <form id="settings-password-link" method="POST" action="{{ route('owner.settings.account.password-link') }}" class="hidden">@csrf</form>
@endunless

@if ($canDeleteBusiness && $accountHasPassword)
    <section class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-bq-panel border border-bq-danger/40 bg-bq-surface p-4 sm:px-5" aria-labelledby="delete-title">
        <div class="min-w-0 flex-1 basis-60"><h2 id="delete-title" class="font-bold text-bq-ink">Hapus akun bisnis</h2><p class="text-bq-text-muted">Semua data hilang permanen dan tidak bisa dikembalikan.</p></div>
        <x-ui.button variant="danger" x-data x-on:click="$dispatch('open-dialog', { id: 'settings-delete-business', trigger: $el })">Hapus akun bisnis</x-ui.button>
    </section>

    <x-owner.dialog id="settings-delete-business" reopen-for="settings-delete-business" title="Hapus {{ $tenant->namabisnis }}?" description="Ini tidak bisa dibatalkan.">
        <form method="POST" action="{{ route('owner.settings.account.delete') }}" id="form-delete-business" class="grid gap-4">
            @csrf
            @method('DELETE')
            <input type="hidden" name="_form" value="settings-delete-business">
            <ul class="grid list-disc gap-1.5 rounded-bq-control bg-bq-danger-bg py-3.5 pr-4 pl-9 text-bq-danger">
                <li>Halaman booking langsung tertutup</li>
                <li>{{ number_format($deletion['customers'], 0, ',', '.') }} pelanggan dan {{ number_format($deletion['bookings'], 0, ',', '.') }} booking terhapus</li>
                @if ($deletion['balance'] > 0)<li>Cairkan dulu saldo {{ \App\Support\Rupiah::format($deletion['balance']) }} di <a class="font-semibold underline" href="{{ route('owner.payments') }}">Pembayaran</a></li>@endif
            </ul>
            <x-owner.field-error name="error" form="settings-delete-business" />
            <x-ui.field label="Ketik email akun Anda" for="delete-email" name="confirm_account"><x-ui.input type="email" id="delete-email" name="confirm_account" :value="old('confirm_account')" :placeholder="$accountUser?->email" required autocomplete="off" /></x-ui.field>
            <x-ui.field label="Kata sandi saat ini" for="delete-password" name="delete_password"><x-ui.input type="password" id="delete-password" name="delete_password" required autocomplete="current-password" /></x-ui.field>
        </form>
        <x-slot:footer>
            <x-ui.button x-on:click="$dispatch('close-dialog', { id: 'settings-delete-business' })">Batal</x-ui.button>
            <button type="submit" form="form-delete-business" class="bq-btn bq-btn-danger-solid">Hapus permanen</button>
        </x-slot:footer>
    </x-owner.dialog>
@endif
