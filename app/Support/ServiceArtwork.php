<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The picture of a service that has no uploaded photo. Presentation only: the scene is chosen from
 * the words in the service name (and the business type), so the same service always shows the same picture.
 */
final class ServiceArtwork
{
    /** Scene file in public/images/layanan => word stems that select it. The first match wins. */
    private const array SCENES = [
        'wisuda' => ['wisuda', 'graduation', 'pernikahan', 'wedding', 'prewed', 'pesta', 'ulang tahun', 'birthday'],
        'podcast' => ['podcast', 'voice', 'dubbing', 'siaran', 'radio', 'rekaman', 'recording', 'vocal', 'vokal'],
        'video' => ['video', 'green screen', 'film', 'streaming', 'broadcast', 'syuting', 'shooting'],
        'rapat' => ['rapat', 'meeting', 'webinar', 'coworking', 'konsultasi', 'konseling', 'seminar', 'kantor', 'hukum', 'pajak'],
        'foto' => ['foto', 'photo', 'potret', 'katalog', 'catalog'],
        'musik' => ['musik', 'music', 'band', 'drum', 'gitar', 'piano', 'karaoke'],
        'lapangan' => ['badminton', 'futsal', 'lapangan', 'tenis', 'tennis', 'padel', 'basket', 'voli', 'sepak bola', 'minisoccer', 'mini soccer', 'olahraga'],
        'salon' => ['salon', 'barber', 'rambut', 'potong', 'cukur', 'kuku', 'nail', 'makeup', 'make up', 'rias', 'facial', 'kecantikan', 'lash', 'alis'],
        'klinik' => ['klinik', 'dokter', 'gigi', 'medis', 'fisioterapi', 'terapi', 'periksa', 'vaksin', 'khitan', 'bidan', 'grooming', 'hewan'],
        'kelas' => ['yoga', 'pilates', 'kelas', 'les ', 'kursus', 'gym', 'fitness', 'senam', 'spa', 'pijat', 'massage', 'latihan', 'privat'],
        'kendaraan' => ['mobil', 'motor', 'cuci', 'bengkel', 'servis', 'detailing', 'kendaraan', 'rental', 'travel'],
    ];

    /** Shown when no word matches. */
    private const string DEFAULT_SCENE = 'ruang';

    public static function urlFor(?string $serviceName, ?string $businessType = null): string
    {
        return asset('images/layanan/'.self::sceneFor($serviceName, $businessType).'.svg');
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
