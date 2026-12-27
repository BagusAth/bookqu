<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The picture of a service that has no uploaded photo. Presentation only: the scene is chosen from
 * the words in the service name (and the business type), so the same service always shows the same picture.
 * Every scene exists on three backgrounds; the name picks one, so services that share a scene look different.
 */
final class ServiceArtwork
{
    /** Scene file in public/images/layanan => word stems that select it. The first match wins. */
    public const array SCENES = [
        'wisuda' => ['wisuda', 'graduation', 'pernikahan', 'wedding', 'prewed', 'pesta', 'ulang tahun', 'birthday'],
        'podcast' => ['podcast', 'voice', 'dubbing', 'siaran', 'radio', 'rekaman', 'recording', 'vocal', 'vokal'],
        'video' => ['video', 'green screen', 'film', 'streaming', 'broadcast', 'syuting', 'shooting'],
        'rapat' => ['rapat', 'meeting', 'webinar', 'coworking', 'konsultasi', 'konseling', 'seminar', 'kantor', 'hukum', 'pajak'],
        'foto' => ['foto', 'photo', 'potret', 'katalog', 'catalog'],
        'musik' => ['musik', 'music', 'band', 'drum', 'gitar', 'piano', 'karaoke'],
        'futsal' => ['futsal'],
        'soccer' => ['soccer', 'sepak bola', 'sepakbola'],
        'lapangan' => ['badminton', 'lapangan', 'tenis', 'tennis', 'padel', 'basket', 'voli', 'olahraga'],
        'salon' => ['salon', 'barber', 'rambut', 'potong', 'cukur', 'kuku', 'nail', 'makeup', 'make up', 'rias', 'facial', 'kecantikan', 'lash', 'alis'],
        'klinik' => ['klinik', 'dokter', 'gigi', 'medis', 'fisioterapi', 'terapi', 'periksa', 'vaksin', 'khitan', 'bidan', 'grooming', 'hewan'],
        'kelas' => ['yoga', 'pilates', 'kelas', 'les ', 'kursus', 'gym', 'fitness', 'senam', 'spa', 'pijat', 'massage', 'latihan', 'privat'],
        'kendaraan' => ['mobil', 'motor', 'cuci', 'bengkel', 'servis', 'detailing', 'kendaraan', 'rental', 'travel'],
    ];

    /** Backgrounds per scene: 1 in public/images/layanan, the others in the folders 2 and 3 beside it. */
    public const int VARIANTS = 3;

    /** Shown when no word matches. */
    private const string DEFAULT_SCENE = 'ruang';

    public static function urlFor(?string $serviceName, ?string $businessType = null): string
    {
        $variant = self::variantFor($serviceName);

        return asset('images/layanan/'.($variant === 1 ? '' : $variant.'/').self::sceneFor($serviceName, $businessType).'.svg');
    }

    /**
     * The background, 1 to 3: the sum of the characters of the name. The service form repeats this sum in the
     * browser for its live preview (owner/service-form).
     */
    public static function variantFor(?string $serviceName): int
    {
        $characters = mb_str_split(mb_strtolower(trim((string) $serviceName)));

        return array_sum(array_map(mb_ord(...), $characters)) % self::VARIANTS + 1;
    }

    public static function sceneFor(?string $serviceName, ?string $businessType = null): string
    {
        foreach ([$serviceName, $businessType] as $text) {
            $haystack = mb_strtolower((string) $text).' ';
            foreach (self::SCENES as $scene => $stems) {
                foreach ($stems as $stem) {
                    if (str_contains($haystack, $stem)) {
                        return $scene;
                    }
                }
            }
        }

        return self::DEFAULT_SCENE;
    }
}
