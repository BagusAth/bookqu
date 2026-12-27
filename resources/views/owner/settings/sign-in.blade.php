{{-- Cara masuk (BQ-205, D-038): the Google account and the password of the signed-in member, one row each. --}}
@php
    $hasGoogle = $accountUser?->google_id !== null;
    $choosingPassword = ! $accountHasPassword && $googleConfirmed;
@endphp
<section id="cara-masuk" class="bq-rows scroll-mt-24" aria-labelledby="sign-in-title">
    <div class="p-4 sm:p-5"><h2 id="sign-in-title" class="text-bq-section text-bq-ink">Cara masuk</h2><p class="text-bq-text-muted">Anda bisa memakai keduanya. Membuat kata sandi tidak memutus Google.</p></div>

    <div class="flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-bq-border p-4 sm:p-5">
        <div class="min-w-0 flex-1 basis-72">
            <h3 class="flex flex-wrap items-center gap-x-3 font-bold text-bq-ink">Google <x-ui.status-dot :tone="$hasGoogle ? 'success' : 'neutral'">{{ $hasGoogle ? 'Terhubung' : 'Belum terhubung' }}</x-ui.status-dot></h3>
            <p class="text-bq-text-muted">
                @if ($hasGoogle) Masuk dengan sekali tekan, tanpa kata sandi.
                @else Terhubung sendiri saat Anda memakai Masuk dengan Google dengan email <span class="break-all">{{ $accountUser?->email }}</span>.
                @endif
            </p>
        </div>
        @if ($hasGoogle && $accountHasPassword)
            <x-ui.button x-data x-on:click="$dispatch('open-dialog', { id: 'settings-google', trigger: $el })">Putuskan</x-ui.button>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-x-6 gap-y-3 border-t border-bq-border p-4 sm:p-5">
        <div class="min-w-0 flex-1 basis-72">
            <h3 class="flex flex-wrap items-center gap-x-3 font-bold text-bq-ink">Kata sandi <x-ui.status-dot :tone="$accountHasPassword ? 'success' : 'warning'">{{ $accountHasPassword ? 'Sudah dibuat' : 'Belum dibuat' }}</x-ui.status-dot></h3>
            <p class="text-bq-text-muted">
                @if ($accountHasPassword) Lupa kata sandi saat ini? Kami kirim link ke <span class="break-all">{{ $accountUser?->email }}</span>.
                @elseif ($choosingPassword) Anda tetap masuk, dan Google tetap terhubung.
                @else Diperlukan untuk mengubah rekening, mengganti email, atau menghapus akun. Pastikan dulu ini Anda.
                @endif
            </p>
        </div>
        @unless ($choosingPassword)
            <div class="flex flex-wrap gap-2">
                @if (! $accountHasPassword && $hasGoogle)
                    <form method="POST" action="{{ route('owner.settings.account.google-confirm') }}">@csrf<x-ui.button type="submit" variant="primary">Lanjut dengan Google</x-ui.button></form>
                @endif
                <form method="POST" action="{{ route('owner.settings.account.password-link') }}">@csrf<x-ui.button type="submit">Kirim link ke email</x-ui.button></form>
            </div>
        @endunless
    </div>

    @if ($choosingPassword)
        <form method="POST" action="{{ route('owner.settings.account.password') }}" x-data="{ sending: false }" x-on:submit="sending = true" class="grid gap-4 px-4 pb-4 sm:grid-cols-2 sm:px-5 sm:pb-5 @4xl/page:grid-cols-3">
            @csrf
            <x-ui.field label="Kata sandi baru" for="first-password" name="new_password" hint="Minimal 8 karakter."><x-ui.input type="password" id="first-password" name="new_password" autocomplete="new-password" minlength="8" required /></x-ui.field>
            <x-ui.field label="Ulangi kata sandi baru" for="first-password-repeat" name="new_password_confirmation"><x-ui.input type="password" id="first-password-repeat" name="new_password_confirmation" autocomplete="new-password" minlength="8" required /></x-ui.field>
            <div class="sm:col-span-full"><x-ui.button type="submit" variant="primary" x-bind:disabled="sending">Buat kata sandi</x-ui.button></div>
        </form>
    @endif
</section>

@if ($hasGoogle && $accountHasPassword)
    <x-owner.dialog id="settings-google" reopen-for="settings-google" title="Putuskan akun Google?" size="sm" description="Setelah ini Anda masuk dengan email dan kata sandi. Perangkat lain akan dikeluarkan.">
        <form id="form-disconnect-google" method="POST" action="{{ route('owner.settings.account.google') }}" class="grid gap-4">
            @csrf
            @method('DELETE')
            <input type="hidden" name="_form" value="settings-google">
            <x-ui.field label="Kata sandi saat ini" for="google-password" name="google_password"><x-ui.input type="password" id="google-password" name="google_password" required autocomplete="current-password" /></x-ui.field>
            <p class="text-bq-text-muted">Kalau nanti Anda memakai Masuk dengan Google dengan email yang sama, akunnya terhubung lagi.</p>
        </form>
        <x-slot:footer>
            <x-ui.button x-on:click="$dispatch('close-dialog', { id: 'settings-google' })">Batal</x-ui.button>
            <button type="submit" form="form-disconnect-google" class="bq-btn bq-btn-danger-solid">Putuskan Google</button>
        </x-slot:footer>
    </x-owner.dialog>
@endif
