<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi dua langkah - BookQu</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    @vite(['resources/css/auth/app.css', 'resources/js/auth/app.js'])
</head>
<body class="bg-slate-50">
    <div class="min-h-screen flex items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
        <div class="w-full max-w-md">
            <div class="bg-white rounded-lg shadow-md p-8">
                <div class="text-center mb-6">
                    <img src="{{ asset('images/logo.png') }}" alt="BookQu" class="h-10 w-auto mx-auto" />
                    <h1 class="mt-4 text-2xl font-bold text-slate-900">Verifikasi dua langkah</h1>
                    <p class="mt-2 text-sm text-slate-600">Buka aplikasi authenticator di HP Anda, lalu masukkan kode 6 digit untuk BookQu.</p>
                </div>

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.two-factor.challenge.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="code" class="block text-sm font-medium text-slate-700 mb-2">Kode verifikasi</label>
                        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="20"
                            placeholder="123456"
                            class="w-full px-4 py-2 border rounded-lg tracking-widest text-lg focus:ring-2 focus:border-transparent {{ $errors->has('code') ? 'border-rose-400 focus:ring-rose-500' : 'border-slate-300 focus:ring-[#4F46E5]' }}" />
                        <p class="mt-2 text-xs text-slate-500">HP tidak ada? Masukkan salah satu kode cadangan Anda, misalnya <span class="font-mono">abcde-23456</span>. Setiap kode cadangan hanya bisa dipakai sekali.</p>
                    </div>

                    <button type="submit" class="w-full bg-[#4F46E5] text-white py-2 rounded-lg font-semibold hover:bg-[#4338CA] transition">Verifikasi</button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-600">
                    <a href="{{ route('login') }}" class="font-semibold text-[#4F46E5] hover:text-[#4338CA]">Kembali ke halaman masuk</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
