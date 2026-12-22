<x-auth.layout title="Verifikasi dua langkah" heading="Verifikasi dua langkah" intro="Buka aplikasi authenticator di HP Anda, lalu masukkan kode 6 digit untuk BookQu." noindex picture="kelas" second-picture="rapat" aside="Akun admin dijaga dengan kode dari HP Anda.">
    <x-auth.messages title="Kode belum cocok" :fields="['code']" />
    <form method="POST" action="{{ route('admin.two-factor.challenge.store') }}" class="grid gap-5" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
        @csrf
        <div class="grid gap-1.5">
            <label for="code" class="bq-label">Kode verifikasi</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="20" placeholder="123456"
                class="bq-input min-h-14 w-full text-center text-2xl font-bold tracking-[.3em] tabular-nums placeholder:font-medium" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')
                    <p id="code-error" role="alert" class="text-bq-small font-semibold text-bq-danger">{{ $message }}</p>
                @enderror
            <p class="bq-hint">HP tidak ada? Masukkan salah satu kode cadangan Anda, misalnya <span class="font-mono">abcde-23456</span>. Setiap kode cadangan hanya bisa dipakai sekali.</p>
        </div>
        <x-auth.submit label="Verifikasi" loading-label="Memeriksa…" />
    </form>
    <x-slot:footer><a href="{{ route('login') }}" class="bq-link inline-flex min-h-11 items-center">Kembali ke halaman masuk</a></x-slot:footer>
</x-auth.layout>
