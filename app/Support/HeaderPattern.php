<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The line drawing behind the header of the customer pages (FR-PUBLIC-003). Presentation only: the owner chooses
 * one in Halaman Booking → Tampilan, or leaves it on automatic and the business type decides. The drawings are in
 * `x-customer.hero-ornament`.
 */
final class HeaderPattern
{
    /** The form value for "follow the business type"; stored as null. */
    public const string AUTOMATIC = 'auto';

    public const string DEFAULT = 'rings';

    /** @var array<string, string> Pattern => label for the owner. */
    public const array PATTERNS = [
        'waves' => 'Gelombang',
        'court' => 'Garis lapangan',
        'viewfinder' => 'Bidik dan sorot',
        'sound' => 'Gelombang suara',
        'stripes' => 'Garis miring',
        'plus' => 'Tanda plus',
        'road' => 'Jalan',
        'rings' => 'Lingkaran',
    ];

    /**
     * Words that select a pattern, tried in this order; the general words (`olahraga`, `studio`) come last so
     * "Studio Musik" and "Kelas Olahraga" follow their specific word. Each stem starts at a word boundary.
     *
     * @var list<array{string, string}>
     */
    private const array WORDS = [
        ['road', 'mobil|motor|bengkel|detailing|kendaraan|otomotif'],
        ['sound', 'musi[kc]|podcast|band\b|drum|gitar|piano|karaoke|rekaman|recording|vo[kc]al|dubbing'],
        ['plus', 'klinik|dokter|gigi|medis|kesehatan|fisioterapi|bidan|vaksin|khitan'],
        ['stripes', 'salon|barber|pangkas|rambut|cukur|kuku|nail|make ?up|rias|kecantikan|lash'],
        ['court', 'lapangan|badminton|bulu ?tangkis|futsal|tenn?is|padel|basket|voli|sepak ?bola|mini ?soccer'],
        ['waves', 'yoga|pilates|spa\b|pijat|massage|refleksi|kelas|kursus|les\b|senam|gym\b|fitness|bimbel'],
        ['viewfinder', 'foto|photo|video|kamera|film|wedding'],
        ['court', 'olahraga|sport'],
        ['viewfinder', 'studio'],
    ];

    /** The owner's choice when it is a known pattern, otherwise the one that fits the business. */
    public static function resolve(?string $chosen, ?string $businessType, ?string $businessName = null): string
    {
        return array_key_exists((string) $chosen, self::PATTERNS) ? (string) $chosen : self::forBusiness($businessType, $businessName);
    }

    /** The business type decides; the name helps only when the type says nothing. */
    public static function forBusiness(?string $businessType, ?string $businessName = null): string
    {
        foreach ([$businessType, $businessName] as $text) {
            foreach (self::WORDS as [$pattern, $stems]) {
                if (preg_match('/\b(?:'.$stems.')/iu', (string) $text) === 1) {
                    return $pattern;
                }
            }
        }

        return self::DEFAULT;
    }
}
