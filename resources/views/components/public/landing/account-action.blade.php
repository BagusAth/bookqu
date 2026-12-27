{{--
    The next step for this visitor: sign up, verify the email, or open the dashboard.
    `guestLabel` is the text for a visitor without an account; the classes style the link.
--}}
@props(['guestLabel' => 'Buat akun gratis'])

@php
    $visitor = auth()->user();
    [$actionUrl, $actionLabel] = match (true) {
        $visitor?->isOwner() && ! $visitor->hasVerifiedEmail() => [route('verification.notice'), 'Verifikasi email Anda'],
        (bool) $visitor?->isOwner() => [route('owner.dashboard'), 'Buka dashboard'],
        (bool) $visitor?->isAdmin() => [route('admin.dashboard'), 'Buka dashboard'],
        default => [route('register'), $guestLabel],
    };
@endphp

<a href="{{ $actionUrl }}" {{ $attributes->class('bq-btn') }}>{{ $actionLabel }}</a>
