@extends(request()->is('owner', 'owner/*', 'admin', 'admin/*') ? 'errors.owner' : 'errors.customer', [
    'code' => 429,
    'title' => 'Terlalu cepat, tunggu sebentar',
    'picture' => 'video',
    'description' => 'Terlalu banyak percobaan dalam waktu singkat. Tunggu beberapa saat, lalu coba lagi.',
])

@section('title', 'Terlalu banyak percobaan')
