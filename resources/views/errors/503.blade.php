@extends(request()->is('owner', 'owner/*', 'admin', 'admin/*') ? 'errors.owner' : 'errors.customer', [
    'code' => 503,
    'title' => 'BookQu sedang diperbarui',
    'description' => 'Biasanya selesai dalam beberapa menit. Silakan muat ulang halaman ini nanti.',
])

@section('title', 'Layanan sedang dalam pemeliharaan')
