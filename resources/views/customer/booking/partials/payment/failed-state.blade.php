{{-- The id and the exact block/hidden class are read by partials/payment/scripts. --}}
<section id="state-failed-card" class="{{ $currentState === 'failed' ? 'block' : 'hidden' }}">
    @include('customer.booking.partials.payment.ended-state', ['icon' => 'x'])
</section>
