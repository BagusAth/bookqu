<?php

declare(strict_types=1);

namespace App\Actions\Owner;

use App\Actions\Subscription\TenantHasFeature;
use App\Models\Tenant;

/**
 * Bantuan (owner-portal.md §8.17, FR-HELP-001): questions grouped by owner page, BookQu's contacts
 * from `config/support.php` (AC-BNT-01) and the way back to the new owner guide on Beranda.
 */
final class GetHelpPage
{
    public function __construct(private TenantHasFeature $hasFeature) {}

    private const ICONS = [
        'Booking' => 'bookings', 'Jam buka dan slot' => 'clock', 'Pembayaran' => 'wallet', 'Beranda' => 'dashboard',
        'Pelanggan' => 'customers', 'Layanan' => 'services', 'Paket & Tagihan' => 'card',
    ];

    /** @var array<string, list<array{q: string, a: string}>> */
    private const FAQ = [
        'Booking' => [
            ['q' => 'Bagaimana mencatat pelanggan yang datang langsung?', 'a' => 'Tekan "Catat booking" di bagian atas, pilih tanggal dan slot kosong, lalu isi nama dan nomor HP pelanggan.'],
            ['q' => 'Kapan booking ditandai selesai?', 'a' => 'Setelah jam booking lewat, tekan "Tandai selesai" di halaman Booking. Mulai paket Basic+, booking ditandai selesai otomatis 6 jam setelah sesi berakhir.'],
        ],
        'Jam buka dan slot' => [
            ['q' => 'Pelanggan tidak bisa memilih jadwal. Apa yang kurang?', 'a' => 'Pastikan jam buka sudah diatur dan slot sudah dibuka untuk tanggal yang dicari.'],
        ],
        'Pembayaran' => [
            ['q' => 'Kapan saldo bisa dicairkan?', 'a' => 'Setelah pembayaran booking berhasil, saldo bertambah. Ajukan pencairan dari tab Saldo & Pencairan; admin BookQu meninjau dan mentransfer pada jam kerja.'],
            ['q' => 'Berapa biaya platform?', 'a' => 'Di paket Basic, Rp1.000 per pembayaran online. Di Basic+ dan Premium tidak ada biaya platform. Biaya SingaPay 0,7% dipotong dari setiap pembayaran online; rinciannya ada di halaman Pembayaran.'],
        ],
        'Beranda' => [
            ['q' => 'Apa saja yang tampil di Beranda?', 'a' => 'Booking dan pendapatan hari ini, hal yang perlu ditindak, jadwal hari ini dan besok, serta link booking Anda.'],
            ['q' => 'Panduan awal tidak muncul lagi. Kenapa?', 'a' => 'Panduan hilang setelah keempat langkahnya selesai: profil bisnis, layanan pertama, jam buka dengan slot terbuka, dan link booking yang dibagikan.'],
        ],
        'Pelanggan' => [
            ['q' => 'Dari mana daftar pelanggan berasal?', 'a' => 'Pelanggan muncul otomatis dari booking. Satu pelanggan dikenali dari email, atau nomor HP bila email kosong.'],
        ],
        'Layanan' => [
            ['q' => 'Kenapa layanan tidak bisa dihapus?', 'a' => 'Layanan yang pernah dibooking hanya bisa dinonaktifkan agar riwayatnya tetap tersimpan.'],
            ['q' => 'Apakah mengubah harga mengubah booking lama?', 'a' => 'Tidak. Harga dan durasi baru hanya berlaku untuk booking baru.'],
        ],
        'Paket & Tagihan' => [
            ['q' => 'Apa yang terjadi bila paket berakhir?', 'a' => 'Bisnis Anda otomatis memakai paket Basic. Semua data tetap tersimpan, dan fitur di luar Basic kembali seperti semula saat Anda upgrade lagi.'],
        ],
    ];

    /**
     * @return array{faq: array<string, list<array{q: string, a: string}>>, topics: list<array{name: string, icon: string, count: int}>, hasWhatsappSupport: bool, contacts: array{whatsapp: string|null, whatsappUrl: string|null, email: string|null, hours: string}, guideUrl: string}
     */
    public function execute(?Tenant $tenant): array
    {
        // D-032 point 4: Basic gets help through this page; WhatsApp support starts at Basic+.
        $hasSupport = $tenant !== null && $this->hasFeature->execute($tenant, 'whatsapp-support');
        $whatsapp = $hasSupport ? (preg_replace('/\D+/', '', (string) config('support.whatsapp', '')) ?: null) : null;
        $email = filter_var((string) config('support.email', ''), FILTER_VALIDATE_EMAIL) ?: null;

        return [
            'faq' => self::FAQ,
            'topics' => array_map(fn (string $name): array => ['name' => $name, 'icon' => self::ICONS[$name], 'count' => count(self::FAQ[$name])], array_keys(self::FAQ)),
            'hasWhatsappSupport' => $hasSupport,
            'contacts' => [
                'whatsapp' => $whatsapp,
                'whatsappUrl' => $whatsapp !== null ? 'https://wa.me/'.$whatsapp : null,
                'email' => $email,
                'hours' => (string) config('support.hours', ''),
            ],
            'guideUrl' => route('owner.dashboard'),
        ];
    }
}
