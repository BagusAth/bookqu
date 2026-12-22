@extends('customer.layouts.booking-shell')

@section('title', 'Pratinjau halaman depan')

{{--
    Owner preview of the saved halaman depan (BQ-154): the storefront partial with the draft, above a
    notice that customers do not see it until it is published.
--}}

@section('content')
    <div class="mx-auto mb-6 w-full max-w-5xl flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-sf-card-small bg-sf-text px-5 py-3 text-sm text-sf-surface" role="status">
        <span><strong>Pratinjau.</strong> Pelanggan baru melihatnya setelah Anda menerbitkan.</span>
        <a href="{{ route('owner.booking-page', ['section' => 'landing']) }}" class="inline-flex min-h-11 items-center font-semibold underline">Kembali ke pengaturan</a>
    </div>

    @if ($landing)
        @include('customer.booking.partials.landing', ['landing' => $landing])
    @else
        <p class="mx-auto w-full max-w-5xl text-sm text-sf-muted">Simpan halaman depan terlebih dahulu untuk melihat pratinjaunya.</p>
    @endif
@endsection
