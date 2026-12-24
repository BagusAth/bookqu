<x-auth.layout title="Lupa kata sandi" heading="Lupa kata sandi?" intro="Tulis email akun Anda. Kami kirim tautan untuk membuat kata sandi baru." picture="kunci" aside="Akses baru ke akun Anda dikirim lewat email.">
    <x-auth.messages title="Tautan belum terkirim" :fields="['email']" />
    <form method="POST" action="{{ route('password.email') }}" class="grid gap-5" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
        @csrf
        <x-auth.text-field name="email" label="Email akun" type="email" autocomplete="username" inputmode="email" placeholder="nama@email.com" autofocus />
        <x-auth.submit label="Kirim tautan" loading-label="Mengirim…" />
    </form>
    <x-slot:footer><a href="{{ route('login') }}" class="bq-link inline-flex min-h-11 items-center">Kembali ke halaman masuk</a></x-slot:footer>
</x-auth.layout>
