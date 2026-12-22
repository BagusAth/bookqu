<x-auth.layout title="Aktifkan verifikasi dua langkah" heading="Aktifkan verifikasi dua langkah" intro="Akun admin wajib memakai kode dari aplikasi authenticator, misalnya Google Authenticator, Microsoft Authenticator, atau Authy." noindex picture="kelas" second-picture="rapat" aside="Akun admin dijaga dengan kode dari HP Anda.">
    <x-auth.messages title="Kode belum cocok" :fields="['code']" />
    <ol class="grid gap-6">
        <li>
            <p class="font-bold">1. Pindai kode QR dengan aplikasi authenticator</p>
            <div class="mx-auto mt-3 w-48 rounded-bq-panel border border-bq-border bg-white p-3 [&>svg]:h-auto [&>svg]:w-full" role="img" aria-label="Kode QR untuk aplikasi authenticator">{!! $qrSvg !!}</div>
            <p class="mt-3 text-bq-body text-bq-text-muted">Tidak bisa memindai? Masukkan kunci ini:</p>
            <p class="mt-1 break-all rounded-bq-control bg-bq-background px-3 py-2.5 text-center font-mono text-bq-body tracking-wider">{{ $secret }}</p>
        </li>
        <li>
            <form method="POST" action="{{ route('admin.two-factor.setup.store') }}" class="grid gap-4" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
                @csrf
                <label for="code" class="font-bold">2. Masukkan kode 6 digit yang muncul</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required maxlength="20" placeholder="123456"
                    class="bq-input min-h-14 w-full text-center text-2xl font-bold tracking-[.3em] tabular-nums placeholder:font-medium" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')
                    <p id="code-error" role="alert" class="text-bq-small font-semibold text-bq-danger">{{ $message }}</p>
                @enderror
                <x-auth.submit label="Aktifkan" loading-label="Memeriksa…" />
            </form>
        </li>
    </ol>
    <x-slot:footer><a href="{{ route('login') }}" class="bq-link inline-flex min-h-11 items-center">Kembali ke halaman masuk</a></x-slot:footer>
</x-auth.layout>
