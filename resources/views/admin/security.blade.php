@extends('layouts.admin-layout')

@section('title', 'Keamanan')

@section('content')
    <x-owner.page-header title="Keamanan akun"
        purpose="Verifikasi dua langkah menambah kode dari aplikasi authenticator setelah password setiap kali Anda masuk." />

    @if ($newRecoveryCodes !== [])
        <x-ui.panel title="Kode cadangan Anda"
            description="Simpan di tempat aman, misalnya pengelola password. Kode ini hanya ditampilkan sekali dan masing-masing hanya bisa dipakai sekali.">
            <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4" aria-label="Kode cadangan">
                @foreach ($newRecoveryCodes as $recoveryCode)
                    <li class="rounded-bq-control border border-bq-border bg-bq-background px-3 py-2 text-center font-mono text-bq-body text-bq-ink">{{ $recoveryCode }}</li>
                @endforeach
            </ul>
        </x-ui.panel>
    @endif

    @if ($enabled)
        <x-ui.panel title="Verifikasi dua langkah">
            <x-ui.kv :items="[
                'Status' => 'Aktif',
                'Aktif sejak' => $confirmedAt?->translatedFormat('j F Y, H:i') ?? '-',
                'Kode cadangan tersisa' => $recoveryCodesLeft.' dari '.$recoveryCodesTotal,
            ]" />
        </x-ui.panel>

        <x-ui.panel title="Buat kode cadangan baru"
            description="Kode cadangan lama langsung tidak berlaku. Masukkan kode dari aplikasi authenticator untuk melanjutkan.">
            <form method="POST" action="{{ route('admin.security.recovery-codes') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <x-ui.field label="Kode verifikasi" for="code">
                    <x-ui.input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required placeholder="123456" class="w-40" />
                </x-ui.field>
                <x-ui.button type="submit" variant="primary">Buat kode baru</x-ui.button>
            </form>
        </x-ui.panel>

        <x-ui.panel title="Nonaktifkan verifikasi dua langkah"
            description="Setelah ini, siapa pun yang tahu password akun bisa masuk ke halaman admin.">
            <form method="POST" action="{{ route('admin.security.two-factor.destroy') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                @method('DELETE')
                <x-ui.field label="Password" for="disable-password">
                    <x-ui.input id="disable-password" name="current_password" type="password" autocomplete="current-password" required />
                </x-ui.field>
                <x-ui.field label="Kode verifikasi atau kode cadangan" for="disable-code">
                    <x-ui.input id="disable-code" name="code" autocomplete="one-time-code" maxlength="20" required />
                </x-ui.field>
                <x-ui.button type="submit" variant="danger">Nonaktifkan</x-ui.button>
            </form>
            @if ($errors->disableTwoFactor->any())
                <p role="alert" class="mt-3 text-bq-small text-bq-danger">{{ $errors->disableTwoFactor->first() }}</p>
            @endif
        </x-ui.panel>
    @elseif ($setup)
        <x-ui.panel title="Hubungkan aplikasi authenticator"
            description="Verifikasi dua langkah baru aktif setelah Anda memasukkan kode yang benar.">
            <ol class="space-y-5 text-bq-body text-bq-text">
                <li>
                    <p class="font-medium text-bq-ink">1. Pindai kode QR ini dengan Google Authenticator, Microsoft Authenticator, atau Authy</p>
                    <div class="mt-3 w-48 [&>svg]:h-auto [&>svg]:w-full" role="img" aria-label="Kode QR untuk aplikasi authenticator">{!! $setup['qrSvg'] !!}</div>
                    <p class="mt-3 text-bq-small text-bq-text-muted">Tidak bisa memindai? Masukkan kunci ini secara manual:</p>
                    <p class="mt-1 break-all font-mono text-bq-body text-bq-ink">{{ $setup['secret'] }}</p>
                </li>
                <li>
                    <p class="font-medium text-bq-ink">2. Masukkan kode 6 digit yang muncul di aplikasi</p>
                    <form method="POST" action="{{ route('admin.security.two-factor.confirm') }}" class="mt-3 flex flex-wrap items-end gap-3">
                        @csrf
                        <x-ui.field label="Kode verifikasi" for="code">
                            <x-ui.input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required placeholder="123456" class="w-40" />
                        </x-ui.field>
                        <x-ui.button type="submit" variant="primary">Aktifkan</x-ui.button>
                    </form>
                </li>
            </ol>
        </x-ui.panel>
    @else
        <x-ui.panel title="Verifikasi dua langkah"
            description="Belum aktif. Akun ini hanya dilindungi password. Masukkan password untuk mulai menghubungkan aplikasi authenticator.">
            <form method="POST" action="{{ route('admin.security.two-factor.start') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <x-ui.field label="Password" for="current-password">
                    <x-ui.input id="current-password" name="current_password" type="password" autocomplete="current-password" required />
                </x-ui.field>
                <x-ui.button type="submit" variant="primary">Aktifkan</x-ui.button>
            </form>
        </x-ui.panel>
    @endif
@endsection
