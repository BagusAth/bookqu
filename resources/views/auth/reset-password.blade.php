<x-auth.layout title="Atur ulang kata sandi" heading="Buat kata sandi baru" intro="Setelah disimpan, masuk lagi dengan kata sandi baru ini." picture="kunci" aside="Satu kata sandi baru, lalu Anda bisa masuk lagi." noindex>
    <x-auth.messages title="Kata sandi belum tersimpan" :fields="['email', 'password', 'password_confirmation']" />
    @error('email')
        <a href="{{ route('password.request') }}" class="bq-btn bq-btn-secondary mb-5 min-h-13 w-full">Minta tautan baru</a>
    @enderror
    <form method="POST" action="{{ route('password.store') }}" class="grid gap-4" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
        @csrf
        <input type="hidden" name="token" value="{{ $token ?? $request->route('token') ?? old('token') }}">
        <x-auth.text-field name="email" label="Email akun" type="email" autocomplete="username" :value="$email ?? ''" />
        <x-auth.password name="password" label="Kata sandi baru" autocomplete="new-password" minlength="8" hint="Minimal 8 karakter." autofocus />
        <x-auth.password name="password_confirmation" label="Ulangi kata sandi baru" autocomplete="new-password" />
        <x-auth.submit label="Simpan kata sandi baru" loading-label="Menyimpan…" class="mt-1" />
    </form>
    <x-slot:footer><a href="{{ route('login') }}" class="bq-link inline-flex min-h-11 items-center">Kembali ke halaman masuk</a></x-slot:footer>
</x-auth.layout>
