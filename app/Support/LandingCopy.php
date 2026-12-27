<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Tenant;

/**
 * Ready-made texts for a landing page (D-036), shown until the owner writes their own. They follow the kind of
 * business and its saved profile and booking policy, and claim nothing the business has not set.
 */
final class LandingCopy
{
    /** @var array<string, array{hero: string, services: string, steps: string, items: list<array{string, string}>, gallery: string, reviews: string, team: string, closing: string}> */
    private const array KINDS = [
        'court' => [
            'hero' => 'Kumpulkan tim. Lapangannya siap.', 'services' => 'Pilih lapangan', 'steps' => 'Tiga operan sampai kick-off',
            'items' => [['Pilih lapangan', 'Lihat jam yang masih kosong.'], ['Bayar online', 'Selesaikan pembayaran dari HP.'], ['Datang dan main', 'Lapangan sudah atas nama Anda.']],
            'gallery' => 'Lihat lapangannya', 'reviews' => 'Kata yang sudah main', 'team' => 'Tim kami', 'closing' => 'Main hari ini?',
        ],
        'hair' => [
            'hero' => 'Pilih jamnya, tinggal duduk', 'services' => 'Yang kami kerjakan', 'steps' => 'Antrenya pindah ke HP',
            'items' => [['Pilih layanan', 'Lihat harga dan lamanya.'], ['Pilih jam', 'Ambil waktu yang masih kosong.'], ['Datang sesuai jam', 'Tempat Anda sudah disiapkan.']],
            'gallery' => 'Lihat ke dalam', 'reviews' => 'Pesan dari pelanggan', 'team' => 'Yang akan melayani Anda', 'closing' => 'Sudah waktunya dirapikan?',
        ],
        'class' => [
            'hero' => 'Satu jam untuk diri sendiri', 'services' => 'Pilih kelas Anda', 'steps' => 'Sebelum kelas dimulai',
            'items' => [['Pilih kelas', 'Baca dulu yang cocok untuk Anda.'], ['Amankan tempat', 'Pilih jadwal, lalu bayar dari HP.'], ['Datang lebih awal', 'Beri diri Anda waktu untuk bersiap.']],
            'gallery' => 'Lihat ruangannya', 'reviews' => 'Setelah kelas selesai', 'team' => 'Yang mendampingi Anda', 'closing' => 'Tempat Anda menunggu',
        ],
        'studio' => [
            'hero' => 'Bawa idenya. Studionya sudah menyala.', 'services' => 'Ruang dan paket', 'steps' => 'Dari ide sampai rekam',
            'items' => [['Pilih ruang', 'Lihat isi dan harganya.'], ['Tentukan jam', 'Ambil jadwal yang masih kosong.'], ['Mulai produksi', 'Datang sesuai jam yang Anda pilih.']],
            'gallery' => 'Dari ruang kami', 'reviews' => 'Dari balik kamera', 'team' => 'Kru yang menemani', 'closing' => 'Siap mengambil gambar?',
        ],
        'clinic' => [
            'hero' => 'Pilih jam periksa yang pas', 'services' => 'Layanan kami', 'steps' => 'Buat janji dari rumah',
            'items' => [['Pilih layanan', 'Lihat biaya dan lamanya.'], ['Pilih jadwal', 'Ambil jam yang masih kosong.'], ['Datang sesuai jam', 'Janji Anda sudah tercatat.']],
            'gallery' => 'Lihat tempatnya', 'reviews' => 'Kata yang pernah datang', 'team' => 'Yang menangani Anda', 'closing' => 'Buat janji hari ini',
        ],
        'vehicle' => [
            'hero' => 'Kendaraan Anda, terjadwal rapi', 'services' => 'Yang bisa kami bantu', 'steps' => 'Jadwalkan dulu, lalu datang',
            'items' => [['Pilih layanan', 'Lihat harga dan lamanya.'], ['Pilih jam', 'Ambil jadwal yang masih kosong.'], ['Bawa kendaraan', 'Datang sesuai jam yang Anda pilih.']],
            'gallery' => 'Lihat hasil kerja kami', 'reviews' => 'Kata pelanggan', 'team' => 'Yang mengerjakan', 'closing' => 'Sudah waktunya dirawat?',
        ],
        LandingArtwork::GENERAL => [
            'hero' => 'Pilih jamnya, kami siapkan sisanya', 'services' => 'Layanan kami', 'steps' => 'Tiga langkah saja',
            'items' => [['Pilih layanan', 'Lihat harga dan lamanya.'], ['Pilih jadwal', 'Ambil jam yang masih kosong.'], ['Datang', 'Jadwal Anda sudah tercatat.']],
            'gallery' => 'Lihat lebih dekat', 'reviews' => 'Kata pelanggan', 'team' => 'Tim kami', 'closing' => 'Siap memesan?',
        ],
    ];

    /**
     * @return array<string, array<string, mixed>> Section type => its ready-made texts, same keys as LandingDesign.
     */
    public static function for(Tenant $tenant): array
    {
        $words = self::KINDS[LandingArtwork::kind($tenant->jenisbisnis, $tenant->namabisnis)];
        $name = (string) $tenant->namabisnis;
        $description = trim((string) $tenant->deskripsi);
        $opening = $description !== '' ? self::firstSentences($description, 140) : 'Pilih layanan dan jadwal langsung dari HP.';

        return [
            'hero' => ['title' => $words['hero'], 'text' => $opening, 'button' => 'Booking sekarang'],
            'services' => ['title' => $words['services']],
            'about' => ['title' => 'Tentang '.$name, 'text' => self::about($tenant, $description, $opening)],
            'steps' => ['title' => $words['steps'], 'items' => array_map(fn (array $item): array => ['title' => $item[0], 'text' => $item[1]], $words['items'])],
            'gallery' => ['title' => $words['gallery']],
            'hours' => ['title' => 'Jam buka'],
            'reviews' => ['title' => $words['reviews']],
            'team' => ['title' => $words['team']],
            'faq' => ['title' => 'Yang sering ditanyakan', 'items' => self::questions($tenant)],
            'location' => ['title' => 'Lokasi dan kontak'],
            'closing' => ['title' => $words['closing'], 'text' => 'Lihat jam yang masih kosong dan pesan langsung.'],
            'free' => ['title' => '', 'text' => ''],
        ];
    }

    /**
     * Questions the saved booking policy already answers.
     *
     * @return list<array{title: string, text: string}>
     */
    private static function questions(Tenant $tenant): array
    {
        $deadline = fn (?int $hours): string => ($hours ??= 24) > 0 ? 'paling lambat '.$hours.' jam sebelum jadwal dimulai' : 'sebelum jadwal dimulai';

        return [
            ['title' => 'Bagaimana cara memesan?', 'text' => 'Tekan tombol booking, pilih layanan dan jadwal, lalu selesaikan pembayaran.'],
            ['title' => 'Bisa mengubah jadwal?', 'text' => 'Bisa, '.$deadline($tenant->reschedule_before_hours).'. Buka link pesanan Anda untuk mengubahnya.'],
            ['title' => 'Bagaimana kalau batal datang?', 'text' => $tenant->refunds_enabled
                ? 'Pengembalian dana bisa diajukan '.$deadline($tenant->cancel_before_hours).' dan kami tinjau dulu.'
                : 'Hubungi kami untuk membatalkan pesanan.'],
        ];
    }

    /** The saved description, unless the opening already says all of it: then where to find the business. */
    private static function about(Tenant $tenant, string $description, string $opening): string
    {
        $address = trim((string) $tenant->alamat);
        if ($address === '' || preg_replace('/\s+/u', ' ', $description) !== $opening) {
            return mb_substr($description, 0, 600);
        }

        return mb_substr($tenant->namabisnis.' melayani Anda di '.rtrim($address, ' .').'. Lihat jam yang masih kosong, lalu pesan langsung dari HP.', 0, 600);
    }

    /** Whole sentences up to the limit; a longer first sentence is cut at a word. */
    private static function firstSentences(string $text, int $limit): string
    {
        $text = (string) preg_replace('/\s+/u', ' ', $text);
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $kept = '';
        foreach (preg_split('/(?<=[.!?])\s+/u', $text) ?: [] as $sentence) {
            if (mb_strlen(trim($kept.' '.$sentence)) > $limit) {
                break;
            }
            $kept = trim($kept.' '.$sentence);
        }
        if ($kept !== '') {
            return $kept;
        }

        return rtrim((string) preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, $limit - 1)), ' ,;:').'…';
    }
}
