<?php

namespace Tests\Unit\Support;

use App\Support\HeaderPattern;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HeaderPatternTest extends TestCase
{
    #[DataProvider('businesses')]
    public function test_the_automatic_pattern_fits_the_business(?string $type, ?string $name, string $pattern): void
    {
        $this->assertSame($pattern, HeaderPattern::forBusiness($type, $name));
        $this->assertArrayHasKey($pattern, HeaderPattern::PATTERNS);
    }

    /** @return array<string, array{?string, ?string, string}> */
    public static function businesses(): array
    {
        return [
            'court rental' => ['Sewa Lapangan', null, 'court'],
            'sports club' => ['Olahraga', null, 'court'],
            'sports class is a class first' => ['Kelas Olahraga', 'Selaras Yoga', 'waves'],
            'spa' => ['Spa', null, 'waves'],
            'private lessons' => ['Kursus Privat', null, 'waves'],
            'photo studio' => ['Studio Foto', null, 'viewfinder'],
            'creative studio' => ['Creative Studio', null, 'viewfinder'],
            'music studio is music first' => ['Studio Musik', null, 'sound'],
            'barbershop' => ['Barbershop', null, 'stripes'],
            'clinic' => ['KLINIK', null, 'plus'],
            'car wash' => ['Cuci Mobil', null, 'road'],
            'the name helps when the type says nothing' => ['Rental', 'Rental Kamera Fokus', 'viewfinder'],
            'a short word inside another word does not count' => ['Coworking Space', 'Ruang Bandung', 'rings'],
            'unknown' => ['Pet Grooming', null, 'rings'],
            'nothing filled in' => [null, null, 'rings'],
        ];
    }

    public function test_a_known_choice_wins_and_an_unknown_one_falls_back_to_the_business(): void
    {
        $this->assertSame('road', HeaderPattern::resolve('road', 'Klinik'));
        $this->assertSame('plus', HeaderPattern::resolve('hilang', 'Klinik'));
        $this->assertSame('plus', HeaderPattern::resolve(null, 'Klinik'));
    }
}
