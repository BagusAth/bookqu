{{--
    The next step for this visitor: sign up, verify the email, or open the dashboard. While early access is open a visitor
    without an account goes to its form first, so the account starts with Premium (D-039). `guestLabel` replaces the text
    for that visitor; the classes style the link.
--}}
@props(['guestLabel' => null])

@php
    $visitor = auth()->user();
    [$actionUrl, $actionLabel] = match (true) {
        $visitor?->isOwner() && ! $visitor->hasVerifiedEmail() => [route('verification.notice'), 'Verifikasi email Anda'],
        (bool) $visitor?->isOwner() => [route('owner.dashboard'), 'Buka dashboard'],
        (bool) $visitor?->isAdmin() => [route('admin.dashboard'), 'Buka dashboard'],
        $isOpen => [route('early-access').'#daftar', $guestLabel ?? 'Mulai gratis'],
        default => [route('register'), $guestLabel ?? 'Buat akun gratis'],
    };
@endphp

<a href="{{ $actionUrl }}" {{ $attributes->class('bq-btn') }}>{{ $actionLabel }}</a>
