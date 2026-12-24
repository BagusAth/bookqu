@extends(request()->is('owner', 'owner/*', 'admin', 'admin/*') ? 'errors.owner' : 'errors.customer', [
    'code' => 403,
    'title' => 'Tidak punya akses',
    'owner' => true,
    'picture' => 'podcast',
    'description' => 'Akun Anda tidak bisa membuka halaman ini atau menjalankan tindakan ini. Minta pemilik bisnis bila Anda memerlukannya.',
])

@section('title', 'Tidak punya akses')
