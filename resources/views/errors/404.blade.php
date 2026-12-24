@extends(request()->is('owner', 'owner/*', 'admin', 'admin/*') ? 'errors.owner' : 'errors.customer', [
    'code' => 404,
    'title' => 'Halaman tidak tersedia.',
    'publicNotFound' => !($private ?? false),
    'description' => ($private ?? false) ? 'Buka kembali tautan dari email konfirmasi reservasi Anda.' : 'Mungkin sudah dihapus atau alamatnya salah ketik.',
])

@section('title', 'Halaman tidak tersedia.')
