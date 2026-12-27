<?php

declare(strict_types=1);

/*
| BookQu support contacts shown on the owner Bantuan page (owner-portal.md §8.17, FR-HELP-001).
| They come from the environment so no contact is hardcoded in views (AC-BNT-01).
*/

return [
    'whatsapp' => env('SUPPORT_WHATSAPP'),
    // Shown to visitors without an account; the number is already public in the footer.
    'public_whatsapp' => env('SUPPORT_WHATSAPP', '62895416023108'),
    'email' => env('SUPPORT_EMAIL'),
    'hours' => env('SUPPORT_HOURS', 'Senin–Jumat, 09.00–17.00 WIB'),

    // How long a payout takes, for example "2 hari kerja". The public pages leave it out while it is empty.
    'payout_time' => env('SUPPORT_PAYOUT_TIME'),

    // People shown on the public home: ['name' => '…', 'role' => '…', 'photo' => 'images/tim/….jpg'].
    'team' => [],
];
