{{-- Starts a new reservation of the same service; without one it opens the list of services. --}}
@props(['tenant', 'serviceId' => null, 'label' => 'Pesan layanan ini lagi'])

@if ($serviceId)
    <form method="POST" action="{{ \App\Support\CustomerBookingRoutes::url('customer.booking.select-program', $tenant->slug) }}">
        @csrf
        <input type="hidden" name="service_id" value="{{ $serviceId }}">
        <button type="submit" {{ $attributes->class('w-full') }}>{{ $label }}</button>
    </form>
@else
    <a href="{{ \App\Support\CustomerBookingRoutes::url('customer.booking.program', $tenant->slug) }}" {{ $attributes->class('w-full') }}>{{ $label }}</a>
@endif
