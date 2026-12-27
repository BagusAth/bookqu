<?php

/*
| Contents and limits of every plan (D-032, ADR-0025, product.md §7). Read only through EntitlementRules.
|
| `sold`          offered to owners and on the landing page; Basic is free and has no row in `plans`
| `limits`        0 means unlimited
| `team`          accounts per role besides the Pemilik; 0 = role not included, null = unlimited
| `team_total`    limit over all roles together, only for the retired plans
| `platform_fee`  rupiah per online booking payment
| `features`      what the comparison shows; `:bookings` and `:services` are filled from the limits,
|                 `:fee` from `platform_fee`
| `coming_soon`   planned features, always shown as "Segera hadir"
*/

$featureModules = [
    'branding' => 'booking-page', 'gallery' => 'booking-page', 'capacity' => 'capacity', 'no-show' => 'no-show',
    'google-calendar' => 'integrations', 'google-analytics' => 'integrations', 'meta-pixel' => 'integrations',
    'analytics' => 'reports', 'analytics.export' => 'reports', 'promos' => 'promos', 'add-ons' => 'add-ons',
    'team' => 'team', 'units' => 'units', 'landing-page' => 'booking-page', 'custom-domain' => 'booking-page',
    'api' => 'api', 'webhooks' => 'api',
];

$core = array_fill_keys([
    'bookings', 'services', 'public-booking', 'calendar', 'walkin', 'payments', 'email', 'invoices', 'branding', 'gallery',
    'capacity', 'no-show', 'booking-policy', 'reports-preview', 'booking-page', 'refunds', 'help',
], true);

$growth = array_fill_keys([
    'no-badge', 'choose-staff', 'full-dashboard', 'customers', 'reviews', 'automation-basic', 'integrations', 'google-calendar',
    'google-analytics', 'meta-pixel', 'analytics', 'analytics.export', 'reports', 'promos', 'add-ons', 'units', 'team', 'whatsapp-support',
], true);

$scale = array_fill_keys(['staff-reports', 'landing-page', 'custom-domain', 'api', 'webhooks', 'priority-support'], true);

$retiredFeatures = [
    'bookings' => ':bookings', 'services' => ':services', 'public-booking' => 'Halaman booking pelanggan', 'calendar' => 'Kalender dan slot',
    'walkin' => 'Catat booking', 'customers' => 'Data pelanggan', 'reviews' => 'Ulasan pelanggan', 'payments' => 'Pembayaran melalui BookQu',
    'email' => 'Notifikasi email', 'invoices' => 'Invoice otomatis', 'branding' => 'Logo dan tampilan', 'gallery' => 'Galeri media',
    'capacity' => 'Kapasitas per slot', 'no-show' => 'Penanda tidak hadir', 'booking-policy' => 'Kebijakan booking',
    'google-calendar' => 'Google Calendar', 'google-analytics' => 'Google Analytics', 'meta-pixel' => 'Meta Pixel',
];

// Subscribers of a retired plan keep what they had, and never see the badge or the platform fee of Basic.
$retiredCore = $core + array_fill_keys([
    'no-badge', 'full-dashboard', 'customers', 'reviews', 'automation-basic', 'integrations', 'google-calendar', 'google-analytics', 'meta-pixel', 'whatsapp-support',
], true);

return [
    'basic' => [
        'label' => 'Basic', 'level' => 0, 'sold' => true, 'price' => 0, 'platform_fee' => 1000,
        'limits' => ['bookings' => 50, 'services' => 5, 'staff' => 1],
        'team' => ['kasir' => 0, 'manajer' => 0],
        'features' => [
            'bookings' => ':bookings', 'services' => ':services', 'staff' => '1 staf yang bisa dibooking',
            'public-booking' => 'Halaman booking dengan logo dan warna sendiri', 'calendar' => 'Kalender dan slot otomatis',
            'walkin' => 'Catat booking tanpa batas', 'payments' => 'Pembayaran online:fee',
            'invoices' => 'Bukti bayar otomatis', 'email' => 'Notifikasi email', 'reminder' => 'Kirim pengingat lewat WhatsApp Anda',
            'help' => 'Panduan dan FAQ',
        ],
        'capabilities' => $core,
        'feature_modules' => $featureModules,
    ],
    'basic-plus' => [
        'includes' => 'Basic',
        'label' => 'Basic+', 'level' => 1, 'sold' => true, 'platform_fee' => 0, 'recommended' => true,
        'limits' => ['bookings' => 0, 'services' => 0, 'staff' => 3],
        'team' => ['kasir' => 2, 'manajer' => 0],
        'features' => [
            'bookings' => ':bookings', 'services' => ':services', 'staff' => '3 staf yang bisa dibooking',
            'choose-staff' => 'Pelanggan memilih staf', 'no-badge' => 'Halaman booking tanpa tulisan BookQu',
            'platform-fee' => 'Tanpa biaya platform per transaksi', 'customers' => 'Riwayat dan catatan pelanggan',
            'analytics' => 'Laporan jam ramai dan pelanggan setia', 'analytics.export' => 'Ekspor Excel/CSV',
            'promos' => 'Promo dan voucher', 'add-ons' => 'Tambahan layanan', 'reviews' => 'Ulasan pelanggan', 'units' => 'Unit bersama (ruang, lapangan, alat)',
            'team' => '2 akun Kasir', 'google-calendar' => 'Google Calendar', 'google-analytics' => 'Google Analytics', 'meta-pixel' => 'Meta Pixel',
            'automation-basic' => 'Selesai otomatis dan ringkasan mingguan', 'whatsapp-support' => 'Bantuan lewat WhatsApp',
        ],
        'coming_soon' => ['Pengingat WhatsApp otomatis, 100 pesan per bulan', 'Pembayaran DP'],
        'capabilities' => $core + $growth,
        'feature_modules' => $featureModules,
    ],
    'premium' => [
        'includes' => 'Basic+',
        'label' => 'Premium', 'level' => 2, 'sold' => true, 'platform_fee' => 0,
        'limits' => ['bookings' => 0, 'services' => 0, 'staff' => 10],
        'team' => ['kasir' => null, 'manajer' => null],
        'features' => [
            'staff' => '10 staf yang bisa dibooking', 'team' => 'Akun Kasir dan Manajer tanpa batas', 'staff-reports' => 'Laporan per staf',
            'custom-domain' => 'Domain sendiri', 'landing-page' => 'Website usaha (halaman depan)', 'api' => 'API', 'webhooks' => 'Webhook',
            'priority-support' => 'Bantuan WhatsApp prioritas',
        ],
        'coming_soon' => ['Pengingat WhatsApp otomatis, 300 pesan per bulan', 'Multi-cabang', 'White-label', 'Automation'],
        'capabilities' => $core + $growth + $scale,
        'feature_modules' => $featureModules,
    ],

    // Retired plans (D-032 point 15): not sold, kept for their subscribers until they are moved.
    'small' => [
        'label' => 'Small', 'level' => 1, 'sold' => false, 'platform_fee' => 0, 'moves_to' => 'basic-plus',
        'limits' => ['staff' => 3],
        'team' => ['kasir' => 0, 'manajer' => 0], 'team_total' => 0,
        'features' => $retiredFeatures,
        'capabilities' => $retiredCore,
        'feature_modules' => $featureModules,
    ],
    'medium' => [
        'label' => 'Medium', 'level' => 1, 'sold' => false, 'platform_fee' => 0, 'moves_to' => 'premium', 'premium_price_promise' => true,
        'limits' => ['staff' => 10],
        'team' => ['kasir' => null, 'manajer' => null], 'team_total' => 2,
        'features' => $retiredFeatures + ['analytics' => 'Laporan dan ekspor', 'promos' => 'Promo', 'add-ons' => 'Tambahan', 'team' => '2 akun tim di luar Pemilik'],
        'capabilities' => $retiredCore + array_fill_keys(['analytics', 'analytics.export', 'reports', 'promos', 'add-ons', 'team', 'choose-staff'], true),
        'feature_modules' => $featureModules,
    ],
    'pro' => [
        'label' => 'Pro', 'level' => 2, 'sold' => false, 'platform_fee' => 0, 'moves_to' => 'premium',
        'limits' => ['staff' => 10],
        'team' => ['kasir' => null, 'manajer' => null], 'team_total' => 10,
        'features' => $retiredFeatures + ['analytics' => 'Laporan dan ekspor', 'promos' => 'Promo', 'add-ons' => 'Tambahan', 'team' => '10 akun tim di luar Pemilik',
            'units' => 'Unit bersama (ruang, lapangan, alat)', 'landing-page' => 'Halaman depan', 'custom-domain' => 'Domain sendiri', 'api' => 'API', 'webhooks' => 'Webhook'],
        'capabilities' => $core + $growth + $scale,
        'feature_modules' => $featureModules,
    ],
];
