@extends('layouts.admin-layout')

@section('title', 'Keamanan')

@section('content')
    <x-owner.page-header title="Keamanan akun"
        purpose="Verifikasi dua langkah melindungi akun admin. Kode diminta setiap kali Anda masuk." />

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
            <div>
                <label for="code" class="mb-1 block text-bq-small font-medium text-bq-text">Kode verifikasi</label>
                <x-ui.input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required placeholder="123456" class="w-40" />
            </div>
            <x-ui.button type="submit" variant="primary">Buat kode baru</x-ui.button>
        </form>
    </x-ui.panel>
@endsection
