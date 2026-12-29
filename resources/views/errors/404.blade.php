@extends(request()->is('owner', 'owner/*', 'admin', 'admin/*') ? 'errors.owner' : 'errors.customer', [
    'code' => 404,
    'title' => 'Halaman tidak tersedia',
    'publicNotFound' => !($private ?? false),
    'description' => ($private ?? false) ? 'Buka kembali link dari email konfirmasi reservasi Anda.' : 'Mungkin sudah dihapus atau alamatnya salah ketik.',
])

@section('title', 'Halaman tidak tersedia')

@if ($private ?? false)
    {{-- An expired or replaced reservation link: say so, and where the new one is (BQ-216). --}}
    @section('content')
        <section class="sf-card-raised mx-auto mt-8 w-[calc(100%-32px)] max-w-md px-6 pb-6 pt-8 md:mt-16"><x-customer.dead-link /></section>
    @endsection
@endif
