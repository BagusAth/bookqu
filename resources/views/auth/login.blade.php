<x-auth.layout title="Masuk" heading="Masuk ke akun Anda" intro="Lihat booking hari ini dan urus yang perlu Anda.">
    <x-auth.messages title="Belum bisa masuk" :fields="['email', 'password']" />
    @include('auth.partials.google-button', ['label' => 'Masuk dengan Google'])

    <form method="POST" action="{{ route('login.store') }}" class="grid gap-4" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
        @csrf
        <x-auth.text-field name="email" label="Email" type="email" autocomplete="username" inputmode="email" placeholder="nama@email.com" />
        <x-auth.password name="password" label="Kata sandi" autocomplete="current-password" />
        <div class="flex flex-wrap items-center justify-between gap-x-4">
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 text-bq-form">
                <input type="checkbox" name="remember" class="size-5 rounded" @checked(old('remember'))> Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="bq-link inline-flex min-h-11 items-center text-bq-form">Lupa kata sandi?</a>
        </div>
        <x-auth.submit label="Masuk" loading-label="Memeriksa…" />
    </form>

    <x-slot:footer>Belum punya akun? <a href="{{ route('register') }}" class="bq-link inline-flex min-h-11 items-center">Daftar gratis</a></x-slot:footer>
</x-auth.layout>
