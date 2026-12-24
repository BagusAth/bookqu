@extends('admin.layouts.app')

@section('title', 'Keamanan')

@section('content')
    <x-owner.page-header title="Keamanan akun"
        purpose="Verifikasi dua langkah menambah kode dari aplikasi authenticator setelah kata sandi setiap kali Anda masuk." />

    @if ($newRecoveryCodes !== [])
        <x-ui.panel title="Kode cadangan Anda"
            description="Simpan di tempat aman, misalnya pengelola kata sandi. Kode ini hanya ditampilkan sekali dan masing-masing hanya bisa dipakai sekali.">
            <ul class="grid grid-cols-2 gap-2 sm:grid-cols-4" aria-label="Kode cadangan">
                @foreach ($newRecoveryCodes as $recoveryCode)
                    <li class="rounded-bq-control border border-bq-border bg-bq-background px-3 py-2 text-center font-mono text-bq-form font-bold text-bq-ink">{{ $recoveryCode }}</li>
                @endforeach
            </ul>
        </x-ui.panel>
    @endif

    @if ($enabled)
    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-2">
    <x-ui.panel title="Verifikasi dua langkah">
        <x-ui.kv>
            <dt class="text-bq-text-muted">Status</dt>
            <dd><x-ui.status-dot tone="success" class="font-semibold text-bq-ink">Aktif</x-ui.status-dot></dd>
            <dt class="text-bq-text-muted">Aktif sejak</dt>
            <dd>{{ $confirmedAt?->locale('id')->translatedFormat('j F Y, H.i') ?? '-' }}</dd>
            <dt class="text-bq-text-muted">Kode cadangan tersisa</dt>
            <dd>{{ $recoveryCodesLeft }} dari {{ $recoveryCodesTotal }}</dd>
        </x-ui.kv>
    </x-ui.panel>

    <x-ui.panel title="Buat kode cadangan baru"
        description="Kode cadangan lama langsung tidak berlaku. Masukkan kode dari aplikasi authenticator untuk melanjutkan.">
        <form method="POST" action="{{ route('admin.security.recovery-codes') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="code" class="bq-label mb-1.5 block">Kode verifikasi</label>
                <x-ui.input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required placeholder="123456" class="w-40" />
            </div>
            <x-ui.button type="submit" variant="primary">Buat kode baru</x-ui.button>
        </form>
    </x-ui.panel>

    <x-ui.panel title="Nonaktifkan verifikasi dua langkah"
        description="Setelah ini, siapa pun yang tahu kata sandi akun bisa masuk ke halaman admin.">
        <form method="POST" action="{{ route('admin.security.two-factor.destroy') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            @method('DELETE')
            <div>
                <label for="disable-password" class="bq-label mb-1.5 block">Kata sandi</label>
                <x-ui.input id="disable-password" name="current_password" type="password" autocomplete="current-password" required />
            </div>
            <div>
                <label for="disable-code" class="bq-label mb-1.5 block">Kode verifikasi atau kode cadangan</label>
                <x-ui.input id="disable-code" name="code" autocomplete="one-time-code" maxlength="20" required />
            </div>
            <x-ui.button type="submit" variant="danger">Nonaktifkan</x-ui.button>
        </form>
        @if ($errors->disableTwoFactor->any())
            <p role="alert" class="mt-3 text-bq-small font-semibold text-bq-danger">{{ $errors->disableTwoFactor->first() }}</p>
        @endif
    </x-ui.panel>
    </div>
    @elseif ($setup)
    <x-ui.panel title="Hubungkan aplikasi authenticator"
        description="Verifikasi dua langkah baru aktif setelah Anda memasukkan kode yang benar.">
        <ol class="grid gap-6">
            <li>
                <p class="font-bold">1. Pindai kode QR dengan Google Authenticator, Microsoft Authenticator, atau Authy</p>
                <div class="mt-3 w-48 rounded-bq-panel border border-bq-border bg-white p-3 [&>svg]:h-auto [&>svg]:w-full" role="img" aria-label="Kode QR untuk aplikasi authenticator">{!! $setup['qrSvg'] !!}</div>
                <p class="mt-3 text-bq-body text-bq-text-muted">Tidak bisa memindai? Masukkan kunci ini:</p>
                <p class="mt-1 break-all font-mono text-bq-body tracking-wider">{{ $setup['secret'] }}</p>
            </li>
            <li>
                <form method="POST" action="{{ route('admin.security.two-factor.confirm') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label for="code" class="mb-1.5 block font-bold">2. Masukkan kode 6 digit yang muncul</label>
                        <x-ui.input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required placeholder="123456" class="w-40" />
                    </div>
                    <x-ui.button type="submit" variant="primary">Aktifkan</x-ui.button>
                </form>
            </li>
        </ol>
    </x-ui.panel>
    @else
    <x-ui.panel title="Verifikasi dua langkah"
        description="Belum aktif. Akun ini hanya dilindungi kata sandi. Masukkan kata sandi untuk mulai menghubungkan aplikasi authenticator.">
        <form method="POST" action="{{ route('admin.security.two-factor.start') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="current-password" class="bq-label mb-1.5 block">Kata sandi</label>
                <x-ui.input id="current-password" name="current_password" type="password" autocomplete="current-password" required />
            </div>
            <x-ui.button type="submit" variant="primary">Aktifkan</x-ui.button>
        </form>
    </x-ui.panel>
    @endif
@endsection
