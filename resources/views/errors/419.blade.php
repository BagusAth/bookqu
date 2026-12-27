@extends(request()->is('owner', 'owner/*', 'admin', 'admin/*') ? 'errors.owner' : 'errors.customer', [
    'code' => 419,
    'title' => 'Halaman ini terlalu lama terbuka',
    'picture' => 'wisuda',
    'description' => 'Untuk keamanan, halaman perlu dimuat ulang. Periksa lagi isian Anda sebelum mengirim.',
])

@section('title', 'Halaman kedaluwarsa')
