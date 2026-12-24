<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * The drawings of a landing page (resources/art/landing): the opening of each template per kind of business, and a
 * picture for a service without a photo. Their colours are the variables of LandingPalette, so they follow the
 * business. A photo of the business always replaces a drawing.
 */
final class LandingArtwork
{
    public const string GENERAL = 'general';

    /** @var array<string, string> Kind of business => word stems, tried in this order; the general words come last. */
    private const array KINDS = [
        'vehicle' => 'mobil|motor|bengkel|detailing|kendaraan|otomotif',
        'clinic' => 'klinik|dokter|gigi|medis|kesehatan|fisioterapi|bidan|vaksin|khitan|hewan',
        'hair' => 'salon|barber|pangkas|rambut|cukur|kuku|nail|make ?up|rias|kecantikan|lash',
        'court' => 'lapangan|badminton|bulu ?tangkis|futsal|tenn?is|padel|basket|voli|sepak ?bola|mini ?soccer',
        'class' => 'yoga|pilates|spa\b|pijat|massage|refleksi|kelas|kursus|les\b|senam|gym\b|fitness|bimbel',
        'studio' => 'foto|photo|video|kamera|film|wedding|podcast|musi[kc]|rekaman|studio',
        'court ' => 'olahraga|sport',
    ];

    /** @var array<string, string> Drawings for services that ServiceArtwork knows only by their group. */
    private const array SERVICES = [
        'futsal' => 'futsal',
        'soccer' => 'soccer|sepak ?bola',
        'cukur' => 'jenggot|kumis|shaving',
        'semir' => 'semir|warna rambut|pewarnaan|colou?ring',
        'pilates' => 'pilates',
        'pohon' => 'vinyasa|flow|ashtanga',
        'duduk' => 'yoga|meditasi',
        'gunting' => 'potong|cukur|haircut',
    ];

    private static int $used = 0;

    public static function kind(?string $businessType, ?string $businessName = null): string
    {
        foreach ([$businessType, $businessName] as $text) {
            foreach (self::KINDS as $kind => $stems) {
                if (preg_match('/\b(?:'.$stems.')/iu', (string) $text) === 1) {
                    return trim($kind);
                }
            }
        }

        return self::GENERAL;
    }

    /** The drawing of a service without a photo. */
    public static function forService(string $serviceName, ?string $businessType = null): string
    {
        foreach (self::SERVICES as $scene => $stems) {
            if (preg_match('/\b(?:'.$stems.')/iu', $serviceName) === 1) {
                return 'scene-'.$scene;
            }
        }

        $variant = ServiceArtwork::variantFor($serviceName);

        return 'scene-'.ServiceArtwork::sceneFor($serviceName, $businessType).($variant === 1 ? '' : $variant);
    }

    /** The drawing that fits the whole business; the endings 2 and 3 give it another background. */
    public static function forBusiness(?string $businessType, ?string $businessName = null): string
    {
        return 'scene-'.ServiceArtwork::sceneFor($businessType, $businessName);
    }

    /** The SVG of a drawing, decorative. Ids inside it are unique on the page, so one drawing can appear twice. */
    public static function svg(string $name): HtmlString
    {
        $file = resource_path('art/landing/'.basename($name).'.svg');

        return new HtmlString(is_file($file) ? str_replace('@@', (string) ++self::$used, (string) file_get_contents($file)) : '');
    }
}
