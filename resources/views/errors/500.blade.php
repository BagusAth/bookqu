@extends(request()->is('owner', 'owner/*', 'admin', 'admin/*') ? 'errors.owner' : 'errors.customer', [
    'code' => 500,
    'title' => 'Ada gangguan di pihak kami',
    'picture' => 'video',
    'description' => 'Bukan salah Anda. Jika baru saja menyimpan atau membayar, periksa dulu hasilnya sebelum mengulang.',
])

@section('title', 'Terjadi gangguan')
