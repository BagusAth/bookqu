{{-- Cara masuk (BQ-205, D-038): the password and the Google account of the signed-in member, one row each. --}}
@php
    $hasGoogle = $accountUser?->google_id !== null;
    $choosingPassword = ! $accountHasPassword && $googleConfirmed;
@endphp
<section id="cara-masuk" class="bq-rows scroll-mt-24 overflow-clip" aria-labelledby="sign-in-title">
    <h2 id="sign-in-title" class="px-4 py-4 text-bq-section text-bq-ink sm:px-5">Cara masuk</h2>

    <div class="border-t border-bq-border">
        <div @class(['flex items-center gap-3 px-4 py-3.5 sm:px-5', 'bg-bq-accent-bg' => ! $accountHasPassword])>
            <span aria-hidden="true" @class(['grid size-11 shrink-0 place-items-center rounded-bq-control', 'bg-bq-success-bg text-bq-success' => $accountHasPassword, 'bg-bq-surface text-bq-warning' => ! $accountHasPassword])><x-owner.icon name="lock" class="size-5" /></span>
            <div class="min-w-0"><h3 class="font-semibold text-bq-ink">Kata sandi</h3><p @class(['text-bq-small', 'text-bq-success' => $accountHasPassword, 'font-semibold text-bq-warning-copy' => ! $accountHasPassword])>{{ $accountHasPassword ? 'Sudah dibuat' : 'Belum dibuat' }}</p></div>
        </div>
        @if ($choosingPassword)
            <p class="px-4 pt-3.5 text-bq-small text-bq-ink sm:px-5">Anda tetap masuk, dan Google tetap terhubung.</p>
            <form method="POST" action="{{ route('owner.settings.account.password') }}" x-data="{ sending: false }" x-on:submit="sending = true" class="grid gap-3 px-4 pt-3 pb-4 sm:px-5">
                @csrf
                <x-ui.field label="Kata sandi baru" for="first-password" name="new_password" hint="Minimal 8 karakter."><x-ui.input type="password" id="first-password" name="new_password" autocomplete="new-password" minlength="8" required /></x-ui.field>
                <x-ui.field label="Ulangi kata sandi baru" for="first-password-repeat" name="new_password_confirmation"><x-ui.input type="password" id="first-password-repeat" name="new_password_confirmation" autocomplete="new-password" minlength="8" required /></x-ui.field>
                <x-ui.button type="submit" variant="primary" x-bind:disabled="sending">Buat kata sandi</x-ui.button>
            </form>
        @elseif (! $accountHasPassword)
            <p class="px-4 pt-3.5 text-bq-small text-bq-ink sm:px-5">Diperlukan untuk mengubah rekening, mengganti email, atau menghapus akun. Pastikan dulu ini Anda.</p>
            <div class="grid gap-2 px-4 pt-3 pb-4 sm:px-5">
                @if ($hasGoogle)<form method="POST" action="{{ route('owner.settings.account.google-confirm') }}" class="grid">@csrf<x-ui.button type="submit" variant="primary">Lanjut dengan Google</x-ui.button></form>@endif
                <form method="POST" action="{{ route('owner.settings.account.password-link') }}" class="grid">@csrf<x-ui.button type="submit" icon="mail">Kirim link ke email</x-ui.button></form>
            </div>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-3 border-t border-bq-border px-4 py-3.5 sm:px-5">
        <span aria-hidden="true" @class(['grid size-11 shrink-0 place-items-center rounded-bq-control text-lg font-bold', 'bg-bq-success-bg text-bq-success' => $hasGoogle, 'bg-bq-surface-2 text-bq-ink' => ! $hasGoogle])>G</span>
        <div class="min-w-0 flex-1 basis-36">
            <h3 class="font-semibold text-bq-ink">Google</h3>
            @if ($hasGoogle)
                <p class="text-bq-small text-bq-success">Terhubung</p>
            @else
                <p class="text-bq-small text-bq-text-muted"><span class="sr-only">Belum terhubung. </span>Terhubung sendiri saat Anda memakai Masuk dengan Google dengan email ini.</p>
            @endif
        </div>
        @if ($hasGoogle && $accountHasPassword)
            <x-ui.button x-data x-on:click="$dispatch('open-dialog', { id: 'settings-google', trigger: $el })" aria-label="Putuskan akun Google">Putuskan</x-ui.button>
        @endif
    </div>

    @if ($accountHasPassword)
        <div class="border-t border-bq-border px-4 py-3.5 sm:px-5">
            <p class="text-bq-small text-bq-text-muted">Lupa kata sandi saat ini?</p>
            <form method="POST" action="{{ route('owner.settings.account.password-link') }}" class="mt-2">@csrf<x-ui.button type="submit" icon="mail" title="Dikirim ke {{ $accountUser?->email }}">Kirim link ke email</x-ui.button></form>
        </div>
    @endif
</section>

@if ($hasGoogle && $accountHasPassword)
    <x-owner.dialog id="settings-google" icon="link" tone="danger" reopen-for="settings-google" title="Putuskan akun Google?" size="sm" description="Setelah ini Anda masuk dengan email dan kata sandi. Perangkat lain akan dikeluarkan.">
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
