{{-- The id and the exact block/hidden class are read by partials/payment/scripts. --}}
<section id="state-expired-card" class="{{ $currentState === 'expired' ? 'block' : 'hidden' }}">
    @include('customer.booking.partials.payment.ended-state', ['icon' => 'clock'])
</section>
